<?php

declare(strict_types=1);

require __DIR__ . '/../config/bootstrap.php';

final class EvenementController
{
    // Pages et actions réservées aux comptes qui ont la permission « evenements.manage ».
    public const PAGES_GESTION = ['gestion', 'form', 'participants', 'suppression', 'courriels', 'export-participants', 'export-evenements'];
    public const ACTIONS_GESTION = ['enregistrer', 'confirmer-evenement', 'refuser-evenement', 'supprimer', 'retirer',
        'ajouter-reservation', 'modifier-reservation', 'supprimer-reservation',
        'dupliquer', 'confirmer-lot', 'supprimer-lot', 'pointer-billet', 'verifier-billet', 'valider-billet', 'annuler-arrivee', 'rappel-test', 'courriel-test'];
    // Réponses affichées dans le scanner, sans changer de page.
    public const ACTIONS_CONTROLE = ['verifier-billet', 'valider-billet', 'annuler-arrivee'];
    // Pages personnelles : il faut être connecté. Explorer et les fiches restent ouverts à tous.
    public const PAGES_COMPTE = ['reservations', 'mes-propositions', 'proposer', 'revision', 'changer-places', 'calendrier'];

    // Les droits du compte sont vérifiés avant cet appel.
    public static function executerAction(PDO $db, string $compte, string $action, int $id): ?string
    {
        $image = $_FILES['image_fichier'] ?? [];
        return match ($action) {
            'enregistrer' => enregistrer($db, $id, $_POST, $image),
            'confirmer-evenement' => confirmerEvenement($db, $id),
            'refuser-evenement' => refuserEvenement($db, $id, (string) ($_POST['motif'] ?? '')),
            'pointer-billet' => pointerBillet($db, $id, trim((string) ($_POST['billet'] ?? ''))),
            'supprimer' => supprimer($db, $id, ($_POST['confirme'] ?? '') === '1'),
            'retirer' => retirerParticipant($db, $id, (int) ($_POST['reservation_id'] ?? 0)),
            'ajouter-reservation' => ajouterReservation($db, $id, $_POST),
            'modifier-reservation' => modifierReservation($db, $id, (int) ($_POST['reservation_id'] ?? 0), $_POST),
            'supprimer-reservation' => supprimerReservation($db, $id, (int) ($_POST['reservation_id'] ?? 0)),
            'proposer' => enregistrer($db, 0, $_POST, $image, $compte),
            'modifier-proposition' => $id > 0 ? enregistrer($db, $id, $_POST, $image, $compte) : throw new DomainException('Cette proposition n’existe plus.'),
            'retirer-proposition' => retirerProposition($db, $id, $compte),
            'modifier-coordonnees' => modifierCoordonneesReservation($db, $id, $compte, $_POST),
            'changer-places' => changerPlaces($db, $id, $compte, $_POST['places_plan'] ?? []),
            'confirmer-offre' => confirmerOffre($db, $id, $compte),
            'reserver', 'attendre' => reserver($db, $id, $compte, $action === 'attendre' || isset($_POST['liste_attente']), $_POST),
            'annuler' => annuler($db, $id, $compte),
            'masquer-archive', 'remettre-archive' => masquerArchive($db, $id, $compte, $action === 'masquer-archive'),
            default => throw new DomainException('Action indisponible.'),
        };
    }

    // Ce que la personne a écrit, remis dans le formulaire après une erreur ou une connexion.
    public static function garderSaisie(string $action, int $id): void
    {
        if (in_array($action, ['reserver', 'attendre'], true)) {
            $_SESSION['saisie_reservation'] = array_intersect_key($_POST, array_flip(['prenom','nom','telephone','quantite','places_separees']));
            $_SESSION['saisie_reservation']['id'] = $id;
            $_SESSION['saisie_reservation']['places_plan'] = array_slice(array_values(array_filter((array) ($_POST['places_plan'] ?? []), 'is_string')), 0, 60);
        }
        if (in_array($action, ['ajouter-reservation', 'modifier-reservation'], true)) {
            $_SESSION['saisie_reservation'] = array_filter(array_intersect_key($_POST, array_flip(['email','prenom','nom','telephone','quantite','reservation_id'])), 'is_string') + ['id' => $id];
        }
        if (in_array($action, ['enregistrer', 'proposer', 'modifier-proposition'], true)) {
            $_SESSION['saisie'] = array_intersect_key($_POST, array_flip(['titre', 'lieu', 'date', 'heure', 'date_fin', 'heure_fin', 'parking_propose', 'localite_id', 'capacite', 'statut', 'image_url', 'image_suggestion', 'image_auto', 'credit_photo', 'categorie', 'lieu_catalogue', 'latitude_lieu', 'longitude_lieu', 'description', 'organisateur_public', 'infos_pratiques', 'programme', 'acces_evenement', 'lien_inscription', 'public_evenement', 'acces_pmr', 'description_ar']));
            if (isset($_POST['plan_parking'])) $_SESSION['saisie']['places'] = array_slice(array_values(array_filter((array) ($_POST['places'] ?? []), 'is_string')), 0, 60);
        }
    }
}

