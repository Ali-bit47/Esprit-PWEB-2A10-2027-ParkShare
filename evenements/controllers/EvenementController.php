<?php

declare(strict_types=1);

require __DIR__ . '/../config/bootstrap.php';
require __DIR__ . '/../views/helpers.php';
final class EvenementController
{
    public static function executerAction(PDO $db, string $profil, string $action, int $id): ?string
    {
        return match (true) {
            $profil === 'Admin' && $action === 'enregistrer' => enregistrer($db, $id, $_POST, $_FILES['image_fichier'] ?? []),
            $profil !== 'Admin' && $action === 'proposer' => enregistrer($db, 0, $_POST, $_FILES['image_fichier'] ?? [], $profil),
            $profil === 'Admin' && $action === 'confirmer-evenement' => confirmerEvenement($db, $id),
            $profil === 'Admin' && $action === 'supprimer' => supprimer($db, $id, ($_POST['confirme'] ?? '') === '1'),
            $profil === 'Admin' && $action === 'retirer' => retirerParticipant($db, $id, (int) ($_POST['reservation_id'] ?? 0)),
            $profil !== 'Admin' && in_array($action, ['reserver', 'attendre'], true) => reserver($db, $id, $profil, $action === 'attendre', $_POST),
            $profil !== 'Admin' && $action === 'annuler' => annuler($db, $id, $profil),
            default => throw new DomainException('Action indisponible pour ce profil.'),
        };
    }
}

session_start();
$db = connexion();
$_SESSION['jeton'] ??= bin2hex(random_bytes(16));
$profil = $_SESSION['profil'] ?? 'Amina';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['jeton'], (string) ($_POST['jeton'] ?? ''))) {
        http_response_code(403);
        exit('Actualisez la page et réessayez.');
    }
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $vers = in_array($action, ['reserver', 'attendre'], true) ? 'index.php?page=evenements' : 'index.php';
    try {
        if ($action === 'profil') {
            $choix = $_POST['profil'] ?? '';
            if (in_array($choix, ['Admin', 'Amina', 'Youssef'], true)) {
                $_SESSION['profil'] = $choix;
            }
        } else {
            if ($action === 'retirer' && $profil === 'Admin') {
                $vers .= '?page=participants&id=' . $id;
            }
            $db->beginTransaction();
            try {
                if ($id) {
                    requete($db, 'SELECT id FROM evenements WHERE id = ? FOR UPDATE', [$id])->fetchColumn();
                }
                $resultat = EvenementController::executerAction($db, $profil, $action, $id);
                if ($action === 'proposer' || ($action === 'enregistrer' && (!$id || isset($_POST['voir_plan'])))) {
                    $vers = 'parking.php?id=' . ($id ?: $db->lastInsertId());
                }
                $db->commit();
            } catch (Throwable $erreur) {
                $db->rollBack();
                throw $erreur;
            }
            $_SESSION['message'] = [true, match ($action) {
                'enregistrer' => 'Événement enregistré.',
                'proposer' => 'Proposition envoyée à l’administration.',
                'confirmer-evenement' => 'Événement confirmé et publié.',
                'supprimer' => 'Événement supprimé.',
                'reserver', 'attendre' => $resultat,
                'annuler', 'retirer' => 'Réservation annulée.',
            }];
            if ($action === 'annuler') {
                $vers .= '?page=reservations';
            }
        }
    } catch (DomainException $erreur) {
        $_SESSION['message'] = [false, $erreur->getMessage()];
        if (in_array($action, ['reserver', 'attendre'], true)) {
            $_SESSION['saisie_reservation'] = array_intersect_key($_POST, array_flip(['prenom','nom','telephone','quantite']));
            $vers = 'index.php?page=detail&id=' . $id;
        }
        if (in_array($action, ['enregistrer', 'proposer'], true)) {
            $_SESSION['saisie'] = array_intersect_key($_POST, array_flip(['titre', 'lieu', 'date', 'heure', 'date_fin', 'heure_fin', 'parking_propose', 'localite_id', 'capacite', 'statut', 'image_url']));
            $vers .= $action === 'proposer' ? '?page=proposer' : '?page=form&id=' . $id;
        }
    }
    header('Location: ' . $vers, true, 303);
    exit;
}

$message = $_SESSION['message'] ?? null;
$saisie = $_SESSION['saisie'] ?? [];
$saisieReservation = $_SESSION['saisie_reservation'] ?? [];
unset($_SESSION['saisie_reservation']);
unset($_SESSION['message'], $_SESSION['saisie']);
$page = $_GET['page'] ?? '';
$id = (int) ($_GET['id'] ?? 0);
$admin = $profil === 'Admin';
$listeDemandee = ($admin && $page === '') || (!$admin && in_array($page, ['evenements','mes-propositions'], true));
$events = $listeDemandee ? array_map('evenementDepuisLigne', evenements($db)) : [];
$mesStatuts = !$admin && in_array($page, ['evenements','detail'], true)
    ? requete($db, 'SELECT evenement_id, statut FROM reservations WHERE participant=?', [$profil])->fetchAll(PDO::FETCH_KEY_PAIR)
    : [];
$event = $id ? (evenements($db, $id)[0] ?? null) : null;
$q = trim((string) ($_GET['q'] ?? ''));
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

$quotaExistant = $admin && $page === 'form' && $id
    && (bool) requete($db, 'SELECT id FROM quotas_parking WHERE evenement_id=?', [$id])->fetchColumn();
$participants = $admin && $page === 'participants' && $event ? array_map('reservationDepuisLigne', participantsEvenement($db, $id)) : [];
$reservations = !$admin && $page === 'reservations' ? reservationsParticipant($db, $profil) : [];
require __DIR__ . '/../views/evenements.php';
