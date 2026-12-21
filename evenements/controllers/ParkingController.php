<?php
declare(strict_types=1);
require __DIR__ . '/../config/bootstrap.php';
require __DIR__ . '/../views/helpers.php';
session_start();
$db = connexion();
$_SESSION['jeton'] ??= bin2hex(random_bytes(16));
$_SESSION['cle_parking'] ??= bin2hex(random_bytes(24));
$jeton = $_SESSION['jeton'];
$cle = $_SESSION['cle_parking'];
$lien = (string) ($_GET['lien'] ?? '');
$profil = $_SESSION['profil'] ?? 'Amina';
$admin = $lien === '' && $profil === 'Admin';
$id = (int) ($_GET['id'] ?? 0);

if ($lien === '' && $id) {
    $event = requete($db, 'SELECT * FROM evenements WHERE id=?', [$id])->fetch();
    $quota = requete($db, 'SELECT * FROM quotas_parking WHERE evenement_id=?', [$id])->fetch();
} else {
    $quota = requete($db, 'SELECT q.*, e.titre, e.statut FROM quotas_parking q
        JOIN evenements e ON e.id=q.evenement_id WHERE q.lien=?', [$lien])->fetch();
    $event = $quota;
}
$organisateur = $lien === '' && !$admin && $event && $event['propose_par'] === $profil;
$gestion = $admin || $organisateur;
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
    $invites = requete($db, 'SELECT invite,niveau,numero FROM places_evenement
        WHERE quota_id=? AND invite IS NOT NULL ORDER BY niveau,numero', [$quota['id']]);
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
        if ($peutConfigurer && $action === 'quota') {
            creerQuota($db, $id, $_POST);
            $message = $event['statut'] === 'publie' ? 'Places réservées. Le lien invités est prêt.'
                : 'Parking renseigné. Le lien invités sera disponible après confirmation.';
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
        $db->commit();
    } catch (DomainException $erreur) {
        $db->rollBack();
        $message = $erreur->getMessage();
    } catch (Throwable $erreur) {
        $db->rollBack();
        throw $erreur;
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
$bloquees = $dateFin ? placesBloquees($db, $parkingId, $debut, $dateFin->format('Y-m-d H:i:s')) : [];
$places = $quota ? requete($db, 'SELECT * FROM places_evenement WHERE quota_id=? ORDER BY niveau,numero', [$quota['id']])->fetchAll() : [];
$parNiveau = [];
$maPlace = null;
$attribuees = 0;
foreach ($places as $place) {
    $parNiveau[$place['niveau']][$place['numero']] = $place;
    $attribuees += (int) ($place['invite'] !== null);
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

$parkingModele = new ParkingModel(nomAfficheParking($parkingId, $parking), (int) $parking['niveaux']);
$parkingCouvert = $parkingModele->getNiveaux() > 1;
require __DIR__ . '/../views/parking.php';