ouvrirSession();
chargerSite();
require __DIR__ . '/../views/helpers.php';
$db = connexion();
$_SESSION['jeton'] ??= bin2hex(random_bytes(16));
$compte = compteEvenements();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['jeton'], (string) ($_POST['jeton'] ?? ''))) {
        http_response_code(403);
        exit('Actualisez la page et réessayez.');
    }
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $id = (int) ($_POST['id'] ?? 0);
    $gestion = in_array($action, EvenementController::ACTIONS_GESTION, true);
    if ($gestion && $compte !== '0' && !peutGererEvenements()) {
        http_response_code(403);
        exit('Accès réservé à l’administration.');
    }
    // Session expirée pendant la saisie : après la connexion, la personne retrouve sa page et son texte.
    if ($compte === '0') {
        if (in_array($action, EvenementController::ACTIONS_CONTROLE, true)) {
            http_response_code(403);
            exit('Votre session a expiré. Reconnectez-vous.');
        }
        EvenementController::garderSaisie($action, $id);
        exigerCompte('index.php?' . match (true) {
            in_array($action, ['reserver', 'attendre'], true) => 'page=detail&id=' . $id . '&reserver=1',
            $action === 'enregistrer' => 'page=form&id=' . $id,
            $gestion => 'page=gestion',
            $action === 'proposer' => 'page=proposer',
            $action === 'modifier-proposition' => 'page=revision&id=' . $id,
            $action === 'retirer-proposition' => 'page=mes-propositions',
            default => 'page=reservations',
        }, 'Connectez-vous pour continuer.');
    }
    if (in_array($action, ['rappel-test', 'courriel-test'], true)) {
        $typeCourriel = is_string($_POST['type'] ?? null) ? $_POST['type'] : '';
        // Dix secondes entre deux exemples, pour pouvoir les essayer l’un après l’autre.
        if (time() < ($_SESSION['rappel_test_apres'] ?? 0)) {
            $_SESSION['message'] = [false, $action === 'rappel-test' ? 'Patientez une minute entre deux essais.' : 'Patientez quelques secondes entre deux essais.'];
        } else {
            $_SESSION['rappel_test_apres'] = time() + ($action === 'rappel-test' ? 60 : 10);
            $ok = false;
            try {
                define('PARKSHARE_TEST_MAIL', true);
                require_once dirname(__DIR__).'/courrier.php';
                $ok = $action === 'rappel-test' ? rappelTest($db, $id, 'envoyerLettre')
                    : isset(array_merge(...array_values(typesCourriel()))[$typeCourriel]) && courrielTest($typeCourriel, 'envoyerLettre');
            } catch (Throwable $e) {
                error_log('ParkShare rappel test : '.get_class($e));
            }
            $_SESSION['message'] = $ok
                ? [true, $action === 'rappel-test' ? 'Rappel test envoyé au compte Gmail configuré. Aucun participant contacté.' : 'Exemple envoyé à votre compte Gmail. Aucun participant contacté.']
                : [false, $action === 'rappel-test' ? 'Échec du rappel test. Vérifiez la configuration Gmail et la connexion SMTP.' : 'L’exemple n’est pas parti. Vérifiez la connexion Gmail et Internet.'];
        }
        header('Location: index.php?' . ($action === 'rappel-test' ? 'page=participants&id='.$id : http_build_query(['page' => 'courriels', 'type' => $typeCourriel])), true, 303);
        exit;
    }
    if (in_array($action, EvenementController::ACTIONS_CONTROLE, true)) {
        header('Content-Type: text/html; charset=UTF-8');
        header('Cache-Control: no-store');
        $saisieBillet = is_string($_POST['billet'] ?? null) ? trim($_POST['billet']) : '';
        $evenementPage = $id;
        $reservationId = (int) ($_POST['reservation_id'] ?? 0);
        $arriveeValidee = false;
        $db->beginTransaction();
        try {
            // Depuis la liste, la réservation remplace le code du billet.
            if ($reservationId) $billet = billetReservation($db, $id, $reservationId, (int) ($_POST['billet_id'] ?? 0));
            else [$id, $billet] = identifierBilletControle($db, $id, $saisieBillet);
            if ($action !== 'verifier-billet') {
                requete($db, 'SELECT id FROM evenements WHERE id=? FOR UPDATE', [$id])->fetchColumn();
            }
            $controle = controleBillet($db, $id, $billet);
            // Un billet valable ailleurs n’ouvre pas cette entrée.
            if ($id !== $evenementPage && in_array($controle['etat'], ['valide', 'utilise'], true)) $controle['etat'] = 'autre';
            if ($action === 'valider-billet' && $controle['etat'] === 'valide') {
                $avant = etatEvenement($db, $id);
                pointerBillet($db, $id, $billet);
                noterCourriers($db, $avant, etatEvenement($db, $id), $action, $compte);
                $controle = controleBillet($db, $id, $billet);
                $arriveeValidee = true;
            } elseif ($action === 'annuler-arrivee' && $controle['etat'] === 'utilise') {
                enregistrerArrivee($db, $controle, false);
                $controle = controleBillet($db, $id, $billet);
            }
            $db->commit();
        } catch (Throwable $erreur) {
            $db->rollBack();
            throw $erreur;
        }
        require __DIR__ . '/../views/controle-billet.php';
        exit;
    }
    if (in_array($action, ['confirmer-lot', 'supprimer-lot'], true)) {
        $_SESSION['message'] = actionGroupee($db, $compte, $action === 'supprimer-lot' ? 'supprimer' : 'confirmer-evenement', $_POST['ids'] ?? []);
        header('Location: ' . retourGestion(), true, 303);
        exit;
    }
    if ($action === 'dupliquer') {
        try {
            $copie = dupliquerEvenement($db, $id);
            $_SESSION['message'] = [true, 'Copie créée en brouillon. Vérifiez la date et choisissez les places de parking.'];
            header('Location: index.php?page=form&id=' . $copie, true, 303);
        } catch (DomainException $erreur) {
            $_SESSION['message'] = [false, $erreur->getMessage()];
            header('Location: ' . retourGestion(), true, 303);
        }
        exit;
    }
    // Keep inference outside the event lock.
    if (in_array($action,['proposer','modifier-proposition','enregistrer'],true)) {
        $_POST['titre']=modererTitre(trim((string)($_POST['titre']??'')));
        if (!$id) $_POST = completerImageEvenement($_POST, $_FILES['image_fichier'] ?? []);
        if (!$id || isset($_POST['description'])) $_POST = completerDescriptionEvenement($_POST);
    }
    $vers = match (true) {
        in_array($action, ['retirer', 'ajouter-reservation', 'modifier-reservation', 'supprimer-reservation'], true) => 'index.php?page=participants&id=' . $id,
        $gestion => retourGestion(),
        default => 'index.php?page=evenements',
    };
    try {
        if (in_array($action, ['enregistrer', 'modifier-proposition'], true)) $db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
        $db->beginTransaction();
        try {
            if ($id) {
                requete($db, 'SELECT id FROM evenements WHERE id = ? FOR UPDATE', [$id])->fetchColumn();
            }
            $avant = etatEvenement($db, $id);
            $resultat = EvenementController::executerAction($db, $compte, $action, $id);
            $dernierId = $db->lastInsertId();
            noterCourriers($db, $avant, etatEvenement($db, $id), $action, $compte);
            if ($action === 'proposer' || ($action === 'enregistrer' && !$id)) {
                $vers = 'parking.php?id=' . $dernierId;
                if ($action === 'proposer') $_SESSION['brouillon_proposition_enregistre'] = (int) $dernierId;
            }
            $db->commit();
        } catch (Throwable $erreur) {
            $db->rollBack();
            throw $erreur;
        }
        $_SESSION['message'] = [true, match ($action) {
            'enregistrer' => 'Événement enregistré.',
            'proposer' => 'Informations enregistrées. Choisissez les places de parking.',
            'confirmer-evenement' => 'Événement confirmé et publié.',
            'refuser-evenement' => 'Proposition refusée.',
            'pointer-billet' => 'Participant marqué comme arrivé.',
            'modifier-proposition' => 'Proposition mise à jour.',
            'retirer-proposition' => 'Proposition annulée et retirée de votre liste. L’administrateur ne l’examinera plus.',
            'confirmer-offre' => 'Réservation confirmée.',
            'changer-places' => 'Vos places ont été mises à jour.',
            'modifier-coordonnees' => 'Vos coordonnées ont été mises à jour.',
            'supprimer' => 'Événement supprimé.',
            'reserver', 'attendre', 'annuler' => $resultat,
            'retirer' => 'Réservation annulée.',
            'ajouter-reservation' => 'Réservation ajoutée.',
            'modifier-reservation' => 'Réservation modifiée.',
            'supprimer-reservation' => 'Réservation supprimée définitivement.',
            'masquer-archive' => 'Réservation retirée de vos archives.',
            'remettre-archive' => 'Réservation remise dans vos archives.',
        }];
        if ($action === 'masquer-archive') $_SESSION['message'][] = $id;
        if ($resultat === 'Réservation confirmée.' && $action === 'reserver') {
            $vers = 'index.php?page=reservations&billet=' . $id . '#billet-' . $id;
        }
    } catch (DomainException $erreur) {
        $_SESSION['message'] = [false, $erreur->getMessage()];
        EvenementController::garderSaisie($action, $id);
        $vers = match ($action) {
            'reserver', 'attendre' => 'index.php?page=detail&id=' . $id,
            'proposer' => 'index.php?page=proposer',
            'enregistrer' => 'index.php?page=form&id=' . $id,
            default => $vers,
        };
    }
    $vers = match ($action) {
        'pointer-billet' => 'index.php?page=participants&id=' . $id,
        'confirmer-offre', 'annuler', 'masquer-archive' => 'index.php?page=reservations',
        'remettre-archive' => 'index.php?page=reservations#reservation-' . $id,
        'modifier-coordonnees' => 'index.php?page=reservations#reservation-' . $id,
        'changer-places' => isset($erreur) ? 'index.php?page=changer-places&id=' . $id : 'index.php?page=reservations#reservation-' . $id,
        'modifier-proposition' => isset($erreur) ? 'index.php?page=revision&id=' . $id : 'index.php?page=mes-propositions#proposition-' . $id,
        'retirer-proposition' => 'index.php?page=mes-propositions#top',
        default => $vers,
    };
    header('Location: ' . $vers, true, 303);
    exit;
}

