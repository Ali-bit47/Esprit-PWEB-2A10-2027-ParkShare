<?php











class ForumController extends Controller
{
    protected string $page = 'forum';

    public const NAME_MIN = 3;
    public const NAME_MAX = 80;
    public const DESCRIPTION_MIN = 10;
    public const DESCRIPTION_MAX = 500;
    public const STATUSES = ['open' => 'Ouvert', 'closed' => 'Fermé'];
    public const PUBLICATIONS_PER_PAGE = 10;


    public const NAME_PATTERN = '/^[\p{L}0-9][\p{L}0-9 &\'’,.\-()]*$/u';






    public function index(): void
    {
        $this->renderFeed(null);
    }

    public function show(): void
    {
        $this->renderFeed($this->findForumOr404($this->requestId($_GET['id'] ?? null)));
    }


    private function renderFeed(?ForumModel $forum): void
    {
        $q = $this->readSearch($_GET);
        $where = "p.status = 'published'";
        $params = [];
        if ($forum) {
            $where .= ' AND p.forum_id = :forum_id';
            $params['forum_id'] = $forum->getId();
        }
        if ($q !== '') {
            $where .= ' AND (p.title LIKE :q1 OR p.content LIKE :q2 OR p.user_id IN (SELECT id FROM users WHERE CONCAT(prenom, \' \', nom) LIKE :q3))';
            $params['q1'] = $params['q2'] = $params['q3'] = '%' . $q . '%';
        }

        $stmt = $this->db->prepare('SELECT COUNT(*) FROM publications p WHERE ' . $where);
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PUBLICATIONS_PER_PAGE));
        $page = min(max(1, $this->requestId($_GET['page'] ?? 1)), $pages);

        $stmt = $this->db->prepare(
            PublicationController::SELECT_WITH_JOINS . ' WHERE ' . $where . '
             ORDER BY p.created_at DESC
             LIMIT ' . self::PUBLICATIONS_PER_PAGE . ' OFFSET ' . (($page - 1) * self::PUBLICATIONS_PER_PAGE)
        );
        $stmt->execute($params);
        $publications = array_map(fn(array $row) => PublicationModel::fromArray($row), $stmt->fetchAll());

        $publicationController = new PublicationController();
        $publicationController->attachInteractions($publications, 2);
        $forums = $this->findForums(['q' => '', 'status' => ''], false);
        $canPost = isset($_SESSION['user_id']) && $publicationController->canPost();

        $this->render($forum ? 'front/forum/show' : 'front/forum/index', [
            'title'        => $forum ? $forum->getName() : 'Forum',
            'forum'        => $forum,
            'forums'       => $forums,
            'openForums'   => array_values(array_filter($forums, fn(ForumModel $f) => $f->isOpen())),
            'publications' => $publications,
            'canPost'      => $canPost,
            'q'            => $q,
            'compose'      => $q === '' ? $this->readSearch(['q' => $_GET['compose'] ?? '']) : '',
            'suggestions'  => ['Radès', 'Berges du Lac', 'Ennasr', 'tarif', 'place couverte'],
            'page'         => $page,
            'pages'        => $pages,
            'total'        => $total,
            'bannedWords'  => PublicationController::BANNED_WORDS,
            'extraScripts' => ['js/forum.js'],
        ]);
    }






    public function adminIndex(): void
    {
        AuthController::requirePermission('forum.moderate');
        $filters = [
            'q'      => $this->readSearch($_GET),
            'status' => isset(self::STATUSES[$this->text($_GET, 'status')]) ? $this->text($_GET, 'status') : '',
        ];

        $this->render('back/forum/index', [
            'title'        => 'Forum & publications',
            'currentPage'  => 'admin_forum',
            'forums'       => $this->findForums($filters, true),
            'filters'      => $filters,
            'stats'        => (new PublicationController())->stats(),
            'extraScripts' => ['js/forum.js'],
        ], 'admin');
    }


    public function adminShow(): void
    {
        AuthController::requirePermission('forum.moderate');
        $forum = $this->findForumOr404($this->requestId($_GET['id'] ?? null));

        $stmt = $this->db->prepare(
            PublicationController::SELECT_WITH_JOINS . ' WHERE p.forum_id = :forum_id ORDER BY p.created_at DESC'
        );
        $stmt->execute(['forum_id' => $forum->getId()]);

        $this->render('back/forum/show', [
            'title'        => $forum->getName(),
            'currentPage'  => 'admin_forum',
            'forum'        => $forum,
            'publications' => array_map(fn(array $row) => PublicationModel::fromArray($row), $stmt->fetchAll()),
        ], 'admin');
    }

    public function create(): void
    {
        AuthController::requirePermission('forum.moderate');
        $errors = [];
        $old = ['name' => '', 'description' => '', 'status' => 'open'];

        if ($this->isPost()) {
            $this->requireCsrf();
            $old = $this->keepOld($_POST);
            $errors = $this->validate($old);

            if (!$errors) {
                $stmt = $this->db->prepare(
                    'INSERT INTO forums (name, description, status, created_by) VALUES (:name, :description, :status, :created_by)'
                );
                $stmt->execute([
                    'name'        => $old['name'],
                    'description' => $old['description'],
                    'status'      => $old['status'],
                    'created_by'  => (int) $_SESSION['user_id'],
                ]);
                flash('success', 'Le thème « ' . $old['name'] . ' » a été créé.');
                redirect('admin_forum');
            }
        }

        $this->renderForm(null, $old, $errors);
    }

    public function edit(): void
    {
        AuthController::requirePermission('forum.moderate');
        $forum = $this->findForumOr404($this->requestId($_GET['id'] ?? null));
        $errors = [];
        $old = ['name' => $forum->getName(), 'description' => $forum->getDescription(), 'status' => $forum->getStatus()];

        if ($this->isPost()) {
            $this->requireCsrf();
            $old = $this->keepOld($_POST);
            $errors = $this->validate($old, $forum->getId());

            if (!$errors) {
                $stmt = $this->db->prepare(
                    'UPDATE forums SET name = :name, description = :description, status = :status WHERE id = :id'
                );
                $stmt->execute([
                    'name'        => $old['name'],
                    'description' => $old['description'],
                    'status'      => $old['status'],
                    'id'          => $forum->getId(),
                ]);
                flash('success', 'Le thème a été mis à jour.');
                redirect('admin_forum_show', ['id' => $forum->getId()]);
            }
        }

        $this->renderForm($forum, $old, $errors);
    }


    public function delete(): void
    {
        AuthController::requirePermission('forum.moderate');
        $this->requirePost();
        $this->requireCsrf();
        $forum = $this->findForumOr404($this->requestId($_POST['id'] ?? null));

        if ($forum->getPublicationCount() > 0) {
            flash('error', 'Le thème « ' . $forum->getName() . ' » contient ' . $forum->getPublicationCount()
                . ' publication(s) : supprimez-les ou fermez le thème à la place.');
            redirect('admin_forum');
        }

        $stmt = $this->db->prepare('DELETE FROM forums WHERE id = :id');
        $stmt->execute(['id' => $forum->getId()]);
        flash('success', 'Le thème « ' . $forum->getName() . ' » a été supprimé.');
        redirect('admin_forum');
    }


    public function toggle(): void
    {
        AuthController::requirePermission('forum.moderate');
        $this->requirePost();
        $this->requireCsrf();
        $forum = $this->findForumOr404($this->requestId($_POST['id'] ?? null));

        $status = $forum->isOpen() ? 'closed' : 'open';
        $stmt = $this->db->prepare('UPDATE forums SET status = :status WHERE id = :id');
        $stmt->execute(['status' => $status, 'id' => $forum->getId()]);
        flash('success', $status === 'closed'
            ? 'Le thème « ' . $forum->getName() . ' » est fermé : plus aucune publication ne peut y être ajoutée.'
            : 'Le thème « ' . $forum->getName() . ' » est de nouveau ouvert.');
        redirect('admin_forum');
    }






    private function validate(array $data, int $excludeId = 0): array
    {
        $errors = [];
        $nameLength = mb_strlen($data['name']);

        if ($data['name'] === '') {
            $errors['name'] = 'Le nom du thème est obligatoire.';
        } elseif ($nameLength < self::NAME_MIN || $nameLength > self::NAME_MAX) {
            $errors['name'] = 'Le nom doit contenir entre ' . self::NAME_MIN . ' et ' . self::NAME_MAX . ' caractères.';
        } elseif (!preg_match(self::NAME_PATTERN, $data['name'])) {
            $errors['name'] = 'Le nom commence par une lettre ou un chiffre ; seuls & \' , . - ( ) sont acceptés comme symboles.';
        } elseif ($this->nameTaken($data['name'], $excludeId)) {
            $errors['name'] = 'Un thème porte déjà ce nom.';
        }

        $descriptionLength = mb_strlen($data['description']);
        if ($data['description'] === '') {
            $errors['description'] = 'La description est obligatoire.';
        } elseif ($descriptionLength < self::DESCRIPTION_MIN || $descriptionLength > self::DESCRIPTION_MAX) {
            $errors['description'] = 'La description doit contenir entre ' . self::DESCRIPTION_MIN . ' et ' . self::DESCRIPTION_MAX . ' caractères.';
        } elseif (preg_match('/[<>]/', $data['description'])) {
            $errors['description'] = 'Les caractères < et > ne sont pas autorisés.';
        }

        if (!isset(self::STATUSES[$data['status']])) {
            $errors['status'] = 'Choisissez un statut valide.';
        }

        return $errors;
    }

    private function nameTaken(string $name, int $excludeId): bool
    {

        $stmt = $this->db->prepare('SELECT 1 FROM forums WHERE name = :name AND id <> :id LIMIT 1');
        $stmt->execute(['name' => $name, 'id' => $excludeId]);
        return (bool) $stmt->fetchColumn();
    }










    private function findForums(array $filters, bool $admin): array
    {
        $countCondition = $admin ? '' : " AND p.status = 'published'";
        $where = [];
        $params = [];
        if ($filters['q'] !== '') {
            $where[] = '(f.name LIKE :q1 OR f.description LIKE :q2)';
            $params['q1'] = $params['q2'] = '%' . $filters['q'] . '%';
        }
        if ($filters['status'] !== '') {
            $where[] = 'f.status = :status';
            $params['status'] = $filters['status'];
        }

        $stmt = $this->db->prepare(
            'SELECT f.*, CONCAT(u.prenom, \' \', u.nom) AS creator_name,
                    COUNT(p.id) AS publication_count,
                    SUM(p.status = \'pending\') AS pending_count,
                    MAX(p.created_at) AS last_publication_at
             FROM forums f
             LEFT JOIN users u ON u.id = f.created_by
             LEFT JOIN publications p ON p.forum_id = f.id' . $countCondition
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . '
             GROUP BY f.id
             ORDER BY f.status = \'closed\', f.name ASC'
        );
        $stmt->execute($params);
        return array_map(fn(array $row) => ForumModel::fromArray($row), $stmt->fetchAll());
    }



    private function findForumOr404(int $id): ForumModel
    {
        $stmt = $this->db->prepare(
            'SELECT f.*, CONCAT(u.prenom, \' \', u.nom) AS creator_name,
                    (SELECT COUNT(*) FROM publications p WHERE p.forum_id = f.id) AS publication_count,
                    (SELECT COUNT(*) FROM publications p WHERE p.forum_id = f.id AND p.status = \'pending\') AS pending_count
             FROM forums f
             LEFT JOIN users u ON u.id = f.created_by
             WHERE f.id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            $this->abort(404, 'Ce thème n’existe pas ou a été supprimé.');
        }
        return ForumModel::fromArray($row);
    }





    private function renderForm(?ForumModel $forum, array $old, array $errors): void
    {
        $this->render('back/forum/form', [
            'title'        => $forum ? 'Modifier un thème' : 'Créer un thème',
            'currentPage'  => 'admin_forum',
            'forum'        => $forum,
            'old'          => $old,
            'errors'       => $errors,
            'extraScripts' => ['js/forum.js'],
        ], 'admin');
    }

    private function keepOld(array $post): array
    {
        return [
            'name'        => $this->text($post, 'name'),
            'description' => $this->text($post, 'description'),
            'status'      => $this->text($post, 'status'),
        ];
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
