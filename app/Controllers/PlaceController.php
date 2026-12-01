<?php
/**
 * Parking place discovery, owner listings, and administrator moderation.
 */
require_once __DIR__ . '/../Models/PlaceModel.php';

class PlaceController extends Controller
{
    protected string $page = 'places';

    public function index(): void
    {
        $q = trim((string) ($_GET['q'] ?? $_GET['lieu'] ?? ''));
        if (mb_strlen($q) > 100) {
            $q = mb_substr($q, 0, 100);
        }

        $dateText = trim((string) ($_GET['date'] ?? ''));
        $durationText = trim((string) ($_GET['duree'] ?? ''));
        $errors = [];
        $searchDate = null;
        $durationHours = 0;
        if ($dateText !== '' || $durationText !== '') {
            $searchDate = DateTimeImmutable::createFromFormat(
                '!d/m/Y',
                $dateText,
                new DateTimeZone(date_default_timezone_get())
            );
            $dateErrors = DateTimeImmutable::getLastErrors();
            if (!$searchDate || ($dateErrors !== false && ($dateErrors['warning_count'] || $dateErrors['error_count']))
                || $searchDate->format('d/m/Y') !== $dateText
                || $searchDate < new DateTimeImmutable('today')) {
                $errors['date'] = 'Saisissez une date valide, aujourd’hui ou ultérieure.';
                $searchDate = null;
            }
            if (!in_array($durationText, ['1', '2', '3', '4', '6', '8', '12', '24'], true)) {
                $errors['duree'] = 'Choisissez une durée valide.';
            } else {
                $durationHours = (int) $durationText;
            }
            if ($dateText === '' && !isset($errors['date'])) {
                $errors['date'] = 'Choisissez une date.';
            }
        }

        $dayStart = $searchDate?->setTime(0, 0);
        $dayEnd = $dayStart?->modify('+1 day');
        $reservationJoin = $dayStart
            ? "LEFT JOIN parking_reservations r
                 ON r.place_id = p.id AND r.status = 'confirmed'
                AND r.starts_at < :day_end AND r.ends_at > :day_start"
            : '';
        $reservationSelect = $dayStart
            ? 'r.starts_at AS reserved_start, r.ends_at AS reserved_end'
            : 'NULL AS reserved_start, NULL AS reserved_end';
        $stmt = $this->db->prepare(
            "SELECT p.*, $reservationSelect
             FROM (
                 SELECT * FROM parking_places
                 WHERE status = 'active'
                   AND (:q = '' OR title LIKE :title_q OR address LIKE :address_q OR city LIKE :city_q)
                 ORDER BY created_at DESC, id DESC
                 LIMIT 100
             ) p
             $reservationJoin
             ORDER BY p.created_at DESC, p.id DESC, reserved_start"
        );
        $wildcard = '%' . $q . '%';
        $params = ['q' => $q, 'title_q' => $wildcard, 'address_q' => $wildcard, 'city_q' => $wildcard];
        if ($dayStart && $dayEnd) {
            $params['day_start'] = $dayStart->format('Y-m-d H:i:s');
            $params['day_end'] = $dayEnd->format('Y-m-d H:i:s');
        }
        $stmt->execute($params);

        $grouped = [];
        foreach ($stmt->fetchAll() as $row) {
            $id = (int) $row['id'];
            if (!isset($grouped[$id])) {
                $grouped[$id] = ['place' => PlaceModel::fromArray($row), 'reservations' => []];
            }
            if ($row['reserved_start'] !== null) {
                $grouped[$id]['reservations'][] = [
                    'starts_at' => $row['reserved_start'],
                    'ends_at' => $row['reserved_end'],
                ];
            }
        }

        $places = [];
        foreach ($grouped as $group) {
            if ($dayStart && $dayEnd
                && !$this->hasAvailableWindow($group['reservations'], $dayStart, $dayEnd, $durationHours * 3600)) {
                continue;
            }
            $places[] = $group['place'];
        }
        if ($errors) {
            $places = [];
        }

        $this->render('front/places/index', [
            'title' => 'Places de parking',
            'currentPage' => 'places',
            'places' => $places,
            'q' => $q,
            'dateText' => $dateText,
            'durationText' => $durationText,
            'errors' => $errors,
        ]);
    }

