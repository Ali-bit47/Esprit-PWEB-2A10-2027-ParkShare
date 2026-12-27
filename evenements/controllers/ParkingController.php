<?php
declare(strict_types=1);
require __DIR__ . '/../config/bootstrap.php';
ouvrirSession();
chargerSite();
require __DIR__ . '/../views/helpers.php';
$db = connexion();
$_SESSION['jeton'] ??= bin2hex(random_bytes(16));
$_SESSION['cle_parking'] ??= bin2hex(random_bytes(24));
$jeton = $_SESSION['jeton'];
$cle = $_SESSION['cle_parking'];
$lien = (string) ($_GET['lien'] ?? '');
$compte = compteEvenements();
$id = (int) ($_GET['id'] ?? 0);

if ($lien === '') exigerCompte(pageDemandee('parking.php'));

if ($lien === '' && $id) {
    $event = requete($db, 'SELECT * FROM evenements WHERE id=?', [$id])->fetch();
    $quota = requete($db, 'SELECT * FROM quotas_parking WHERE evenement_id=?', [$id])->fetch();
} else {
    $quota = requete($db, 'SELECT q.*, e.titre, e.statut FROM quotas_parking q
        JOIN evenements e ON e.id=q.evenement_id WHERE q.lien=?', [$lien])->fetch();
    $event = $quota;
}
$organisateur = $lien === '' && $event && memeCompte($event['propose_par'], $compte);
$admin = $lien === '' && !$organisateur && peutGererEvenements();
$gestion = $admin || $organisateur;
$brouillonEnregistre = $organisateur && ($_SESSION['brouillon_proposition_enregistre'] ?? null) === $id;
if ($brouillonEnregistre) unset($_SESSION['brouillon_proposition_enregistre']);
$peutConfigurer = $organisateur || ($admin && $event && $event['propose_par'] === null);
if (!$event || (!$gestion && ($lien === '' || $event['statut'] !== 'publie'))) {
    http_response_code(404);
    exit('Ce lien de réservation parking est indisponible.');
}

if (isset($_GET['csv'])) {
    if (!$gestion || !$quota) {
        http_response_code(403);
        exit('Export indisponible.');
    }
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="parking-evenement-' . $id . '.csv"');
    header('Cache-Control: no-store');
    $sortie = fopen('php://output', 'w');
    fwrite($sortie, "\xEF\xBB\xBF");
    fputcsv($sortie, ['Invité','Étage','Place'], ';', '"', '');
    $invites = requete($db, "SELECT COALESCE(NULLIF(TRIM(CONCAT_WS(' ', r.prenom, r.nom)), ''), p.invite) AS invite, p.niveau, p.numero
        FROM places_evenement p LEFT JOIN reservations r ON r.id=p.reservation_id
        WHERE p.quota_id=? AND p.invite IS NOT NULL ORDER BY p.niveau,p.numero", [$quota['id']]);
    foreach ($invites as $place) {
        $nom = $place['invite'];
        if (preg_match('/^[\s]*[=+@-]/u', $nom)) {
            $nom = "'" . $nom;
        }
        fputcsv($sortie, [$nom,nomNiveau((int) $place['niveau']),nomPlace((int) $place['numero'])], ';', '"', '');
    }
    fclose($sortie);
    exit;
}

$message = $_SESSION['message_parking'] ?? '';
unset($_SESSION['message_parking']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($jeton, (string) ($_POST['jeton'] ?? ''))) {
        http_response_code(403);
        exit('Actualisez la page.');
    }
    $action = $_POST['action'] ?? '';
    $db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
    $db->beginTransaction();
    try {
        $avant = $gestion ? etatEvenement($db, $id) : null;
        if ($peutConfigurer && $action === 'quota') {
            creerQuota($db, $id, $_POST);
            $message = $event['statut'] === 'publie' ? 'Places réservées. Le lien invités est prêt.'
                : 'Parking renseigné. Le lien invités sera disponible après confirmation.';
        } elseif ($organisateur && $action === 'envoyer-proposition') {
            $etat = requete($db, 'SELECT statut, propose_par, date_debut FROM evenements WHERE id=? FOR UPDATE', [$id])->fetch();
            $quotaActif = requete($db, 'SELECT id FROM quotas_parking WHERE evenement_id=? FOR UPDATE', [$id])->fetchColumn();
            if (!$etat || !memeCompte($etat['propose_par'], $compte) || $etat['statut'] !== 'brouillon' || !$quotaActif || strtotime($etat['date_debut']) <= time()) {
                throw new DomainException('Cette proposition ne peut pas être envoyée. Vérifiez le créneau et les places.');
            }
            requete($db, "UPDATE evenements SET statut='a_valider',motif_refus=NULL WHERE id=?", [$id]);
            $message = 'Proposition envoyée. Un administrateur va l’examiner.';
        } elseif ($admin && $action === 'modifier-plan') {
            modifierPlanParking($db, $id, $_POST);
            $message = 'Plan du parking mis à jour.';
        } elseif (!$gestion) {
            $etat = requete($db, 'SELECT statut FROM evenements WHERE id=? FOR UPDATE', [$quota['evenement_id']])->fetchColumn();
            $actif = requete($db, 'SELECT id FROM quotas_parking WHERE id=? FOR UPDATE', [$quota['id']])->fetchColumn();
            if ($etat !== 'publie' || !$actif || strtotime($quota['fin']) <= time()) {
                throw new DomainException('Les réservations de ce créneau sont closes.');
            }
            if ($action === 'reserver') {
                attribuerPlace($db, $quota, $cle, $_POST);
                $message = 'Votre place est confirmée.';
            } elseif ($action === 'annuler') {
                requete($db, 'UPDATE places_evenement SET invite=NULL, cle_invite=NULL WHERE quota_id=? AND cle_invite=?', [$quota['id'],$cle]);
                $message = 'Votre place est libérée pour les autres invités.';
            } else {
                throw new DomainException('Action indisponible.');
            }
        } else {
            throw new DomainException('Action indisponible.');
        }
        if ($gestion) noterCourriers($db, $avant, etatEvenement($db, $id), $action, $compte);
        $db->commit();
    } catch (DomainException $erreur) {
        $db->rollBack();
        $message = $erreur->getMessage();
        if ($action === 'quota') $_SESSION['selection_parking'] = [$id, array_slice(array_filter((array) ($_POST['places'] ?? []), 'is_string'), 0, 60)];
    } catch (Throwable $erreur) {
        $db->rollBack();
        throw $erreur;
    }
    if ($organisateur && $action === 'envoyer-proposition' && !isset($erreur)) {
        $_SESSION['message'] = [true, $message];
        header('Location: index.php?page=mes-propositions#proposition-' . $id, true, 303);
        exit;
    }
    $_SESSION['message_parking'] = $message;
    $retour = $gestion ? ['id'=>$id] : ['lien'=>$lien];
    if ($gestion && $action === 'quota') {
        $retour += [
            'parking'=>(int) ($_POST['parking'] ?? 0),
            'niveau'=>(int) ($_POST['niveau'] ?? 0),
            'fin'=>is_string($_POST['fin'] ?? null) ? $_POST['fin'] : '',
        ];
    }
    if ($admin && $action === 'modifier-plan') {
        $retour['niveau'] = (int) ($_POST['niveau'] ?? 0);
        if (isset($erreur)) $retour['modifier'] = '1';
    }
    header('Location: parking.php?' . http_build_query($retour), true, 303);
    exit;
}

$parkings = $db->query('SELECT * FROM parkings_demo ORDER BY id')->fetchAll(PDO::FETCH_UNIQUE);
$parkingId = (int) ($quota['parking_id'] ?? $event['parking_propose_id'] ?? $_GET['parking'] ?? 1);
$parking = $parkings[$parkingId] ?? $parkings[1];
$parkingId = isset($parkings[$parkingId]) ? $parkingId : 1;
$niveau = min((int) $parking['niveaux'] - 1, max(0, (int) ($_GET['niveau'] ?? 0)));
$debut = $quota['debut'] ?? $event['date_debut'];
$fin = (string) ($quota['fin'] ?? $event['date_fin'] ?? $_GET['fin'] ?? date('Y-m-d\TH:i', strtotime($debut) + 10800));
$dateFin = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', str_replace(' ', 'T', substr($fin, 0, 16)));
$duree = $dateFin ? max(0, $dateFin->getTimestamp() - strtotime($debut)) : 0;
$bloquees = placesIndisponibles($db, $parkingId, (int) $parking['niveaux'], $debut, $duree ? $dateFin->format('Y-m-d H:i:s') : $debut, $quota ? (int) $quota['evenement_id'] : 0);
[$selectionEvenement, $selectionGardee] = $_SESSION['selection_parking'] ?? [0, []];
unset($_SESSION['selection_parking']);
$selectionGardee = $selectionEvenement === $id ? array_fill_keys($selectionGardee, true) : [];
$places = $quota ? requete($db, 'SELECT * FROM places_evenement WHERE quota_id=? ORDER BY niveau,numero', [$quota['id']])->fetchAll() : [];
// Qui a réservé chaque place : seulement pour l’organisateur de l’événement et l’administrateur, jamais par le lien invités.
$nomsReserves = $gestion && $quota ? requete($db, "SELECT CONCAT(p.niveau, ':', p.numero),
        COALESCE(NULLIF(TRIM(CONCAT_WS(' ', r.prenom, r.nom)), ''), p.invite)
    FROM places_evenement p LEFT JOIN reservations r ON r.id=p.reservation_id
    WHERE p.quota_id=? AND (p.invite IS NOT NULL OR p.reservation_id IS NOT NULL)", [$quota['id']])->fetchAll(PDO::FETCH_KEY_PAIR) : [];
$parNiveau = [];
$maPlace = null;
$attribuees = 0;
foreach ($places as $place) {
    $parNiveau[$place['niveau']][$place['numero']] = $place;
    $attribuees += (int) ($place['invite'] !== null || $place['reservation_id'] !== null || $place['cle_invite'] !== null);
    if ($place['cle_invite'] === $cle) {
        $maPlace = $place;
    }
}
if ($quota && !isset($_GET['niveau']) && $places) {
    $niveau = (int) ($maPlace['niveau'] ?? $places[0]['niveau']);
}
$params = $gestion ? ['id'=>$id,'parking'=>$parkingId,'fin'=>str_replace(' ', 'T', substr($fin,0,16))] : ['lien'=>$lien];
$lienInvite = $quota ? 'parking.php?lien=' . $quota['lien'] : '';
$ouvert = $quota && strtotime($quota['fin']) > time();
$planModifiable = $admin && $ouvert && $event['statut'] !== 'annule';
$editionPlan = $planModifiable && ($_GET['modifier'] ?? '') === '1';
if ($editionPlan) $params['modifier'] = '1';

$parkingModele = new ParkingModel(nomAfficheParking($parkingId, $parking), (int) $parking['niveaux']);
$parkingCouvert = $parkingModele->getNiveaux() > 1;
require __DIR__ . '/../views/parking.php';
