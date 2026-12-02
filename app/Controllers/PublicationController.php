<?php











class PublicationController extends Controller
{
    protected string $page = 'forum';

    public const TITLE_MIN = 5;
    public const TITLE_MAX = 160;
    public const CONTENT_MIN = 20;
    public const CONTENT_MAX = 5000;
    public const EDIT_WINDOW_HOURS = 24;
    public const FLOOD_MAX = 3;
    public const FLOOD_MINUTES = 10;
    public const REPORT_THRESHOLD = 3;
    public const PER_PAGE_ADMIN = 15;

    public const STATUSES = ['published' => 'Publiée', 'pending' => 'En attente', 'hidden' => 'Masquée'];
    public const REPORT_REASONS = [
        'spam'       => 'Spam ou publicité',
        'insulte'    => 'Propos insultants',
        'arnaque'    => 'Tentative d’arnaque',
        'hors_sujet' => 'Hors sujet',
    ];


    public const BANNED_WORDS = ['idiot', 'imbecile', 'cretin', 'connard', 'salaud', 'abruti', 'debile', 'nul a chier'];


    public const SELECT_WITH_JOINS =
        'SELECT p.*, f.name AS forum_name, f.status AS forum_status,
                CONCAT(u.prenom, \' \', u.nom) AS author_name, u.username AS author_username,
                (SELECT COUNT(*) FROM publication_reports r WHERE r.publication_id = p.id) AS report_count,
                TIMESTAMPDIFF(MINUTE, p.created_at, NOW()) AS age_minutes
         FROM publications p
         INNER JOIN forums f ON f.id = p.forum_id
         INNER JOIN users u ON u.id = p.user_id';






    public function show(): void
    {
        $publication = $this->findOr404($this->requestId($_GET['id'] ?? null));
        $me = (int) ($_SESSION['user_id'] ?? 0);
        $isOwner = $me > 0 && $publication->getUserId() === $me;

        if (!$publication->isPublished() && !$isOwner && !AuthController::can('forum.moderate')) {
            $this->abort(404, 'Cette publication n’existe pas ou n’est plus visible.');
        }

        $this->render('front/forum/publication', [
            'title'          => $publication->getTitle(),
            'publication'    => $publication,
            'isOwner'        => $isOwner,
            'canEdit'        => $isOwner && $this->authorCanEdit($publication),
            'canReport'      => $me > 0 && !$isOwner && $publication->isPublished() && $this->canPost(),
            'alreadyReported'=> $me > 0 && $this->hasReported($publication->getId(), $me),
            'reasons'        => self::REPORT_REASONS,
            'extraScripts'   => ['js/forum.js'],
        ]);
    }


    public function mine(): void
    {
        $this->requirePostPermission();
        $stmt = $this->db->prepare(self::SELECT_WITH_JOINS . ' WHERE p.user_id = :user_id ORDER BY p.created_at DESC');
        $stmt->execute(['user_id' => (int) $_SESSION['user_id']]);

        $this->render('front/forum/mine', [
            'title'        => 'Mes publications',
            'publications' => array_map(fn(array $row) => PublicationModel::fromArray($row), $stmt->fetchAll()),
            'editHours'    => self::EDIT_WINDOW_HOURS,
        ]);
    }

    public function create(): void
    {
        $this->requirePostPermission();
        $forums = $this->findForums(true);
        $errors = [];
        $old = ['forum_id' => (string) $this->requestId($_GET['forum_id'] ?? 0), 'title' => '', 'content' => ''];

        if ($this->isPost()) {
            $this->requireCsrf();
            $old = $this->keepOld($_POST);
            $userId = (int) $_SESSION['user_id'];
            $errors = $this->validate($old, true);

            if (!$errors && $this->isDuplicate($userId, (int) $old['forum_id'], $old['title'], 0)) {
                $errors['title'] = 'Vous avez déjà publié une discussion avec ce titre dans ce thème.';
            }
            if (!$errors && !AuthController::can('forum.moderate') && $this->isFlooding($userId)) {
                $errors['global'] = 'Vous avez publié ' . self::FLOOD_MAX . ' fois en moins de ' . self::FLOOD_MINUTES
                    . ' minutes. Patientez un peu avant de publier à nouveau.';
            }

            if (!$errors) {

                $reason = AuthController::can('forum.moderate') ? null : $this->detectContactDetails($old['title'] . ' ' . $old['content']);
                $stmt = $this->db->prepare(
                    'INSERT INTO publications (forum_id, user_id, title, content, status, moderation_reason)
                     VALUES (:forum_id, :user_id, :title, :content, :status, :reason)'
                );
                $stmt->execute([
                    'forum_id' => (int) $old['forum_id'],
                    'user_id'  => $userId,
                    'title'    => $old['title'],
                    'content'  => $old['content'],
                    'status'   => $reason ? 'pending' : 'published',
                    'reason'   => $reason,
                ]);
                $id = (int) $this->db->lastInsertId();

                if ($reason) {
                    flash('info', 'Votre publication contient des coordonnées ou un lien (' . $reason . ') : elle sera visible après validation par un modérateur.');
                    redirect('forum_mine');
                }
                flash('success', 'Votre publication a été ajoutée au forum.');
                redirect('publication_show', ['id' => $id]);
            }
        }

        $this->render('front/forum/publication_form', [
            'title'        => 'Nouvelle publication',
            'publication'  => null,
            'forums'       => $forums,
            'errors'       => $errors,
            'old'          => $old,
            'bannedWords'  => self::BANNED_WORDS,
            'extraScripts' => ['js/forum.js'],
        ]);
    }

    public function edit(): void
    {
        $this->requirePostPermission();
        $publication = $this->findOr404($this->requestId($_GET['id'] ?? null));
        $this->requireOwner($publication);

        if ($publication->getStatus() === 'hidden') {
            $this->abort(403, 'Cette publication a été masquée par la modération et ne peut plus être modifiée.');
        }
        if (!$this->authorCanEdit($publication)) {
            $this->abort(403, 'Une publication ne peut être modifiée que pendant ' . self::EDIT_WINDOW_HOURS . ' heures après sa création.');
        }


        $forums = $this->findForums(true, $publication->getForumId());
        $errors = [];
        $old = ['forum_id' => (string) $publication->getForumId(), 'title' => $publication->getTitle(), 'content' => $publication->getContent()];

        if ($this->isPost()) {
            $this->requireCsrf();
            $old = $this->keepOld($_POST);
            $errors = $this->validate($old, (int) $old['forum_id'] !== $publication->getForumId());

            if (!$errors && $this->isDuplicate($publication->getUserId(), (int) $old['forum_id'], $old['title'], $publication->getId())) {
                $errors['title'] = 'Vous avez déjà publié une discussion avec ce titre dans ce thème.';
            }

            if (!$errors) {
                $reason = AuthController::can('forum.moderate') ? null : $this->detectContactDetails($old['title'] . ' ' . $old['content']);
                $stmt = $this->db->prepare(
                    'UPDATE publications
                     SET forum_id = :forum_id, title = :title, content = :content, status = :status, moderation_reason = :reason
                     WHERE id = :id'
                );
                $stmt->execute([
                    'forum_id' => (int) $old['forum_id'],
                    'title'    => $old['title'],
                    'content'  => $old['content'],
                    'status'   => $reason ? 'pending' : 'published',
                    'reason'   => $reason,
                    'id'       => $publication->getId(),
                ]);
                flash($reason ? 'info' : 'success', $reason
                    ? 'Publication modifiée. Elle contient des coordonnées (' . $reason . ') et attend la validation d’un modérateur.'
                    : 'La publication a été mise à jour.');
                redirect('publication_show', ['id' => $publication->getId()]);
            }
        }

        $this->render('front/forum/publication_form', [
            'title'        => 'Modifier une publication',
            'publication'  => $publication,
            'forums'       => $forums,
            'errors'       => $errors,
            'old'          => $old,
            'bannedWords'  => self::BANNED_WORDS,
            'extraScripts' => ['js/forum.js'],
        ]);
    }


    public function delete(): void
    {
        $this->requirePostPermission();
        $this->requirePost();
        $this->requireCsrf();
        $publication = $this->findOr404($this->requestId($_POST['id'] ?? null));
        $this->requireOwner($publication);

        $this->deleteById($publication->getId());
        flash('success', 'La publication « ' . $publication->getTitle() . ' » a été supprimée.');
        redirect('forum_mine');
    }


    public function report(): void
    {
        $this->requirePostPermission();
        $this->requirePost();
        $this->requireCsrf();
        $publication = $this->findOr404($this->requestId($_POST['id'] ?? null));
        $userId = (int) $_SESSION['user_id'];
        $reason = $this->text($_POST, 'reason');

        if ($publication->getUserId() === $userId) {
            flash('error', 'Vous ne pouvez pas signaler votre propre publication.');
        } elseif (!$publication->isPublished()) {
            flash('error', 'Cette publication est déjà en cours de modération.');
        } elseif (!isset(self::REPORT_REASONS[$reason])) {
            flash('error', 'Choisissez un motif de signalement valide.');
        } elseif ($this->hasReported($publication->getId(), $userId)) {
            flash('info', 'Vous avez déjà signalé cette publication.');
        } else {
            $stmt = $this->db->prepare('INSERT INTO publication_reports (publication_id, user_id, reason) VALUES (:pid, :uid, :reason)');
            $stmt->execute(['pid' => $publication->getId(), 'uid' => $userId, 'reason' => $reason]);

            if ($publication->getReportCount() + 1 >= self::REPORT_THRESHOLD) {
                $stmt = $this->db->prepare("UPDATE publications SET status = 'hidden', moderation_reason = :reason WHERE id = :id");
                $stmt->execute(['reason' => 'Masquée automatiquement après ' . self::REPORT_THRESHOLD . ' signalements.', 'id' => $publication->getId()]);
                flash('success', 'Merci. Cette publication a atteint ' . self::REPORT_THRESHOLD . ' signalements : elle est masquée en attendant un modérateur.');
                redirect('forum_show', ['id' => $publication->getForumId()]);
            }
            flash('success', 'Merci, votre signalement a été transmis aux modérateurs.');
        }
        redirect('publication_show', ['id' => $publication->getId()]);
    }






    public function adminIndex(): void
    {
        AuthController::requirePermission('forum.moderate');
        $status = $this->text($_GET, 'status');
        $filters = [
            'q'        => $this->readSearch($_GET),
            'forum_id' => (string) $this->requestId($_GET['forum_id'] ?? 0),
            'status'   => isset(self::STATUSES[$status]) || $status === 'reported' ? $status : '',
        ];

        $where = [];
        $params = [];
        if ($filters['q'] !== '') {
            $where[] = '(p.title LIKE :q1 OR p.content LIKE :q2 OR u.username LIKE :q3 OR CONCAT(u.prenom, \' \', u.nom) LIKE :q4)';
            $params['q1'] = $params['q2'] = $params['q3'] = $params['q4'] = '%' . $filters['q'] . '%';
        }
        if ($filters['forum_id'] !== '0') {
            $where[] = 'p.forum_id = :forum_id';
            $params['forum_id'] = (int) $filters['forum_id'];
        }
        if ($filters['status'] === 'reported') {
            $where[] = 'EXISTS (SELECT 1 FROM publication_reports r WHERE r.publication_id = p.id)';
        } elseif ($filters['status'] !== '') {
            $where[] = 'p.status = :status';
            $params['status'] = $filters['status'];
        }
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $stmt = $this->db->prepare('SELECT COUNT(*) FROM publications p INNER JOIN users u ON u.id = p.user_id' . $whereSql);
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PER_PAGE_ADMIN));
        $page = min(max(1, $this->requestId($_GET['page'] ?? 1)), $pages);

