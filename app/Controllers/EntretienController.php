<?php

class EntretienController extends Controller
{
    protected string $page = 'signalement';

    private const PAGE_SIZE = 25;

    public function create(): void
    {
        AuthController::requirePermission('entretiens.report');

        $errors = [];
        $old = [
            'titre' => '',
            'description' => '',
            'emplacement' => '',
            'categorie' => 'materiel',
            'priorite' => 'normale',
        ];

        if ($this->isPost()) {
            $this->requirePost();
            $this->requireCsrf();
            $old = [
                'titre' => is_string($_POST['titre'] ?? null) ? trim($_POST['titre']) : '',
                'description' => is_string($_POST['description'] ?? null) ? trim($_POST['description']) : '',
                'emplacement' => is_string($_POST['emplacement'] ?? null) ? trim($_POST['emplacement']) : '',
                'categorie' => is_string($_POST['categorie'] ?? null) ? $_POST['categorie'] : '',
                'priorite' => is_string($_POST['priorite'] ?? null) ? $_POST['priorite'] : '',
            ];

            if (mb_strlen($old['titre']) < 5 || mb_strlen($old['titre']) > 120) {
                $errors['titre'] = 'Le titre doit contenir entre 5 et 120 caractères.';
            }
            if (mb_strlen($old['description']) < 20 || mb_strlen($old['description']) > 4000) {
                $errors['description'] = 'La description doit contenir entre 20 et 4 000 caractères.';
            }
            if (mb_strlen($old['emplacement']) < 3 || mb_strlen($old['emplacement']) > 160) {
                $errors['emplacement'] = 'Indiquez un emplacement de 3 à 160 caractères.';
            }
            if (!isset(EntretienModel::CATEGORIES[$old['categorie']])) {
                $errors['categorie'] = 'Choisissez une catégorie valide.';
            }
            if (!isset(EntretienModel::PRIORITIES[$old['priorite']])) {
                $errors['priorite'] = 'Choisissez un niveau de priorité valide.';
            }

            if (!$errors) {
                $stmt = $this->db->prepare(
                    'INSERT INTO entretiens (reporter_id, titre, description, emplacement, categorie, priorite)
                     VALUES (:reporter_id, :titre, :description, :emplacement, :categorie, :priorite)'
                );
                $stmt->execute([
                    'reporter_id' => (int) $_SESSION['user_id'],
                    'titre' => $old['titre'],
                    'description' => $old['description'],
                    'emplacement' => $old['emplacement'],
                    'categorie' => $old['categorie'],
                    'priorite' => $old['priorite'],
                ]);
                flash('success', 'Votre signalement a été envoyé à l’équipe de maintenance.');
                redirect('mes_entretiens');
            }
        }

        $this->render('front/entretiens/form', [
            'title' => 'Signaler un problème',
            'errors' => $errors,
            'old' => $old,
        ]);
    }

    public function mine(): void
    {
        AuthController::requirePermission('entretiens.report');
        $stmt = $this->db->prepare(
            $this->selectEntretien()
            . ' WHERE e.reporter_id = :reporter_id ORDER BY e.created_at DESC LIMIT 100'
        );
        $stmt->execute(['reporter_id' => (int) $_SESSION['user_id']]);

        $this->render('front/entretiens/index', [
            'title' => 'Mes signalements',
            'entretiens' => $this->mapEntretiens($stmt->fetchAll()),
        ]);
    }

    public function show(): void
    {
        AuthController::requirePermission('entretiens.report');
        $entretien = $this->findEntretienOr404($this->requestId($_GET['id'] ?? null));
        if ($entretien->getReporterId() !== (int) $_SESSION['user_id']) {
            $this->abort(403, 'Vous ne pouvez consulter que vos propres signalements.');
        }

        $this->render('front/entretiens/show', [
            'title' => $entretien->getTitre(),
            'entretien' => $entretien,
            'traitements' => $this->findTraitements($entretien->getId()),
        ]);
    }

