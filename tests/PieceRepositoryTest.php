<?php
/** Stock : mouvements atomiques, historique, lien avec les entretiens. Base SQLite neuve à chaque test. */

echo "PieceRepository\n";

function stock_repo(?PDO &$db = null, array $piece = []): array
{
    $db = test_db();
    $repo = new PieceRepository($db);
    $id = $repo->create(PieceModel::validate(valid_piece($piece), true)[1], 2);
    return [$repo, $id];
}

T::test('création : stock initial enregistré comme première entrée', function () {
    [$repo, $id] = stock_repo($db);
    $piece = $repo->find($id);
    T::same(3, $piece->getQuantite());
    T::same('MOT-BAR-01', $piece->getReference());
    T::same(185.5, $piece->getPrixUnitaire());
    $history = $repo->movements($id);
    T::same(1, count($history));
    T::same('entree', $history[0]['type']);
    T::same('Stock initial', $history[0]['commentaire']);
});

T::test('création sans stock : aucun mouvement', function () {
    [$repo, $id] = stock_repo($db, ['quantite' => '0']);
    T::same(0, $repo->find($id)->getQuantite());
    T::same([], $repo->movements($id));
});

T::test('entrée et sortie mettent à jour le stock et l’historique', function () {
    [$repo, $id] = stock_repo($db);
    T::same(8, $repo->move($id, 'entree', 5, 2, 'Livraison'));
    T::same(6, $repo->move($id, 'sortie', 2, 2));
    T::same(6, $repo->find($id)->getQuantite());
    T::same(3, count($repo->movements($id)));
    T::same('sortie', $repo->movements($id)[0]['type'], 'plus récent en premier');
});

T::test('sortie supérieure au stock : refusée, stock et historique inchangés', function () {
    [$repo, $id] = stock_repo($db);
    T::throws(DomainException::class, fn() => $repo->move($id, 'sortie', 4, 2));
    T::same(3, $repo->find($id)->getQuantite());
    T::same(1, count($repo->movements($id)));
});

T::test('on peut vider le stock exactement, jamais passer en négatif', function () {
    [$repo, $id] = stock_repo($db);
    T::same(0, $repo->move($id, 'sortie', 3, 2));
    T::throws(DomainException::class, fn() => $repo->move($id, 'sortie', 1, 2));
    T::same(0, $repo->find($id)->getQuantite());
});

T::test('mouvement invalide ou pièce inconnue : exception', function () {
    [$repo, $id] = stock_repo($db);
    T::throws(DomainException::class, fn() => $repo->move($id, 'sortie', 0, 2));
    T::throws(DomainException::class, fn() => $repo->move($id, 'vol', 1, 2));
    T::throws(DomainException::class, fn() => $repo->move(999, 'entree', 1, 2));
});

T::test('rollback : si l’historique échoue, le stock n’est pas modifié', function () {
    [$repo, $id] = stock_repo($db);
    $db->exec('DROP TABLE mouvements_stock');
    T::throws(PDOException::class, fn() => $repo->move($id, 'entree', 5, 2));
    T::same(3, $repo->find($id)->getQuantite());
});

T::test('référence déjà utilisée détectée (hors la pièce elle-même)', function () {
    [$repo, $id] = stock_repo($db);
    T::true($repo->referenceExists('MOT-BAR-01'));
    T::true(!$repo->referenceExists('MOT-BAR-01', $id), 'sa propre référence est autorisée en modification');
    T::true(!$repo->referenceExists('AUTRE'));
});

T::test('modification : la fiche change, jamais le stock', function () {
    [$repo, $id] = stock_repo($db);
    $data = PieceModel::validate(valid_piece(['nom' => 'Moteur renforcé', 'prix_unitaire' => '200', 'quantite' => '999']), false)[1];
    $repo->update($id, $data);
    $piece = $repo->find($id);
    T::same('Moteur renforcé', $piece->getNom());
    T::same(200.0, $piece->getPrixUnitaire());
    T::same(3, $piece->getQuantite());
});

T::test('suppression : la pièce et son historique disparaissent', function () {
    [$repo, $id] = stock_repo($db);
    T::true($repo->delete($id));
    T::same(null, $repo->find($id));
    T::same(0, (int) $db->query('SELECT COUNT(*) FROM mouvements_stock')->fetchColumn());
});

T::test('recherche, filtre stock bas / rupture, tri par urgence', function () {
    $db = test_db();
    $repo = new PieceRepository($db);
    $mk = fn(array $o) => $repo->create(PieceModel::validate(valid_piece($o), true)[1], 2);
    $ok   = $mk(['reference' => 'OK-1', 'nom' => 'Ampoule', 'quantite' => '50', 'seuil_alerte' => '5', 'emplacement' => 'Tiroir 3']);
    $low  = $mk(['reference' => 'LOW-1', 'nom' => 'Fusible', 'quantite' => '2', 'seuil_alerte' => '5']);
    $out  = $mk(['reference' => 'OUT-1', 'nom' => 'Câble', 'quantite' => '0', 'seuil_alerte' => '5']);

    $ids = fn(array $r) => array_map(fn($p) => $p->getId(), $r['items']);
    T::same([$out, $low, $ok], $ids($repo->search([])), 'rupture, puis stock bas, puis en stock');
    T::same([$out, $low], $ids($repo->search(['niveau' => 'alerte'])));
    T::same([$out], $ids($repo->search(['niveau' => 'rupture'])));
    T::same([$ok], $ids($repo->search(['q' => 'tiroir'])), 'recherche sur l’emplacement');
    T::same([$low], $ids($repo->search(['q' => 'low-1'])), 'recherche sur la référence');
    T::same(0, $repo->search(['q' => '100%'])['total'], '% échappé');
});

