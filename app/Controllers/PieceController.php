<?php
/**
 * app/Controllers/PieceController.php
 * Module Pièces de rechange et stock (Back Office, permission pieces.manage :
 * administrateur et technicien). La suppression d'une pièce est réservée à l'administrateur.
 * Aucune requête SQL ici : tout passe par PieceRepository ; les règles métier par PieceModel.
 */

class PieceController extends Controller
{
    protected string $page = 'admin_pieces';

    private ?PieceRepository $repo = null;

    private function repo(): PieceRepository
    {
        return $this->repo ??= new PieceRepository($this->db);
    }

    // index.php?action=admin_pieces
    public function index(): void
    {
        AuthController::requirePermission('pieces.manage');

        $niveau = in_array($_GET['niveau'] ?? '', ['alerte', 'rupture'], true) ? $_GET['niveau'] : '';
        $filters = ['q' => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100), 'niveau' => $niveau];
        $result = $this->repo()->search($filters, max(1, (int) ($_GET['page'] ?? 1)));

        $this->render('back/pieces/index', [
            'title'   => 'Pièces de rechange et stock',
            'pieces'  => $result['items'],
            'total'   => $result['total'],
            'page'    => $result['page'],
            'pages'   => $result['pages'],
            'filters' => $filters,
            'stats'   => $this->repo()->stats(),
        ], 'admin');
    }

    // index.php?action=piece_create
    public function create(): void
    {
        AuthController::requirePermission('pieces.manage');
        $errors = [];
        $old = ['reference' => '', 'nom' => '', 'description' => '', 'quantite' => '0', 'seuil_alerte' => '5', 'prix_unitaire' => '', 'emplacement' => ''];

        if ($this->isPost()) {
            $this->requireCsrf();
            $old = $this->keepOld($_POST, $old);
            [$errors, $data] = PieceModel::validate($old, true);
            if (!isset($errors['reference']) && $this->repo()->referenceExists($data['reference'])) {
                $errors['reference'] = 'Cette référence existe déjà.';
            }
            if (!$errors) {
                $id = $this->repo()->create($data, (int) $_SESSION['user_id']);
                flash('success', 'La pièce « ' . $data['nom'] . ' » a été ajoutée au stock.');
                redirect('piece_show', ['id' => $id]);
            }
        }

        $this->render('back/pieces/form', [
            'title' => 'Ajouter une pièce', 'mode' => 'create', 'piece' => null, 'old' => $old, 'errors' => $errors,
        ], 'admin');
    }

    // index.php?action=piece_show&id=…
    public function show(): void
    {
        AuthController::requirePermission('pieces.manage');
        $this->renderShow($this->findOr404());
    }

    // index.php?action=piece_edit&id=…
    public function edit(): void
    {
        AuthController::requirePermission('pieces.manage');
        $piece = $this->findOr404();
        $errors = [];
        $old = [
            'reference'     => $piece->getReference(),
            'nom'           => $piece->getNom(),
            'description'   => $piece->getDescription(),
            'seuil_alerte'  => (string) $piece->getSeuilAlerte(),
            'prix_unitaire' => number_format($piece->getPrixUnitaire(), 3, '.', ''),
            'emplacement'   => $piece->getEmplacement(),
        ];

        if ($this->isPost()) {
            $this->requireCsrf();
            $old = $this->keepOld($_POST, $old);
            [$errors, $data] = PieceModel::validate($old, false);
            if (!isset($errors['reference']) && $this->repo()->referenceExists($data['reference'], $piece->getId())) {
                $errors['reference'] = 'Cette référence existe déjà.';
            }
            if (!$errors) {
                $this->repo()->update($piece->getId(), $data);
                flash('success', 'La pièce a été mise à jour.');
                redirect('piece_show', ['id' => $piece->getId()]);
            }
        }

        $this->render('back/pieces/form', [
            'title' => 'Modifier ' . $piece->getNom(), 'mode' => 'edit', 'piece' => $piece, 'old' => $old, 'errors' => $errors,
        ], 'admin');
    }

    // POST index.php?action=piece_movement — entrée ou sortie de stock
    public function movement(): void
    {
        AuthController::requirePermission('pieces.manage');
        $this->requirePost();
        $this->requireCsrf();
        $piece = $this->findOr404((int) ($_POST['id'] ?? 0));

        [$errors, $data] = PieceModel::validateMovement($_POST);
        if ($errors) {
            $this->renderShow($piece, $errors, $_POST);
            return;
        }
        try {
            $stock = $this->repo()->move($piece->getId(), $data['type'], $data['quantite'], (int) $_SESSION['user_id'], $data['commentaire']);
            flash('success', ($data['type'] === PieceModel::TYPE_IN ? 'Entrée' : 'Sortie') . ' enregistrée. Stock actuel : ' . $stock . '.');
        } catch (DomainException $e) {
            flash('error', $e->getMessage());
        }
        redirect('piece_show', ['id' => $piece->getId()]);
    }

    // POST index.php?action=piece_delete (administrateur uniquement)
    public function delete(): void
    {
        AuthController::requirePermission('pieces.manage');
        AuthController::requireRole('admin');
        $this->requirePost();
        $this->requireCsrf();
        $piece = $this->findOr404((int) ($_POST['id'] ?? 0));
        $this->repo()->delete($piece->getId());
        flash('success', 'La pièce « ' . $piece->getNom() . ' » et son historique ont été supprimés.');
        redirect('admin_pieces');
    }

    // ------------------------------------------------------------------

    private function renderShow(PieceModel $piece, array $errors = [], array $old = []): void
    {
        $this->render('back/pieces/show', [
            'title'     => $piece->getNom(),
            'piece'     => $piece,
            'movements' => $this->repo()->movements($piece->getId()),
            'errors'    => $errors,
            'old'       => $old,
        ], 'admin');
    }

    private function findOr404(?int $id = null): PieceModel
    {
        $piece = $this->repo()->find($id ?? (int) ($_GET['id'] ?? 0));
        if (!$piece) {
            $this->abort(404, 'Cette pièce n’existe pas ou a été supprimée.');
        }
        return $piece;
    }

    /** Valeurs ré-affichées dans le formulaire après une erreur. */
    private function keepOld(array $post, array $defaults): array
    {
        foreach ($defaults as $key => $default) {
            $defaults[$key] = trim((string) ($post[$key] ?? $default));
        }
        return $defaults;
    }
}