    public function index(): void
    {
        AuthController::requirePermission('entretiens.manage');

        $status = is_string($_GET['statut'] ?? null) ? $_GET['statut'] : '';
        if ($status !== '' && !isset(EntretienModel::STATUSES[$status])) {
            $status = '';
        }
        $query = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';
        $page = max(1, $this->requestId($_GET['page'] ?? 1));
        $filters = ['statut' => $status, 'q' => $query];
        $total = $this->countEntretiens($filters);
        $pages = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min($page, $pages);
        $offset = ($page - 1) * self::PAGE_SIZE;
        [$where, $params] = $this->whereClause($filters);
        $stmt = $this->db->prepare(
            $this->selectEntretien() . $where
            . ' ORDER BY e.created_at DESC LIMIT ' . self::PAGE_SIZE . ' OFFSET ' . $offset
        );
        $stmt->execute($params);

        $this->render('back/entretiens/index', [
            'title' => 'Signalements de maintenance',
            'currentPage' => 'admin_entretiens',
            'entretiens' => $this->mapEntretiens($stmt->fetchAll()),
            'filters' => $filters,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ], 'admin');
    }

    public function adminShow(): void
    {
        AuthController::requirePermission('entretiens.manage');
        $entretien = $this->findEntretienOr404($this->requestId($_GET['id'] ?? null));
        $techniciens = $this->findTechniciens();

        $this->render('back/entretiens/show', [
            'title' => $entretien->getTitre(),
            'currentPage' => 'admin_entretiens',
            'entretien' => $entretien,
            'traitements' => $this->findTraitements($entretien->getId()),
            'techniciens' => $techniciens,
            'allowedStatuses' => TraitementController::availableStatuses($entretien->getStatut()),
            'isAdmin' => AuthController::hasRole('admin'),
        ], 'admin');
    }

    private function selectEntretien(): string
    {
        return "SELECT e.*,
                       COALESCE(NULLIF(CONCAT_WS(' ', reporter.prenom, reporter.nom), ''), 'Utilisateur supprimé') AS reporter_nom,
                       COALESCE(NULLIF(CONCAT_WS(' ', tech.prenom, tech.nom), ''), 'Non assigné') AS technicien_nom
                FROM entretiens e
                LEFT JOIN users reporter ON reporter.id = e.reporter_id
                LEFT JOIN users tech ON tech.id = e.technicien_id";
    }

    private function findEntretienOr404(int $id): EntretienModel
    {
        if ($id < 1) {
            $this->abort(404, 'Ce signalement n’existe pas.');
        }
        $stmt = $this->db->prepare($this->selectEntretien() . ' WHERE e.id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            $this->abort(404, 'Ce signalement n’existe pas.');
        }
        return EntretienModel::fromArray($row);
    }

    private function findTraitements(int $entretienId): array
    {
        $stmt = $this->db->prepare(
            "SELECT t.*,
                    COALESCE(NULLIF(CONCAT_WS(' ', u.prenom, u.nom), ''), 'Utilisateur supprimé') AS auteur_nom
             FROM traitements t
             LEFT JOIN users u ON u.id = t.auteur_id
             WHERE t.entretien_id = :entretien_id
             ORDER BY t.created_at DESC, t.id DESC"
        );
        $stmt->execute(['entretien_id' => $entretienId]);
        return array_map(
            static fn(array $row): TraitementModel => TraitementModel::fromArray($row),
            $stmt->fetchAll()
        );
    }

    private function findTechniciens(): array
    {
        $stmt = $this->db->query(
            "SELECT id, nom, prenom FROM users WHERE role = 'technicien' AND statut = 'actif' ORDER BY nom, prenom"
        );
        return $stmt->fetchAll();
    }

    private function countEntretiens(array $filters): int
    {
        [$where, $params] = $this->whereClause($filters);
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM entretiens e' . $where);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    private function whereClause(array $filters): array
    {
        $where = [];
        $params = [];
        if ($filters['statut'] !== '') {
            $where[] = 'e.statut = :statut';
            $params['statut'] = $filters['statut'];
        }
        if ($filters['q'] !== '') {
            $where[] = '(e.titre LIKE :titre OR e.emplacement LIKE :emplacement OR e.description LIKE :description)';
            $like = '%' . addcslashes($filters['q'], '%_\\') . '%';
            $params['titre'] = $like;
            $params['emplacement'] = $like;
            $params['description'] = $like;
        }
        return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
    }

    private function mapEntretiens(array $rows): array
    {
        return array_map(
            static fn(array $row): EntretienModel => EntretienModel::fromArray($row),
            $rows
        );
    }

    private function requestId(mixed $value): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT);
        return $id === false ? 0 : (int) $id;
    }
}
