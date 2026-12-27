<?php
/** Accès aux données : base SQLite en mémoire, une base neuve pour chaque test. */

echo "EntretienRepository\n";

function repo_with_report(?PDO &$db = null, array $override = []): array
{
    $db = test_db();
    $repo = new EntretienRepository($db);
    $id = $repo->create(valid_report($override), 4);
    return [$repo, $id];
}

function change(EntretienRepository $repo, int $id, array $input, ?int $author = 2): void
{
    $e = $repo->find($id);
    [$errors, $data] = EntretienModel::validateTransition($e->getStatut(), $input, $author);
    T::same([], $errors, 'validation de la transition');
    $repo->transition($e, $data, $author);
}

T::test('création : demande en attente + historique initial', function () {
    [$repo, $id] = repo_with_report($db);
    $e = $repo->find($id);
    T::same('en_attente', $e->getStatut());
    T::same('Mehdi Khelifi', $e->getDemandeurNom());
    T::same('Barrière', $e->getEquipementNom());
    $history = $repo->history($id);
    T::same(1, count($history));
    T::same(null, $history[0]['ancien_statut']);
    T::same('en_attente', $history[0]['nouveau_statut']);
});

T::test('cycle complet : démarrer puis clôturer (réparé)', function () {
    [$repo, $id] = repo_with_report($db);
    change($repo, $id, ['statut' => 'en_cours']);
    $e = $repo->find($id);
    T::same('Karim Ben Salah', $e->getTechnicienNom());
    T::true($e->getDateDebut() !== null);

    change($repo, $id, ['statut' => 'traite', 'resultat' => 'repare', 'commentaire' => 'Moteur remplacé']);
    $e = $repo->find($id);
    T::same('traite', $e->getStatut());
    T::same('repare', $e->getResultat());
    T::true($e->getDateCloture() !== null);
    T::same(3, count($repo->history($id)));
});

T::test('clôture « irréparable » : résultat enregistré', function () {
    [$repo, $id] = repo_with_report($db);
    change($repo, $id, ['statut' => 'en_cours']);
    change($repo, $id, ['statut' => 'traite', 'resultat' => 'hors_service']);
    T::same('hors_service', $repo->find($id)->getResultat());
});

T::test('annulation d’une intervention démarrée', function () {
    [$repo, $id] = repo_with_report($db);
    change($repo, $id, ['statut' => 'en_cours']);
    change($repo, $id, ['statut' => 'annule', 'commentaire' => 'Fausse alerte']);
    $e = $repo->find($id);
    T::same('annule', $e->getStatut());
    T::true($e->getDateCloture() !== null);
});

T::test('signaler un équipement ne modifie pas le matériel (outillage)', function () {
    [$repo, $id] = repo_with_report($db);
    change($repo, $id, ['statut' => 'en_cours']);
    change($repo, $id, ['statut' => 'traite', 'resultat' => 'hors_service']);
    T::same(['en_service', 'en_service', 'hors_service'], array_column($db->query('SELECT etat FROM materiel ORDER BY id')->fetchAll(), 'etat'));
});

T::test('transition interdite : exception et base inchangée', function () {
    [$repo, $id] = repo_with_report($db);
    $e = $repo->find($id);
    T::throws(DomainException::class, fn() => $repo->transition(
        $e, ['statut' => 'traite', 'technicien_id' => 2, 'resultat' => 'repare', 'commentaire' => ''], 2
    ));
    T::same('en_attente', $repo->find($id)->getStatut());
    T::same(1, count($repo->history($id)));
});

T::test('conflit : un second technicien ne peut pas rejouer la même transition', function () {
    [$repo, $id] = repo_with_report($db);
    $stale = $repo->find($id);           // les deux techniciens ont ouvert la même page
    change($repo, $id, ['statut' => 'en_cours']);
    T::throws(DomainException::class, fn() => $repo->transition(
        $stale, ['statut' => 'annule', 'technicien_id' => null, 'resultat' => '', 'commentaire' => ''], 2
    ));
    T::same('en_cours', $repo->find($id)->getStatut());
    T::same(2, count($repo->history($id)), 'pas de ligne d’historique orpheline');
});

