<?php

class PlaceController extends Controller
{
    use AllowsMap;

    protected string $page = 'home';

    public function index(): void
    {
        $this->allowMap();

        $lieu = trim((string) (is_scalar($_GET['lieu'] ?? null) ? $_GET['lieu'] : ''));
        $errors = [];
        if ($lieu !== '' && (mb_strlen($lieu) > 100 || !preg_match("/^[\p{L}\p{N} '’\-,.]+$/u", $lieu))) {
            $errors['lieu'] = 'Lieu invalide (100 caractères max : lettres, chiffres et ponctuation simple).';
        }

        $slot = ReservationModel::creneau($_GET);
        $errors += $slot['errors'];

        $tri = ($_GET['tri'] ?? 'prix') === 'distance' ? 'distance' : 'prix';
        $filters = $this->readFilters();
        $nbFilters = count($filters['types']) + (int) $filters['couvert'] + (int) $filters['garde'] + ($filters['prix_max'] !== null ? 1 : 0);
        $userPoint = $this->readPoint($_GET['lat'] ?? null, $_GET['lng'] ?? null);

        $results = [];
        if (!$errors) {
            $results = PlaceModel::search(
                $lieu, $slot['debut']->format('Y-m-d H:i:s'), $slot['fin']->format('Y-m-d H:i:s'), $filters, $tri, $userPoint
            );
        }

        $this->render('front/places/index', [
            'title' => 'Trouver une place', 'currentPage' => 'home',
            'lieu' => $lieu, 'slot' => $slot, 'errors' => $errors, 'results' => $results,
            'tri' => $tri, 'filters' => $filters, 'nbFilters' => $nbFilters,
            'durees' => ReservationModel::DUREES, 'userPoint' => $userPoint, 'showDistance' => $tri === 'distance' || $userPoint !== null,
            'extraScripts' => ['js/places-forms.js', 'js/places-map.js'],
        ]);
    }

    public function mine(): void
    {
        $this->requireManager();
        $this->listPage($this->ownerScope());
    }

    public function admin(): void
    {
        AuthController::requirePermission('places.manage');
        $this->listPage(null);
    }

    public function create(): void
    {
        $this->requireManager();
        $this->handleForm(null);
    }

    public function edit(): void
    {
        $this->requireManager();
        $this->handleForm($this->loadOwned());
    }

    public function delete(): void
    {
        $this->requireManager();
        $this->requirePost();
        $this->requireCsrf();
        $parking = $this->loadOwned((int) ($_POST['id'] ?? 0));
        PlaceModel::remove($parking->getId());
        PhotoModel::delete($parking->getPhoto());
        flash('success', 'Parking supprimé (ses places et ses réservations aussi).');
        redirect($this->listAction());
    }

    public function plan(): void
    {
        $this->requireManager();
        $parking = $this->loadOwned();
        $errors = [];
        $plan = PlanModel::load($parking);

        if ($this->isPost()) {
            $this->requireCsrfOrOversize();
            $raw = is_string($_POST['plan'] ?? null) ? $_POST['plan'] : '';
            [$errors, $parsed] = PlanModel::parse($raw);
            if ($parsed !== null) {
                $plan = $parsed;
            }
            if (!$errors && $parsed !== null) {
                try {
                    $n = PlanModel::save($parking, $parsed);
                    flash('success', "Plan enregistré : $n place" . ($n > 1 ? 's' : '') . '.');
                    redirect($this->listAction());
                } catch (RuntimeException $e) {
                    $errors['plan'] = $e->getMessage();
                }
            }
        }

        $this->render('back/places/plan', [
            'title' => 'Plan de ' . $parking->getNom(), 'currentPage' => $this->listAction(),
            'parking' => $parking, 'plan' => $plan, 'errors' => $errors, 'layout' => $this->layoutName(),
            'gridMax' => PlanModel::GRID_MAX, 'maxPlaces' => PlanModel::MAX_PLACES, 'spotTypes' => PlaceSpot::TYPES,
            'extraScripts' => ['js/places-plan.js'],
        ], $this->layoutName());
    }

    private function listPage(?int $ownerId): void
    {
        $this->render('back/places/index', [
            'title' => $ownerId === null ? 'Places et réservations' : 'Mes parkings',
            'currentPage' => $ownerId === null ? 'admin_places' : 'mes_places',
            'parkings' => PlaceModel::listFor($ownerId), 'showOwner' => $ownerId === null,
            'layout' => $this->layoutName(),
            'extraScripts' => [],
        ], $this->layoutName());
    }

