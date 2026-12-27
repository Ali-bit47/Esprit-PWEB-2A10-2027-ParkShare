<?php

declare(strict_types=1);

require __DIR__ . '/../config/bootstrap.php';

final class EvenementController
{
    public static function executerAction(PDO $db, string $profil, string $action, int $id): ?string
    {
        return match (true) {
            $profil === 'Admin' && $action === 'enregistrer' => enregistrer($db, $id, $_POST, $_FILES['image_fichier'] ?? []),
            $profil !== 'Admin' && $action === 'proposer' => enregistrer($db, 0, $_POST, $_FILES['image_fichier'] ?? [], $profil),
            $profil === 'Admin' && $action === 'confirmer-evenement' => confirmerEvenement($db, $id),
            $profil === 'Admin' && $action === 'refuser-evenement' => refuserEvenement($db, $id, (string) ($_POST['motif'] ?? '')),
            $profil === 'Admin' && $action === 'pointer-billet' => pointerBillet($db, $id, trim((string) ($_POST['billet'] ?? ''))),
            $profil !== 'Admin' && $action === 'modifier-proposition' && $id > 0 => enregistrer($db, $id, $_POST, $_FILES['image_fichier'] ?? [], $profil),
            $profil !== 'Admin' && $action === 'retirer-proposition' => retirerProposition($db, $id, $profil),
            $profil !== 'Admin' && $action === 'modifier-coordonnees' => modifierCoordonneesReservation($db, $id, $profil, $_POST),
            $profil !== 'Admin' && $action === 'changer-places' => changerPlaces($db, $id, $profil, $_POST['places_plan'] ?? []),
            $profil !== 'Admin' && $action === 'confirmer-offre' => confirmerOffre($db, $id, $profil),
            $profil === 'Admin' && $action === 'supprimer' => supprimer($db, $id, ($_POST['confirme'] ?? '') === '1'),
            $profil === 'Admin' && $action === 'retirer' => retirerParticipant($db, $id, (int) ($_POST['reservation_id'] ?? 0)),
            $profil !== 'Admin' && in_array($action, ['reserver', 'attendre'], true) => reserver($db, $id, $profil, $action === 'attendre' || isset($_POST['liste_attente']), $_POST),
            $profil !== 'Admin' && $action === 'annuler' => annuler($db, $id, $profil),
            $profil !== 'Admin' && in_array($action, ['masquer-archive', 'remettre-archive'], true) => masquerArchive($db, $id, $profil, $action === 'masquer-archive'),
            default => throw new DomainException('Action indisponible pour ce profil.'),
        };
    }
}

