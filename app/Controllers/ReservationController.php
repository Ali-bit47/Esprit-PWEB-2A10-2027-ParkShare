<?php

class ReservationController extends Controller
{
    protected string $page = 'reservations';

    public function form(): void
    {
        AuthController::requirePermission('reservations.make');
        $parking = $this->parkingOr404((int) ($_GET['id'] ?? 0));
        $slot = ReservationModel::creneau($_GET);
        $this->renderForm($parking, $slot, [], ReservationModel::coordonnees((int) $_SESSION['user_id']));
    }

    public function store(): void
    {
        AuthController::requirePermission('reservations.make');
        $this->requirePost();
        $this->requireCsrf();

        $parking = $this->parkingOr404((int) ($_POST['parking_id'] ?? 0));
        $slot = ReservationModel::creneau($_POST);
        [$errors, $data] = ReservationModel::validate($_POST);
        $errors += $slot['errors'];

        if ($errors) {
            $this->renderForm($parking, $slot, $errors, [
                'nom_client' => $data['nom'], 'email' => $data['email'], 'telephone' => $data['telephone'], 'plaque' => $data['plaque'],
            ]);
            return;
        }

        try {
            $ref = ReservationModel::book($parking, $data['place_id'], $slot['debut'], $slot['fin'], (int) $_SESSION['user_id'], $data);
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
            redirect('reservation_new', ['id' => $parking->getId(), 'date' => $slot['date'], 'heure' => $slot['heure'], 'duree' => $slot['duree']]);
        }
        flash('success', 'Réservation confirmée !');
        redirect('reservation_show', ['ref' => $ref]);
    }

    public function show(): void
    {
        AuthController::requireAuth();
        $r = $this->loadAllowed((string) ($_GET['ref'] ?? ''));
        $isClient = $r->getUserId() === (int) $_SESSION['user_id'];
        $qr = null;
        if ($isClient && $r->hasQr()) {
            $qr = QrCode::svg($this->absoluteUrl('reservation_scan', ['ref' => $r->getReference()]));
        }
        $this->render('front/reservations/show', [
            'title' => 'Réservation ' . $r->getShortRef(), 'currentPage' => can('places.manage') ? 'admin_places' : 'reservations',
            'r' => $r, 'parking' => PlaceModel::find($r->getParkingId()),
            'canCancel' => $r->canCancel(), 'qr' => $qr, 'canScan' => $this->canScan($r),
            'canEdit' => $r->isEditableBy((int) $_SESSION['user_id'], can('places.manage')),
            'canDelete' => $r->isDeletableBy((int) $_SESSION['user_id'], can('places.manage')),
        ], can('backoffice') ? 'admin' : 'front');
    }

    public function edit(): void
    {
        AuthController::requireAuth();
        $r = $this->loadAllowed((string) ($this->isPost() ? ($_POST['ref'] ?? '') : ($_GET['ref'] ?? '')));
        $admin = can('places.manage');
        if (!$r->isEditableBy((int) $_SESSION['user_id'], $admin)) {
            flash('error', 'Cette réservation ne peut plus être modifiée.');
            redirect('reservation_show', ['ref' => $r->getReference()]);
        }

        $started = $r->hasStarted();
        $debut = new DateTimeImmutable($r->getDebut(), ReservationModel::tz());
        $slot = [
            'debut' => $debut, 'fin' => $debut->modify('+' . $r->getDureeHeures() . ' hours'), 'date' => $debut->format('d/m/Y'),
            'heure' => $debut->format('H:i'), 'duree' => $r->getDureeHeures(), 'errors' => [],
        ];
        $old = ['nom_client' => $r->getNomClient(), 'email' => $r->getEmail(), 'telephone' => $r->getTelephone(), 'plaque' => $r->getPlaque()];
        $errors = [];

        if ($this->isPost()) {
            $this->requireCsrf();
            [$errors, $data] = ReservationModel::validate(['place_id' => $r->getPlaceId()] + $_POST);
            if (!$started) {
                $slot = ReservationModel::creneau($_POST);
                $errors += $slot['errors'];
            }
            $old = ['nom_client' => $data['nom'], 'email' => $data['email'], 'telephone' => $data['telephone'], 'plaque' => $data['plaque']];
            if (!$errors) {
                try {
                    ReservationModel::modifier($r, $started ? null : $slot['debut'], $started ? null : $slot['fin'], $data);
                    flash('success', 'Réservation modifiée.');
                    redirect('reservation_show', ['ref' => $r->getReference()]);
                } catch (RuntimeException $e) {
                    $errors['date'] = $e->getMessage();
                }
            }
        }

        $this->render('front/reservations/edit', [
            'title' => 'Modifier la réservation ' . $r->getShortRef(), 'currentPage' => $admin ? 'admin_places' : 'reservations',
            'r' => $r, 'slot' => $slot, 'old' => $old, 'errors' => $errors, 'started' => $started,
            'durees' => ReservationModel::DUREES, 'times' => $this->timeChoices($slot['heure']),
            'extraScripts' => ['js/places-forms.js'],
        ], can('backoffice') ? 'admin' : 'front');
    }

