<?php

class MaterielController extends Controller
{
    protected string $page = 'admin_materiel';

    private const PER_PAGE = 10;
    private const MAX_QUANTITE = 100000;

    private const SORTS = [
        'recent'    => 'm.created_at DESC, m.id DESC',
        'ancien'    => 'm.created_at ASC, m.id ASC',
        'nom'       => 'm.nom ASC',
        'reference' => 'm.reference ASC',
        'quantite'  => 'm.quantite DESC, m.nom ASC',
        'etat'      => 'm.etat ASC, m.nom ASC',
    ];

    /* ---------- Front Office : consultation publique ---------- */

    public function equipement(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $stmt = $this->db->prepare(
            "SELECT m.*, c.nom AS categorie_nom FROM materiel m JOIN categories_materiel c ON c.id = m.categorie_id
             WHERE m.id = :id AND m.etat <> 'hors_service'"
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) { $this->abort(404, 'Cet équipement n’existe pas ou n’est plus en service.'); }
        $item = MaterielModel::fromArray($row);
        $this->render('front/materiel/show', ['title' => $item->getNom(), 'currentPage' => 'materiel', 'item' => $item], 'front');
    }

    public function front(): void
    {
        $q   = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
        $cat = (string) ($_GET['categorie'] ?? '');
        $where = ["m.etat <> 'hors_service'"];
        $params = [];
        if ($q !== '') {
            $where[] = '(m.nom LIKE :q1 OR m.emplacement LIKE :q2 OR c.nom LIKE :q3)';
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $params += ['q1' => $like, 'q2' => $like, 'q3' => $like];
        }
        if (ctype_digit($cat) && (int) $cat > 0) {
            $where[] = 'm.categorie_id = :cat';
            $params['cat'] = (int) $cat;
        }
        $stmt = $this->db->prepare(
            'SELECT m.*, c.nom AS categorie_nom FROM materiel m JOIN categories_materiel c ON c.id = m.categorie_id
             WHERE ' . implode(' AND ', $where) . ' ORDER BY c.nom ASC, m.nom ASC LIMIT 60'
        );
        $stmt->execute($params);
        $items = array_map(fn(array $r) => MaterielModel::fromArray($r), $stmt->fetchAll());

        $this->render('front/materiel/index', [
            'title' => 'Équipements', 'currentPage' => 'materiel',
            'items' => $items, 'q' => $q, 'cat' => $cat,
            'categories' => $this->db->query('SELECT id, nom FROM categories_materiel ORDER BY nom ASC')->fetchAll(),
        ], 'front');
    }

    /* ---------- Back Office ---------- */

    public function index(): void
    {
        AuthController::requirePermission('materiel.manage');

        $filters = $this->readFilters($_GET);
        $total   = $this->count($filters);
        $pages   = max(1, (int) ceil($total / self::PER_PAGE));
        $page    = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);

        $data = [
            'title'        => 'Matériel',
            'currentPage'  => 'admin_materiel',
            'items'        => $this->find($filters, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'filters'      => $filters,
            'total'        => $total,
            'page'         => $page,
            'pages'        => $pages,
            'extraScripts' => ['js/materiel.js', 'js/image-preview.js', 'js/date-picker.js'],
        ];

        // Recherche dynamique : seul le bloc des résultats est renvoyé
        if (($_GET['partial'] ?? '') === '1') {
            $this->partial('back/materiel/_results', $data);
            return;
        }

        $data['stats']      = $this->stats();
        $data['categories'] = $this->allCategories();
        $this->render('back/materiel/index', $data, 'admin');
    }

    public function show(): void
    {
        AuthController::requirePermission('materiel.manage');
        $item = $this->findOr404();

        $this->render('back/materiel/show', [
            'title' => $item->getNom(), 'currentPage' => 'admin_materiel', 'item' => $item,
        ], 'admin');
    }

    public function create(): void
    {
        AuthController::requirePermission('materiel.manage');

        $categories = $this->allCategories();
        $errors = [];
        $old = ['etat' => 'en_service', 'quantite' => '1'];

        if (!$this->isPost() && isset($_GET['categorie_id']) && ctype_digit((string) $_GET['categorie_id'])) {
            $old['categorie_id'] = (string) $_GET['categorie_id'];
        }

        if ($this->isPost()) {
            $this->requireCsrf();
            $old = $this->keepOld($_POST);
            [$errors, $data] = $this->validate($_POST, null);
            $this->validateImage($_FILES['image'] ?? null, $errors);

            if (empty($errors)) {
                try {
                    $data['image'] = $this->saveImage($_FILES['image'] ?? null);
                    $stmt = $this->db->prepare(
                        'INSERT INTO materiel (categorie_id, reference, nom, description, quantite, etat, emplacement, date_acquisition, prix_unitaire, image)
                         VALUES (:categorie_id, :reference, :nom, :description, :quantite, :etat, :emplacement, :date_acquisition, :prix_unitaire, :image)'
                    );
                    $stmt->execute($data);
                    flash('success', 'Le matériel « ' . $data['nom'] . ' » a été ajouté.');
                    redirect('admin_materiel');
                } catch (PDOException $e) {
                    $errors = $this->sqlErrors($e);
                }
            }
        }

        $this->render('back/materiel/form', [
            'title' => 'Ajouter du matériel', 'currentPage' => 'admin_materiel',
            'mode' => 'create', 'errors' => $errors, 'old' => $old, 'item' => null, 'categories' => $categories,
            'extraScripts' => ['js/materiel.js', 'js/image-preview.js', 'js/date-picker.js'],
        ], 'admin');
    }

