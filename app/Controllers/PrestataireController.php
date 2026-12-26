<?php

/**
 * app/Controllers/PrestataireController.php
 * Module « Gestion des prestataires et des services » — CRUD prestataires (Back Office).
 * Permission requise : « prestataires.manage » (admin).
 *
 * PDO + requêtes préparées, validation PHP, jeton CSRF, redirections.
 */
class PrestataireController extends Controller
{
    protected string $page = 'admin_prestataires';

    private const NOM_RE     = "/^[\p{L}0-9][\p{L}0-9 '\-\.]{1,119}$/u";
    private const EMAIL_RE   = "/^[^\s@]+@[^\s@]+\.[a-zA-Z]{2,}$/";
    private const TEL_RE     = "/^[234579]\d{7}$/";
    private const URL_RE     = "/^(https?:\\/\\/)?([\\w\\-]+\\.)+[\\w\\-]+(\\/[\\w\\-._~:\\/?#[\\]@!\$&'()*+,;%=]*)?$/i";

    // ==============================================================
    // BACK OFFICE — Liste
    // ==============================================================
    public function adminIndex(): void
    {
        AuthController::requirePermission('prestataires.view');

        $statut = (string) ($_GET['statut'] ?? '');
        $statut = in_array($statut, PrestataireModel::STATUTS, true) ? $statut : '';
        $q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);

        $where = [];
        $params = [];
        if ($statut !== '') { $where[] = 'p.statut = :statut'; $params['statut'] = $statut; }
        if ($q !== '') {
            $where[] = '(p.nom LIKE :q1 OR p.email LIKE :q2 OR p.telephone LIKE :q3)';
            $params['q1'] = $params['q2'] = $params['q3'] = '%' . $q . '%';
        }
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $stmt = $this->db->prepare(
            'SELECT p.*, (SELECT COUNT(*) FROM prestataire_service ps WHERE ps.prestataire_id = p.id) AS nb_services
             FROM prestataire p'
            . $whereSql .
            ' ORDER BY p.created_at DESC'
        );
        $stmt->execute($params);
        $prestataires = array_map(function (array $r) {
            $p = PrestataireModel::fromArray($r);
            $p->setNbServices((int) $r['nb_services']);
            return $p;
        }, $stmt->fetchAll());

        $stats = $this->db->query(
            'SELECT COUNT(*) AS total, SUM(statut = "actif") AS actif, SUM(statut = "inactif") AS inactif FROM prestataire'
        )->fetch();

        $data = [
            'title'         => 'Prestataires',
            'currentPage'   => 'admin_prestataires',
            'prestataires'  => $prestataires,
            'filters'       => ['statut' => $statut, 'q' => $q],
        ];

        // Recherche dynamique : seul le bloc des résultats est renvoyé (pas de layout)
        if (($_GET['partial'] ?? '') === '1') {
            $this->partial('back/prestataires/_results', $data);
            return;
        }