T::test('rollback : si l’historique échoue, le statut n’est pas modifié', function () {
    [$repo, $id] = repo_with_report($db);
    $e = $repo->find($id);
    $db->exec('DROP TABLE entretien_historique');
    T::throws(PDOException::class, fn() => $repo->transition(
        $e, ['statut' => 'en_cours', 'technicien_id' => 2, 'resultat' => '', 'commentaire' => ''], 2
    ));
    T::same('en_attente', $repo->find($id)->getStatut());
});

T::test('modification refusée une fois la demande clôturée', function () {
    [$repo, $id] = repo_with_report($db);
    T::true($repo->update($id, valid_report(['titre' => 'Nouveau titre'])));
    T::same('Nouveau titre', $repo->find($id)->getTitre());
    change($repo, $id, ['statut' => 'annule']);
    T::true(!$repo->update($id, valid_report(['titre' => 'Trop tard'])));
    T::same('Nouveau titre', $repo->find($id)->getTitre());
});

T::test('assignation : réservée aux demandes ouvertes', function () {
    [$repo, $id] = repo_with_report($db);
    T::true($repo->assign($id, 2));
    T::same(2, $repo->find($id)->getTechnicienId());
    change($repo, $id, ['statut' => 'annule']);
    T::true(!$repo->assign($id, 2));
});

T::test('techniciens : seuls les comptes actifs sont proposés', function () {
    [$repo] = repo_with_report($db);
    $names = array_column($repo->technicians(), 'prenom');
    T::same(['Karim'], $names);
    T::true($repo->isActiveTechnician(2));
    T::true(!$repo->isActiveTechnician(3), 'technicien bloqué');
    T::true(!$repo->isActiveTechnician(4), 'client');
});

T::test('équipements : « Autre » en dernier, existence vérifiée', function () {
    [$repo] = repo_with_report($db);
    T::same(['Barrière', 'Caméra de surveillance', 'Autre'], array_column($repo->equipements(), 'nom'));
    T::true($repo->equipementExists(3));
    T::true(!$repo->equipementExists(99));
});

T::test('matériel du technicien : le matériel hors service n’est pas proposé', function () {
    [$repo] = repo_with_report($db);
    T::same(['ESC-001', 'PER-001'], array_column($repo->workMaterials(), 'reference'));
});

T::test('liste : ouvertes d’abord, par priorité', function () {
    $db = test_db();
    $repo = new EntretienRepository($db);
    $low    = $repo->create(valid_report(['titre' => 'Basse', 'priorite' => 'basse']), 4);
    $urgent = $repo->create(valid_report(['titre' => 'Urgente', 'priorite' => 'urgente']), 4);
    $done   = $repo->create(valid_report(['titre' => 'Annulée', 'priorite' => 'urgente']), 4);
    change($repo, $done, ['statut' => 'annule']);
    $ids = array_map(fn($e) => $e->getId(), $repo->search([])['items']);
    T::same([$urgent, $low, $done], $ids);
});

T::test('liste : filtres statut, priorité, technicien et recherche', function () {
    $db = test_db();
    $repo = new EntretienRepository($db);
    $a = $repo->create(valid_report(['titre' => 'Barrière bloquée', 'priorite' => 'haute']), 4);
    $b = $repo->create(valid_report(['equipement_id' => 1, 'titre' => 'Écran éteint', 'priorite' => 'basse']), 4);
    change($repo, $b, ['statut' => 'en_cours']);

    T::same(1, $repo->search(['statut' => 'en_cours'])['total']);
    T::same(1, $repo->search(['priorite' => 'haute'])['total']);
    T::same(1, $repo->search(['technicien_id' => 2])['total']);
    T::same(1, $repo->search(['q' => 'éteint'])['total'], 'recherche sur le titre');
    T::same(1, $repo->search(['q' => 'caméra'])['total'], 'recherche sur l’équipement');
    T::same(0, $repo->search(['q' => '100%'])['total'], '% échappé, pas un joker');
    T::same(2, $repo->search(['statut' => 'valeur-invalide'])['total'], 'filtre invalide ignoré');
});

