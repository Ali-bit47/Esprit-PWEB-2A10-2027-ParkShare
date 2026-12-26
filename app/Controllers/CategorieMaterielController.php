<?php
class CategorieMaterielController extends Controller
{
    protected string $page = 'admin_materiel';

    private const PER_PAGE = 10;

    private const SORTS = [
        'nom'    => 'c.nom ASC',
        'recent' => 'c.created_at DESC, c.id DESC',
        'nb'     => 'nb_materiel DESC, c.nom ASC',
    ];

    public function index(): void
    {
        AuthController::requirePermission('materiel.manage');

        $filters = $this->readFilters($_GET);
        $total   = $this->count($filters);
        $pages   = max(1, (int) ceil($total / self::PER_PAGE));
        $page    = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);

        $data = [
            'title'        => 'Catégories de matériel',
            'currentPage'  => 'admin_materiel',
            'categories'   => $this->find($filters, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'filters'      => $filters,
            'total'        => $total,
            'page'         => $page,
            'pages'        => $pages,
            'extraScripts' => ['js/materiel.js'],
        ];

        if (($_GET['partial'] ?? '') === '1') {
            $this->partial('back/materiel/categories/_results', $data);
            return;
        }

        $data['totalMateriel'] = (int) $this->db->query('SELECT COUNT(*) FROM materiel')->fetchColumn();
        $this->render('back/materiel/categories/index', $data, 'admin');
    }

    public function create(): void
    {
        AuthController::requirePermission('materiel.manage');

        $errors = [];
        $old = [];

        if ($this->isPost()) {
            $this->requireCsrf();
            $old = $this->keepOld($_POST);
            [$errors, $data] = $this->validate($_POST, null);

            if (empty($errors)) {
                $cat = new CategorieMaterielModel();
                $this->fill($cat, $data);
                try {
                    $stmt = $this->db->prepare('INSERT INTO categories_materiel (nom, description) VALUES (:nom, :description)');
                    $stmt->execute(['nom' => $cat->getNom(), 'description' => $cat->getDescription()]);
                    flash('success', 'La catégorie « ' . $cat->getNom() . ' » a été créée.');
                    redirect('admin_categories');
                } catch (PDOException $e) {
                    $errors = $this->sqlErrors($e);
                }
            }
        }

        $this->render('back/materiel/categories/form', [
            'title' => 'Ajouter une catégorie', 'currentPage' => 'admin_materiel',
            'mode' => 'create', 'errors' => $errors, 'old' => $old, 'categorie' => null,
            'extraScripts' => ['js/materiel.js'],
        ], 'admin');
    }

    public function edit(): void
    {
        AuthController::requirePermission('materiel.manage');
        $cat = $this->findOr404();

        $errors = [];
        $old = ['nom' => $cat->getNom(), 'description' => (string) $cat->getDescription()];

        if ($this->isPost()) {
            $this->requireCsrf();
            $old = $this->keepOld($_POST);
            [$errors, $data] = $this->validate($_POST, $cat->getId());

            if (empty($errors)) {
                $this->fill($cat, $data);
                try {
                    $stmt = $this->db->prepare('UPDATE categories_materiel SET nom = :nom, description = :description WHERE id = :id');
                    $stmt->execute(['nom' => $cat->getNom(), 'description' => $cat->getDescription(), 'id' => $cat->getId()]);
                    flash('success', 'La catégorie « ' . $cat->getNom() . ' » a été mise à jour.');
                    redirect('admin_categories');
                } catch (PDOException $e) {
                    $errors = $this->sqlErrors($e);
                }
            }
        }

        $this->render('back/materiel/categories/form', [
            'title' => 'Modifier une catégorie', 'currentPage' => 'admin_materiel',
            'mode' => 'edit', 'errors' => $errors, 'old' => $old, 'categorie' => $cat,
            'extraScripts' => ['js/materiel.js'],
        ], 'admin');
    }

    public function delete(): void
    {
        AuthController::requirePermission('materiel.manage');
        $this->requirePost();
        $this->requireCsrf();

        $cat = $this->findOr404((int) ($_POST['id'] ?? 0));

        // Règle métier : une catégorie qui contient encore du matériel ne peut pas être supprimée
        if ($cat->getNbMateriel() > 0) {
            flash('error', 'Impossible de supprimer « ' . $cat->getNom() . ' » : elle contient encore '
                . $cat->getNbMateriel() . ' matériel(s). Déplacez-les ou supprimez-les d’abord.');
        } else {
            try {
                $stmt = $this->db->prepare('DELETE FROM categories_materiel WHERE id = :id');
                $stmt->execute(['id' => $cat->getId()]);
                flash('success', 'La catégorie « ' . $cat->getNom() . ' » a été supprimée.');
            } catch (PDOException $e) {
                flash('error', 'Suppression impossible : la catégorie est encore utilisée.');
            }
        }
        redirect('admin_categories');
    }