T::test('pagination', function () {
    $db = test_db();
    $repo = new PieceRepository($db);
    for ($i = 1; $i <= 12; $i++) {
        $repo->create(PieceModel::validate(valid_piece(['reference' => "REF-$i", 'nom' => "Pièce $i"]), true)[1], 2);
    }
    $r = $repo->search([], 1, 5);
    T::same([12, 3, 5], [$r['total'], $r['pages'], count($r['items'])]);
    T::same(3, $repo->search([], 99, 5)['page']);
});

T::test('statistiques en une requête, valeur du stock', function () {
    $db = test_db();
    $repo = new PieceRepository($db);
    $mk = fn(array $o) => $repo->create(PieceModel::validate(valid_piece($o), true)[1], 2);
    $mk(['reference' => 'A', 'quantite' => '10', 'seuil_alerte' => '2', 'prix_unitaire' => '10']);   // 100
    $mk(['reference' => 'B', 'quantite' => '1', 'seuil_alerte' => '2', 'prix_unitaire' => '5,5']);   // 5,5 (stock bas)
    $mk(['reference' => 'C', 'quantite' => '0', 'seuil_alerte' => '2', 'prix_unitaire' => '999']);   // rupture
    T::same(['total' => 3, 'rupture' => 1, 'alerte' => 1, 'valeur' => 105.5], $repo->stats());
});

T::test('statistiques sur table vide', function () {
    T::same(['total' => 0, 'rupture' => 0, 'alerte' => 0, 'valeur' => 0.0], (new PieceRepository(test_db()))->stats());
});

T::test('pièces disponibles : seulement celles en stock', function () {
    $db = test_db();
    $repo = new PieceRepository($db);
    $repo->create(PieceModel::validate(valid_piece(['reference' => 'A', 'quantite' => '2']), true)[1], 2);
    $repo->create(PieceModel::validate(valid_piece(['reference' => 'B', 'quantite' => '0']), true)[1], 2);
    T::same(['A'], array_column($repo->available(), 'reference'));
});

T::test('entretien : pièces consommées, prix figé au moment de la sortie, coût total', function () {
    [$parts, $id] = stock_repo($db, ['quantite' => '10', 'prix_unitaire' => '100']);
    $entretiens = new EntretienRepository($db);
    $e = $entretiens->create(valid_report(), 4);

    $parts->move($id, 'sortie', 2, 2, 'Utilisée pour ' . EntretienModel::code($e), $e);
    $db->exec('UPDATE pieces SET prix_unitaire = 150 WHERE id = ' . $id);   // le prix change ensuite
    $parts->move($id, 'sortie', 1, 2, '', $e);

    $lines = $parts->partsForEntretien($e);
    T::same(2, count($lines));
    T::same([200.0, 150.0], array_map(fn($l) => (float) $l['cout'], $lines), 'chaque ligne garde son prix');
    T::same(7, $parts->find($id)->getQuantite());
    T::same([], $parts->partsForEntretien(999));
});

T::test('une entrée de stock n’apparaît pas dans les pièces d’un entretien', function () {
    [$parts, $id] = stock_repo($db);
    $e = (new EntretienRepository($db))->create(valid_report(), 4);
    $parts->move($id, 'entree', 5, 2, '', $e);
    T::same([], $parts->partsForEntretien($e));
});

T::test('suppression de l’entretien : le mouvement est conservé, sans lien', function () {
    [$parts, $id] = stock_repo($db);
    $entretiens = new EntretienRepository($db);
    $e = $entretiens->create(valid_report(), 4);
    $parts->move($id, 'sortie', 1, 2, '', $e);
    $entretiens->delete($e);
    $history = $parts->movements($id);
    T::same(2, count($history));
    T::same(null, $history[0]['entretien_id']);
});

T::test('sélection de plusieurs pièces : toutes les sorties sont liées à la demande', function () {
    [$parts, $a] = stock_repo($db);                                   // 3 en stock
    $b = $parts->create(PieceModel::validate(valid_piece(['reference' => 'CAP-02', 'nom' => 'Capteur', 'quantite' => '10']), true)[1], 2);
    $e = (new EntretienRepository($db))->create(valid_report(), 4);
    T::same(2, $parts->moveMany([$b => 4, $a => 2], 2, $e, 'Utilisée'));
    T::same(1, $parts->find($a)->getQuantite());
    T::same(6, $parts->find($b)->getQuantite());
    T::same(2, count($parts->partsForEntretien($e)));
});

T::test('sélection de plusieurs pièces : une ligne en échec annule toutes les autres', function () {
    [$parts, $a] = stock_repo($db);                                   // 3 en stock
    $b = $parts->create(PieceModel::validate(valid_piece(['reference' => 'CAP-02', 'nom' => 'Capteur', 'quantite' => '10']), true)[1], 2);
    $e = (new EntretienRepository($db))->create(valid_report(), 4);
    T::throws(DomainException::class, fn() => $parts->moveMany([$a => 1, $b => 11], 2, $e));
    T::same(3, $parts->find($a)->getQuantite(), 'première ligne annulée');
    T::same(10, $parts->find($b)->getQuantite());
    T::same([], $parts->partsForEntretien($e));
    T::throws(DomainException::class, fn() => $parts->moveMany([], 2, $e));
    T::throws(DomainException::class, fn() => $parts->moveMany([999 => 1], 2, $e));
});

T::test('catalogue du technicien : contient aussi les pièces en rupture', function () {
    [$parts, $a] = stock_repo($db, ['quantite' => '0']);
    $catalog = $parts->catalog();
    T::same(1, count($catalog));
    T::same(0, (int) $catalog[0]['quantite']);
    T::same([], $parts->available(), 'available() reste réservé aux pièces en stock');
});