T::test('liste : pagination et page hors limites', function () {
    $db = test_db();
    $repo = new EntretienRepository($db);
    for ($i = 1; $i <= 12; $i++) {
        $repo->create(valid_report(['titre' => "Demande $i"]), 4);
    }
    $p1 = $repo->search([], 1, 5);
    T::same(12, $p1['total']);
    T::same(3, $p1['pages']);
    T::same(5, count($p1['items']));
    T::same(2, count($repo->search([], 3, 5)['items']));
    T::same(3, $repo->search([], 99, 5)['page'], 'page ramenée à la dernière');
    T::same(1, $repo->search([], -4, 5)['page']);
});

T::test('statistiques en une requête', function () {
    $db = test_db();
    $repo = new EntretienRepository($db);
    $now = new DateTimeImmutable('2026-12-03 10:00:00');
    $a = $repo->create(valid_report(['priorite' => 'urgente']), 4, $now);
    $b = $repo->create(valid_report(['titre' => 'B']), 4, $now);
    $c = $repo->create(valid_report(['titre' => 'C']), 4, $now);
    $old = $repo->create(valid_report(['titre' => 'Ancienne']), 4, $now);
    change($repo, $b, ['statut' => 'en_cours']);
    change($repo, $c, ['statut' => 'en_cours']);
    $e = $repo->find($c);
    [, $data] = EntretienModel::validateTransition('en_cours', ['statut' => 'traite', 'resultat' => 'repare'], 2);
    $repo->transition($e, $data, 2, $now->modify('-2 days'));
    $e = $repo->find($old);
    [, $data] = EntretienModel::validateTransition('en_attente', ['statut' => 'en_cours'], 2);
    $repo->transition($e, $data, 2, $now->modify('-60 days'));
    [, $data] = EntretienModel::validateTransition('en_cours', ['statut' => 'traite', 'resultat' => 'repare'], 2);
    $repo->transition($repo->find($old), $data, 2, $now->modify('-45 days'));

    T::same(
        ['total' => 4, 'en_attente' => 1, 'en_cours' => 1, 'traites_30j' => 1, 'urgents' => 1],
        $repo->stats($now)
    );
});

T::test('statistiques sur table vide : zéros, pas NULL', function () {
    $repo = new EntretienRepository(test_db());
    T::same(['total' => 0, 'en_attente' => 0, 'en_cours' => 0, 'traites_30j' => 0, 'urgents' => 0], $repo->stats());
});

T::test('signalements d’un utilisateur', function () {
    [$repo] = repo_with_report($db);
    T::same(1, count($repo->byRequester(4)));
    T::same(0, count($repo->byRequester(1)));
});

T::test('suppression de l’équipement : ses entretiens disparaissent (clé étrangère)', function () {
    [$repo, $id] = repo_with_report($db);
    $db->exec('DELETE FROM equipements WHERE id = 2');
    T::same(null, $repo->find($id));
});

T::test('suppression du demandeur : la demande est conservée', function () {
    [$repo, $id] = repo_with_report($db);
    $db->exec('DELETE FROM users WHERE id = 4');
    $e = $repo->find($id);
    T::true($e !== null);
    T::same(null, $e->getDemandeurId());
});