    public function edit(): void
    {
        AuthController::requirePermission('materiel.manage');
        $item = $this->findOr404();
        $categories = $this->allCategories();

        $errors = [];
        $old = [
            'reference' => $item->getReference(), 'nom' => $item->getNom(), 'categorie_id' => (string) $item->getCategorieId(),
            'description' => (string) $item->getDescription(), 'quantite' => (string) $item->getQuantite(),
            'etat' => $item->getEtat(), 'emplacement' => (string) $item->getEmplacement(),
            'date_acquisition' => $item->getDateAcquisition() ? date('d/m/Y', strtotime($item->getDateAcquisition())) : '',
            // Même format que l'exemple du champ et la fiche : 45,500
            'prix_unitaire' => (string) $item->getPrixUnitaire() === '' ? '' : number_format((float) $item->getPrixUnitaire(), 3, ',', ''),
        ];

        if ($this->isPost()) {
            $this->requireCsrf();
            $old = $this->keepOld($_POST);
            [$errors, $data] = $this->validate($_POST, $item->getId());
            $this->validateImage($_FILES['image'] ?? null, $errors);

            if (empty($errors)) {
                try {
                    // Image : nouvelle image > case « supprimer » cochée > image actuelle conservée
                    $newImage  = $this->saveImage($_FILES['image'] ?? null);
                    $removeOld = $newImage !== null || !empty($_POST['remove_image']);
                    $data['image'] = $newImage ?? (!empty($_POST['remove_image']) ? null : $item->getImage());
                    $data['id'] = $item->getId();
                    $stmt = $this->db->prepare(
                        'UPDATE materiel SET categorie_id = :categorie_id, reference = :reference, nom = :nom, description = :description,
                                quantite = :quantite, etat = :etat, emplacement = :emplacement,
                                date_acquisition = :date_acquisition, prix_unitaire = :prix_unitaire, image = :image
                         WHERE id = :id'
                    );
                    $stmt->execute($data);
                    if ($removeOld) { $this->deleteImageFile($item->getImage()); }
                    flash('success', 'Le matériel « ' . $data['nom'] . ' » a été mis à jour.');
                    redirect('materiel_show', ['id' => $item->getId()]);
                } catch (PDOException $e) {
                    $errors = $this->sqlErrors($e);
                }
            }
        }

        $this->render('back/materiel/form', [
            'title' => 'Modifier un matériel', 'currentPage' => 'admin_materiel',
            'mode' => 'edit', 'errors' => $errors, 'old' => $old, 'item' => $item, 'categories' => $categories,
            'extraScripts' => ['js/materiel.js', 'js/image-preview.js', 'js/date-picker.js'],
        ], 'admin');
    }

    public function delete(): void
    {
        AuthController::requirePermission('materiel.manage');
        $this->requirePost();
        $this->requireCsrf();

        $item = $this->findOr404((int) ($_POST['id'] ?? 0));

        try {
            $stmt = $this->db->prepare('DELETE FROM materiel WHERE id = :id');
            $stmt->execute(['id' => $item->getId()]);
            $this->deleteImageFile($item->getImage());
            flash('success', 'Le matériel « ' . $item->getNom() . ' » a été supprimé.');
        } catch (PDOException $e) {
            // Par exemple : un entretien (autre module) référence encore ce matériel
            flash('error', 'Suppression impossible : ce matériel est encore utilisé ailleurs dans la plateforme.');
        }
        redirect('admin_materiel');
    }