        $stmt = $this->db->prepare(
            self::SELECT_WITH_JOINS . $whereSql . "
             ORDER BY p.status = 'pending' DESC, p.created_at DESC
             LIMIT " . self::PER_PAGE_ADMIN . ' OFFSET ' . (($page - 1) * self::PER_PAGE_ADMIN)
        );
        $stmt->execute($params);

        $this->render('back/forum/publications', [
            'title'        => 'Publications du forum',
            'currentPage'  => 'admin_forum',
            'publications' => array_map(fn(array $row) => PublicationModel::fromArray($row), $stmt->fetchAll()),
            'forums'       => $this->findForums(false),
            'filters'      => $filters,
            'stats'        => $this->stats(),
            'total'        => $total,
            'page'         => $page,
            'pages'        => $pages,
            'extraScripts' => ['js/forum.js'],
        ], 'admin');
    }


    public function adminCreate(): void
    {
        AuthController::requirePermission('forum.moderate');
        $errors = [];
        $old = ['forum_id' => (string) $this->requestId($_GET['forum_id'] ?? 0), 'title' => '', 'content' => '', 'status' => 'published'];

        if ($this->isPost()) {
            $this->requireCsrf();
            $old = $this->keepOld($_POST, true);
            $errors = $this->validate($old, false, true);
            if (!$errors && $this->isDuplicate((int) $_SESSION['user_id'], (int) $old['forum_id'], $old['title'], 0)) {
                $errors['title'] = 'Vous avez déjà publié une discussion avec ce titre dans ce thème.';
            }

            if (!$errors) {
                $stmt = $this->db->prepare(
                    'INSERT INTO publications (forum_id, user_id, title, content, status) VALUES (:forum_id, :user_id, :title, :content, :status)'
                );
                $stmt->execute([
                    'forum_id' => (int) $old['forum_id'],
                    'user_id'  => (int) $_SESSION['user_id'],
                    'title'    => $old['title'],
                    'content'  => $old['content'],
                    'status'   => $old['status'],
                ]);
                flash('success', 'La publication a été ajoutée.');
                redirect('admin_publications');
            }
        }

        $this->renderAdminForm(null, $old, $errors);
    }

    public function adminEdit(): void
    {
        AuthController::requirePermission('forum.moderate');
        $publication = $this->findOr404($this->requestId($_GET['id'] ?? null));
        $errors = [];
        $old = [
            'forum_id' => (string) $publication->getForumId(),
            'title'    => $publication->getTitle(),
            'content'  => $publication->getContent(),
            'status'   => $publication->getStatus(),
        ];

        if ($this->isPost()) {
            $this->requireCsrf();
            $old = $this->keepOld($_POST, true);
            $errors = $this->validate($old, false, true);
            if (!$errors && $this->isDuplicate($publication->getUserId(), (int) $old['forum_id'], $old['title'], $publication->getId())) {
                $errors['title'] = 'L’auteur a déjà une publication avec ce titre dans ce thème.';
            }

            if (!$errors) {
                $stmt = $this->db->prepare(
                    'UPDATE publications
                     SET forum_id = :forum_id, title = :title, content = :content, status = :status,
                         moderation_reason = IF(:status2 = \'published\', NULL, moderation_reason)
                     WHERE id = :id'
                );
                $stmt->execute([
                    'forum_id' => (int) $old['forum_id'],
                    'title'    => $old['title'],
                    'content'  => $old['content'],
                    'status'   => $old['status'],
                    'status2'  => $old['status'],
                    'id'       => $publication->getId(),
                ]);
                flash('success', 'La publication a été mise à jour.');
                redirect('admin_publications');
            }
        }

        $this->renderAdminForm($publication, $old, $errors);
    }


    public function moderate(): void
    {
        AuthController::requirePermission('forum.moderate');
        $this->requirePost();
        $this->requireCsrf();
        $publication = $this->findOr404($this->requestId($_POST['id'] ?? null));
        $decision = $this->text($_POST, 'decision');

        if ($decision === 'approve') {
            $stmt = $this->db->prepare("UPDATE publications SET status = 'published', moderation_reason = NULL WHERE id = :id");
            $stmt->execute(['id' => $publication->getId()]);
            $stmt = $this->db->prepare('DELETE FROM publication_reports WHERE publication_id = :id');
            $stmt->execute(['id' => $publication->getId()]);
            flash('success', 'La publication « ' . $publication->getTitle() . ' » est publiée et ses signalements ont été effacés.');
        } elseif ($decision === 'hide') {
            $stmt = $this->db->prepare("UPDATE publications SET status = 'hidden', moderation_reason = :reason WHERE id = :id");
            $stmt->execute(['reason' => 'Masquée par un modérateur.', 'id' => $publication->getId()]);
            flash('success', 'La publication « ' . $publication->getTitle() . ' » a été masquée.');
        } else {
            flash('error', 'Action de modération inconnue.');
        }
        $this->backToAdmin();
    }

    public function adminDelete(): void
    {
        AuthController::requirePermission('forum.moderate');
        $this->requirePost();
        $this->requireCsrf();
        $publication = $this->findOr404($this->requestId($_POST['id'] ?? null));

        $this->deleteById($publication->getId());
        flash('success', 'La publication « ' . $publication->getTitle() . ' » a été supprimée.');
        $this->backToAdmin();
    }


    public function stats(): array
    {
        $row = $this->db->query(
            "SELECT (SELECT COUNT(*) FROM forums) AS forums,
                    COUNT(*) AS total,
                    COALESCE(SUM(status = 'published'), 0) AS published,
                    COALESCE(SUM(status = 'pending'), 0) AS pending,
                    COALESCE(SUM(status = 'hidden'), 0) AS hidden,
                    (SELECT COUNT(DISTINCT publication_id) FROM publication_reports) AS reported
             FROM publications"
        )->fetch();
        return array_map('intval', $row);
    }










    private function validate(array $data, bool $openForumOnly, bool $withStatus = false): array
    {
        $errors = [];


        $forum = $this->findForumById((int) $data['forum_id']);
        if (!$forum) {
            $errors['forum_id'] = 'Choisissez un thème.';
        } elseif ($openForumOnly && !$forum->isOpen()) {
            $errors['forum_id'] = 'Le thème « ' . $forum->getName() . ' » est fermé : choisissez un autre thème.';
        }


        $titleLength = mb_strlen($data['title']);
        if ($data['title'] === '') {
            $errors['title'] = 'Le titre est obligatoire.';
        } elseif ($titleLength < self::TITLE_MIN || $titleLength > self::TITLE_MAX) {
            $errors['title'] = 'Le titre doit contenir entre ' . self::TITLE_MIN . ' et ' . self::TITLE_MAX . ' caractères.';
        } elseif (preg_match('/[<>]/', $data['title'])) {
            $errors['title'] = 'Les caractères < et > ne sont pas autorisés.';
        } elseif (preg_match_all('/\p{L}/u', $data['title']) < 3) {
            $errors['title'] = 'Le titre doit contenir au moins 3 lettres.';
        } elseif ($this->isShouting($data['title'])) {
            $errors['title'] = 'N’écrivez pas le titre entièrement en majuscules.';
        } elseif ($word = $this->findBannedWord($data['title'])) {
            $errors['title'] = 'Le titre contient un mot interdit (« ' . $word . ' »).';
        }


        $contentLength = mb_strlen($data['content']);
        if ($data['content'] === '') {
            $errors['content'] = 'Le message est obligatoire.';
        } elseif ($contentLength < self::CONTENT_MIN || $contentLength > self::CONTENT_MAX) {
            $errors['content'] = 'Le message doit contenir entre ' . self::CONTENT_MIN . ' et ' . self::CONTENT_MAX . ' caractères.';
        } elseif ($word = $this->findBannedWord($data['content'])) {
            $errors['content'] = 'Le message contient un mot interdit (« ' . $word . ' »). Restez courtois.';
        }

        if ($withStatus && !isset(self::STATUSES[$data['status'] ?? ''])) {
            $errors['status'] = 'Choisissez un statut valide.';
        }

        return $errors;
    }


    private function isShouting(string $text): bool
    {
        $letters = preg_replace('/[^\p{L}]/u', '', $text);
        return mb_strlen($letters) >= 10 && $letters === mb_strtoupper($letters);
    }


    private function findBannedWord(string $text): ?string
    {
        $normalized = ' ' . preg_replace('/[^a-z0-9]+/', ' ', $this->withoutAccents(mb_strtolower($text))) . ' ';
        foreach (self::BANNED_WORDS as $word) {
            if (str_contains($normalized, ' ' . $word . ' ')) {
                return $word;
            }
        }
        return null;
    }

    private function withoutAccents(string $text): string
    {
        return strtr($text, [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ç' => 'c', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'í' => 'i', 'ô' => 'o', 'ö' => 'o', 'ó' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ú' => 'u', 'ÿ' => 'y',
        ]);
    }






    private function detectContactDetails(string $text): ?string
    {
        $found = [];
        if (preg_match('/(?<!\d)(?:(?:\+|00)216[\s.\-]?)?[234579]\d(?:[\s.\-]?\d){6}(?!\d)/', $text)) {
            $found[] = 'numéro de téléphone';
        }
        if (preg_match('/[a-z0-9._%+\-]+@[a-z0-9.\-]+\.[a-z]{2,}/i', $text)) {
            $found[] = 'adresse email';
        }
        if (preg_match('/\b(?:https?:\/\/|www\.)\S+/i', $text)) {
            $found[] = 'lien externe';
        }
        return $found ? 'Coordonnées personnelles détectées (' . implode(', ', $found) . ').' : null;
    }


    private function isFlooding(int $userId): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM publications WHERE user_id = :uid AND created_at >= NOW() - INTERVAL ' . self::FLOOD_MINUTES . ' MINUTE'
        );
        $stmt->execute(['uid' => $userId]);
        return (int) $stmt->fetchColumn() >= self::FLOOD_MAX;
    }


    private function isDuplicate(int $userId, int $forumId, string $title, int $excludeId): bool
    {
        $stmt = $this->db->prepare(
            'SELECT 1 FROM publications WHERE user_id = :uid AND forum_id = :fid AND title = :title AND id <> :id LIMIT 1'
        );
        $stmt->execute(['uid' => $userId, 'fid' => $forumId, 'title' => $title, 'id' => $excludeId]);
        return (bool) $stmt->fetchColumn();
    }


    private function authorCanEdit(PublicationModel $publication): bool
    {
        return $publication->getStatus() !== 'hidden' && $publication->isWithinEditWindow(self::EDIT_WINDOW_HOURS);
    }

    private function hasReported(int $publicationId, int $userId): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM publication_reports WHERE publication_id = :pid AND user_id = :uid');
        $stmt->execute(['pid' => $publicationId, 'uid' => $userId]);
        return (bool) $stmt->fetchColumn();
    }





    private function findOr404(int $id): PublicationModel
    {
        $stmt = $this->db->prepare(self::SELECT_WITH_JOINS . ' WHERE p.id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            $this->abort(404, 'Cette publication n’existe pas ou a été supprimée.');
        }
        return PublicationModel::fromArray($row);
    }






    private function findForums(bool $openOnly, int $keepId = 0): array
    {
        $sql = 'SELECT * FROM forums' . ($openOnly ? " WHERE status = 'open' OR id = :keep" : '') . ' ORDER BY name ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($openOnly ? ['keep' => $keepId] : []);
        return array_map(fn(array $row) => ForumModel::fromArray($row), $stmt->fetchAll());
    }

    private function findForumById(int $id): ?ForumModel
    {
        $stmt = $this->db->prepare('SELECT * FROM forums WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? ForumModel::fromArray($row) : null;
    }

    private function deleteById(int $id): void
    {

        $stmt = $this->db->prepare('DELETE FROM publications WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }





    private function renderAdminForm(?PublicationModel $publication, array $old, array $errors): void
    {
        $this->render('back/forum/publication_form', [
            'title'        => $publication ? 'Modifier une publication' : 'Ajouter une publication',
            'currentPage'  => 'admin_forum',
            'publication'  => $publication,
            'forums'       => $this->findForums(false),
            'old'          => $old,
            'errors'       => $errors,
            'bannedWords'  => self::BANNED_WORDS,
            'extraScripts' => ['js/forum.js'],
        ], 'admin');
    }

    private function canPost(): bool
    {
        return AuthController::can('forum.post') || AuthController::can('forum.moderate');
    }

    private function requirePostPermission(): void
    {
        AuthController::requireAuth();
        if (!$this->canPost()) {
            $this->abort(403, 'Votre profil ne permet pas de publier sur le forum.');
        }
    }


    private function requireOwner(PublicationModel $publication): void
    {
        if ($publication->getUserId() !== (int) $_SESSION['user_id']) {
            $this->abort(403, 'Vous ne pouvez modifier ou supprimer que vos propres publications.');
        }
    }


    private function backToAdmin(): never
    {
        $back = $this->text($_POST, 'back');
        if ($back !== '' && preg_match('/^index\.php\?action=admin_[a-z_]+(&[a-zA-Z0-9_%=.+\-]*)*$/', $back)) {
            header('Location: ' . $back);
            exit;
        }
        redirect('admin_publications');
    }

    private function keepOld(array $post, bool $withStatus = false): array
    {
        $old = [
            'forum_id' => (string) $this->requestId($post['forum_id'] ?? 0),
            'title'    => $this->text($post, 'title'),
            'content'  => $this->text($post, 'content'),
        ];
        if ($withStatus) {
            $old['status'] = $this->text($post, 'status');
        }
        return $old;
    }


    private function text(array $post, string $key): string
    {
        return is_string($post[$key] ?? null) ? trim($post[$key]) : '';
    }

    private function readSearch(array $get): string
    {
        $q = is_string($get['q'] ?? null) ? trim($get['q']) : '';
        return mb_substr(str_replace(['<', '>'], '', $q), 0, 100);
    }

    private function requestId(mixed $value): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT);
        return $id === false ? 0 : (int) $id;
    }
}
