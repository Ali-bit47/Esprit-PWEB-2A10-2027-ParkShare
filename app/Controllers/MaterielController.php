<?php
/**
 * app/Controllers/MaterielController.php
 * Back Office : gestion du matériel et de son inventaire.
 */

class MaterielController extends Controller
{
    protected string $page = 'admin_materiel';

    private const STATES = ['en_service', 'en_panne', 'hors_service'];

    public function index(): void
    {
        AuthController::requirePermission('materiel.manage');
        $filters = $this->readFilters($_GET);
        [$where, $params] = $this->whereClause($filters);
        $stmt = $this->db->prepare(
            'SELECT m.*, c.nom AS categorie_nom
             FROM materiel m
             JOIN categories_materiel c ON c.id = m.categorie_id' . $where . '
             ORDER BY m.nom ASC, m.reference ASC'
        );
        $stmt->execute($params);
        $materials = array_map(fn(array $row) => MaterielModel::fromArray($row), $stmt->fetchAll());

        $stmt = $this->db->query('SELECT id, nom FROM categories_materiel ORDER BY nom ASC');
        $categories = $stmt->fetchAll();
        $stmt = $this->db->query('SELECT COUNT(*) FROM materiel');
        $total = (int) $stmt->fetchColumn();
        $stmt = $this->db->query("SELECT etat, COUNT(*) AS total FROM materiel GROUP BY etat");
        $stats = ['total' => $total, 'en_service' => 0, 'en_panne' => 0, 'hors_service' => 0];
        foreach ($stmt->fetchAll() as $row) {
            $stats[$row['etat']] = (int) $row['total'];
        }

        $this->render('back/materiel/index', [
            'title' => 'Gestion du matériel',
            'materials' => $materials,
            'categories' => $categories,
            'filters' => $filters,
            'stats' => $stats,
        ], 'admin');
    }

    public function create(): void
    {
        AuthController::requirePermission('materiel.manage');
        $categories = $this->allCategories();
        $errors = [];
        $old = $this->emptyForm();

        if ($this->isPost()) {
            $this->requirePost();
            $this->requireCsrf();
            $old = $this->keepOld($_POST);
            [$errors, $data] = $this->validate($old);

            if (!$categories) {
                $errors['_global'] = 'Créez une catégorie avant d’ajouter du matériel.';
            }
            if (!$errors) {
                try {
                    $stmt = $this->db->prepare(
                        'INSERT INTO materiel (reference, nom, description, categorie_id, quantite, etat, emplacement)
                         VALUES (:reference, :nom, :description, :categorie_id, :quantite, :etat, :emplacement)'
                    );
                    $stmt->execute($data);
                    $id = (int) $this->db->lastInsertId();
                    flash('success', 'Le matériel a été ajouté.');
                    redirect('materiel_show', ['id' => $id]);
                } catch (PDOException $exception) {
                    if ($exception->getCode() === '23000') {
                        $errors['reference'] = 'Cette référence est déjà utilisée.';
                    } else {
                        throw $exception;
                    }
                }
            }
        }

        $this->render('back/materiel/form', [
            'title' => 'Ajouter du matériel',
            'mode' => 'create',
            'material' => null,
            'categories' => $categories,
            'old' => $old,
            'errors' => $errors,
        ], 'admin');
    }

    public function show(): void
    {
        AuthController::requirePermission('materiel.manage');
        $material = $this->findOr404();
        $this->render('back/materiel/show', [
            'title' => $material->getNom(),
            'material' => $material,
        ], 'admin');
    }

    public function edit(): void
    {
        AuthController::requirePermission('materiel.manage');
        $material = $this->findOr404();
        $categories = $this->allCategories();
        $errors = [];
        $old = $this->toForm($material);

        if ($this->isPost()) {
            $this->requirePost();
            $this->requireCsrf();
            $old = $this->keepOld($_POST);
            [$errors, $data] = $this->validate($old, $material->getId());

            if (!$errors) {
                try {
                    $data['id'] = $material->getId();
                    $stmt = $this->db->prepare(
                        'UPDATE materiel
                         SET reference = :reference, nom = :nom, description = :description,
                             categorie_id = :categorie_id, quantite = :quantite, etat = :etat,
                             emplacement = :emplacement
                         WHERE id = :id'
                    );
                    $stmt->execute($data);
                    flash('success', 'Le matériel a été mis à jour.');
                    redirect('materiel_show', ['id' => $material->getId()]);
                } catch (PDOException $exception) {
                    if ($exception->getCode() === '23000') {
                        $errors['reference'] = 'Cette référence est déjà utilisée.';
                    } else {
                        throw $exception;
                    }
                }
            }
        }

        $this->render('back/materiel/form', [
            'title' => 'Modifier le matériel',
            'mode' => 'edit',
            'material' => $material,
            'categories' => $categories,
            'old' => $old,
            'errors' => $errors,
        ], 'admin');
    }

    public function delete(): void
    {
        AuthController::requirePermission('materiel.manage');
        $this->requirePost();
        $this->requireCsrf();
        $material = $this->findOr404((int) ($_POST['id'] ?? 0));
        $stmt = $this->db->prepare('DELETE FROM materiel WHERE id = :id');
        $stmt->execute(['id' => $material->getId()]);
        flash('success', 'Le matériel a été supprimé.');
        redirect('materiel');
    }