    public function delete(): void
    {
        AuthController::requireAuth();
        $this->requirePost();
        $this->requireCsrf();
        $r = $this->loadAllowed((string) ($_POST['ref'] ?? ''));
        $admin = can('places.manage');
        if (!$r->isDeletableBy((int) $_SESSION['user_id'], $admin)) {
            flash('error', 'Une réservation en cours ne peut pas être supprimée : annulez-la d’abord.');
            redirect('reservation_show', ['ref' => $r->getReference()]);
        }
        ReservationModel::supprimer($r->getId());
        flash('success', 'Réservation supprimée.');
        redirect($admin ? 'admin_reservations' : 'reservations');
    }

    public function scan(): void
    {
        AuthController::requireAuth();
        $r = ReservationModel::findByRef((string) ($_GET['ref'] ?? ''));
        if ($r === null) {
            $this->abort(404, 'Cette réservation n’existe pas.');
        }
        if (!$this->canScan($r)) {
            if ($r->getUserId() === (int) $_SESSION['user_id']) {
                redirect('reservation_show', ['ref' => $r->getReference()]);
            }
            $this->abort(403, 'Seul le propriétaire du parking peut valider une arrivée.');
        }
        $this->render('front/reservations/scan', [
            'title' => 'Valider une arrivée', 'currentPage' => can('places.manage') ? 'admin_places' : 'reservations',
            'r' => $r, 'etat' => $r->getEtatArrivee(),
        ], can('backoffice') ? 'admin' : 'front');
    }

    public function arrival(): void
    {
        AuthController::requireAuth();
        $this->requirePost();
        $this->requireCsrf();
        $r = ReservationModel::findByRef((string) ($_POST['ref'] ?? ''));
        if ($r === null) {
            $this->abort(404, 'Cette réservation n’existe pas.');
        }
        if (!$this->canScan($r)) {
            $this->abort(403, 'Seul le propriétaire du parking peut valider une arrivée.');
        }
        if (ReservationModel::validerArrivee($r->getId())) {
            flash('success', 'Arrivée validée : le client peut entrer.');
        } else {
            flash('error', $r->getMessageRefus());
        }
        redirect('reservation_scan', ['ref' => $r->getReference()]);
    }

    public function check(): void
    {
        AuthController::requireAuth();
        $this->requirePost();
        $this->requireCsrf();
        if (!can('places.publish') && !can('places.manage')) {
            $this->abort(403, 'Seul le propriétaire du parking peut valider une arrivée.');
        }
        $ref = ReservationModel::referenceFromCode(is_string($_POST['code'] ?? null) ? $_POST['code'] : '');
        $r = $ref !== null ? ReservationModel::findByRef($ref) : null;
        if ($r === null || !$this->canScan($r)) {
            flash('error', 'Code inconnu : vérifiez les 16 caractères du code sous le QR code du client.');
            redirect(can('places.manage') ? 'admin_reservations' : 'reservations_recues');
        }
        redirect('reservation_scan', ['ref' => $r->getReference()]);
    }