    /** @return array{0: array<string,string>, 1: array<string,mixed>} [erreurs, paramètres SQL prêts à lier] */
    private function validate(array $post, ?int $excludeId): array
    {
        $reference   = mb_strtoupper($this->clean((string) ($post['reference'] ?? '')));
        $nom         = $this->clean((string) ($post['nom'] ?? ''));
        $categorieId = trim((string) ($post['categorie_id'] ?? ''));
        $description = $this->clean((string) ($post['description'] ?? ''));
        $quantite    = trim((string) ($post['quantite'] ?? ''));
        $etat        = (string) ($post['etat'] ?? '');
        $emplacement = $this->clean((string) ($post['emplacement'] ?? ''));
        $date        = trim((string) ($post['date_acquisition'] ?? ''));
        $prix        = trim((string) ($post['prix_unitaire'] ?? ''));
        $errors = [];

        if ($reference === '') {
            $errors['reference'] = 'La référence est obligatoire.';
        } elseif (!preg_match('/^[A-Z0-9][A-Z0-9_\-]{2,29}$/', $reference)) {
            $errors['reference'] = 'De 3 à 30 caractères : lettres, chiffres, tiret ou _ (exemple : CAM-001).';
        } elseif ($this->referenceExists($reference, $excludeId)) {
            $errors['reference'] = 'Cette référence existe déjà.';
        }

        if ($nom === '') {
            $errors['nom'] = 'Le nom du matériel est obligatoire.';
        } elseif (mb_strlen($nom) < 2 || mb_strlen($nom) > 100
            || !preg_match("/^[\p{L}0-9][\p{L}0-9 '’&.,()\/+\-]*$/u", $nom)) {
            $errors['nom'] = 'Le nom doit contenir de 2 à 100 caractères (lettres, chiffres, espaces et & . , ( ) / + - \' autorisés).';
        }

        if ($categorieId === '') {
            $errors['categorie_id'] = 'Choisissez une catégorie.';
        } elseif (!ctype_digit($categorieId) || !$this->categoryExists((int) $categorieId)) {
            $errors['categorie_id'] = 'Catégorie invalide.';
        }

        if ($quantite === '') {
            $errors['quantite'] = 'La quantité est obligatoire.';
        } elseif (!preg_match('/^\d{1,6}$/', $quantite) || (int) $quantite > self::MAX_QUANTITE) {
            $errors['quantite'] = 'La quantité doit être un nombre entier de 0 à ' . self::MAX_QUANTITE . '.';
        }

        if ($etat === '') {
            $errors['etat'] = 'Choisissez un état.';
        } elseif (!isset(MaterielModel::ETATS[$etat])) {
            $errors['etat'] = 'État invalide.';
        }

        if ($emplacement !== '' && (mb_strlen($emplacement) > 100 || preg_match('/[<>]/', $emplacement))) {
            $errors['emplacement'] = 'L’emplacement ne doit pas dépasser 100 caractères et ne peut pas contenir < ou >.';
        }

        $dateSql = null;
        if ($date !== '') {
            $d = DateTime::createFromFormat('!d/m/Y', $date);
            if (!$d || $d->format('d/m/Y') !== $date) {
                $errors['date_acquisition'] = 'Date invalide : format JJ/MM/AAAA.';
            } elseif ($d > new DateTime('today')) {
                $errors['date_acquisition'] = 'La date d’acquisition ne peut pas être dans le futur.';
            } else {
                $dateSql = $d->format('Y-m-d');
            }
        }

        $prixSql = null;
        if ($prix !== '') {
            if (!preg_match('/^\d{1,7}([.,]\d{1,3})?$/', $prix)) {
                $errors['prix_unitaire'] = 'Prix invalide (exemple : 45,500).';
            } else {
                $prixSql = str_replace(',', '.', $prix);
            }
        }

        if ($description !== '' && (mb_strlen($description) > 500 || preg_match('/[<>]/', $description))) {
            $errors['description'] = 'La description ne doit pas dépasser 500 caractères et ne peut pas contenir < ou >.';
        }

        return [$errors, [
            'categorie_id'     => ctype_digit($categorieId) ? (int) $categorieId : 0,
            'reference'        => $reference,
            'nom'              => $nom,
            'description'      => $description === '' ? null : $description,
            'quantite'         => ctype_digit($quantite) ? (int) $quantite : 0,
            'etat'             => $etat,
            'emplacement'      => $emplacement === '' ? null : $emplacement,
            'date_acquisition' => $dateSql,
            'prix_unitaire'    => $prixSql,
        ]];
    }

