<?php
/**
 * Parking-only reservations. Event reservations are handled by their own module.
 */
require_once __DIR__ . '/../Models/PlaceModel.php';
require_once __DIR__ . '/../Models/ReservationModel.php';

class ReservationController extends Controller
{
    protected string $page = 'reservations';

    public function index(): void
    {
        AuthController::requirePermission('reservations.make');
        $stmt = $this->db->prepare(
            'SELECT r.*, p.title AS place_title, p.address, p.city
             FROM parking_reservations r
             INNER JOIN parking_places p ON p.id = r.place_id
             WHERE r.user_id = :user_id
             ORDER BY r.starts_at DESC, r.id DESC'
        );
        $stmt->execute(['user_id' => (int) $_SESSION['user_id']]);
        $reservations = array_map([ReservationModel::class, 'fromArray'], $stmt->fetchAll());

        $this->render('front/reservations/index', [
            'title' => 'Mes réservations de parking',
            'currentPage' => 'reservations',
            'reservations' => $reservations,
        ]);
    }

    public function create(): void
    {
        AuthController::requirePermission('reservations.make');
        $place = $this->findActivePlace((int) ($_GET['place_id'] ?? $_POST['place_id'] ?? 0));
        if (!$place) {
            $this->abort(404, 'Cette place n’est pas disponible à la réservation.');
        }

        $errors = [];
        $old = ['starts_at' => '', 'ends_at' => ''];
        if ($this->isPost()) {
            $this->requireCsrf();
            $old = [
                'starts_at' => trim((string) ($_POST['starts_at'] ?? '')),
                'ends_at' => trim((string) ($_POST['ends_at'] ?? '')),
            ];
            [$errors, $startsAt, $endsAt] = $this->validatePeriod($old);
            if (!$errors && $place->getOwnerId() === (int) $_SESSION['user_id']) {
                $errors['_global'] = 'Vous ne pouvez pas réserver votre propre place.';
            }

            if (!$errors) {
                $userId = (int) $_SESSION['user_id'];
                $this->db->beginTransaction();
                try {
                    $lock = $this->db->prepare(
                        'SELECT owner_id, status, hourly_rate FROM parking_places WHERE id = :id FOR UPDATE'
                    );
                    $lock->execute(['id' => $place->getId()]);
                    $lockedPlace = $lock->fetch();

                    if (!$lockedPlace || $lockedPlace['status'] !== 'active') {
                        $this->db->rollBack();
                        $errors['_global'] = 'Cette place n’est plus disponible.';
                    } elseif ((int) $lockedPlace['owner_id'] === $userId) {
                        $this->db->rollBack();
                        $errors['_global'] = 'Vous ne pouvez pas réserver votre propre place.';
                    } else {
                        $conflict = $this->db->prepare(
                            "SELECT id FROM parking_reservations
                             WHERE place_id = :place_id AND status = 'confirmed'
                               AND starts_at < :ends_at AND ends_at > :starts_at
                             LIMIT 1"
                        );
                        $conflict->execute([
                            'place_id' => $place->getId(),
                            'starts_at' => $startsAt,
                            'ends_at' => $endsAt,
                        ]);

                        if ($conflict->fetch()) {
                            $this->db->rollBack();
                            $errors['_global'] = 'Cette place est déjà réservée sur tout ou partie de cette période.';
                        } else {
                            $durationHours = (strtotime($endsAt) - strtotime($startsAt)) / 3600;
                            $price = round((float) $lockedPlace['hourly_rate'] * $durationHours, 3);
                            $insert = $this->db->prepare(
                                "INSERT INTO parking_reservations
                                    (place_id, user_id, starts_at, ends_at, total_price, status)
                                 VALUES (:place_id, :user_id, :starts_at, :ends_at, :total_price, 'confirmed')"
                            );
                            $insert->execute([
                                'place_id' => $place->getId(),
                                'user_id' => $userId,
                                'starts_at' => $startsAt,
                                'ends_at' => $endsAt,
                                'total_price' => number_format($price, 3, '.', ''),
                            ]);
                            $this->db->commit();
                            flash('success', 'Votre réservation de parking est confirmée.');
                            redirect('reservations');
                        }
                    }
                } catch (Throwable $exception) {
                    if ($this->db->inTransaction()) {
                        $this->db->rollBack();
                    }
                    throw $exception;
                }
            }
        }

        $this->render('front/reservations/form', [
            'title' => 'Réserver une place',
            'currentPage' => 'reservations',
            'place' => $place,
            'errors' => $errors,
            'old' => $old,
        ]);
    }

    public function cancel(): void
    {
        AuthController::requirePermission('reservations.make');
        $this->requirePost();
        $this->requireCsrf();
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $this->db->prepare('SELECT user_id, starts_at, status FROM parking_reservations WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $reservation = $stmt->fetch();
        if (!$reservation) {
            $this->abort(404, 'Cette réservation n’existe pas.');
        }
        if ((int) $reservation['user_id'] !== (int) $_SESSION['user_id']) {
            $this->abort(403, 'Vous ne pouvez pas annuler cette réservation.');
        }

        if ($reservation['status'] !== 'confirmed' || strtotime($reservation['starts_at']) <= time()) {
            flash('error', 'Cette réservation ne peut plus être annulée.');
        } else {
            $update = $this->db->prepare(
                "UPDATE parking_reservations SET status = 'cancelled'
                 WHERE id = :id AND user_id = :user_id AND status = 'confirmed' AND starts_at > NOW()"
            );
            $update->execute(['id' => $id, 'user_id' => (int) $_SESSION['user_id']]);
            flash(
                $update->rowCount() === 1 ? 'success' : 'error',
                $update->rowCount() === 1 ? 'Votre réservation a été annulée.' : 'Cette réservation ne peut plus être annulée.'
            );
        }
        redirect('reservations');
    }

    private function findActivePlace(int $id): ?PlaceModel
    {
        if ($id < 1) {
            return null;
        }
        $stmt = $this->db->prepare("SELECT * FROM parking_places WHERE id = :id AND status = 'active' LIMIT 1");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? PlaceModel::fromArray($row) : null;
    }

    private function validatePeriod(array $period): array
    {
        $errors = [];
        $startsAt = $this->parseDateTime($period['starts_at']);
        $endsAt = $this->parseDateTime($period['ends_at']);

        if (!$startsAt || $startsAt->getTimestamp() <= time()) {
            $errors['starts_at'] = 'Choisissez une date et une heure futures.';
        }
        if (!$endsAt) {
            $errors['ends_at'] = 'Saisissez une date et une heure valides.';
        }
        if ($startsAt && $endsAt) {
            $duration = $endsAt->getTimestamp() - $startsAt->getTimestamp();
            if ($duration < 1800 || $duration > 86400) {
                $errors['ends_at'] = 'La durée doit être comprise entre 30 minutes et 24 heures.';
            }
        }
        if ($errors) {
            return [$errors, '', ''];
        }

        return [$errors, $startsAt->format('Y-m-d H:i:s'), $endsAt->format('Y-m-d H:i:s')];
    }

    private function parseDateTime(string $value): ?DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat(
            '!Y-m-d\TH:i',
            $value,
            new DateTimeZone(date_default_timezone_get())
        );
        $dateErrors = DateTimeImmutable::getLastErrors();
        if (!$date || ($dateErrors !== false && ($dateErrors['warning_count'] || $dateErrors['error_count']))
            || $date->format('Y-m-d\TH:i') !== $value) {
            return null;
        }
        return $date;
    }
}
