<?php

class CommentController extends Controller
{
    protected string $page = 'forum';

    public const CONTENT_MIN = 2;
    public const CONTENT_MAX = 1000;
    public const FLOOD_MAX = 5;
    public const FLOOD_MINUTES = 1;
    public const PER_PAGE_ADMIN = 20;

    public const SELECT_WITH_JOINS =
        'SELECT c.*, CONCAT(u.prenom, \' \', u.nom) AS author_name, u.username AS author_username,
                p.title AS publication_title
         FROM publication_comments c
         INNER JOIN users u ON u.id = c.user_id
         INNER JOIN publications p ON p.id = c.publication_id';

    public function create(): void
    {
        $this->requireMember();
        $this->requirePost();
        $this->requireCsrf();

        $publicationId = $this->requestId($_POST['publication_id'] ?? null);
        $content = is_string($_POST['content'] ?? null) ? trim($_POST['content']) : '';
        $userId = (int) $_SESSION['user_id'];

        $stmt = $this->db->prepare(
            'SELECT p.id, p.status, f.status AS forum_status FROM publications p INNER JOIN forums f ON f.id = p.forum_id WHERE p.id = :id'
        );
        $stmt->execute(['id' => $publicationId]);
        $publication = $stmt->fetch();
        if (!$publication) {
            $this->abort(404, 'Cette publication n’existe pas ou a été supprimée.');
        }

        $error = $this->validate($content);
        if (!$error && $publication['status'] !== 'published') {
            $error = 'Cette publication n’est pas visible : impossible de la commenter.';
        }
        if (!$error && $publication['forum_status'] !== 'open') {
            $error = 'Ce thème est fermé : les commentaires sont désactivés.';
        }
        if (!$error && !AuthController::can('forum.moderate') && $this->isFlooding($userId)) {
            $error = 'Vous commentez trop vite. Patientez une minute.';
        }

        if ($error) {
            $this->respond(false, $error, [], $publicationId);
        }

        $stmt = $this->db->prepare('INSERT INTO publication_comments (publication_id, user_id, content) VALUES (:pid, :uid, :content)');
        $stmt->execute(['pid' => $publicationId, 'uid' => $userId, 'content' => $content]);
        $comment = $this->findOr404((int) $this->db->lastInsertId());

        $this->respond(true, 'Commentaire ajouté.', [
            'html'  => $this->renderComment($comment),
            'count' => $this->countFor($publicationId),
        ], $publicationId);
    }

    public function delete(): void
    {
        $this->requireMember();
        $this->requirePost();
        $this->requireCsrf();
        $comment = $this->findOr404($this->requestId($_POST['id'] ?? null));

        if ($comment->getUserId() !== (int) $_SESSION['user_id'] && !AuthController::can('forum.moderate')) {
            $this->abort(403, 'Vous ne pouvez supprimer que vos propres commentaires.');
        }

        $stmt = $this->db->prepare('DELETE FROM publication_comments WHERE id = :id');
        $stmt->execute(['id' => $comment->getId()]);
        $this->respond(true, 'Commentaire supprimé.', ['count' => $this->countFor($comment->getPublicationId())], $comment->getPublicationId());
    }

    public function adminIndex(): void
    {
        AuthController::requirePermission('forum.moderate');
        $total = (int) $this->db->query('SELECT COUNT(*) FROM publication_comments')->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PER_PAGE_ADMIN));
        $page = min(max(1, $this->requestId($_GET['page'] ?? 1)), $pages);

        $stmt = $this->db->query(
            self::SELECT_WITH_JOINS . ' ORDER BY c.created_at DESC, c.id DESC
             LIMIT ' . self::PER_PAGE_ADMIN . ' OFFSET ' . (($page - 1) * self::PER_PAGE_ADMIN)
        );

        $this->render('back/forum/comments', [
            'title'       => 'Commentaires du forum',
            'currentPage' => 'admin_forum',
            'comments'    => array_map(fn(array $row) => CommentModel::fromArray($row), $stmt->fetchAll()),
            'stats'       => (new PublicationController())->stats(),
            'total'       => $total,
            'page'        => $page,
            'pages'       => $pages,
        ], 'admin');
    }

    public function adminDelete(): void
    {
        AuthController::requirePermission('forum.moderate');
        $this->requirePost();
        $this->requireCsrf();
        $comment = $this->findOr404($this->requestId($_POST['id'] ?? null));

        $stmt = $this->db->prepare('DELETE FROM publication_comments WHERE id = :id');
        $stmt->execute(['id' => $comment->getId()]);
        flash('success', 'Le commentaire a été supprimé.');
        redirect('admin_comments');
    }


    private function validate(string $content): ?string
    {
        $length = mb_strlen($content);
        if ($content === '') {
            return 'Écrivez un commentaire.';
        }
        if ($length < self::CONTENT_MIN || $length > self::CONTENT_MAX) {
            return 'Le commentaire doit contenir entre ' . self::CONTENT_MIN . ' et ' . self::CONTENT_MAX . ' caractères.';
        }
        if (preg_match('/[<>]/', $content)) {
            return 'Les caractères < et > ne sont pas autorisés.';
        }
        $normalized = ' ' . preg_replace('/[^a-z0-9]+/', ' ', strtr(mb_strtolower($content), [
            'à' => 'a', 'â' => 'a', 'ç' => 'c', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        ])) . ' ';
        foreach (PublicationController::BANNED_WORDS as $word) {
            if (str_contains($normalized, ' ' . $word . ' ')) {
                return 'Le commentaire contient un mot interdit. Restez courtois.';
            }
        }
        if (preg_match('/(?<!\d)(?:(?:\+|00)216[\s.\-]?)?[234579]\d(?:[\s.\-]?\d){6}(?!\d)/', $content)
            || preg_match('/[a-z0-9._%+\-]+@[a-z0-9.\-]+\.[a-z]{2,}/i', $content)) {
            return 'Pas de numéro ni d’email dans les commentaires : les échanges passent par ParkShare.';
        }
        return null;
    }

    private function isFlooding(int $userId): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM publication_comments WHERE user_id = :uid AND created_at >= NOW() - INTERVAL ' . self::FLOOD_MINUTES . ' MINUTE'
        );
        $stmt->execute(['uid' => $userId]);
        return (int) $stmt->fetchColumn() >= self::FLOOD_MAX;
    }

    private function findOr404(int $id): CommentModel
    {
        $stmt = $this->db->prepare(self::SELECT_WITH_JOINS . ' WHERE c.id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            $this->abort(404, 'Ce commentaire n’existe pas ou a été supprimé.');
        }
        return CommentModel::fromArray($row);
    }

    private function countFor(int $publicationId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM publication_comments WHERE publication_id = :pid');
        $stmt->execute(['pid' => $publicationId]);
        return (int) $stmt->fetchColumn();
    }

    private function renderComment(CommentModel $comment): string
    {
        ob_start();
        require __DIR__ . '/../Views/pages/front/forum/_comment.php';
        return (string) ob_get_clean();
    }

    private function requireMember(): void
    {
        AuthController::requireAuth();
        if (!(new PublicationController())->canPost()) {
            $this->abort(403, 'Votre profil ne permet pas de réagir sur le forum.');
        }
    }

    private function respond(bool $ok, string $message, array $data, int $publicationId): never
    {
        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => $ok, 'message' => $message] + $data);
            exit;
        }
        flash($ok ? 'success' : 'error', $message);
        header('Location: ' . url('publication_show', ['id' => $publicationId]) . '#comments');
        exit;
    }

    private function requestId(mixed $value): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT);
        return $id === false ? 0 : (int) $id;
    }
}
