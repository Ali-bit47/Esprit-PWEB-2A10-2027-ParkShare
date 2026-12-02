<?php
/**
 * Forum categories and administrator moderation pages.
 */
class ForumController extends Controller
{
    protected string $page = 'forum';

    public function index(): void
    {
        $this->requireForumAccess();
        $this->render('front/forum/index', [
            'title' => 'Forum',
            'forums' => $this->findForums(),
            'publications' => $this->findPublications(null, 8),
        ]);
    }

    public function show(): void
    {
        $this->requireForumAccess();
        $forum = $this->findForumOr404($this->requestId($_GET['id'] ?? null));
        $page = max(1, $this->requestId($_GET['page'] ?? 1));
        $pageSize = 10;
        $total = $this->countPublications($forum->getId());
        $pages = max(1, (int) ceil($total / $pageSize));
        $page = min($page, $pages);

        $this->render('front/forum/show', [
            'title' => $forum->getName(),
            'forum' => $forum,
            'publications' => $this->findPublications($forum->getId(), $pageSize, ($page - 1) * $pageSize),
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
        ]);
    }

    public function adminIndex(): void
    {
        AuthController::requirePermission('forum.moderate');
        $this->render('back/forum/index', [
            'title' => 'Modération du forum',
            'currentPage' => 'admin_forum',
            'forums' => $this->findForums(true),
            'publications' => $this->findPublications(null, 50, 0, true),
        ], 'admin');
    }

    public function create(): void
    {
        AuthController::requirePermission('forum.moderate');
        $this->forumForm(null);
    }

    public function edit(): void
    {
        AuthController::requirePermission('forum.moderate');
        $forum = $this->findForumOr404($this->requestId($_GET['id'] ?? null));
        $this->forumForm($forum);
    }

    public function delete(): void
    {
        AuthController::requirePermission('forum.moderate');
        $this->requirePost();
        $this->requireForumCsrf();
        $forum = $this->findForumOr404($this->requestId($_POST['id'] ?? null));

        if ($forum->getPublicationCount() > 0) {
            flash('error', 'Ce forum contient des publications. Supprimez-les avant de supprimer le forum.');
        } else {
            $stmt = $this->db->prepare('DELETE FROM forums WHERE id = :id');
            $stmt->execute(['id' => $forum->getId()]);
            flash('success', 'Le forum « ' . $forum->getName() . ' » a été supprimé.');
        }
        redirect('admin_forum');
    }

    private function forumForm(?ForumModel $forum): void
    {
        $errors = [];
        $old = [
            'name' => $forum?->getName() ?? '',
            'description' => $forum?->getDescription() ?? '',
        ];

        if ($this->isPost()) {
            $this->requireForumCsrf();
            $old = [
                'name' => is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '',
                'description' => is_string($_POST['description'] ?? null) ? trim($_POST['description']) : '',
            ];
            if ($old['name'] === '' || mb_strlen($old['name']) > 80) {
                $errors['name'] = 'Le nom du forum est obligatoire (80 caractères maximum).';
            }
            if (mb_strlen($old['description']) > 500) {
                $errors['description'] = 'La description ne peut pas dépasser 500 caractères.';
            }
            if (!$errors && $this->forumNameExists($old['name'], $forum?->getId() ?? 0)) {
                $errors['name'] = 'Un forum porte déjà ce nom.';
            }

            if (!$errors) {
                if ($forum) {
                    $stmt = $this->db->prepare('UPDATE forums SET name = :name, description = :description WHERE id = :id');
                    $stmt->execute([
                        'name' => $old['name'],
                        'description' => $old['description'],
                        'id' => $forum->getId(),
                    ]);
                    flash('success', 'Le forum a été mis à jour.');
                } else {
                    $stmt = $this->db->prepare('INSERT INTO forums (name, description, created_by) VALUES (:name, :description, :created_by)');
                    $stmt->execute([
                        'name' => $old['name'],
                        'description' => $old['description'],
                        'created_by' => (int) $_SESSION['user_id'],
                    ]);
                    flash('success', 'Le forum a été créé.');
                }
                redirect('admin_forum');
            }
        }

        $this->render('back/forum/form', [
            'title' => $forum ? 'Modifier un forum' : 'Créer un forum',
            'currentPage' => 'admin_forum',
            'forum' => $forum,
            'errors' => $errors,
            'old' => $old,
        ], 'admin');
    }

    /** @return ForumModel[] */
    private function findForums(bool $includeHidden = false): array
    {
        $statusFilter = $includeHidden ? '' : " AND p.status = 'published'";
        $stmt = $this->db->query(
            'SELECT f.*,
                    (SELECT COUNT(*) FROM publications p WHERE p.forum_id = f.id' . $statusFilter . ') AS publication_count
             FROM forums f
             ORDER BY f.name ASC'
        );
        return array_map(static fn(array $row): ForumModel => ForumModel::fromArray($row), $stmt->fetchAll());
    }

    /** @return PublicationModel[] */
    private function findPublications(?int $forumId, int $limit, int $offset = 0, bool $includeHidden = false): array
    {
        $where = [];
        $params = [];
        if ($forumId !== null) {
            $where[] = 'p.forum_id = :forum_id';
            $params['forum_id'] = $forumId;
        }
        if (!$includeHidden) {
            $where[] = "p.status = 'published'";
        }
        $sql = 'SELECT p.*, f.name AS forum_name, CONCAT(u.prenom, \' \', u.nom) AS author_name, u.username AS author_username
                FROM publications p
                INNER JOIN forums f ON f.id = p.forum_id
                INNER JOIN users u ON u.id = p.user_id'
             . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
             . ' ORDER BY p.created_at DESC LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return array_map(static fn(array $row): PublicationModel => PublicationModel::fromArray($row), $stmt->fetchAll());
    }

    private function countPublications(int $forumId): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM publications WHERE forum_id = :forum_id AND status = 'published'");
        $stmt->execute(['forum_id' => $forumId]);
        return (int) $stmt->fetchColumn();
    }

    private function forumNameExists(string $name, int $excludeId): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM forums WHERE name = :name AND id <> :exclude_id');
        $stmt->execute(['name' => $name, 'exclude_id' => $excludeId]);
        return (bool) $stmt->fetchColumn();
    }

    private function findForumOr404(int $id): ForumModel
    {
        if ($id < 1) {
            $this->abort(404, 'Ce forum n’existe pas.');
        }
        $stmt = $this->db->prepare(
            'SELECT f.*,
                    (SELECT COUNT(*) FROM publications p WHERE p.forum_id = f.id) AS publication_count
             FROM forums f
             WHERE f.id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            $this->abort(404, 'Ce forum n’existe pas.');
        }
        return ForumModel::fromArray($row);
    }

    private function requireForumAccess(): void
    {
        AuthController::requireAuth();
        if (!AuthController::can('forum.post') && !AuthController::can('forum.moderate')) {
            $this->abort(403, 'Vous n’avez pas les droits nécessaires pour accéder au forum.');
        }
    }

    private function requireForumCsrf(): void
    {
        $token = $_POST['csrf_token'] ?? null;
        if (!is_string($token) || !AuthController::verifyCsrfToken($token)) {
            $this->abort(403, 'Jeton de sécurité invalide. Rechargez la page et réessayez.');
        }
    }

    private function requestId(mixed $value): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT);
        return $id === false ? 0 : (int) $id;
    }
}