    private function findOr404(?int $id = null): MaterielModel
    {
        $id ??= (int) ($_GET['id'] ?? 0);
        $stmt = $this->db->prepare(
            'SELECT m.*, c.nom AS categorie_nom
             FROM materiel m
             JOIN categories_materiel c ON c.id = m.categorie_id
             WHERE m.id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            $this->abort(404, 'Ce matériel n’existe pas ou a été supprimé.');
        }
        return MaterielModel::fromArray($row);
    }

    private function allCategories(): array
    {
        return $this->db->query('SELECT id, nom FROM categories_materiel ORDER BY nom ASC')->fetchAll();
    }

    private function readFilters(array $get): array
    {
        $state = (string) ($get['etat'] ?? '');
        return [
            'q' => mb_substr(trim((string) ($get['q'] ?? '')), 0, 100),
            'categorie_id' => max(0, (int) ($get['categorie_id'] ?? 0)),
            'etat' => in_array($state, self::STATES, true) ? $state : '',
        ];
    }

    private function whereClause(array $filters): array
    {
        $where = [];
        $params = [];
        if ($filters['q'] !== '') {
            $where[] = '(m.reference LIKE :q1 OR m.nom LIKE :q2 OR m.emplacement LIKE :q3 OR c.nom LIKE :q4)';
            $like = '%' . addcslashes($filters['q'], '%_\\') . '%';
            foreach (['q1', 'q2', 'q3', 'q4'] as $key) {
                $params[$key] = $like;
            }
        }
        if ($filters['categorie_id'] > 0) {
            $where[] = 'm.categorie_id = :categorie_id';
            $params['categorie_id'] = $filters['categorie_id'];
        }
        if ($filters['etat'] !== '') {
            $where[] = 'm.etat = :etat';
            $params['etat'] = $filters['etat'];
        }
        return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
    }

    private function emptyForm(): array
    {
        return [
            'reference' => '', 'nom' => '', 'description' => '', 'categorie_id' => '',
            'quantite' => '0', 'etat' => 'en_service', 'emplacement' => '',
        ];
    }

    private function toForm(MaterielModel $material): array
    {
        return [
            'reference' => $material->getReference(),
            'nom' => $material->getNom(),
            'description' => $material->getDescription(),
            'categorie_id' => (string) $material->getCategorieId(),
            'quantite' => (string) $material->getQuantite(),
            'etat' => $material->getEtat(),
            'emplacement' => $material->getEmplacement(),
        ];
    }

    private function keepOld(array $post): array
    {
        unset($post['csrf_token']);
        $old = $this->emptyForm();
        foreach ($old as $key => $value) {
            $old[$key] = trim((string) ($post[$key] ?? $value));
        }
        return $old;
    }

    private function validate(array $input, ?int $excludeId = null): array
    {
        $data = [
            'reference' => trim((string) ($input['reference'] ?? '')),
            'nom' => trim((string) ($input['nom'] ?? '')),
            'description' => trim((string) ($input['description'] ?? '')),
            'categorie_id' => (int) ($input['categorie_id'] ?? 0),
            'quantite' => filter_var($input['quantite'] ?? null, FILTER_VALIDATE_INT),
            'etat' => (string) ($input['etat'] ?? ''),
            'emplacement' => trim((string) ($input['emplacement'] ?? '')),
        ];
        $errors = [];

        if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._\/-]{0,39}$/', $data['reference'])) {
            $errors['reference'] = 'La référence est obligatoire (40 caractères maximum, lettres, chiffres et . _ / -).';
        }
        if ($data['nom'] === '' || mb_strlen($data['nom']) > 100) {
            $errors['nom'] = 'Le nom est obligatoire et ne peut pas dépasser 100 caractères.';
        }
        if (mb_strlen($data['description']) > 1000) {
            $errors['description'] = 'La description ne peut pas dépasser 1000 caractères.';
        }
        if ($data['categorie_id'] < 1 || !$this->categoryExists($data['categorie_id'])) {
            $errors['categorie_id'] = 'Sélectionnez une catégorie valide.';
        }
        if ($data['quantite'] === false || $data['quantite'] < 0 || $data['quantite'] > 999999) {
            $errors['quantite'] = 'La quantité doit être un nombre entier entre 0 et 999999.';
        }
        if (!in_array($data['etat'], self::STATES, true)) {
            $errors['etat'] = 'Sélectionnez un état valide.';
        }
        if (mb_strlen($data['emplacement']) > 120) {
            $errors['emplacement'] = 'L’emplacement ne peut pas dépasser 120 caractères.';
        }
        if (!isset($errors['reference'])) {
            $stmt = $this->db->prepare('SELECT id FROM materiel WHERE reference = :reference AND id <> :id LIMIT 1');
            $stmt->execute(['reference' => $data['reference'], 'id' => $excludeId ?? 0]);
            if ($stmt->fetch()) {
                $errors['reference'] = 'Cette référence est déjà utilisée.';
            }
        }
        if ($data['quantite'] !== false) {
            $data['quantite'] = (int) $data['quantite'];
        }

        return [$errors, $data];
    }

    private function categoryExists(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM categories_materiel WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return (bool) $stmt->fetchColumn();
    }
}