verifierRappels();
// Un tutoriel demande la connexion : la même page revient juste après.
if (isset($_GET['connexion'])) {
    unset($_GET['connexion']);
    exigerCompte(pageDemandee('index.php'), 'Connectez-vous pour continuer.');
}
$message =$_SESSION['message'] ?? null;
$saisie = $_SESSION['saisie'] ?? [];
$saisieReservation = $_SESSION['saisie_reservation'] ?? [];
unset($_SESSION['saisie_reservation']);
unset($_SESSION['message'], $_SESSION['saisie']);
$page = is_string($_GET['page'] ?? null) ? $_GET['page'] : '';
$admin = in_array($page, EvenementController::PAGES_GESTION, true);
if ($admin || in_array($page, EvenementController::PAGES_COMPTE, true) || ($page === 'detail' && isset($_GET['reserver']))) {
    exigerCompte(pageDemandee('index.php'), match (true) {
        $page === 'detail' => 'Connectez-vous pour réserver votre place.',
        $page === 'proposer' => 'Connectez-vous pour proposer un événement.',
        default => 'Connectez-vous pour accéder à cette page.',
    });
}
if ($admin && !peutGererEvenements()) {
    header('Location: ' . url('admin_evenements'), true, 303); // le site affiche son refus habituel
    exit;
}
if ($page === 'gestion') $page = '';
$id = (int) ($_GET['id'] ?? 0);
if (($saisieReservation['id'] ?? null) !== $id || !in_array($page, ['detail', 'participants'], true)) $saisieReservation = [];
$reservationEdition = null;
if (!$admin && in_array($page, ['calendrier', 'changer-places'], true)) {
    $reservationEdition = reservationsParticipant($db, $compte, $id)[0] ?? null;
    if (!$reservationEdition || $reservationEdition['reservation'] !== 'confirmee'
        || ($page === 'changer-places' && !reservationModifiable($reservationEdition))) {
        http_response_code(404);
        exit('Cette réservation est indisponible.');
    }
    if ($page === 'calendrier') {
        header('Location: ' . googleAgenda($db, $reservationEdition), true, 303);
        exit;
    }
}