T::test('le lieu est enregistré, modifiable et cherchable', function () {
    [$repo, $id] = repo_with_report($db, ['lieu' => 'Jardin']);
    T::same('Jardin', $repo->find($id)->getLieu());
    T::same(1, $repo->search(['q' => 'jardin'])['total'], 'recherche sur le lieu');
    T::same(0, $repo->search(['q' => 'garage'])['total']);
    T::true($repo->update($id, valid_report(['lieu' => 'Devant l’entrée'])));
    T::same('Devant l’entrée', $repo->find($id)->getLieu());
});

T::test('vue état : en panne, en cours, réparé (30 jours), hors irréparable et annulé', function () {
    $db = test_db();
    $repo = new EntretienRepository($db);
    $now = new DateTimeImmutable('2026-12-10 10:00:00');
    $porte   = $repo->create(valid_report(['titre' => 'Porte cassée', 'lieu' => 'Entrée']), 4, $now);
    $camera  = $repo->create(valid_report(['equipement_id' => 1, 'titre' => 'Caméra HS', 'lieu' => 'Parking']), 4, $now);
    $caisse  = $repo->create(valid_report(['equipement_id' => 1, 'titre' => 'Caisse bloquée', 'lieu' => 'Devant']), 4, $now);
    $vieux   = $repo->create(valid_report(['titre' => 'Ancienne réparation', 'lieu' => 'Jardin']), 4, $now);
    $horsSrv = $repo->create(valid_report(['titre' => 'Irréparable', 'lieu' => 'Jardin']), 4, $now);
    $annule  = $repo->create(valid_report(['titre' => 'Annulée', 'lieu' => 'Jardin']), 4, $now);

    $go = function (int $id, array $input, DateTimeImmutable $at) use ($repo) {
        [, $data] = EntretienModel::validateTransition($repo->find($id)->getStatut(), $input, 2);
        $repo->transition($repo->find($id), $data, 2, $at);
    };
    $go($camera, ['statut' => 'en_cours'], $now);
    $go($caisse, ['statut' => 'en_cours'], $now);
    $go($caisse, ['statut' => 'traite', 'resultat' => 'repare'], $now->modify('-1 day'));
    $go($vieux, ['statut' => 'en_cours'], $now->modify('-50 days'));
    $go($vieux, ['statut' => 'traite', 'resultat' => 'repare'], $now->modify('-40 days'));
    $go($horsSrv, ['statut' => 'en_cours'], $now);
    $go($horsSrv, ['statut' => 'traite', 'resultat' => 'hors_service'], $now);
    $go($annule, ['statut' => 'annule'], $now);

    $board = $repo->board($now);
    T::same(['Porte cassée'], array_map(fn($e) => $e->getTitre(), $board['en_attente']), 'toujours en panne');
    T::same(['Caméra HS'], array_map(fn($e) => $e->getTitre(), $board['en_cours']), 'en cours de réparation');
    T::same(['Caisse bloquée'], array_map(fn($e) => $e->getTitre(), $board['traite']), 'réparé récemment seulement');
    T::same('Entrée', $board['en_attente'][0]->getLieu());
});

T::test('espace technicien : demandes assignées et demandes à prendre', function () {
    [$repo, $mine] = repo_with_report($db);
    $other  = $repo->create(valid_report(['titre' => 'Caméra floue']), 4);
    $free   = $repo->create(valid_report(['titre' => 'Borne en panne']), 4);
    $closed = $repo->create(valid_report(['titre' => 'Déjà réglée']), 4);
    $repo->assign($mine, 2);
    $repo->assign($other, 3);
    $repo->assign($closed, 2);
    change($repo, $closed, ['statut' => 'annule']);

    T::same([$mine], array_map(fn($e) => $e->getId(), $repo->openAssignedTo(2)), 'seulement les demandes ouvertes du technicien');
    T::same([$free], array_map(fn($e) => $e->getId(), $repo->openUnassigned()));
});

