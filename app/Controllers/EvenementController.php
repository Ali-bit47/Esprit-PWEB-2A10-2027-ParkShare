<?php
/**
 * Parcours public et gestion Back Office des événements.
 */
class EvenementController extends Controller
{
    protected string $page = 'evenements';

    public function index(): void
    {
        $stmt = $this->db->query(
            "SELECT e.*, COALESCE(r.places_reservees, 0) AS places_reservees
             FROM evenements e
             LEFT JOIN (
                 SELECT evenement_id, COUNT(*) AS places_reservees
                 FROM reservations_evenements
                 WHERE statut = 'confirmee'
                 GROUP BY evenement_id
             ) r ON r.evenement_id = e.id
             WHERE e.statut = 'publie' AND e.date_debut >= NOW()
             ORDER BY e.date_debut ASC"
        );

        $this->render('front/evenements/index', [
            'title' => 'Événements',
            'events' => array_map([EvenementModel::class, 'fromArray'], $stmt->fetchAll()),
        ]);
    }

    public function show(): void
    {
        $event = $this->findEvent((int) ($_GET['id'] ?? 0));
        if ($event->getStatut() !== 'publie') {
            $this->abort(404, 'Cet événement n’existe pas ou n’est pas publié.');
        }

        $reservation = null;
        if (AuthController::isAuthenticated()) {
            $stmt = $this->db->prepare(
                'SELECT id, statut FROM reservations_evenements
                 WHERE evenement_id = :evenement_id AND user_id = :user_id LIMIT 1'
            );
            $stmt->execute([
                'evenement_id' => $event->getId(),
                'user_id' => (int) $_SESSION['user_id'],
            ]);
            $reservation = $stmt->fetch() ?: null;
        }

        $this->render('front/evenements/show', [
            'title' => $event->getTitre(),
            'event' => $event,
            'reservation' => $reservation,
        ]);
    }

    public function adminIndex(): void
    {
        AuthController::requirePermission('evenements.manage');
        $stmt = $this->db->query(
            "SELECT e.*, COALESCE(r.places_reservees, 0) AS places_reservees
             FROM evenements e
             LEFT JOIN (
                 SELECT evenement_id, COUNT(*) AS places_reservees
                 FROM reservations_evenements
                 WHERE statut = 'confirmee'
                 GROUP BY evenement_id
             ) r ON r.evenement_id = e.id
             ORDER BY e.date_debut DESC"
        );
        $this->render('back/evenements/index', [
            'title' => 'Gestion des événements',
            'events' => array_map([EvenementModel::class, 'fromArray'], $stmt->fetchAll()),
        ], 'admin');
    }

    public function create(): void
    {
        AuthController::requirePermission('evenements.manage');
        $this->editForm(null);
    }

    public function edit(): void
    {
        AuthController::requirePermission('evenements.manage');
        $this->editForm($this->findEvent((int) ($_GET['id'] ?? 0)));
    }

    public function delete(): void
    {
        AuthController::requirePermission('evenements.manage');
        $this->requirePost();
        $this->requireCsrf();

        $id = (int) ($_POST['id'] ?? 0);
        $this->db->beginTransaction();
        $stmt = $this->db->prepare('SELECT titre FROM evenements WHERE id = :id FOR UPDATE');
        $stmt->execute(['id' => $id]);
        $event = $stmt->fetch();
        if (!$event) {
            $this->db->rollBack();
            $this->abort(404, 'Cet événement n’existe pas.');
        }
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM reservations_evenements WHERE evenement_id = :id');
        $stmt->execute(['id' => $id]);
        if ((int) $stmt->fetchColumn() > 0) {
            $this->db->rollBack();
            flash('error', 'Cet événement possède des réservations et ne peut pas être supprimé. Annulez-le pour le conserver dans l’historique.');
        } else {
            $stmt = $this->db->prepare('DELETE FROM evenements WHERE id = :id');
            $stmt->execute(['id' => $id]);
            $this->db->commit();
            flash('success', 'L’événement « ' . $event['titre'] . ' » a été supprimé.');
        }
        redirect('admin_evenements');
    }