    public function cancel(): void
    {
        AuthController::requireAuth();
        $this->requirePost();
        $this->requireCsrf();
        $r = $this->loadAllowed((string) ($_POST['ref'] ?? ''));
        ReservationModel::cancel($r->getId())
            ? flash('success', 'Réservation annulée. La place est de nouveau disponible.')
            : flash('error', 'Cette réservation ne peut plus être annulée.');
        redirect('reservation_show', ['ref' => $r->getReference()]);
    }

    public function mine(): void
    {
        AuthController::requireAuth();
        $this->render('front/reservations/mine', [
            'title' => 'Mes réservations', 'currentPage' => 'reservations',
            'reservations' => ReservationModel::forUser((int) $_SESSION['user_id']),
            'me' => (int) $_SESSION['user_id'], 'isAdmin' => can('places.manage'),
        ]);
    }

    public function received(): void
    {
        AuthController::requirePermission('places.publish');
        $this->render('front/reservations/received', [
            'title' => 'Réservations reçues', 'currentPage' => 'reservations', 'layout' => 'front', 'showOwner' => false,
            'reservations' => ReservationModel::forOwner((int) $_SESSION['user_id']), 'me' => (int) $_SESSION['user_id'], 'isAdmin' => false,
            'extraScripts' => ['js/places-forms.js'],
        ]);
    }

    public function admin(): void
    {
        AuthController::requirePermission('places.manage');
        $this->render('front/reservations/received', [
            'title' => 'Réservations de parking', 'currentPage' => 'admin_places', 'layout' => 'admin', 'showOwner' => true,
            'reservations' => ReservationModel::all(), 'me' => (int) $_SESSION['user_id'], 'isAdmin' => true,
            'extraScripts' => ['js/places-forms.js'],
        ], 'admin');
    }

    private function renderForm(PlaceModel $parking, array $slot, array $errors, array $old): void
    {
        $plan = null;
        if ($parking->hasPlan() && $slot['debut'] !== null && !isset($slot['errors']['date'], $slot['errors']['heure'])) {
            $plan = PlanModel::cells($parking, $slot['debut']->format('Y-m-d H:i:s'), $slot['fin']->format('Y-m-d H:i:s'));
        }
        $this->render('front/reservations/form', [
            'title' => 'Réserver · ' . $parking->getNom(), 'currentPage' => 'home',
            'parking' => $parking, 'slot' => $slot, 'plan' => $plan, 'errors' => $errors, 'old' => $old,
            'durees' => ReservationModel::DUREES, 'times' => $this->timeChoices($slot['heure']),
            'extraScripts' => ['js/places-forms.js', 'js/places-seats.js'],
        ]);
    }

    private function timeChoices(string $selected): array
    {
        $times = [];
        for ($h = 0; $h < 24; $h++) {
            foreach (['00', '30'] as $m) {
                $times[] = sprintf('%02d:%s', $h, $m);
            }
        }
        if (!in_array($selected, $times, true) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $selected)) {
            $times[] = $selected;
            sort($times);
        }
        return $times;
    }

    private function loadAllowed(string $ref): ReservationModel
    {
        $m = ReservationModel::findByRef($ref);
        if ($m === null) {
            $this->abort(404, 'Cette réservation n’existe pas.');
        }
        $me = (int) $_SESSION['user_id'];
        if (!$m->isVisibleBy($me, can('places.manage'))) {
            $this->abort(403, 'Cette réservation ne vous concerne pas.');
        }
        return $m;
    }

    private function canScan(ReservationModel $r): bool
    {
        return $r->isScannableBy((int) $_SESSION['user_id'], can('places.manage'));
    }

    private function absoluteUrl(string $action, array $params): string
    {
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
        if (!preg_match('/^[A-Za-z0-9.\-]+(:\d{1,5})?$/', $host)) {
            $host = 'localhost';
        }
        $dir = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
        return ($https ? 'https' : 'http') . '://' . $host . $dir . '/' . url($action, $params);
    }

    private function parkingOr404(int $id): PlaceModel
    {
        $p = $id > 0 ? PlaceModel::find($id) : null;
        if ($p === null) {
            $this->abort(404, 'Ce parking n’existe pas.');
        }
        return $p;
    }
}