    private function handleForm(?PlaceModel $parking): void
    {
        $this->allowMap();
        $isEdit = $parking !== null;
        $errors = [];
        $old = $isEdit ? [
            'nom' => $parking->getNom(), 'adresse' => $parking->getAdresse(), 'quartier' => $parking->getQuartier(),
            'ville' => $parking->getVille(), 'type' => $parking->getType(), 'prix_heure' => (string) $parking->getPrixHeure(),
            'latitude' => $parking->getLatitude() !== null ? (string) $parking->getLatitude() : '',
            'longitude' => $parking->getLongitude() !== null ? (string) $parking->getLongitude() : '',
            'garde' => $parking->isGarde() ? '1' : '0', 'description' => $parking->getDescription(),
        ] : ['ville' => 'Tunis', 'type' => 'exterieur', 'garde' => '0'];

        if ($this->isPost()) {
            $this->requireCsrfOrOversize();
            $old = $this->keepOld($_POST);
            [$errors, $data] = PlaceModel::validate($_POST);

            $newPhoto = null;
            if (!$errors) {
                [$newPhoto, $photoError] = PhotoModel::fromRequest('photo');
                if ($photoError !== null) {
                    $errors['photo'] = $photoError;
                }
            }

            if (!$errors) {
                $oldPhoto = $isEdit ? $parking->getPhoto() : null;
                $photo = $oldPhoto;
                if ($newPhoto !== null) {
                    $photo = $newPhoto;
                } elseif (($_POST['remove_photo'] ?? '') === '1') {
                    $photo = null;
                }
                $data['photo'] = $photo;
                try {
                    if ($isEdit) {
                        PlaceModel::update($parking->getId(), $data);
                    } else {
                        $newId = PlaceModel::insert($this->ownerScope(), $data);
                    }
                } catch (Throwable $e) {
                    PhotoModel::delete($newPhoto);
                    throw $e;
                }
                if ($photo !== $oldPhoto) {
                    PhotoModel::delete($oldPhoto);
                }
                if ($isEdit) {
                    flash('success', 'Parking mis à jour.');
                    redirect($this->listAction());
                }
                flash('success', 'Parking créé. Dessinez maintenant son plan : places, entrée et sortie.');
                redirect('place_plan', ['id' => $newId]);
            }
        }

        $this->render('back/places/form', [
            'title' => $isEdit ? 'Modifier le parking' : 'Nouveau parking', 'currentPage' => $this->listAction(),
            'errors' => $errors, 'old' => $old, 'parking' => $parking, 'layout' => $this->layoutName(), 'types' => PlaceModel::TYPES,
            'extraScripts' => ['js/places-forms.js', 'js/places-map.js'],
        ], $this->layoutName());
    }

    private function readFilters(): array
    {
        $raw = $_GET['types'] ?? [];
        $types = is_array($raw) ? array_values(array_intersect(array_keys(PlaceSpot::TYPES), array_filter($raw, 'is_string'))) : [];
        $pmax = str_replace(',', '.', trim((string) (is_scalar($_GET['pmax'] ?? null) ? $_GET['pmax'] : '')));
        return [
            'types'    => $types,
            'prix_max' => (is_numeric($pmax) && (float) $pmax >= 0.1 && (float) $pmax <= 100) ? round((float) $pmax, 2) : null,
            'couvert'  => ($_GET['couvert'] ?? '') === '1',
            'garde'    => ($_GET['garde'] ?? '') === '1',
        ];
    }

    private function readPoint(mixed $lat, mixed $lng): ?array
    {
        $a = is_string($lat) ? str_replace(',', '.', trim($lat)) : '';
        $b = is_string($lng) ? str_replace(',', '.', trim($lng)) : '';
        if (!is_numeric($a) || !is_numeric($b) || abs((float) $a) > 90 || abs((float) $b) > 180) {
            return null;
        }
        return [(float) $a, (float) $b];
    }

    private function ownerScope(): ?int
    {
        return can('places.manage') ? null : (int) $_SESSION['user_id'];
    }

    private function requireManager(): void
    {
        AuthController::requireAuth();
        if (!can('places.publish') && !can('places.manage')) {
            $this->abort(403, 'Seuls les propriétaires et l’administrateur peuvent gérer des parkings.');
        }
    }

    private function layoutName(): string
    {
        return can('backoffice') ? 'admin' : 'front';
    }

    private function listAction(): string
    {
        return can('places.manage') ? 'admin_places' : 'mes_places';
    }

    private function loadOwned(?int $id = null): PlaceModel
    {
        $id ??= (int) ($_GET['id'] ?? 0);
        $parking = $id > 0 ? PlaceModel::find($id) : null;
        if ($parking === null) {
            $this->abort(404, 'Ce parking n’existe pas.');
        }
        if (!can('places.manage') && $parking->getOwnerId() !== (int) $_SESSION['user_id']) {
            $this->abort(403, 'Ce parking ne vous appartient pas.');
        }
        return $parking;
    }

    private function keepOld(array $post): array
    {
        $old = [];
        foreach ($post as $k => $v) {
            if (is_string($v) && $k !== 'csrf_token' && $k !== 'plan') {
                $old[$k] = trim($v);
            }
        }
        return $old;
    }

    private function requireCsrfOrOversize(): void
    {
        if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            flash('error', 'Envoi trop volumineux : la photo ne doit pas dépasser 2 Mo.');
            header('Location: ' . $_SERVER['REQUEST_URI']);
            exit;
        }
        $this->requireCsrf();
    }
}
