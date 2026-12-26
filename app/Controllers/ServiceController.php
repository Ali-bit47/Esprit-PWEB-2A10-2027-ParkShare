<?php

/**
 * app/Controllers/ServiceController.php
 * Module « Gestion des prestataires et des services » — CRUD services (Back Office).
 * Permission requise : « services.manage » (admin).
 *
 * PDO + requêtes préparées, validation PHP, jeton CSRF, redirections.
 */
class ServiceController extends Controller
{
    protected string $page = 'admin_services';

    private const NOM_RE   = "/^[\p{L}0-9][\p{L}0-9 '\-\.]{1,119}$/u";
    private const PRIX_RE  = "/^\d+(\.\d{1,2})?$/";

    // ==============================================================
    // FRONT OFFICE — Catalogue public (lecture seule, services actifs)
    // ==============================================================
    public function frontIndex(): void
    {
        $stmt = $this->db->query(
            'SELECT s.*, (SELECT COUNT(*) FROM prestataire_service ps WHERE ps.service_id = s.id) AS nb_prestataires
             FROM service s WHERE s.statut = "actif" ORDER BY s.nom ASC'
        );
        $services = array_map(function (array $r) {
            $s = ServiceModel::fromArray($r);
            $s->setNbPrestataires((int) $r['nb_prestataires']);
            return $s;
        }, $stmt->fetchAll());

        $this->render('front/services/index', [
            'title'       => 'Nos services',
            'currentPage' => 'services',
            'services'    => $services,
        ], 'front');
    }

    public function frontShow(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $service = null;
        if ($id > 0) {
            $stmt = $this->db->prepare('SELECT * FROM service WHERE id = :id AND statut = "actif" LIMIT 1');
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch();
            $service = $row ? ServiceModel::fromArray($row) : null;
        }
        if (!$service) {
            $this->abort(404, 'Ce service n’existe pas ou n’est plus disponible.');
        }

        $stmt = $this->db->prepare(
            'SELECT p.*
             FROM prestataire p
             JOIN prestataire_service ps ON ps.prestataire_id = p.id
             WHERE ps.service_id = :sid AND p.statut = "actif"
             ORDER BY p.nom ASC'
        );
        $stmt->execute(['sid' => $service->getId()]);
        $prestataires = array_map(fn(array $r) => PrestataireModel::fromArray($r), $stmt->fetchAll());
        $service->setPrestataires($prestataires);
        $service->setNbPrestataires(count($prestataires));

        $this->render('front/services/show', [
            'title'       => $service->getNom(),
            'currentPage' => 'services',
            'service'     => $service,
        ], 'front');
    }

    // ==============================================================
    // BACK OFFICE — Liste
    // ==============================================================
    public function adminIndex(): void
    {
        AuthController::requirePermission('services.view');

        $statut = (string) ($_GET['statut'] ?? '');
        $statut = in_array($statut, ServiceModel::STATUTS, true) ? $statut : '';
        $q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);

        $where = [];
        $params = [];
        if ($statut !== '') { $where[] = 's.statut = :statut'; $params['statut'] = $statut; }
        if ($q !== '') {
            $where[] = '(s.nom LIKE :q1 OR s.description LIKE :q2)';
            $params['q1'] = $params['q2'] = '%' . $q . '%';
        }
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $stmt = $this->db->prepare(
            'SELECT s.*, (SELECT COUNT(*) FROM prestataire_service ps WHERE ps.service_id = s.id) AS nb_prestataires
             FROM service s'
            . $whereSql .
            ' ORDER BY s.nom ASC'
        );
        $stmt->execute($params);
        $services = array_map(function (array $r) {
            $s = ServiceModel::fromArray($r);
            $s->setNbPrestataires((int) $r['nb_prestataires']);
            return $s;
        }, $stmt->fetchAll());

        $stats = $this->db->query(
            'SELECT COUNT(*) AS total, SUM(statut = "actif") AS actif, SUM(statut = "inactif") AS inactif FROM service'
        )->fetch();

        $data = [
            'title'       => 'Services',
            'currentPage' => 'admin_services',
            'services'    => $services,
            'filters'     => ['statut' => $statut, 'q' => $q],
        ];

        // Recherche dynamique : seul le bloc des résultats est renvoyé (pas de layout)
        if (($_GET['partial'] ?? '') === '1') {
            $this->partial('back/services/_results', $data);
            return;
        }