    private function referenceExists(string $reference, ?int $excludeId): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM materiel WHERE reference = :ref AND id <> :id');
        $stmt->execute(['ref' => $reference, 'id' => $excludeId ?? 0]);
        return (int) $stmt->fetchColumn() > 0;
    }

    private function categoryExists(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM categories_materiel WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return (int) $stmt->fetchColumn() > 0;
    }

    private function sqlErrors(PDOException $e): array
    {
        if ($e->getCode() === '23000') {
            return ['reference' => 'Cette référence existe déjà.'];
        }
        return ['_global' => 'Une erreur est survenue lors de l’enregistrement.'];
    }

    private const IMAGE_MAX_BYTES = 2097152;
    private const IMAGE_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    private function imageDir(): string { return dirname(__DIR__, 2) . '/uploads/materiel'; }

    private function validateImage(?array $file, array &$errors): void
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) { return; }

        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > self::IMAGE_MAX_BYTES) {
            $errors['image'] = 'L’image ne doit pas dépasser 2 Mo.';
        } elseif ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            $errors['image'] = 'L’envoi de l’image a échoué, réessayez.';
        } else {
            $info = @getimagesize($file['tmp_name']); // lit le vrai contenu : l'extension du nom ne suffit pas
            if (!$info || !isset(self::IMAGE_TYPES[$info['mime']])) {
                $errors['image'] = 'Format invalide : JPG, PNG ou WebP uniquement.';
            }
        }
    }

    private function saveImage(?array $file): ?string
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) { return null; }

        $info = getimagesize($file['tmp_name']);
        $name = bin2hex(random_bytes(8)) . '.' . self::IMAGE_TYPES[$info['mime']];
        $dir  = $this->imageDir();
        if (!is_dir($dir)) { mkdir($dir, 0775, true); }
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
            throw new RuntimeException('Impossible d’écrire dans ' . $dir . ' (droits du dossier ?)');
        }
        return $name;
    }

    private function deleteImageFile(?string $name): void
    {
        if ($name && preg_match('/^[a-f0-9]{16}\.(jpg|png|webp)$/', $name)) {
            @unlink($this->imageDir() . '/' . $name);
        }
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

    private function findOr404(?int $id = null): MaterielModel
    {
        $id ??= (int) ($_GET['id'] ?? 0);
        if ($id > 0) {
            $stmt = $this->db->prepare(
                'SELECT m.*, c.nom AS categorie_nom FROM materiel m JOIN categories_materiel c ON c.id = m.categorie_id WHERE m.id = :id'
            );
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch();
            if ($row) {
                return MaterielModel::fromArray($row);
            }
        }
        $this->abort(404, 'Ce matériel n’existe pas ou a été supprimé.');
    }

    /** @return array<int, array{id:int, nom:string}> catégories pour les listes déroulantes */
    private function allCategories(): array
    {
        return $this->db->query('SELECT id, nom FROM categories_materiel ORDER BY nom ASC')->fetchAll();
    }

    private function stats(): array
    {
        $stats = ['total' => 0, 'quantite' => 0];
        foreach (array_keys(MaterielModel::ETATS) as $etat) {
            $stats[$etat] = 0;
        }
        foreach ($this->db->query('SELECT etat, COUNT(*) AS n, COALESCE(SUM(quantite), 0) AS q FROM materiel GROUP BY etat')->fetchAll() as $row) {
            $stats[$row['etat']] = (int) $row['n'];
            $stats['total']     += (int) $row['n'];
            $stats['quantite']  += (int) $row['q'];
        }
        return $stats;
    }

    private function readFilters(array $get): array
    {
        $q = mb_substr(trim((string) ($get['q'] ?? '')), 0, 100);
        $etat = (string) ($get['etat'] ?? '');
        $cat = (string) ($get['categorie'] ?? '');
        $sort = (string) ($get['sort'] ?? 'recent');

        return [
            'q'         => $q,
            'etat'      => isset(MaterielModel::ETATS[$etat]) ? $etat : '',
            'categorie' => ctype_digit($cat) && (int) $cat > 0 ? $cat : '',
            'sort'      => isset(self::SORTS[$sort]) ? $sort : 'recent',
        ];
    }

    private function whereClause(array $filters): array
    {
        $where = [];
        $params = [];
        if ($filters['q'] !== '') {
            $where[] = '(m.nom LIKE :q1 OR m.reference LIKE :q2 OR m.emplacement LIKE :q3 OR c.nom LIKE :q4)';
            $like = '%' . addcslashes($filters['q'], '%_\\') . '%';
            foreach (['q1', 'q2', 'q3', 'q4'] as $key) {
                $params[$key] = $like;
            }
        }
        if ($filters['etat'] !== '') {
            $where[] = 'm.etat = :etat';
            $params['etat'] = $filters['etat'];
        }
        if ($filters['categorie'] !== '') {
            $where[] = 'm.categorie_id = :categorie';
            $params['categorie'] = (int) $filters['categorie'];
        }
        return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
    }

    /** @return MaterielModel[] */
    private function find(array $filters, int $limit, int $offset): array
    {
        [$where, $params] = $this->whereClause($filters);
        $sql = 'SELECT m.*, c.nom AS categorie_nom FROM materiel m JOIN categories_materiel c ON c.id = m.categorie_id'
             . $where . ' ORDER BY ' . self::SORTS[$filters['sort']]
             . ' LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return array_map(fn(array $row) => MaterielModel::fromArray($row), $stmt->fetchAll());
    }

    private function count(array $filters): int
    {
        [$where, $params] = $this->whereClause($filters);
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM materiel m JOIN categories_materiel c ON c.id = m.categorie_id' . $where);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }
}
