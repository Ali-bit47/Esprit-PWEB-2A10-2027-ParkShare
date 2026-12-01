<?php
/**
 * Réservations propres aux événements, isolées des réservations de parking.
 */
class ReservationEvenementController extends Controller
{
    protected string $page = 'reservations_evenements';

    public function index(): void
    {
        AuthController::requireAuth();
        $stmt = $this->db->prepare(
            'SELECT r.*, e.titre AS evenement_titre, e.date_debut AS evenement_date
             FROM reservations_evenements r
             INNER JOIN evenements e ON e.id = r.evenement_id
             WHERE r.user_id = :user_id
             ORDER BY r.date_reservation DESC'
        );
        $stmt->execute(['user_id' => (int) $_SESSION['user_id']]);
        $this->render('front/evenements/reservations', [
            'title' => 'Mes réservations d’événements',
            'reservations' => array_map([ReservationEvenementModel::class, 'fromArray'], $stmt->fetchAll()),
        ]);
    }

    public function reserve(): void
    {
        AuthController::requirePermission('evenements.reserve');
        $this->requirePost();
        $this->requireCsrf();

        $eventId = (int) ($_POST['evenement_id'] ?? 0);
        if ($eventId < 1) {
            $this->abort(404, 'Cet événement n’existe pas.');
        }

        $this->db->beginTransaction();
        $stmt = $this->db->prepare('SELECT id, statut, date_debut, capacite FROM evenements WHERE id = :id FOR UPDATE');
        $stmt->execute(['id' => $eventId]);
        $event = $stmt->fetch();
        if (!$event) {
            $this->db->rollBack();
            $this->abort(404, 'Cet événement n’existe pas.');
        }
        if ($event['statut'] !== 'publie' || strtotime($event['date_debut']) <= time()) {
            $this->db->rollBack();
            flash('error', 'Les réservations pour cet événement ne sont plus disponibles.');
            redirect('evenement_show', ['id' => $eventId]);
        }

        $userId = (int) $_SESSION['user_id'];
        $stmt = $this->db->prepare(
            'SELECT id, statut FROM reservations_evenements WHERE evenement_id = :event_id AND user_id = :user_id'
        );
        $stmt->execute(['event_id' => $eventId, 'user_id' => $userId]);
        $existing = $stmt->fetch();
        if ($existing && $existing['statut'] === 'confirmee') {
            $this->db->rollBack();
            flash('info', 'Vous avez déjà réservé cet événement.');
            redirect('evenement_show', ['id' => $eventId]);
        }

        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM reservations_evenements
             WHERE evenement_id = :event_id AND statut = 'confirmee'"
        );
        $stmt->execute(['event_id' => $eventId]);
        if ((int) $stmt->fetchColumn() >= (int) $event['capacite']) {
            $this->db->rollBack();
            flash('error', 'Cet événement affiche complet.');
            redirect('evenement_show', ['id' => $eventId]);
        }

        $stmt = $this->db->prepare(
            "INSERT INTO reservations_evenements (evenement_id, user_id, statut)
             VALUES (:event_id, :user_id, 'confirmee')
             ON DUPLICATE KEY UPDATE statut = 'confirmee', date_reservation = CURRENT_TIMESTAMP"
        );
        $stmt->execute(['event_id' => $eventId, 'user_id' => $userId]);
        $this->db->commit();

        flash('success', 'Votre réservation est confirmée.');
        redirect('evenement_show', ['id' => $eventId]);
    }

    public function cancel(): void
    {
        AuthController::requireAuth();
        $this->requirePost();
        $this->requireCsrf();

        $reservationId = (int) ($_POST['reservation_id'] ?? 0);
        $stmt = $this->db->prepare(
            'SELECT r.evenement_id, r.statut, e.date_debut
             FROM reservations_evenements r
             INNER JOIN evenements e ON e.id = r.evenement_id
             WHERE r.id = :id AND r.user_id = :user_id LIMIT 1'
        );
        $stmt->execute(['id' => $reservationId, 'user_id' => (int) $_SESSION['user_id']]);
        $reservation = $stmt->fetch();
        if (!$reservation) {
            $this->abort(404, 'Cette réservation n’existe pas.');
        }
        if ($reservation['statut'] !== 'confirmee' || strtotime($reservation['date_debut']) <= time()) {
            flash('error', 'Cette réservation ne peut plus être annulée.');
        } else {
            $stmt = $this->db->prepare(
                "UPDATE reservations_evenements SET statut = 'annulee'
                 WHERE id = :id AND user_id = :user_id AND statut = 'confirmee'"
            );
            $stmt->execute(['id' => $reservationId, 'user_id' => (int) $_SESSION['user_id']]);
            flash('success', 'Votre réservation a été annulée.');
        }
        redirect('reservations_evenements');
    }

    public function adminIndex(): void
    {
        AuthController::requirePermission('evenements.manage');
        $stmt = $this->db->query(
            'SELECT r.*, e.titre AS evenement_titre, e.date_debut AS evenement_date,
                    u.prenom, u.nom, u.email
             FROM reservations_evenements r
             INNER JOIN evenements e ON e.id = r.evenement_id
             INNER JOIN users u ON u.id = r.user_id
             ORDER BY r.date_reservation DESC'
        );
        $this->render('back/evenements/reservations', [
            'title' => 'Réservations d’événements',
            'reservations' => array_map([ReservationEvenementModel::class, 'fromArray'], $stmt->fetchAll()),
        ], 'admin');
    }

    public function adminCancel(): void
    {
        AuthController::requirePermission('evenements.manage');
        $this->requirePost();
        $this->requireCsrf();

        $reservationId = (int) ($_POST['reservation_id'] ?? 0);
        $stmt = $this->db->prepare(
            'SELECT id, statut FROM reservations_evenements WHERE id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $reservationId]);
        $reservation = $stmt->fetch();
        if (!$reservation) {
            $this->abort(404, 'Cette réservation n’existe pas.');
        }
        if ($reservation['statut'] === 'confirmee') {
            $stmt = $this->db->prepare(
                "UPDATE reservations_evenements SET statut = 'annulee'
                 WHERE id = :id AND statut = 'confirmee'"
            );
            $stmt->execute(['id' => $reservationId]);
            flash('success', 'La réservation a été annulée.');
        } else {
            flash('info', 'Cette réservation est déjà annulée.');
        }
        redirect('admin_reservations_evenements');
    }
}
