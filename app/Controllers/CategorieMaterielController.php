<?php
/**
 * app/Controllers/CategorieMaterielController.php
 * Back Office : gestion des catégories d'équipement.
 */

class CategorieMaterielController extends Controller
{
    protected string $page = 'admin_materiel';

    public function index(): void
    {
        AuthController::requirePermission('materiel.manage');

        $stmt = $this->db->query(
            'SELECT c.*, COUNT(m.id) AS materiel_count
             FROM categories_materiel c
             LEFT JOIN materiel m ON m.categorie_id = c.id
             GROUP BY c.id
             ORDER BY c.nom ASC'
        );
        $categories = array_map(fn(array $row) => CategorieMaterielModel::fromArray($row), $stmt->fetchAll());

        $this->render('back/materiel/categories/index', [
            'title' => 'Catégories de matériel',
            'categories' => $categories,
        ], 'admin');
    }

    public function create(): void
    {
        AuthController::requirePermission('materiel.manage');
        $errors = [];
        $old = ['nom' => '', 'description' => ''];

        if ($this->isPost()) {
            $this->requirePost();
            $this->requireCsrf();
            $old = $this->keepOld($_POST);
            [$errors, $data] = $this->validate($old);

            if (!$errors) {
                try {
                    $stmt = $this->db->prepare('INSERT INTO categories_materiel (nom, description) VALUES (:nom, :description)');
                    $stmt->execute($data);
                    flash('success', 'La catégorie a été créée.');
                    redirect('categories_materiel');
                } catch (PDOException $exception) {
                    if ($exception->getCode() === '23000') {
                        $errors['nom'] = 'Cette catégorie existe déjà.';
                    } else {
                        throw $exception;
                    }
                }
            }
        }

        $this->render('back/materiel/categories/form', [
            'title' => 'Ajouter une catégorie',
            'mode' => 'create',
            'category' => null,
            'old' => $old,
            'errors' => $errors,
        ], 'admin');
    }

    public function show(): void
    {
        AuthController::requirePermission('materiel.manage');
        $category = $this->findOr404();
        $stmt = $this->db->prepare(
            'SELECT m.*, c.nom AS categorie_nom
             FROM materiel m
             JOIN categories_materiel c ON c.id = m.categorie_id
             WHERE m.categorie_id = :id
             ORDER BY m.nom ASC'
        );
        $stmt->execute(['id' => $category->getId()]);
        $materials = array_map(fn(array $row) => MaterielModel::fromArray($row), $stmt->fetchAll());

        $this->render('back/materiel/categories/show', [
            'title' => $category->getNom(),
            'category' => $category,
            'materials' => $materials,
        ], 'admin');
    }

    public function edit(): void
    {
        AuthController::requirePermission('materiel.manage');
        $category = $this->findOr404();
        $errors = [];
        $old = ['nom' => $category->getNom(), 'description' => $category->getDescription()];

        if ($this->isPost()) {
            $this->requirePost();
            $this->requireCsrf();
            $old = $this->keepOld($_POST);
            [$errors, $data] = $this->validate($old, $category->getId());

            if (!$errors) {
                try {
                    $data['id'] = $category->getId();
                    $stmt = $this->db->prepare('UPDATE categories_materiel SET nom = :nom, description = :description WHERE id = :id');
                    $stmt->execute($data);
                    flash('success', 'La catégorie a été mise à jour.');
                    redirect('categorie_materiel_show', ['id' => $category->getId()]);
                } catch (PDOException $exception) {
                    if ($exception->getCode() === '23000') {
                        $errors['nom'] = 'Cette catégorie existe déjà.';
                    } else {
                        throw $exception;
                    }
                }
            }
        }

        $this->render('back/materiel/categories/form', [
            'title' => 'Modifier une catégorie',
            'mode' => 'edit',
            'category' => $category,
            'old' => $old,
            'errors' => $errors,
        ], 'admin');
    }

    public function delete(): void
    {
        AuthController::requirePermission('materiel.manage');
        $this->requirePost();
        $this->requireCsrf();
        $category = $this->findOr404((int) ($_POST['id'] ?? 0));

        $stmt = $this->db->prepare('SELECT COUNT(*) FROM materiel WHERE categorie_id = :id');
        $stmt->execute(['id' => $category->getId()]);
        if ((int) $stmt->fetchColumn() > 0) {
            flash('error', 'Cette catégorie contient du matériel et ne peut pas être supprimée.');
        } else {
            $stmt = $this->db->prepare('DELETE FROM categories_materiel WHERE id = :id');
            $stmt->execute(['id' => $category->getId()]);
            flash('success', 'La catégorie a été supprimée.');
        }
        redirect('categories_materiel');
    }

    private function findOr404(?int $id = null): CategorieMaterielModel
    {
        $id ??= (int) ($_GET['id'] ?? 0);
        $stmt = $this->db->prepare('SELECT * FROM categories_materiel WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            $this->abort(404, 'Cette catégorie n’existe pas ou a été supprimée.');
        }
        return CategorieMaterielModel::fromArray($row);
    }

    private function validate(array $input, ?int $excludeId = null): array
    {
        $nom = trim((string) ($input['nom'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        $errors = [];

        if ($nom === '' || mb_strlen($nom) > 80) {
            $errors['nom'] = 'Le nom est obligatoire et ne peut pas dépasser 80 caractères.';
        }
        if (mb_strlen($description) > 500) {
            $errors['description'] = 'La description ne peut pas dépasser 500 caractères.';
        }
        if ($nom !== '') {
            $stmt = $this->db->prepare('SELECT id FROM categories_materiel WHERE nom = :nom AND id <> :id LIMIT 1');
            $stmt->execute(['nom' => $nom, 'id' => $excludeId ?? 0]);
            if ($stmt->fetch()) {
                $errors['nom'] = 'Cette catégorie existe déjà.';
            }
        }

        return [$errors, ['nom' => $nom, 'description' => $description]];
    }

    private function keepOld(array $post): array
    {
        unset($post['csrf_token']);
        return [
            'nom' => trim((string) ($post['nom'] ?? '')),
            'description' => trim((string) ($post['description'] ?? '')),
        ];
    }
}