        $data['stats'] = array_map('intval', $stats);
        $this->render('back/prestataires/index', $data, 'admin');
    }

    // ==============================================================
    // BACK OFFICE — Création
    // ==============================================================
    public function adminCreate(): void
    {
        AuthController::requirePermission('prestataires.manage');

        $errors = [];
        $old = ['nom' => '', 'email' => '', 'telephone' => '', 'adresse' => '', 'description' => '', 'site_web' => '', 'statut' => 'actif'];

        if ($this->isPost()) {
            $this->requireCsrf();
            $old = $this->keepOld($_POST);
            [$errors, $data] = $this->validate($_POST);

            if (empty($errors)) {
                $stmt = $this->db->prepare(
                    'INSERT INTO prestataire (nom, email, telephone, adresse, description, site_web, statut)
                     VALUES (:nom, :email, :telephone, :adresse, :description, :site_web, :statut)'
                );
                $stmt->execute([
                    'nom' => $data['nom'], 'email' => $data['email'], 'telephone' => $data['telephone'],
                    'adresse' => $data['adresse'], 'description' => $data['description'],
                    'site_web' => $data['site_web'], 'statut' => $data['statut'],
                ]);
                // Services cochés dans le formulaire (comme en modification)
                $this->syncServices((int) $this->db->lastInsertId(), (array) ($data['service_ids'] ?? []));
                flash('success', 'Le prestataire « ' . $data['nom'] . ' » a été créé.');
                redirect('admin_prestataires');
            }
        }

        $this->render('back/prestataires/form', [
            'title'       => 'Nouveau prestataire',
            'currentPage' => 'admin_prestataires',
            'mode'        => 'create',
            'errors'      => $errors,
            'old'         => $old,
            'prestataire' => null,
            'services'    => $this->getAllServices(),
        ], 'admin');
    }

    // ==============================================================
    // BACK OFFICE — Détail
    // ==============================================================
    public function adminShow(): void
    {
        AuthController::requirePermission('prestataires.view');
        $prestataire = $this->findOr404();

        $services = $this->getServicesForPrestataire($prestataire->getId());
        $prestataire->setServices($services);
        $prestataire->setNbServices(count($services));

        $this->render('back/prestataires/show', [
            'title'        => $prestataire->getNom(),
            'currentPage'  => 'admin_prestataires',
            'prestataire'  => $prestataire,
        ], 'admin');
    }

    // ==============================================================
    // BACK OFFICE — Modification
    // ==============================================================
    public function adminEdit(): void
    {
        AuthController::requirePermission('prestataires.manage');
        $prestataire = $this->findOr404((int) ($_GET['id'] ?? ($_POST['id'] ?? 0)));

        $errors = [];
        $old = [
            'nom' => $prestataire->getNom(), 'email' => $prestataire->getEmail(),
            'telephone' => $prestataire->getTelephone(), 'adresse' => $prestataire->getAdresse() ?? '',
            'description' => $prestataire->getDescription() ?? '', 'site_web' => $prestataire->getSiteWeb() ?? '',
            'statut' => $prestataire->getStatut(),
        ];

        // Services actuellement associés
        $currentServiceIds = $this->getServiceIdsForPrestataire($prestataire->getId());
        $old['service_ids'] = $currentServiceIds;

        if ($this->isPost()) {
            $this->requireCsrf();
            $old = $this->keepOld($_POST);
            [$errors, $data] = $this->validate($_POST, $prestataire->getId());

            if (empty($errors)) {
                $stmt = $this->db->prepare(
                    'UPDATE prestataire SET nom = :nom, email = :email, telephone = :telephone,
                     adresse = :adresse, description = :description, site_web = :site_web, statut = :statut
                     WHERE id = :id'
                );
                $stmt->execute([
                    'nom' => $data['nom'], 'email' => $data['email'], 'telephone' => $data['telephone'],
                    'adresse' => $data['adresse'], 'description' => $data['description'],
                    'site_web' => $data['site_web'], 'statut' => $data['statut'], 'id' => $prestataire->getId(),
                ]);

                // Mise à jour des associations
                $this->syncServices($prestataire->getId(), (array) ($data['service_ids'] ?? []));

                flash('success', 'Le prestataire « ' . $data['nom'] . ' » a été mis à jour.');
                redirect('admin_prestataire_show', ['id' => $prestataire->getId()]);
            }
        }

        $this->render('back/prestataires/form', [
            'title'        => 'Modifier le prestataire',
            'currentPage'  => 'admin_prestataires',
            'mode'         => 'edit',
            'errors'       => $errors,
            'old'          => $old,
            'prestataire'  => $prestataire,
            'services'     => $this->getAllServices(),
        ], 'admin');
    }

    // ==============================================================
    // BACK OFFICE — Suppression
    // ==============================================================
    public function adminDelete(): void
    {
        AuthController::requirePermission('prestataires.manage');
        $this->requirePost();
        $this->requireCsrf();

        $prestataire = $this->findOr404((int) ($_POST['id'] ?? 0));

        $stmt = $this->db->prepare('DELETE FROM prestataire WHERE id = :id');
        $stmt->execute(['id' => $prestataire->getId()]);
        flash('success', 'Le prestataire « ' . $prestataire->getNom() . ' » a été supprimé.');
        redirect('admin_prestataires');
    }

    // ==============================================================
    // OUTILS INTERNES
    // ==============================================================
    private function findOr404(?int $id = null): PrestataireModel
    {
        $id ??= (int) ($_GET['id'] ?? 0);
        $prestataire = null;
        if ($id > 0) {
            $stmt = $this->db->prepare('SELECT * FROM prestataire WHERE id = :id LIMIT 1');
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch();
            $prestataire = $row ? PrestataireModel::fromArray($row) : null;
        }
        if (!$prestataire) {
            $this->abort(404, 'Ce prestataire n\'existe pas ou a été supprimé.');
        }
        return $prestataire;
    }

    private function getAllServices(): array
    {
        $rows = $this->db->query('SELECT * FROM service WHERE statut = "actif" ORDER BY nom ASC')->fetchAll();
        return array_map(fn(array $r) => ServiceModel::fromArray($r), $rows);
    }

    /** @return ServiceModel[] */
    private function getServicesForPrestataire(int $prestataireId): array
    {
        $stmt = $this->db->prepare(
            'SELECT s.*, ps.prix_specifique, ps.note
             FROM service s
             JOIN prestataire_service ps ON ps.service_id = s.id
             WHERE ps.prestataire_id = :pid
             ORDER BY s.nom ASC'
        );
        $stmt->execute(['pid' => $prestataireId]);
        return array_map(function (array $r) {
            $s = ServiceModel::fromArray($r);
            if (array_key_exists('prix_specifique', $r)) {
                $s->setPrix((float) $r['prix_specifique']);
            }
            return $s;
        }, $stmt->fetchAll());
    }

    private function getServiceIdsForPrestataire(int $prestataireId): array
    {
        $stmt = $this->db->prepare('SELECT service_id FROM prestataire_service WHERE prestataire_id = :pid');
        $stmt->execute(['pid' => $prestataireId]);
        return array_column($stmt->fetchAll(), 'service_id');
    }

    private function syncServices(int $prestataireId, array $serviceIds): void
    {
        // Supprimer les anciennes associations non présentes
        if ($serviceIds) {
            $placeholders = implode(',', array_fill(0, count($serviceIds), '?'));
            $stmt = $this->db->prepare(
                "DELETE FROM prestataire_service WHERE prestataire_id = ? AND service_id NOT IN ($placeholders)"
            );
            $stmt->execute(array_merge([$prestataireId], $serviceIds));
        } else {
            $stmt = $this->db->prepare('DELETE FROM prestataire_service WHERE prestataire_id = ?');
            $stmt->execute([$prestataireId]);
        }

        // Ajouter les nouvelles associations
        foreach ($serviceIds as $serviceId) {
            $stmt = $this->db->prepare(
                'INSERT IGNORE INTO prestataire_service (prestataire_id, service_id) VALUES (?, ?)'
            );
            $stmt->execute([$prestataireId, $serviceId]);
        }
    }

    private function validate(array $post, int $excludeId = 0): array
    {
        $nom = preg_replace('/\s+/u', ' ', trim((string) ($post['nom'] ?? '')));
        $email = mb_strtolower(trim((string) ($post['email'] ?? '')));
        // Mêmes règles que PSValidator.normalizePhone : espaces . - et préfixe +216 / 00216 retirés
        $telephone = preg_replace('/^(\+216|00216)/', '', preg_replace('/[\s.\-]/', '', trim((string) ($post['telephone'] ?? ''))));
        $adresse = trim((string) ($post['adresse'] ?? ''));
        $description = trim((string) ($post['description'] ?? ''));
        $siteWeb = trim((string) ($post['site_web'] ?? ''));
        $statut = (string) ($post['statut'] ?? 'actif');
        $serviceIds = array_map('intval', (array) ($post['service_ids'] ?? []));
        $errors = [];

        if ($nom === '') {
            $errors['nom'] = 'Le nom du prestataire est obligatoire.';
        } elseif (!preg_match(self::NOM_RE, $nom)) {
            $errors['nom'] = 'Nom invalide (2 à 120 caractères : lettres, chiffres, espaces, - . et apostrophes).';
        } elseif ($this->nomTaken($nom, $excludeId)) {
            $errors['nom'] = 'Ce nom de prestataire existe déjà.';
        }

        if ($email === '') {
            $errors['email'] = 'L\'email est obligatoire.';
        } elseif (!preg_match(self::EMAIL_RE, $email)) {
            $errors['email'] = 'Email invalide.';
        } elseif ($this->emailTaken($email, $excludeId)) {
            $errors['email'] = 'Cet email est déjà utilisé par un autre prestataire.';
        }

        if ($telephone === '') {
            $errors['telephone'] = 'Le téléphone est obligatoire.';
        } elseif (!preg_match(self::TEL_RE, $telephone)) {
            $errors['telephone'] = 'Numéro tunisien invalide : 8 chiffres commençant par 2,3,4,5,7 ou 9.';
        }

        if ($siteWeb !== '' && !preg_match(self::URL_RE, $siteWeb)) {
            $errors['site_web'] = 'URL invalide (ex: https://example.com).';
        }

        if (!in_array($statut, PrestataireModel::STATUTS, true)) {
            $errors['statut'] = 'Statut invalide.';
        }

        // Vérifier que les services existent
        if ($serviceIds) {
            $placeholders = implode(',', array_fill(0, count($serviceIds), '?'));
            $stmt = $this->db->prepare(
                "SELECT id FROM service WHERE id IN ($placeholders) AND statut = 'actif'"
            );
            $stmt->execute($serviceIds);
            $found = $stmt->fetchAll();
            if (count($found) !== count($serviceIds)) {
                $errors['service_ids'] = 'Un ou plusieurs services sélectionnés n\'existent pas ou sont inactifs.';
            }
        }

        return [$errors, [
            'nom' => $nom, 'email' => $email, 'telephone' => $telephone,
            'adresse' => $adresse !== '' ? $adresse : null, 'description' => $description !== '' ? $description : null,
            'site_web' => $siteWeb !== '' ? $siteWeb : null, 'statut' => $statut,
            'service_ids' => $serviceIds,
        ]];
    }

    private function nomTaken(string $nom, int $excludeId = 0): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM prestataire WHERE nom = :nom AND id <> :id LIMIT 1');
        $stmt->execute(['nom' => $nom, 'id' => $excludeId]);
        return (bool) $stmt->fetch();
    }

    private function emailTaken(string $email, int $excludeId = 0): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM prestataire WHERE email = :email AND id <> :id LIMIT 1');
        $stmt->execute(['email' => $email, 'id' => $excludeId]);
        return (bool) $stmt->fetch();
    }

    private function keepOld(array $post): array
    {
        unset($post['csrf_token']);
        return $post;
    }
}