        $data['stats'] = array_map('intval', $stats);
        $this->render('back/services/index', $data, 'admin');
    }

    // ==============================================================
    // BACK OFFICE — Création
    // ==============================================================
    public function adminCreate(): void
    {
        AuthController::requirePermission('services.manage');

        $errors = [];
        $old = ['nom' => '', 'description' => '', 'prix' => '0.00', 'unite' => 'forfait', 'statut' => 'actif'];

        if ($this->isPost()) {
            $this->requireCsrf();
            $old = $this->keepOld($_POST);
            [$errors, $data] = $this->validate($_POST);

            if (empty($errors)) {
                $stmt = $this->db->prepare(
                    'INSERT INTO service (nom, description, prix, unite, statut)
                     VALUES (:nom, :description, :prix, :unite, :statut)'
                );
                $stmt->execute([
                    'nom' => $data['nom'], 'description' => $data['description'],
                    'prix' => $data['prix'], 'unite' => $data['unite'], 'statut' => $data['statut'],
                ]);
                // Prestataires cochés dans le formulaire (comme en modification)
                $this->syncPrestataires((int) $this->db->lastInsertId(), (array) ($data['prestataire_ids'] ?? []));
                flash('success', 'Le service « ' . $data['nom'] . ' » a été créé.');
                redirect('admin_services');
            }
        }

        $this->render('back/services/form', [
            'title'      => 'Nouveau service',
            'currentPage'=> 'admin_services',
            'mode'       => 'create',
            'errors'     => $errors,
            'old'        => $old,
            'service'    => null,
            'prestataires' => $this->getAllPrestataires(),
        ], 'admin');
    }

    // ==============================================================
    // BACK OFFICE — Détail
    // ==============================================================
    public function adminShow(): void
    {
        AuthController::requirePermission('services.view');
        $service = $this->findOr404();

        $prestataires = $this->getPrestatairesForService($service->getId());
        $service->setPrestataires($prestataires);
        $service->setNbPrestataires(count($prestataires));

        $this->render('back/services/show', [
            'title'      => $service->getNom(),
            'currentPage'=> 'admin_services',
            'service'    => $service,
        ], 'admin');
    }

    // ==============================================================
    // BACK OFFICE — Modification
    // ==============================================================
    public function adminEdit(): void
    {
        AuthController::requirePermission('services.manage');
        $service = $this->findOr404((int) ($_GET['id'] ?? ($_POST['id'] ?? 0)));

        $errors = [];
        $old = [
            'nom' => $service->getNom(),
            'description' => $service->getDescription() ?? '',
            'prix' => number_format($service->getPrix(), 2, '.', ''),
            'unite' => $service->getUnite(),
            'statut' => $service->getStatut(),
        ];

        // Prestataires actuellement associés
        $currentPrestataireIds = $this->getPrestataireIdsForService($service->getId());
        $old['prestataire_ids'] = $currentPrestataireIds;

        if ($this->isPost()) {
            $this->requireCsrf();
            $old = $this->keepOld($_POST);
            [$errors, $data] = $this->validate($_POST, $service->getId());

            if (empty($errors)) {
                $stmt = $this->db->prepare(
                    'UPDATE service SET nom = :nom, description = :description, prix = :prix, unite = :unite, statut = :statut
                     WHERE id = :id'
                );
                $stmt->execute([
                    'nom' => $data['nom'], 'description' => $data['description'],
                    'prix' => $data['prix'], 'unite' => $data['unite'], 'statut' => $data['statut'],
                    'id' => $service->getId(),
                ]);

                // Mise à jour des associations
                $this->syncPrestataires($service->getId(), (array) ($data['prestataire_ids'] ?? []));

                flash('success', 'Le service « ' . $data['nom'] . ' » a été mis à jour.');
                redirect('admin_service_show', ['id' => $service->getId()]);
            }
        }

        $this->render('back/services/form', [
            'title'       => 'Modifier le service',
            'currentPage' => 'admin_services',
            'mode'        => 'edit',
            'errors'      => $errors,
            'old'         => $old,
            'service'     => $service,
            'prestataires'=> $this->getAllPrestataires(),
        ], 'admin');
    }

    // ==============================================================
    // BACK OFFICE — Suppression
    // ==============================================================
    public function adminDelete(): void
    {
        AuthController::requirePermission('services.manage');
        $this->requirePost();
        $this->requireCsrf();

        $service = $this->findOr404((int) ($_POST['id'] ?? 0));

        $stmt = $this->db->prepare('DELETE FROM service WHERE id = :id');
        $stmt->execute(['id' => $service->getId()]);
        flash('success', 'Le service « ' . $service->getNom() . ' » a été supprimé.');
        redirect('admin_services');
    }

    // ==============================================================
    // OUTILS INTERNES
    // ==============================================================
    private function findOr404(?int $id = null): ServiceModel
    {
        $id ??= (int) ($_GET['id'] ?? 0);
        $service = null;
        if ($id > 0) {
            $stmt = $this->db->prepare('SELECT * FROM service WHERE id = :id LIMIT 1');
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch();
            $service = $row ? ServiceModel::fromArray($row) : null;
        }
        if (!$service) {
            $this->abort(404, 'Ce service n\'existe pas ou a été supprimé.');
        }
        return $service;
    }

    private function getAllPrestataires(): array
    {
        $rows = $this->db->query('SELECT * FROM prestataire WHERE statut = "actif" ORDER BY nom ASC')->fetchAll();
        return array_map(fn(array $r) => PrestataireModel::fromArray($r), $rows);
    }

    /** @return PrestataireModel[] */
    private function getPrestatairesForService(int $serviceId): array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, ps.prix_specifique, ps.note
             FROM prestataire p
             JOIN prestataire_service ps ON ps.prestataire_id = p.id
             WHERE ps.service_id = :sid
             ORDER BY p.nom ASC'
        );
        $stmt->execute(['sid' => $serviceId]);
        return array_map(function (array $r) {
            $p = PrestataireModel::fromArray($r);
            if (array_key_exists('prix_specifique', $r)) {
                // Note: on ne peut pas setter prix sur PrestataireModel, on garde l'info dans un champ custom
                // mais pour l'affichage c'est suffisant
            }
            return $p;
        }, $stmt->fetchAll());
    }

    private function getPrestataireIdsForService(int $serviceId): array
    {
        $stmt = $this->db->prepare('SELECT prestataire_id FROM prestataire_service WHERE service_id = :sid');
        $stmt->execute(['sid' => $serviceId]);
        return array_column($stmt->fetchAll(), 'prestataire_id');
    }

    private function syncPrestataires(int $serviceId, array $prestataireIds): void
    {
        if ($prestataireIds) {
            $placeholders = implode(',', array_fill(0, count($prestataireIds), '?'));
            $stmt = $this->db->prepare(
                "DELETE FROM prestataire_service WHERE service_id = ? AND prestataire_id NOT IN ($placeholders)"
            );
            $stmt->execute(array_merge([$serviceId], $prestataireIds));
        } else {
            $stmt = $this->db->prepare('DELETE FROM prestataire_service WHERE service_id = ?');
            $stmt->execute([$serviceId]);
        }

        foreach ($prestataireIds as $prestataireId) {
            $stmt = $this->db->prepare(
                'INSERT IGNORE INTO prestataire_service (prestataire_id, service_id) VALUES (?, ?)'
            );
            $stmt->execute([$prestataireId, $serviceId]);
        }
    }

    private function validate(array $post, int $excludeId = 0): array
    {
        $nom = preg_replace('/\s+/u', ' ', trim((string) ($post['nom'] ?? '')));
        $description = trim((string) ($post['description'] ?? ''));
        $prixStr = trim((string) ($post['prix'] ?? '0'));
        $unite = (string) ($post['unite'] ?? 'forfait');
        $statut = (string) ($post['statut'] ?? 'actif');
        $prestataireIds = array_map('intval', (array) ($post['prestataire_ids'] ?? []));
        $errors = [];

        if ($nom === '') {
            $errors['nom'] = 'Le nom du service est obligatoire.';
        } elseif (!preg_match(self::NOM_RE, $nom)) {
            $errors['nom'] = 'Nom invalide (2 à 120 caractères : lettres, chiffres, espaces, - . et apostrophes).';
        } elseif ($this->nomTaken($nom, $excludeId)) {
            $errors['nom'] = 'Ce nom de service existe déjà.';
        }

        if ($prixStr !== '' && !preg_match(self::PRIX_RE, $prixStr)) {
            $errors['prix'] = 'Prix invalide (ex: 150.00).';
        }
        $prix = $prixStr !== '' ? (float) $prixStr : 0.0;

        if (!in_array($unite, ServiceModel::UNITES, true)) {
            $errors['unite'] = 'Unité invalide.';
        }

        if (!in_array($statut, ServiceModel::STATUTS, true)) {
            $errors['statut'] = 'Statut invalide.';
        }

        // Vérifier que les prestataires existent
        if ($prestataireIds) {
            $placeholders = implode(',', array_fill(0, count($prestataireIds), '?'));
            $stmt = $this->db->prepare(
                "SELECT id FROM prestataire WHERE id IN ($placeholders) AND statut = 'actif'"
            );
            $stmt->execute($prestataireIds);
            $found = $stmt->fetchAll();
            if (count($found) !== count($prestataireIds)) {
                $errors['prestataire_ids'] = 'Un ou plusieurs prestataires sélectionnés n\'existent pas ou sont inactifs.';
            }
        }

        return [$errors, [
            'nom' => $nom, 'description' => $description !== '' ? $description : null,
            'prix' => $prix, 'unite' => $unite, 'statut' => $statut,
            'prestataire_ids' => $prestataireIds,
        ]];
    }

    private function nomTaken(string $nom, int $excludeId = 0): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM service WHERE nom = :nom AND id <> :id LIMIT 1');
        $stmt->execute(['nom' => $nom, 'id' => $excludeId]);
        return (bool) $stmt->fetch();
    }

    private function keepOld(array $post): array
    {
        unset($post['csrf_token']);
        return $post;
    }
}