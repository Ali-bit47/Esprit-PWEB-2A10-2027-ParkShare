<?php
/**
 * Create, display, edit, delete, and moderate forum publications.
 */
class PublicationController extends Controller
{
    protected string $page = 'forum';

    public function show(): void
    {
        $this->requireForumAccess();
        $publication = $this->findPublicationOr404($this->requestId($_GET['id'] ?? null), AuthController::can('forum.moderate'));
        $this->render('front/forum/publication', [
            'title' => $publication->getTitle(),
            'publication' => $publication,
        ]);
    }

    public function create(): void
    {
        $this->requirePostPermission();
        $this->publicationForm(null);
    }

    public function edit(): void
    {
        $this->requirePostPermission();
        $publication = $this->findPublicationOr404($this->requestId($_GET['id'] ?? null), true);
        $this->authorizePublication($publication);
        $this->publicationForm($publication);
    }

    public function delete(): void
    {
        $this->requirePostPermission();
        $this->requirePost();
        $this->requireForumCsrf();
        $publication = $this->findPublicationOr404($this->requestId($_POST['id'] ?? null), true);
        $this->authorizePublication($publication);
        $stmt = $this->db->prepare('DELETE FROM publications WHERE id = :id');
        $stmt->execute(['id' => $publication->getId()]);
        flash('success', 'La publication a été supprimée.');
        redirect('forum_show', ['id' => $publication->getForumId()]);
    }

    public function moderate(): void
    {
        AuthController::requirePermission('forum.moderate');
        $this->requirePost();
        $this->requireForumCsrf();
        $publication = $this->findPublicationOr404($this->requestId($_POST['id'] ?? null), true);
        $status = is_string($_POST['status'] ?? null) ? $_POST['status'] : '';
        if (!in_array($status, ['published', 'hidden'], true)) {
            $this->abort(400, 'Statut de publication invalide.');
        }
        $stmt = $this->db->prepare('UPDATE publications SET status = :status WHERE id = :id');
        $stmt->execute(['status' => $status, 'id' => $publication->getId()]);
        flash('success', $status === 'hidden' ? 'La publication a été masquée.' : 'La publication est de nouveau visible.');
        redirect('admin_forum');
    }

    private function publicationForm(?PublicationModel $publication): void
    {
        $errors = [];
        $forums = $this->findForums();
        $old = [
            'forum_id' => (string) ($publication?->getForumId() ?? ($_GET['forum_id'] ?? '')),
            'title' => $publication?->getTitle() ?? '',
            'content' => $publication?->getContent() ?? '',
        ];

        if ($this->isPost()) {
            $this->requireForumCsrf();
            $old = [
                'forum_id' => is_string($_POST['forum_id'] ?? null) ? $_POST['forum_id'] : '',
                'title' => is_string($_POST['title'] ?? null) ? trim($_POST['title']) : '',
                'content' => is_string($_POST['content'] ?? null) ? trim($_POST['content']) : '',
            ];
            $forumId = $this->requestId($old['forum_id']);
            if ($forumId < 1 || !$this->forumExists($forumId)) {
                $errors['forum_id'] = 'Sélectionnez un forum valide.';
            }
            if ($old['title'] === '' || mb_strlen($old['title']) > 160) {
                $errors['title'] = 'Le titre est obligatoire (160 caractères maximum).';
            }
            if (mb_strlen($old['content']) < 10 || mb_strlen($old['content']) > 10000) {
                $errors['content'] = 'Le texte doit contenir entre 10 et 10 000 caractères.';
            }

            if (!$errors) {
                if ($publication) {
                    $stmt = $this->db->prepare(
                        'UPDATE publications SET forum_id = :forum_id, title = :title, content = :content WHERE id = :id'
                    );
                    $stmt->execute([
                        'forum_id' => $forumId,
                        'title' => $old['title'],
                        'content' => $old['content'],
                        'id' => $publication->getId(),
                    ]);
                    $targetId = $forumId;
                    flash('success', 'La publication a été mise à jour.');
                } else {
                    $stmt = $this->db->prepare(
                        'INSERT INTO publications (forum_id, user_id, title, content) VALUES (:forum_id, :user_id, :title, :content)'
                    );
                    $stmt->execute([
                        'forum_id' => $forumId,
                        'user_id' => (int) $_SESSION['user_id'],
                        'title' => $old['title'],
                        'content' => $old['content'],
                    ]);
                    $targetId = $forumId;
                    flash('success', 'Votre publication a été ajoutée au forum.');
                }
                redirect('forum_show', ['id' => $targetId]);
            }
        }

        $this->render('front/forum/publication_form', [
            'title' => $publication ? 'Modifier une publication' : 'Nouvelle publication',
            'publication' => $publication,
            'forums' => $forums,
            'errors' => $errors,
            'old' => $old,
        ]);
    }

    /** @return ForumModel[] */
    private function findForums(): array
    {
        $stmt = $this->db->query('SELECT id, name, description FROM forums ORDER BY name ASC');
        return array_map(static fn(array $row): ForumModel => ForumModel::fromArray($row), $stmt->fetchAll());
    }

    private function forumExists(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM forums WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return (bool) $stmt->fetchColumn();
    }

    private function findPublicationOr404(int $id, bool $includeHidden): PublicationModel
    {
        if ($id < 1) {
            $this->abort(404, 'Cette publication n’existe pas.');
        }
        $sql = 'SELECT p.*, f.name AS forum_name, CONCAT(u.prenom, \' \', u.nom) AS author_name, u.username AS author_username
                FROM publications p
                INNER JOIN forums f ON f.id = p.forum_id
                INNER JOIN users u ON u.id = p.user_id
                WHERE p.id = :id';
        if (!$includeHidden) {
            $sql .= " AND p.status = 'published'";
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            $this->abort(404, 'Cette publication n’existe pas.');
        }
        return PublicationModel::fromArray($row);
    }

    private function requireForumAccess(): void
    {
        AuthController::requireAuth();
        if (!AuthController::can('forum.post') && !AuthController::can('forum.moderate')) {
            $this->abort(403, 'Vous n’avez pas les droits nécessaires pour accéder au forum.');
        }
    }

    private function requirePostPermission(): void
    {
        AuthController::requireAuth();
        if (!AuthController::can('forum.post') && !AuthController::can('forum.moderate')) {
            $this->abort(403, 'Vous n’avez pas les droits nécessaires pour publier.');
        }
    }

    private function requireForumCsrf(): void
    {
        $token = $_POST['csrf_token'] ?? null;
        if (!is_string($token) || !AuthController::verifyCsrfToken($token)) {
            $this->abort(403, 'Jeton de sécurité invalide. Rechargez la page et réessayez.');
        }
    }

    private function authorizePublication(PublicationModel $publication): void
    {
        if ($publication->getUserId() !== (int) $_SESSION['user_id'] && !AuthController::can('forum.moderate')) {
            $this->abort(403, 'Vous ne pouvez modifier que vos propres publications.');
        }
    }

    private function requestId(mixed $value): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT);
        return $id === false ? 0 : (int) $id;
    }
}