    /** @return array{0: array<string,string>, 1: array<string,string>} [erreurs, données nettoyées] */
    private function validate(array $post, ?int $excludeId): array
    {
        $nom = $this->clean((string) ($post['nom'] ?? ''));
        $description = $this->clean((string) ($post['description'] ?? ''));
        $errors = [];

        if ($nom === '') {
            $errors['nom'] = 'Le nom de la catégorie est obligatoire.';
        } elseif (mb_strlen($nom) < 2 || mb_strlen($nom) > 80
            || !preg_match("/^[\p{L}0-9][\p{L}0-9 '’&.,\/\-]*$/u", $nom)) {
            $errors['nom'] = 'Le nom doit contenir de 2 à 80 caractères (lettres, chiffres, espaces et & . , / - \' autorisés).';
        } elseif ($this->nameExists($nom, $excludeId)) {
            $errors['nom'] = 'Une catégorie porte déjà ce nom.';
        }

        if ($description !== '' && (mb_strlen($description) > 255 || preg_match('/[<>]/', $description))) {
            $errors['description'] = 'La description ne doit pas dépasser 255 caractères et ne peut pas contenir < ou >.';
        }

        return [$errors, ['nom' => $nom, 'description' => $description]];
    }

    private function nameExists(string $nom, ?int $excludeId): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM categories_materiel WHERE nom = :nom AND id <> :id');
        $stmt->execute(['nom' => $nom, 'id' => $excludeId ?? 0]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /** Doublon détecté par la base au dernier moment (deux envois simultanés). */
    private function sqlErrors(PDOException $e): array
    {
        if ($e->getCode() === '23000') {
            return ['nom' => 'Une catégorie porte déjà ce nom.'];
        }
        return ['_global' => 'Une erreur est survenue lors de l’enregistrement.'];
    }

    private function clean(string $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $value));
    }

    private function keepOld(array $post): array
    {
        unset($post['csrf_token']);
        return $post;
    }

    private function fill(CategorieMaterielModel $cat, array $data): void
    {
        $cat->setNom($data['nom']);
        $cat->setDescription($data['description'] === '' ? null : $data['description']);
    }

    private function findOr404(?int $id = null): CategorieMaterielModel
    {
        $id ??= (int) ($_GET['id'] ?? 0);
        if ($id > 0) {
            $stmt = $this->db->prepare(
                'SELECT c.*, (SELECT COUNT(*) FROM materiel m WHERE m.categorie_id = c.id) AS nb_materiel
                 FROM categories_materiel c WHERE c.id = :id'
            );
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch();
            if ($row) {
                return CategorieMaterielModel::fromArray($row);
            }
        }
        $this->abort(404, 'Cette catégorie n’existe pas ou a été supprimée.');
    }

    private function readFilters(array $get): array
    {
        $q = mb_substr(trim((string) ($get['q'] ?? '')), 0, 100);
        $sort = (string) ($get['sort'] ?? 'nom');
        return ['q' => $q, 'sort' => isset(self::SORTS[$sort]) ? $sort : 'nom'];
    }

    private function whereClause(array $filters): array
    {
        if ($filters['q'] === '') {
            return ['', []];
        }
        $like = '%' . addcslashes($filters['q'], '%_\\') . '%';
        return [' WHERE (c.nom LIKE :q1 OR c.description LIKE :q2)', ['q1' => $like, 'q2' => $like]];
    }

    /** @return CategorieMaterielModel[] */
    private function find(array $filters, int $limit, int $offset): array
    {
        [$where, $params] = $this->whereClause($filters);
        $sql = 'SELECT c.*, (SELECT COUNT(*) FROM materiel m WHERE m.categorie_id = c.id) AS nb_materiel
                FROM categories_materiel c' . $where
             . ' ORDER BY ' . self::SORTS[$filters['sort']]
             . ' LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return array_map(fn(array $row) => CategorieMaterielModel::fromArray($row), $stmt->fetchAll());
    }

    private function count(array $filters): int
    {
        [$where, $params] = $this->whereClause($filters);
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM categories_materiel c' . $where);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }
}