    private function editForm(?EvenementModel $event): void
    {
        $isEdit = $event !== null;
        $old = $event ? [
            'titre' => $event->getTitre(),
            'description' => $event->getDescription(),
            'lieu' => $event->getLieu(),
            'date_debut' => $this->datetimeLocal($event->getDateDebut()),
            'date_fin' => $this->datetimeLocal($event->getDateFin()),
            'capacite' => (string) $event->getCapacite(),
            'statut' => $event->getStatut(),
        ] : ['statut' => 'brouillon'];
        $errors = [];

        if ($this->isPost()) {
            $this->requireCsrf();
            $old = $this->readForm($_POST);
            [$errors, $data] = $this->validateEvent($old);

            if ($isEdit && !$errors) {
                $this->db->beginTransaction();
                $stmt = $this->db->prepare('SELECT id FROM evenements WHERE id = :id FOR UPDATE');
                $stmt->execute(['id' => $event->getId()]);
                if (!$stmt->fetch()) {
                    $this->db->rollBack();
                    $this->abort(404, 'Cet événement n’existe plus.');
                }
                $stmt = $this->db->prepare(
                    "SELECT COUNT(*) FROM reservations_evenements
                     WHERE evenement_id = :id AND statut = 'confirmee'"
                );
                $stmt->execute(['id' => $event->getId()]);
                if ($data['capacite'] < (int) $stmt->fetchColumn()) {
                    $this->db->rollBack();
                    $errors['capacite'] = 'La capacité ne peut pas être inférieure au nombre de réservations confirmées.';
                } else {
                    $stmt = $this->db->prepare(
                        'UPDATE evenements
                         SET titre = :titre, description = :description, lieu = :lieu,
                             date_debut = :date_debut, date_fin = :date_fin,
                             capacite = :capacite, statut = :statut
                         WHERE id = :id'
                    );
                    $stmt->execute($data + ['id' => $event->getId()]);
                    if ($data['statut'] !== 'publie') {
                        $stmt = $this->db->prepare(
                            "UPDATE reservations_evenements SET statut = 'annulee'
                             WHERE evenement_id = :id AND statut = 'confirmee'"
                        );
                        $stmt->execute(['id' => $event->getId()]);
                    }
                    $this->db->commit();
                    flash('success', 'L’événement a été mis à jour.');
                    redirect('admin_evenements');
                }
            } elseif (!$isEdit && !$errors) {
                $stmt = $this->db->prepare(
                    'INSERT INTO evenements
                        (titre, description, lieu, date_debut, date_fin, capacite, statut, created_by)
                     VALUES
                        (:titre, :description, :lieu, :date_debut, :date_fin, :capacite, :statut, :created_by)'
                );
                $stmt->execute($data + ['created_by' => (int) $_SESSION['user_id']]);
                flash('success', 'L’événement a été créé.');
                redirect('admin_evenements');
            }
        }

        $this->render('back/evenements/form', [
            'title' => $isEdit ? 'Modifier un événement' : 'Créer un événement',
            'event' => $event,
            'mode' => $isEdit ? 'edit' : 'create',
            'old' => $old,
            'errors' => $errors,
        ], 'admin');
    }

    private function readForm(array $input): array
    {
        return [
            'titre' => trim((string) ($input['titre'] ?? '')),
            'description' => trim((string) ($input['description'] ?? '')),
            'lieu' => trim((string) ($input['lieu'] ?? '')),
            'date_debut' => trim((string) ($input['date_debut'] ?? '')),
            'date_fin' => trim((string) ($input['date_fin'] ?? '')),
            'capacite' => trim((string) ($input['capacite'] ?? '')),
            'statut' => (string) ($input['statut'] ?? ''),
        ];
    }

    private function validateEvent(array $input): array
    {
        $errors = [];
        if (mb_strlen($input['titre']) < 3 || mb_strlen($input['titre']) > 150) {
            $errors['titre'] = 'Le titre doit contenir entre 3 et 150 caractères.';
        }
        if (mb_strlen($input['description']) < 10 || mb_strlen($input['description']) > 10000) {
            $errors['description'] = 'La description doit contenir entre 10 et 10 000 caractères.';
        }
        if (mb_strlen($input['lieu']) < 2 || mb_strlen($input['lieu']) > 200) {
            $errors['lieu'] = 'Le lieu doit contenir entre 2 et 200 caractères.';
        }

        $start = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $input['date_debut']);
        $startErrors = DateTimeImmutable::getLastErrors();
        $end = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $input['date_fin']);
        $endErrors = DateTimeImmutable::getLastErrors();
        if (!$start || ($startErrors && ($startErrors['warning_count'] || $startErrors['error_count']))
            || $start->format('Y-m-d\TH:i') !== $input['date_debut']) {
            $errors['date_debut'] = 'Saisissez une date de début valide.';
        } elseif ($start <= new DateTimeImmutable()) {
            $errors['date_debut'] = 'La date de début doit être dans le futur.';
        }
        if (!$end || ($endErrors && ($endErrors['warning_count'] || $endErrors['error_count']))
            || $end->format('Y-m-d\TH:i') !== $input['date_fin']) {
            $errors['date_fin'] = 'Saisissez une date de fin valide.';
        } elseif ($start && $end <= $start) {
            $errors['date_fin'] = 'La date de fin doit être postérieure à la date de début.';
        }

        $capacity = filter_var($input['capacite'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000]]);
        if ($capacity === false) {
            $errors['capacite'] = 'La capacité doit être un nombre entier entre 1 et 1 000 000.';
        }
        if (!in_array($input['statut'], ['brouillon', 'publie', 'annule'], true)) {
            $errors['statut'] = 'Choisissez un statut valide.';
        }

        return [$errors, [
            'titre' => $input['titre'],
            'description' => $input['description'],
            'lieu' => $input['lieu'],
            'date_debut' => $start ? $start->format('Y-m-d H:i:s') : '',
            'date_fin' => $end ? $end->format('Y-m-d H:i:s') : '',
            'capacite' => $capacity === false ? 0 : $capacity,
            'statut' => $input['statut'],
        ]];
    }

    private function findEvent(int $id): EvenementModel
    {
        if ($id < 1) {
            $this->abort(404, 'Cet événement n’existe pas.');
        }
        $stmt = $this->db->prepare(
            "SELECT e.*, COALESCE(r.places_reservees, 0) AS places_reservees
             FROM evenements e
             LEFT JOIN (
                 SELECT evenement_id, COUNT(*) AS places_reservees
                 FROM reservations_evenements
                 WHERE statut = 'confirmee'
                 GROUP BY evenement_id
             ) r ON r.evenement_id = e.id
             WHERE e.id = :id
             LIMIT 1"
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            $this->abort(404, 'Cet événement n’existe pas.');
        }
        return EvenementModel::fromArray($row);
    }

    private function datetimeLocal(string $value): string
    {
        $timestamp = strtotime($value);
        return $timestamp ? date('Y-m-d\TH:i', $timestamp) : '';
    }
}