    public function show(): void
    {
        $place = $this->findPlace((int) ($_GET['id'] ?? 0));
        if (!$place || ($place->getStatus() !== 'active'
            && $place->getOwnerId() !== (int) ($_SESSION['user_id'] ?? 0)
            && !AuthController::can('places.manage'))) {
            $this->abort(404, 'Cette place n’est pas disponible.');
        }

        $this->render('front/places/show', [
            'title' => $place->getTitle(),
            'currentPage' => 'places',
            'place' => $place,
        ]);
    }

    public function mine(): void
    {
        AuthController::requirePermission('places.publish');
        $stmt = $this->db->prepare('SELECT * FROM parking_places WHERE owner_id = :owner_id ORDER BY created_at DESC, id DESC');
        $stmt->execute(['owner_id' => (int) $_SESSION['user_id']]);
        $places = array_map([PlaceModel::class, 'fromArray'], $stmt->fetchAll());

        $this->render('front/places/mine', [
            'title' => 'Mes places',
            'currentPage' => 'places',
            'places' => $places,
        ]);
    }

    public function create(): void
    {
        AuthController::requirePermission('places.publish');
        $errors = [];
        $old = [];

        if ($this->isPost()) {
            $this->requireCsrf();
            $old = $this->placeInput($_POST);
            [$errors, $data] = $this->validatePlace($old);
            if (!$errors) {
                $stmt = $this->db->prepare(
                    "INSERT INTO parking_places (owner_id, title, description, address, city, hourly_rate, status)
                     VALUES (:owner_id, :title, :description, :address, :city, :hourly_rate, 'active')"
                );
                $stmt->execute($data + ['owner_id' => (int) $_SESSION['user_id']]);
                flash('success', 'Votre place est maintenant publiée.');
                redirect('my_places');
            }
        }

        $this->render('front/places/form', [
            'title' => 'Publier une place',
            'currentPage' => 'places',
            'mode' => 'create',
            'errors' => $errors,
            'old' => $old,
        ]);
    }

    public function edit(): void
    {
        AuthController::requirePermission('places.publish');
        $place = $this->findPlace((int) ($_GET['id'] ?? 0));
        if (!$place) {
            $this->abort(404, 'Cette place n’existe pas.');
        }
        $this->requirePlaceOwner($place);

        $errors = [];
        $old = $this->placeInput([
            'title' => $place->getTitle(),
            'description' => $place->getDescription(),
            'address' => $place->getAddress(),
            'city' => $place->getCity(),
            'hourly_rate' => number_format($place->getHourlyRate(), 3, '.', ''),
        ]);

        if ($this->isPost()) {
            $this->requireCsrf();
            $old = $this->placeInput($_POST);
            [$errors, $data] = $this->validatePlace($old);
            if (!$errors) {
                $stmt = $this->db->prepare(
                    'UPDATE parking_places
                     SET title = :title, description = :description, address = :address,
                         city = :city, hourly_rate = :hourly_rate
                     WHERE id = :id'
                );
                $stmt->execute($data + ['id' => $place->getId()]);
                flash('success', 'Les informations de votre place ont été mises à jour.');
                redirect('my_places');
            }
        }

        $this->render('front/places/form', [
            'title' => 'Modifier une place',
            'currentPage' => 'places',
            'mode' => 'edit',
            'place' => $place,
            'errors' => $errors,
            'old' => $old,
        ]);
    }

    public function toggle(): void
    {
        AuthController::requireAuth();
        if (!AuthController::can('places.publish') && !AuthController::can('places.manage')) {
            $this->abort(403, 'Vous ne pouvez pas gérer les annonces de places.');
        }
        $this->requirePost();
        $this->requireCsrf();
        $place = $this->findPlace((int) ($_POST['id'] ?? 0));
        if (!$place) {
            $this->abort(404, 'Cette place n’existe pas.');
        }
        $this->requirePlaceOwner($place);

        $newStatus = $place->getStatus() === 'active' ? 'inactive' : 'active';
        $stmt = $this->db->prepare('UPDATE parking_places SET status = :status WHERE id = :id');
        $stmt->execute(['status' => $newStatus, 'id' => $place->getId()]);
        flash('success', $newStatus === 'active' ? 'Votre place est de nouveau publiée.' : 'Votre place a été désactivée.');

        if (AuthController::can('places.manage') && ($_POST['back'] ?? '') === 'admin_places') {
            redirect('admin_places');
        }
        redirect('my_places');
    }