T::test('confirmation : en cours, assignée, matériel enregistré, historique', function () {
    [$repo, $id] = repo_with_report($db);
    $repo->confirm($repo->find($id), 2, [1, 2, 2, 99, 0], 2);   // 2 en double, 99 inconnu, 0 ignoré
    $e = $repo->find($id);
    T::same('en_cours', $e->getStatut());
    T::same(2, $e->getTechnicienId());
    T::true($e->getDateDebut() !== null);
    T::same(['ESC-001', 'PER-001'], array_column($repo->materialsOf($id), 'reference'), 'doublons et inconnus écartés');
    T::same(2, count($repo->history($id)));
});

T::test('confirmation sans matériel : permise', function () {
    [$repo, $id] = repo_with_report($db);
    $repo->confirm($repo->find($id), 2, [], 2);
    T::same('en_cours', $repo->find($id)->getStatut());
    T::same([], $repo->materialsOf($id));
});

T::test('confirmation : deux techniciens, un seul gagne, rien d’orphelin', function () {
    [$repo, $id] = repo_with_report($db);
    $stale = $repo->find($id);
    $repo->confirm($repo->find($id), 2, [1], 2);
    T::throws(DomainException::class, fn() => $repo->confirm($stale, 3, [2], 3));
    T::same(2, $repo->find($id)->getTechnicienId());
    T::same(['PER-001'], array_column($repo->materialsOf($id), 'reference'), 'le matériel du perdant n’est pas enregistré');
    T::same(2, count($repo->history($id)));
});

T::test('confirmation impossible si la demande est déjà clôturée', function () {
    [$repo, $id] = repo_with_report($db);
    change($repo, $id, ['statut' => 'annule']);
    T::throws(DomainException::class, fn() => $repo->confirm($repo->find($id), 2, [1], 2));
    T::same([], $repo->materialsOf($id));
});

T::test('nouveaux signalements : en attente et sans technicien', function () {
    [$repo, $first] = repo_with_report($db);
    $second = $repo->create(valid_report(['titre' => 'Caméra floue']), 4);
    $third  = $repo->create(valid_report(['titre' => 'Route abîmée']), 4);
    T::same(3, $repo->countAwaiting());
    $repo->confirm($repo->find($first), 2, [], 2);
    $repo->assign($second, 2);
    T::same(1, $repo->countAwaiting(), 'confirmée ou assignée : ce n’est plus un nouveau signalement');
});

T::test('travaux effectués : créer, lire, modifier, supprimer', function () {
    [$repo, $id] = repo_with_report($db);
    $repo->confirm($repo->find($id), 2, [], 2);
    T::same(0, $repo->countWorks($id));

    $w1 = $repo->addWork($id, 2, 'Moteur remplacé');
    $w2 = $repo->addWork($id, 2, 'Capteur réglé');
    $works = $repo->works($id);
    T::same(['Moteur remplacé', 'Capteur réglé'], array_column($works, 'description'), 'du plus ancien au plus récent');
    T::same('Karim', $works[0]['technicien_prenom']);
    T::same(2, $repo->countWorks($id));

    T::true($repo->updateWork($w1, 'Moteur 24 V remplacé'));
    T::same('Moteur 24 V remplacé', $repo->findWork($w1)['description']);
    T::true(!$repo->updateWork(999, 'Introuvable'));

    T::true($repo->deleteWork($w2));
    T::same(null, $repo->findWork($w2));
    T::same(1, $repo->countWorks($id));
});

T::test('suppression d’une demande : ses travaux et son matériel disparaissent', function () {
    [$repo, $id] = repo_with_report($db);
    $repo->confirm($repo->find($id), 2, [1], 2);
    $repo->addWork($id, 2, 'Travail noté');
    $repo->delete($id);
    T::same(0, (int) $db->query('SELECT COUNT(*) FROM entretien_travaux')->fetchColumn());
    T::same(0, (int) $db->query('SELECT COUNT(*) FROM entretien_materiel')->fetchColumn());
});