if ($page === 'courriels') {
    $types = array_merge(...array_values(typesCourriel()));
    $typeCourriel = is_string($_GET['type'] ?? null) && isset($types[$_GET['type']]) ? $_GET['type'] : array_key_first($types);
    $historiqueCourriels = requete($db, 'SELECT type,destinataire,cree_le,envoye_le,valable_jusqua,essais FROM courriers ORDER BY id DESC LIMIT 8')->fetchAll();
}
$revisions = !$admin && $page === 'mes-propositions'
    ? requete($db, 'SELECT id,motif_refus FROM evenements WHERE propose_par=? AND motif_refus IS NOT NULL', [$compte])->fetchAll(PDO::FETCH_KEY_PAIR) : [];
$suivi = !$admin && $page === 'mes-propositions' ? suiviPropositions($db, $compte) : [];
if ($compte !== '0' && in_array($page, ['detail','reservations'], true)) {
    $demandes = $page === 'detail'
        ? ($id ? [$id] : [])
        : requete($db, "SELECT evenement_id FROM reservations WHERE participant=? AND statut='en_attente'", [$compte])->fetchAll(PDO::FETCH_COLUMN);
    foreach ($demandes as $demande) {
        $db->beginTransaction();
        try {
            requete($db, 'SELECT id FROM evenements WHERE id=? FOR UPDATE', [$demande]);
            $avant = etatEvenement($db, (int) $demande);
            promouvoirListeAttente($db, (int) $demande);
            noterCourriers($db, $avant, etatEvenement($db, (int) $demande), 'liste-attente', $compte);
            $db->commit();
        } catch (Throwable $erreur) {
            $db->rollBack();
            throw $erreur;
        }
    }
}
$planSuggestion = match (true) {
    !$admin && $page === 'detail' && $id > 0 => placesDisponiblesSurPlan($db, $id),
    !$admin && $page === 'changer-places' => planDeplacement($db, $reservationEdition),
    default => null,
};
$listeDemandee = ($admin && $page === '') || (!$admin && in_array($page, ['evenements','mes-propositions'], true));
$events = $listeDemandee ? array_map('evenementDepuisLigne', evenements($db)) : [];
$raccourcisWilayas = $parkingsEvenements = $apercuPlan = [];
if (!$admin && $page === 'detail' && $id) {
    $parkingsEvenements = requete($db, "SELECT e.id, p.id AS parking_id, p.nom, p.ville, p.niveaux, q.id AS quota_id
        FROM evenements e LEFT JOIN quotas_parking q ON q.evenement_id=e.id
        JOIN parkings_demo p ON p.id=COALESCE(q.parking_id, e.parking_propose_id)
        WHERE e.statut='publie'")->fetchAll(PDO::FETCH_UNIQUE);
}
if (!$admin && $page === 'detail' && !empty($parkingsEvenements[$id]['quota_id'])) {
    $apercuPlan = requete($db, 'SELECT niveau, numero, equipement, (invite IS NULL AND reservation_id IS NULL) AS disponible
        FROM places_evenement WHERE quota_id=? ORDER BY niveau,numero', [$parkingsEvenements[$id]['quota_id']])->fetchAll();
}
$placesIA = 0;
$parkingIA = '';
$entreeIA = false;
if (!$admin && $page === 'evenements') {
    $evenementsCarte = $events;
    $placesIA = max(0,min(10,(int)($_GET['places']??0)));
    $parkingIA = in_array($_GET['parking']??'', ['interieur','exterieur'],true) ? $_GET['parking'] : '';
    $entreeIA = $placesIA && !empty($_GET['entree']);
    if ($placesIA || $parkingIA) {
        $plans = requete($db, "SELECT q.evenement_id,p.niveaux,s.niveau,s.numero FROM quotas_parking q
            JOIN parkings_demo p ON p.id=q.parking_id JOIN evenements e ON e.id=q.evenement_id
            JOIN places_evenement s ON s.quota_id=q.id AND s.invite IS NULL AND s.reservation_id IS NULL
            WHERE e.statut='publie' AND e.date_debut>NOW() ORDER BY q.evenement_id,s.niveau,s.numero")->fetchAll(PDO::FETCH_GROUP);
        $events=array_filter($events, static function($ev) use($plans,$placesIA,$parkingIA) {
            $plan=$plans[$ev->getId()]??[];
            if (!$plan || ($parkingIA && (($plan[0]['niveaux']>1?'interieur':'exterieur')!==$parkingIA))) return false;
            return !$placesIA || (placesRestantesEvenement($ev)>=$placesIA && choisirPlacesAdjacentes($plan,$placesIA,false));
        });
    }
    $localites = localitesTunisie();
    $raccourcisWilayas = [];
    foreach (gouvernoratsTunisie() as $zone) {
        $raccourcisWilayas[$zone['properties']['iso']] = [$zone['properties']['nom'], $zone, 0];
    }
    foreach ($evenementsCarte as $evenement) {
        if ($evenement->getStatut() !== 'publie' || strtotime($evenement->getDateDebut()) <= time()) continue;
        foreach ($raccourcisWilayas as &$raccourci) {
            if (lieuDansGouvernorat($evenement->getLieu(), $raccourci[1], $localites, $evenement->getPosition())) {
                $raccourci[2]++;
                break;
            }
        }
        unset($raccourci);
    }
    $raccourcisWilayas = array_filter($raccourcisWilayas, fn ($zone) => $zone[2] > 0);
    uasort($raccourcisWilayas, fn ($a, $b) => strcmp(lieuNormalise($a[0]), lieuNormalise($b[0])));
}
$mesStatuts = !$admin && in_array($page, ['evenements','detail'], true)
    ? requete($db, 'SELECT evenement_id, statut FROM reservations WHERE participant=?', [$compte])->fetchAll(PDO::FETCH_KEY_PAIR)
    : [];
$event = $id ? (evenements($db, $id)[0] ?? null) : null;
$monCompte = in_array($page, ['detail', 'reservations'], true) ? compteSite($compte) : null;
$q = trim((string) ($_GET['q'] ?? ''));
$selectionIA = is_string($_GET['selection'] ?? null) && preg_match('/^\d+(?:,\d+){0,79}$/D', $_GET['selection']) ? $_GET['selection'] : '';
$preferences = !$admin && $page === 'evenements' ? preferencesParticipant($db, $compte) : null;
$recommandations = !$admin && $page === 'evenements' && ($_GET['reco'] ?? '') === '1' ? recommandationsEnregistrees($compte) : null;
if ($recommandations) {
    $rangs = array_flip(array_column($recommandations['choix'], 'id'));
    $events = array_filter($events, static fn (EvenementModel $ev): bool => isset($rangs[$ev->getId()]));
    usort($events, static fn (EvenementModel $a, EvenementModel $b): int => $rangs[$a->getId()] <=> $rangs[$b->getId()]);
}
$statuts = ['brouillon' => 'Brouillon', 'a_valider' => 'À valider', 'publie' => 'Publié', 'en_cours' => 'En cours', 'termine' => 'Terminé', 'annule' => 'Annulé',
            'confirmee' => 'Confirmée', 'en_attente' => 'En attente', 'annulee' => 'Annulée'];
$jeton = $_SESSION['jeton'];

if ($admin && in_array($page, ['', 'export-evenements'], true)) {
    if ($page === 'export-evenements') {
        exporterEvenements($db, evenementsGestion(array_map('evenementDepuisLigne', evenements($db)), $_GET), $statuts);
        exit;
    }
    $chiffres = chiffresGestion($db, $events);
    $events = evenementsGestion($events, $_GET);
}
if ($page === 'form' && !$id && preg_match('/^\d{4}-\d{2}-\d{2}$/D', (string) ($_GET['date'] ?? ''))) $saisie += ['date' => $_GET['date']];

if ($page === 'export-participants') {
    if (!$event) {
        http_response_code(404);
        exit('Export indisponible.');
    }
    $participants = participantsEvenement($db, $id);
    $placesParticipants = placesParticipants($db, $id);
    $billetsParticipants = billetsEvenement($db, $participants);
    $lignes = [];
    foreach ($participants as $participant) {
        [$arrivees, $attendues] = presenceReservation($participant, $billetsParticipants[(int) $participant['id']] ?? []);
        $lignes[] = [nomCompletParticipant(reservationDepuisLigne($participant)),
            $participant['telephone'], implode(', ', $placesParticipants[$participant['id']] ?? []) ?: $participant['quantite'],
            $statuts[$participant['statut']], $participant['statut'] === 'confirmee' && $participant['arrive_le'] ? date('d/m/Y H:i', strtotime($participant['arrive_le'])) . ($arrivees < $attendues ? " ($arrivees sur $attendues)" : '') : ''];
    }
    exporterTableau('participants-evenement-' . $id, 'Participants', $event['titre'] . ' · ' . dateLisible($event['date_debut']),
        ['Participant', 'Téléphone', 'Places', 'Statut', 'Arrivée'], $lignes);
    exit;
}

$revision = !$admin && $page === 'revision' && $event && memeCompte($event['propose_par'], $compte) && in_array($event['statut'], ['brouillon', 'a_valider'], true);
if (!$admin && $page === 'revision' && !$revision) {
    $_SESSION['message'] = [false, 'Cette proposition ne peut plus être modifiée.'];
    header('Location: index.php?page=mes-propositions', true, 303);
    exit;
}
$quotaEdition = (($admin && $page === 'form') || $revision) && $id
    ? requete($db, 'SELECT id, parking_id, fin FROM quotas_parking WHERE evenement_id=?', [$id])->fetch() : false;
$quotaExistant = (bool) $quotaEdition;
// Le plan se modifie dans le formulaire. Pour une proposition sans places, c’est à l’organisateur de les choisir.
$planEditable = $revision || ($admin && $page === 'form' && $event && ($quotaExistant || $event['propose_par'] === null));
$placesEvenement = $quotaExistant ? requete($db, "SELECT CONCAT(niveau, ':', numero) AS code, (invite IS NOT NULL OR reservation_id IS NOT NULL OR cle_invite IS NOT NULL) AS attribuee
    FROM places_evenement WHERE quota_id=? ORDER BY niveau,numero", [$quotaEdition['id']])->fetchAll(PDO::FETCH_KEY_PAIR) : [];
$pageParticipants = $admin && $page === 'participants' && $event;
$participants = $pageParticipants ? participantsEvenement($db, $id) : [];
$placesParticipants = $participants ? placesParticipants($db, $id) : [];
$billetsParticipants = billetsEvenement($db, $participants);
$reservations = !$admin && $page === 'reservations' ? array_filter(reservationsParticipant($db, $compte), static fn (array $item): bool => !$item['archive_masquee']) : [];
$placesBillets = $billetsReservations = [];
if ($reservations) {
    foreach (requete($db, 'SELECT p.reservation_id,p.niveau,p.numero FROM places_evenement p JOIN reservations r
        ON r.id=p.reservation_id WHERE r.participant=? ORDER BY p.niveau,p.numero', [$compte]) as $place) {
        $placesBillets[$place['reservation_id']][] = nomNiveau((int) $place['niveau']) . ' · ' . nomPlace((int) $place['numero']);
    }
    $placesBillets = array_map(static fn(array $places): string => implode(', ', $places), $placesBillets);
    foreach ($reservations as &$reservation) {
        if ($reservation['reservation'] === 'confirmee' && !$reservation['billet']) {
            requete($db, "UPDATE reservations SET billet=? WHERE id=? AND statut='confirmee' AND billet IS NULL",
                [bin2hex(random_bytes(16)), $reservation['reservation_id']]);
            $reservation['billet'] = requete($db, 'SELECT billet FROM reservations WHERE id=?', [$reservation['reservation_id']])->fetchColumn();
        }
        if ($reservation['reservation'] === 'confirmee') $billetsReservations[$reservation['reservation_id']] = billetsPlaces($db, (int) $reservation['reservation_id']);
    }
    unset($reservation);
}
$prochainBillet = null;
if (!$admin && $page === '' && $compte !== '0') {
    $maintenant = date('Y-m-d H:i:s');
    $prochainBillet = requete($db, "SELECT e.id,e.titre,r.quantite FROM reservations r JOIN evenements e ON e.id=r.evenement_id
        WHERE r.participant=? AND r.statut='confirmee' AND r.arrive_le IS NULL
        AND e.statut='publie' AND e.date_debut>?
        ORDER BY e.date_debut,e.id LIMIT 1", [$compte,$maintenant])->fetch() ?: null;
}
require __DIR__ . '/../views/evenements.php';