    public function adminIndex(): void
    {
        AuthController::requirePermission('places.manage');
        $stmt = $this->db->query(
            'SELECT p.*, CONCAT(u.prenom, \' \', u.nom) AS owner_name,
                    (SELECT COUNT(*) FROM parking_reservations r
                     WHERE r.place_id = p.id AND r.status = \'confirmed\') AS reservation_count
             FROM parking_places p
             INNER JOIN users u ON u.id = p.owner_id
             ORDER BY p.created_at DESC, p.id DESC'
        );
        $places = array_map([PlaceModel::class, 'fromArray'], $stmt->fetchAll());

        $this->render('back/places/index', [
            'title' => 'Gestion des places',
            'currentPage' => 'admin_places',
            'places' => $places,
        ], 'admin');
    }

    private function findPlace(int $id): ?PlaceModel
    {
        if ($id < 1) {
            return null;
        }
        $stmt = $this->db->prepare('SELECT * FROM parking_places WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? PlaceModel::fromArray($row) : null;
    }

    private function hasAvailableWindow(array $reservations, DateTimeImmutable $dayStart, DateTimeImmutable $dayEnd, int $durationSeconds): bool
    {
        usort($reservations, static fn(array $a, array $b): int => strcmp($a['starts_at'], $b['starts_at']));
        $dayStartTimestamp = $dayStart->getTimestamp();
        $dayEndTimestamp = $dayEnd->getTimestamp();
        $nextAvailable = $dayStartTimestamp;

        foreach ($reservations as $reservation) {
            $reservedStart = max($dayStartTimestamp, strtotime($reservation['starts_at']));
            $reservedEnd = min($dayEndTimestamp, strtotime($reservation['ends_at']));
            if ($reservedStart - $nextAvailable >= $durationSeconds) {
                return true;
            }
            $nextAvailable = max($nextAvailable, $reservedEnd);
        }

        return $dayEndTimestamp - $nextAvailable >= $durationSeconds;
    }

    private function requirePlaceOwner(PlaceModel $place): void
    {
        if ($place->getOwnerId() !== (int) ($_SESSION['user_id'] ?? 0)
            && !AuthController::can('places.manage')) {
            $this->abort(403, 'Vous ne pouvez pas gérer cette place.');
        }
    }

    private function placeInput(array $input): array
    {
        return [
            'title' => trim((string) ($input['title'] ?? '')),
            'description' => trim((string) ($input['description'] ?? '')),
            'address' => trim((string) ($input['address'] ?? '')),
            'city' => trim((string) ($input['city'] ?? '')),
            'hourly_rate' => trim(str_replace(',', '.', (string) ($input['hourly_rate'] ?? ''))),
        ];
    }

    private function validatePlace(array $input): array
    {
        $errors = [];
        if (mb_strlen($input['title']) < 3 || mb_strlen($input['title']) > 100) {
            $errors['title'] = 'Le titre doit contenir entre 3 et 100 caractères.';
        }
        if ($input['description'] === '' || mb_strlen($input['description']) > 5000) {
            $errors['description'] = 'La description est obligatoire (5 000 caractères maximum).';
        }
        if (mb_strlen($input['address']) < 5 || mb_strlen($input['address']) > 255) {
            $errors['address'] = 'L’adresse doit contenir entre 5 et 255 caractères.';
        }
        if (mb_strlen($input['city']) < 2 || mb_strlen($input['city']) > 100) {
            $errors['city'] = 'La ville doit contenir entre 2 et 100 caractères.';
        }
        if (!preg_match('/^\d{1,5}(?:\.\d{1,3})?$/', $input['hourly_rate'])
            || (float) $input['hourly_rate'] <= 0) {
            $errors['hourly_rate'] = 'Saisissez un tarif positif, avec au plus trois décimales.';
        }

        if ($errors) {
            return [$errors, []];
        }
        return [$errors, [
            'title' => $input['title'],
            'description' => $input['description'],
            'address' => $input['address'],
            'city' => $input['city'],
            'hourly_rate' => number_format((float) $input['hourly_rate'], 3, '.', ''),
        ]];
    }
}