ouvrirSession();
chargerSite();
require __DIR__ . '/../views/helpers.php';
$db = connexion();
$_SESSION['jeton'] ??= bin2hex(random_bytes(16));
$profil = profilEvenements();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['jeton'], (string) ($_POST['jeton'] ?? ''))) {
        http_response_code(403);
        exit('Actualisez la page et réessayez.');
    }
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    if (in_array($action, ['rappel-test', 'courriel-test'], true)) {
        $typeCourriel = is_string($_POST['type'] ?? null) ? $_POST['type'] : '';
        if ($profil !== 'Admin') {
            http_response_code(403);
            exit('Accès réservé à l’administration.');
        }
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
    if (in_array($action, ['verifier-billet', 'valider-billet'], true)) {
        if ($profil !== 'Admin') {
            http_response_code(403);
            exit('Accès réservé à l’administration.');
        }
        header('Content-Type: text/html; charset=UTF-8');
        header('Cache-Control: no-store');
        $saisieBillet = is_string($_POST['billet'] ?? null) ? trim($_POST['billet']) : '';
        [$id, $billet] = identifierBilletControle($db, $id, $saisieBillet);
        $arriveeValidee = false;
        $db->beginTransaction();
        try {
            if ($action === 'valider-billet') {
                requete($db, 'SELECT id FROM evenements WHERE id=? FOR UPDATE', [$id])->fetchColumn();
            }
            $controle = controleBillet($db, $id, $billet);
            if ($action === 'valider-billet' && $controle['etat'] === 'valide') {
                $avant = etatEvenement($db, $id);
                pointerBillet($db, $id, $billet);
                noterCourriers($db, $avant, etatEvenement($db, $id), $action, $profil);
                $controle = controleBillet($db, $id, $billet);
                $arriveeValidee = true;
            }
            $db->commit();
        } catch (Throwable $erreur) {
            $db->rollBack();
            throw $erreur;
        }
        require __DIR__ . '/../views/controle-billet.php';
        exit;
    }
    // Keep inference outside the event lock.
    if (in_array($action,['proposer','modifier-proposition','enregistrer'],true)) {
        $_POST['titre']=modererTitre(trim((string)($_POST['titre']??'')));
        if (!$id) $_POST = completerImageEvenement($_POST, $_FILES['image_fichier'] ?? []);
        if (!$id || isset($_POST['description'])) $_POST = completerDescriptionEvenement($_POST);
    }
    $vers = in_array($action, ['reserver', 'attendre'], true) ? 'index.php?page=evenements' : 'index.php';
    try {
        if ($action === 'profil') {
            $choix = $_POST['profil'] ?? '';
            if ($choix === 'Admin' && !peutGererEvenements()) {
                throw new DomainException('Connectez-vous avec un compte administrateur pour gérer les événements.');
            }
            if (in_array($choix, ['Admin', 'Amina', 'Youssef'], true)) {
                $_SESSION['profil'] = $choix;
            }
        } else {
            if ($action === 'retirer' && $profil === 'Admin') {
                $vers .= '?page=participants&id=' . $id;
            }
            if (in_array($action, ['enregistrer', 'modifier-proposition'], true)) $db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
            $db->beginTransaction();
            try {
                if ($id) {
                    requete($db, 'SELECT id FROM evenements WHERE id = ? FOR UPDATE', [$id])->fetchColumn();
                }
                $avant = etatEvenement($db, $id);
                $resultat = EvenementController::executerAction($db, $profil, $action, $id);
                $dernierId = $db->lastInsertId();
                noterCourriers($db, $avant, etatEvenement($db, $id), $action, $profil);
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
                'masquer-archive' => 'Réservation retirée de vos archives.',
                'remettre-archive' => 'Réservation remise dans vos archives.',
            }];
            if ($action === 'masquer-archive') $_SESSION['message'][] = $id;
            if ($resultat === 'Réservation confirmée.' && $action === 'reserver') {
                $vers = 'index.php?page=reservations&billet=' . $id . '#billet-' . $id;
            }
        }
    } catch (DomainException $erreur) {
        $_SESSION['message'] = [false, $erreur->getMessage()];
        if (in_array($action, ['reserver', 'attendre'], true)) {
            $_SESSION['saisie_reservation'] = array_intersect_key($_POST, array_flip(['prenom','nom','telephone','email','quantite','places_separees']));
            $_SESSION['saisie_reservation']['id'] = $id;
            $_SESSION['saisie_reservation']['places_plan'] = array_slice(array_values(array_filter((array) ($_POST['places_plan'] ?? []), 'is_string')), 0, 60);
            $vers = 'index.php?page=detail&id=' . $id;
        }
        if (in_array($action, ['enregistrer', 'proposer', 'modifier-proposition'], true)) {
            $_SESSION['saisie'] = array_intersect_key($_POST, array_flip(['titre', 'lieu', 'date', 'heure', 'date_fin', 'heure_fin', 'parking_propose', 'localite_id', 'capacite', 'statut', 'image_url', 'image_suggestion', 'image_auto', 'credit_photo', 'categorie', 'lieu_catalogue', 'latitude_lieu', 'longitude_lieu', 'description', 'organisateur_public', 'infos_pratiques', 'programme', 'acces_evenement', 'lien_inscription', 'public_evenement', 'acces_pmr', 'description_ar']));
            if (isset($_POST['plan_parking'])) $_SESSION['saisie']['places'] = array_slice(array_values(array_filter((array) ($_POST['places'] ?? []), 'is_string')), 0, 60);
            $vers .= $action === 'proposer' ? '?page=proposer' : '?page=form&id=' . $id;
        }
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
$message =$_SESSION['message'] ?? null;
$saisie = $_SESSION['saisie'] ?? [];
$saisieReservation = $_SESSION['saisie_reservation'] ?? [];
unset($_SESSION['saisie_reservation']);
unset($_SESSION['message'], $_SESSION['saisie']);
$page = $_GET['page'] ?? '';
// Une page de gestion ouverte directement (favori, lien d’un e-mail) : le site vérifie le compte, puis le profil Admin s’applique.
if ($profil !== 'Admin' && in_array($page, ['form', 'participants', 'suppression', 'courriels'], true)) {
    if (!peutGererEvenements()) {
        header('Location: ../../index.php?action=admin_evenements', true, 303);
        exit;
    }
    $profil = $_SESSION['profil'] = 'Admin';
}
$id = (int) ($_GET['id'] ?? 0);
if (($saisieReservation['id'] ?? null) !== $id || $page !== 'detail') $saisieReservation = [];
$admin = $profil === 'Admin';
$reservationEdition = null;
if (!$admin && in_array($page, ['calendrier', 'changer-places'], true)) {
    $reservationEdition = reservationsParticipant($db, $profil, $id)[0] ?? null;
    if (!$reservationEdition || $reservationEdition['reservation'] !== 'confirmee'
        || ($page === 'changer-places' && !reservationModifiable($reservationEdition))) {
        http_response_code(404);
        exit('Cette réservation est indisponible.');
    }
    if ($page === 'calendrier') {
        header('Content-Type: text/calendar; charset=UTF-8');
        header('Content-Disposition: attachment; filename="parkshare-' . $id . '.ics"');
        echo calendrierReservation($reservationEdition);
        exit;
    }
}

if ($page === 'courriels') {
    if (!$admin) {
        header('Location: index.php', true, 303);
        exit;
    }
    $types = array_merge(...array_values(typesCourriel()));
    $typeCourriel = is_string($_GET['type'] ?? null) && isset($types[$_GET['type']]) ? $_GET['type'] : array_key_first($types);
    $historiqueCourriels = requete($db, 'SELECT type,destinataire,cree_le,envoye_le,valable_jusqua,essais FROM courriers ORDER BY id DESC LIMIT 8')->fetchAll();
}
$revisions = !$admin && $page === 'mes-propositions'
    ? requete($db, 'SELECT id,motif_refus FROM evenements WHERE propose_par=? AND motif_refus IS NOT NULL', [$profil])->fetchAll(PDO::FETCH_KEY_PAIR) : [];
$suivi = !$admin && $page === 'mes-propositions' ? suiviPropositions($db, $profil) : [];
if (!$admin && in_array($page, ['detail','reservations'], true)) {
    $demandes = $page === 'detail'
        ? ($id ? [$id] : [])
        : requete($db, "SELECT evenement_id FROM reservations WHERE participant=? AND statut='en_attente'", [$profil])->fetchAll(PDO::FETCH_COLUMN);
    foreach ($demandes as $demande) {
        $db->beginTransaction();
        try {
            requete($db, 'SELECT id FROM evenements WHERE id=? FOR UPDATE', [$demande]);
            $avant = etatEvenement($db, (int) $demande);
            promouvoirListeAttente($db, (int) $demande);
            noterCourriers($db, $avant, etatEvenement($db, (int) $demande), 'liste-attente', $profil);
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
$joursEvenements = $raccourcisWilayas = $parkingsEvenements = $apercuPlan = [];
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
    foreach ($events as $evenement) {
        if ($evenement->getStatut() !== 'publie' || strtotime($evenement->getDateDebut()) <= time()) continue;
        $joursEvenements[substr($evenement->getDateDebut(), 0, 10)] = true;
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
    ? requete($db, 'SELECT evenement_id, statut FROM reservations WHERE participant=?', [$profil])->fetchAll(PDO::FETCH_KEY_PAIR)
    : [];
$event = $id ? (evenements($db, $id)[0] ?? null) : null;
$dernierContact = !$admin && $page === 'detail' ? dernierContact($db, $profil) : null;
$q = trim((string) ($_GET['q'] ?? ''));
$selectionIA = is_string($_GET['selection'] ?? null) && preg_match('/^\d+(?:,\d+){0,79}$/D', $_GET['selection']) ? $_GET['selection'] : '';
$preferences = !$admin && $page === 'evenements' ? preferencesParticipant($db, $profil) : null;
$recommandations = !$admin && $page === 'evenements' && ($_GET['reco'] ?? '') === '1' ? recommandationsEnregistrees($profil) : null;
if ($recommandations) {
    $rangs = array_flip(array_column($recommandations['choix'], 'id'));
    $events = array_filter($events, static fn (EvenementModel $ev): bool => isset($rangs[$ev->getId()]));
    usort($events, static fn (EvenementModel $a, EvenementModel $b): int => $rangs[$a->getId()] <=> $rangs[$b->getId()]);
}
$statuts = ['brouillon' => 'Brouillon', 'a_valider' => 'À valider', 'publie' => 'Publié', 'annule' => 'Annulé',
            'confirmee' => 'Confirmée', 'en_attente' => 'En attente', 'annulee' => 'Annulée'];
$jeton = $_SESSION['jeton'];

if ($page === 'export-participants') {
    if (!$admin || !$event) {
        http_response_code($admin ? 404 : 403);
        exit('Export indisponible.');
    }
    $participants = participantsEvenement($db, $id);
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="participants-evenement-' . $id . '.csv"');
    header('Cache-Control: no-store');
    $sortie = fopen('php://output', 'w');
    fwrite($sortie, "\xEF\xBB\xBF");
    fputcsv($sortie, ['Participant', 'Statut'], ';', '"', '');
    foreach ($participants as $participant) {
        fputcsv($sortie, [$participant['participant'], $statuts[$participant['statut']]], ';', '"', '');
    }
    fclose($sortie);
    exit;
}

$revision = !$admin && $page === 'revision' && $event && $event['propose_par'] === $profil && in_array($event['statut'], ['brouillon', 'a_valider'], true);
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
$placesParticipants = [];
if ($participants) {
    foreach (requete($db, 'SELECT p.reservation_id,p.niveau,p.numero FROM places_evenement p
        JOIN reservations r ON r.id=p.reservation_id WHERE r.evenement_id=? ORDER BY p.niveau,p.numero', [$id]) as $place) {
        $placesParticipants[$place['reservation_id']][] = nomNiveau((int) $place['niveau']) . ' · ' . nomPlace((int) $place['numero']);
    }
}
$reservations = !$admin && $page === 'reservations' ? array_filter(reservationsParticipant($db, $profil), static fn (array $item): bool => !$item['archive_masquee']) : [];
$placesBillets = [];
if ($reservations) {
    foreach (requete($db, 'SELECT p.reservation_id,p.niveau,p.numero FROM places_evenement p JOIN reservations r
        ON r.id=p.reservation_id WHERE r.participant=? ORDER BY p.niveau,p.numero', [$profil]) as $place) {
        $placesBillets[$place['reservation_id']][] = nomNiveau((int) $place['niveau']) . ' · ' . nomPlace((int) $place['numero']);
    }
    $placesBillets = array_map(static fn(array $places): string => implode(', ', $places), $placesBillets);
    foreach ($reservations as &$reservation) {
        if ($reservation['reservation'] === 'confirmee' && !$reservation['billet']) {
            requete($db, "UPDATE reservations SET billet=? WHERE id=? AND statut='confirmee' AND billet IS NULL",
                [bin2hex(random_bytes(16)), $reservation['reservation_id']]);
            $reservation['billet'] = requete($db, 'SELECT billet FROM reservations WHERE id=?', [$reservation['reservation_id']])->fetchColumn();
        }
    }
    unset($reservation);
}
$prochainBillet = null;
if (!$admin && $page === '') {
    $maintenant = date('Y-m-d H:i:s');
    $prochainBillet = requete($db, "SELECT e.id,e.titre FROM reservations r JOIN evenements e ON e.id=r.evenement_id
        WHERE r.participant=? AND r.statut='confirmee' AND r.arrive_le IS NULL
        AND e.statut='publie' AND e.date_debut>?
        ORDER BY e.date_debut,e.id LIMIT 1", [$profil,$maintenant])->fetch() ?: null;
}
require __DIR__ . '/../views/evenements.php';

