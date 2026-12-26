<?php

/**
 * app/Controllers/RecommandationController.php
 * Extension du module « Gestion des prestataires et des services » :
 *  - Front Office : les utilisateurs proposent de nouveaux services (« Mes recommandations »).
 *  - Back Office  : administrateurs et techniciens modèrent (« Gestion des recommandations »),
 *                   puis lient la recommandation approuvée à un service existant
 *                   ou créent un nouveau service à partir d'elle (sans doublon).
 *
 * PDO + requêtes préparées, validation PHP + jeton CSRF, autorisations côté serveur
 * à chaque action (jamais uniquement via l'interface).
 */
class RecommandationController extends Controller
{
    protected string $page = 'mes_recommandations';

    private const TITRE_RE = "/^[\p{L}0-9][\p{L}0-9 '\-\.]{1,119}$/u";
    private const PRIX_RE  = "/^\d+(\.\d{1,2})?$/";

    /** Jointures d'affichage communes (auteur, relecteur, service lié). */
    private const SELECT_JOINED =
        'SELECT r.*,
                a.nom AS auteur_nom, a.prenom AS auteur_prenom, a.email AS auteur_email, a.role AS auteur_role,
                TRIM(CONCAT(rv.prenom, \' \', rv.nom)) AS relecteur_nom,
                s.nom AS service_nom
         FROM recommandation r
         JOIN users a ON a.id = r.user_id
         LEFT JOIN users rv ON rv.id = r.relecteur_id
         LEFT JOIN service s ON s.id = r.service_id';

    // ==============================================================
    // FRONT OFFICE — Mes recommandations (utilisateur connecté, profil client/propriétaire)
    // ==============================================================
    public function mesRecommandations(): void
    {
        AuthController::requirePermission('frontoffice');

        $stmt = $this->db->prepare(self::SELECT_JOINED . ' WHERE r.user_id = :uid ORDER BY r.created_at DESC');
        $stmt->execute(['uid' => $this->currentUserId()]);
        $recommandations = array_map(fn(array $r) => RecommandationModel::fromArray($r), $stmt->fetchAll());

        $this->render('front/recommandations/index', [
            'title'             => 'Mes recommandations',
            'currentPage'       => 'mes_recommandations',
            'user'              => $this->currentUser(),
            'recommandations'   => $recommandations,
        ], 'front');
    }

    public function creer(): void
    {
        AuthController::requirePermission('frontoffice');

        $errors = [];
        $old = ['titre' => '', 'description' => '', 'email' => ''];

        if ($this->isPost()) {
            $this->requireCsrf();
            $old = $this->keepOld($_POST);
            [$errors, $data] = $this->validateReco($_POST);

            if (empty($errors)) {
                $stmt = $this->db->prepare(
                    'INSERT INTO recommandation (user_id, titre, description, email) VALUES (:uid, :titre, :description, :email)'
                );
                $stmt->execute([
                    'uid' => $this->currentUserId(), 'titre' => $data['titre'],
                    'description' => $data['description'], 'email' => $data['email'],
                ]);
                flash('success', 'Votre recommandation « ' . $data['titre'] . ' » a été envoyée. Elle sera examinée par l’équipe ParkShare.');
                redirect('mes_recommandations');
            }
        }

        $this->render('front/recommandations/form', [
            'title'       => 'Nouvelle recommandation',
            'currentPage' => 'mes_recommandations',
            'mode'        => 'create',
            'errors'      => $errors,
            'old'         => $old,
            'user'        => $this->currentUser(),
            'recommandation' => null,
        ], 'front');
    }

    public function modifier(): void
    {
        AuthController::requirePermission('frontoffice');
        $reco = $this->findOwnOr404((int) ($_GET['id'] ?? ($_POST['id'] ?? 0)));
        $this->requirePending($reco);

        $errors = [];
        $old = ['titre' => $reco->getTitre(), 'description' => $reco->getDescription(), 'email' => $reco->getEmail()];

        if ($this->isPost()) {
            $this->requireCsrf();
            $old = $this->keepOld($_POST);
            [$errors, $data] = $this->validateReco($_POST);

            if (empty($errors)) {
                $stmt = $this->db->prepare(
                    'UPDATE recommandation SET titre = :titre, description = :description, email = :email WHERE id = :id AND user_id = :uid'
                );
                $stmt->execute([
                    'titre' => $data['titre'], 'description' => $data['description'], 'email' => $data['email'],
                    'id' => $reco->getId(), 'uid' => $this->currentUserId(),
                ]);
                flash('success', 'Votre recommandation a été mise à jour.');
                redirect('mes_recommandations');
            }
        }

        $this->render('front/recommandations/form', [
            'title'       => 'Modifier ma recommandation',
            'currentPage' => 'mes_recommandations',
            'mode'        => 'edit',
            'errors'      => $errors,
            'old'         => $old,
            'user'        => $this->currentUser(),
            'recommandation' => $reco,
        ], 'front');
    }

    public function supprimer(): void
    {
        AuthController::requirePermission('frontoffice');
        $this->requirePost();
        $this->requireCsrf();

        $reco = $this->findOwnOr404((int) ($_POST['id'] ?? 0));
        $this->requirePending($reco);

        $stmt = $this->db->prepare('DELETE FROM recommandation WHERE id = :id AND user_id = :uid');
        $stmt->execute(['id' => $reco->getId(), 'uid' => $this->currentUserId()]);
        flash('success', 'Votre recommandation « ' . $reco->getTitre() . ' » a été supprimée.');
        redirect('mes_recommandations');
    }

    // ==============================================================
    // BACK OFFICE — Gestion des recommandations (admin + technicien)
    // ==============================================================
    public function adminIndex(): void
    {
        AuthController::requirePermission('recommandations.manage');

        $statut = (string) ($_GET['statut'] ?? '');
        $statut = in_array($statut, RecommandationModel::STATUTS, true) ? $statut : '';
        $q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);

        $where = [];
        $params = [];
        if ($statut !== '') { $where[] = 'r.statut = :statut'; $params['statut'] = $statut; }
        if ($q !== '') {
            $where[] = '(r.titre LIKE :q1 OR r.description LIKE :q2 OR a.nom LIKE :q3 OR a.prenom LIKE :q4 OR a.email LIKE :q5)';
            $params['q1'] = $params['q2'] = $params['q3'] = $params['q4'] = $params['q5'] = '%' . $q . '%';
        }
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $stmt = $this->db->prepare(self::SELECT_JOINED . $whereSql . ' ORDER BY r.created_at DESC');
        $stmt->execute($params);
        $recommandations = array_map(fn(array $r) => RecommandationModel::fromArray($r), $stmt->fetchAll());

        $stats = $this->db->query(
            'SELECT COUNT(*) AS total,
                    SUM(statut = "en_attente") AS en_attente,
                    SUM(statut = "approuvee") AS approuvee,
                    SUM(statut = "rejetee") AS rejetee
             FROM recommandation'
        )->fetch();

        $data = [
            'title'             => 'Gestion des recommandations',
            'currentPage'       => 'admin_recommandations',
            'recommandations'   => $recommandations,
            'filters'           => ['statut' => $statut, 'q' => $q],
        ];

        // Recherche dynamique : seul le bloc des résultats est renvoyé (pas de layout)
        if (($_GET['partial'] ?? '') === '1') {
            $this->partial('back/recommandations/_results', $data);
            return;
        }

        $data['stats'] = array_map('intval', $stats);
        $this->render('back/recommandations/index', $data, 'admin');
    }

    public function adminShow(): void
    {
        AuthController::requirePermission('recommandations.manage');
        $reco = $this->findOr404((int) ($_GET['id'] ?? 0));

        $this->render('back/recommandations/show', [
            'title'        => $reco->getTitre(),
            'currentPage'  => 'admin_recommandations',
            'recommandation' => $reco,
            'services'     => $this->getAllServices(),
            'errors'       => [],
            'old'          => ['commentaire' => '', 'prix' => '0.00', 'unite' => 'forfait'],
        ], 'admin');
    }

    /** Approuver ou rejeter une recommandation EN ATTENTE (commentaire obligatoire si rejet). */
    public function adminReview(): void
    {
        AuthController::requirePermission('recommandations.manage');
        $this->requirePost();
        $this->requireCsrf();

        $reco = $this->findOr404((int) ($_POST['id'] ?? 0));
        if ($reco->getStatut() !== 'en_attente') {
            $this->abort(403, 'Cette recommandation a déjà été examinée et ne peut plus être modifiée.');
        }

        $decision = (string) ($_POST['decision'] ?? '');
        $commentaire = trim((string) ($_POST['commentaire_relecteur'] ?? ''));

        if (!in_array($decision, ['approuvee', 'rejetee'], true)) {
            $this->abort(403, 'Décision invalide.');
        }
        if ($decision === 'rejetee' && $commentaire === '') {
            $this->renderReviewError($reco, 'Expliquez le rejet dans le commentaire du relecteur (obligatoire).');
        }
        if (mb_strlen($commentaire) > 1000) {
            $this->renderReviewError($reco, 'Le commentaire ne peut pas dépasser 1000 caractères.');
        }

        $stmt = $this->db->prepare(
            'UPDATE recommandation
             SET statut = :statut, commentaire_relecteur = :commentaire,
                 relecteur_id = :relecteur, reviewed_at = NOW()
             WHERE id = :id AND statut = "en_attente"'
        );
        $stmt->execute([
            'statut' => $decision,
            'commentaire' => $commentaire !== '' ? $commentaire : null,
            'relecteur' => $this->currentUserId(),
            'id' => $reco->getId(),
        ]);

        // Email de confirmation uniquement à l'acceptation, une seule fois.
        $emailSendError = null;
        if ($decision === 'approuvee' && (int) $reco->getEmailNotifie() === 0) {
            $result = EmailNotifier::send(
                $reco->getEmail(),
                'Votre service recommandé a été accepté — ParkShare',
                $this->acceptanceEmailHtml($reco),
                $this->acceptanceEmailText($reco)
            );
            if ($result['ok']) {
                $this->markEmailNotifie($reco->getId());
                flash('success', 'La recommandation « ' . $reco->getTitre() . ' » a été approuvée. Un email de confirmation a été envoyé à ' . $reco->getEmail() . '.');
                redirect('admin_recommandation_show', ['id' => $reco->getId()]);
            }
            $emailSendError = $result['error'];
        }

        if ($emailSendError !== null) {
            // L'approbation est conservée : recharge la fiche avec l'erreur (retry possible depuis la page).
            $reco = $this->findOr404($reco->getId());
            $this->renderReviewError($reco,
                'La recommandation a été approuvée, mais l\'email de confirmation n\'a pas pu être envoyé (' . $emailSendError . ').',
                []);
            return;
        }

        flash('success', $decision === 'approuvee'
            ? 'La recommandation « ' . $reco->getTitre() . ' » a été approuvée.'
            : 'La recommandation « ' . $reco->getTitre() . ' » a été rejetée.');
        redirect('admin_recommandation_show', ['id' => $reco->getId()]);
    }

    /** Lier une recommandation APPROUVÉE à un service existant. */
    public function adminLinkService(): void
    {
        AuthController::requirePermission('recommandations.manage');
        $this->requirePost();
        $this->requireCsrf();

        $reco = $this->findOr404((int) ($_POST['id'] ?? 0));
        $this->requireApprovedUnlinked($reco);
        $serviceId = (int) ($_POST['service_id'] ?? 0);

        $stmt = $this->db->prepare('SELECT id, nom FROM service WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $serviceId]);
        $service = $stmt->fetch();
        if (!$service) {
            $this->abort(404, 'Ce service n’existe pas.');
        }

        $stmt = $this->db->prepare('UPDATE recommandation SET service_id = :sid WHERE id = :id');
        $stmt->execute(['sid' => $serviceId, 'id' => $reco->getId()]);
        flash('success', 'La recommandation est désormais associée au service « ' . $service['nom'] . ' ».');
        redirect('admin_recommandation_show', ['id' => $reco->getId()]);
    }

    /** Créer un nouveau service à partir d'une recommandation APPROUVÉE (refuse les doublons). */
    public function adminCreateService(): void
    {
        AuthController::requirePermission('recommandations.manage');
        $this->requirePost();
        $this->requireCsrf();

        $reco = $this->findOr404((int) ($_POST['id'] ?? 0));
        $this->requireApprovedUnlinked($reco);

        $prixStr = trim((string) ($_POST['prix'] ?? '0'));
        $unite = (string) ($_POST['unite'] ?? 'forfait');

        if ($prixStr !== '' && !preg_match(self::PRIX_RE, $prixStr)) {
            $this->renderReviewError($reco, 'Prix invalide (ex : 150.00).', ['prix' => $prixStr, 'unite' => $unite]);
        }
        if (!in_array($unite, ServiceModel::UNITES, true)) {
            $this->renderReviewError($reco, 'Unité invalide.', ['prix' => $prixStr, 'unite' => $unite]);
        }

        // Anti-doublon : un service portant le même nom existe déjà → lier plutôt que créer.
        $existing = $this->findServiceByName($reco->getTitre());
        if ($existing) {
            $this->renderReviewError($reco,
                'Un service « ' . $existing->getNom() . ' » existe déjà : associez la recommandation à ce service plutôt que d’en créer un nouveau.',
                ['prix' => $prixStr, 'unite' => $unite]);
        }

        $stmt = $this->db->prepare(
            'INSERT INTO service (nom, description, prix, unite, statut)
             VALUES (:nom, :description, :prix, :unite, "actif")'
        );
        $stmt->execute([
            'nom' => $reco->getTitre(),
            'description' => $reco->getDescription(),
            'prix' => $prixStr !== '' ? (float) $prixStr : 0.0,
            'unite' => $unite,
        ]);
        $serviceId = (int) $this->db->lastInsertId();

        $stmt = $this->db->prepare('UPDATE recommandation SET service_id = :sid WHERE id = :id');
        $stmt->execute(['sid' => $serviceId, 'id' => $reco->getId()]);

        flash('success', 'Le service « ' . $reco->getTitre() . ' » a été créé depuis cette recommandation.');
        redirect('admin_service_show', ['id' => $serviceId]);
    }

    // ==============================================================
    // OUTILS INTERNES
    // ==============================================================
    private function currentUserId(): int
    {
        return (int) ($_SESSION['user_id'] ?? 0);
    }

    private function currentUser(): UserModel
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $this->currentUserId()]);
        $row = $stmt->fetch();
        return $row ? UserModel::fromArray($row) : new UserModel();
    }

    private function findOr404(int $id): RecommandationModel
    {
        $reco = null;
        if ($id > 0) {
            $stmt = $this->db->prepare(self::SELECT_JOINED . ' WHERE r.id = :id LIMIT 1');
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch();
            $reco = $row ? RecommandationModel::fromArray($row) : null;
        }
        if (!$reco) {
            $this->abort(404, 'Cette recommandation n’existe pas ou a été supprimée.');
        }
        return $reco;
    }

    /** Recommandation de l'utilisateur connecté uniquement (404 si elle appartient à quelqu'un d'autre). */
    private function findOwnOr404(int $id): RecommandationModel
    {
        $reco = null;
        if ($id > 0) {
            $stmt = $this->db->prepare(self::SELECT_JOINED . ' WHERE r.id = :id AND r.user_id = :uid LIMIT 1');
            $stmt->execute(['id' => $id, 'uid' => $this->currentUserId()]);
            $row = $stmt->fetch();
            $reco = $row ? RecommandationModel::fromArray($row) : null;
        }
        if (!$reco) {
            $this->abort(404, 'Cette recommandation n’existe pas ou ne vous appartient pas.');
        }
        return $reco;
    }

    private function requirePending(RecommandationModel $reco): void
    {
        if ($reco->getStatut() !== 'en_attente') {
            $this->abort(403, 'Cette recommandation a déjà été examinée : elle ne peut plus être modifiée ni supprimée.');
        }
    }

    private function requireApprovedUnlinked(RecommandationModel $reco): void
    {
        if ($reco->getStatut() !== 'approuvee') {
            $this->abort(403, 'Seule une recommandation approuvée peut être associée à un service.');
        }
        if ($reco->getServiceId()) {
            $this->abort(403, 'Cette recommandation est déjà associée à un service.');
        }
    }

    private function findServiceByName(string $nom): ?ServiceModel
    {
        $stmt = $this->db->prepare('SELECT * FROM service WHERE LOWER(nom) = LOWER(:nom) LIMIT 1');
        $stmt->execute(['nom' => $nom]);
        $row = $stmt->fetch();
        return $row ? ServiceModel::fromArray($row) : null;
    }

    /** @return ServiceModel[] */
    private function getAllServices(): array
    {
        $rows = $this->db->query('SELECT * FROM service ORDER BY nom ASC')->fetchAll();
        return array_map(fn(array $r) => ServiceModel::fromArray($r), $rows);
    }

    private function renderReviewError(RecommandationModel $reco, string $message, array $old = []): void
    {
        flash('error', $message);
        $this->render('back/recommandations/show', [
            'title'        => $reco->getTitre(),
            'currentPage'  => 'admin_recommandations',
            'recommandation' => $reco,
            'services'     => $this->getAllServices(),
            'errors'       => ['general' => $message],
            'old'          => array_merge(['commentaire' => '', 'prix' => '0.00', 'unite' => 'forfait'], $old),
        ], 'admin');
        exit;
    }

    private function validateReco(array $post): array
    {
        $titre = preg_replace('/\s+/u', ' ', trim((string) ($post['titre'] ?? '')));
        $description = trim((string) ($post['description'] ?? ''));
        $email = mb_strtolower(trim((string) ($post['email'] ?? '')));
        $errors = [];

        if ($titre === '') {
            $errors['titre'] = 'Le titre de la recommandation est obligatoire.';
        } elseif (!preg_match(self::TITRE_RE, $titre)) {
            $errors['titre'] = 'Titre invalide (2 à 120 caractères : lettres, chiffres, espaces, - . et apostrophes).';
        }

        if ($description === '') {
            $errors['description'] = 'La description est obligatoire.';
        } elseif (mb_strlen($description) < 10) {
            $errors['description'] = 'La description doit contenir au moins 10 caractères.';
        } elseif (mb_strlen($description) > 2000) {
            $errors['description'] = 'La description ne peut pas dépasser 2000 caractères.';
        }

        if ($email === '') {
            $errors['email'] = 'L\'adresse email est obligatoire.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
            $errors['email'] = 'Adresse email invalide (exemple : nom@domaine.tn).';
        }

        return [$errors, ['titre' => $titre, 'description' => $description, 'email' => $email]];
    }

    /** Contenu HTML de l'email de confirmation d'acceptation. */
    private function acceptanceEmailHtml(RecommandationModel $reco): string
    {
        $serviceLink = $reco->getServiceId()
            ? '<a href="' . e(url('service_show', ['id' => $reco->getServiceId()])) . '" style="color:#E8623D;font-weight:600">Voir le service au catalogue</a>'
            : '<strong>Le service sera bientôt ajouté au catalogue ParkShare.</strong>';
        return '
        <p>Bonjour,</p>
        <p>Bonne nouvelle : votre recommandation de service <strong>' . e($reco->getTitre()) . '</strong> a été <strong>acceptée</strong> par l’équipe ParkShare.</p>
        <p>' . $serviceLink . '</p>
        <p>Merci pour votre contribution à l’amélioration de ParkShare.</p>
        <p>Cordialement,<br>L’équipe ParkShare</p>';
    }

    /** Version texte de l'email de confirmation. */
    private function acceptanceEmailText(RecommandationModel $reco): string
    {
        return "Bonjour,\n\n"
            . "Votre recommandation de service \"" . $reco->getTitre() . "\" a été acceptée par l'équipe ParkShare.\n\n"
            . "Le service sera ajouté au catalogue ParkShare.\n\n"
            . "Merci pour votre contribution.\n\n"
            . "Cordialement,\nL'équipe ParkShare";
    }

    /** Marque la recommandation comme notifiée par email (évite les doublons). */
    private function markEmailNotifie(int $recoId): void
    {
        $stmt = $this->db->prepare('UPDATE recommandation SET email_notifie = 1 WHERE id = :id');
        $stmt->execute(['id' => $recoId]);
    }

    /** Renvoie l'email de confirmation (retry depuis la fiche d'examen). */
    public function resendEmail(): void
    {
        AuthController::requirePermission('recommandations.manage');
        $this->requirePost();
        $this->requireCsrf();

        $reco = $this->findOr404((int) ($_POST['id'] ?? 0));
        if ($reco->getStatut() !== 'approuvee') {
            $this->abort(403, 'Seule une recommandation approuvée peut faire l’objet d’un renvoi.');
        }

        $result = EmailNotifier::send(
            $reco->getEmail(),
            'Votre service recommandé a été accepté — ParkShare',
            $this->acceptanceEmailHtml($reco),
            $this->acceptanceEmailText($reco)
        );

        if ($result['ok']) {
            $this->markEmailNotifie($reco->getId());
            flash('success', 'Email de confirmation renvoyé à ' . $reco->getEmail() . '.');
        } else {
            flash('error', 'Échec de l\'envoi de l\'email : ' . $result['error']);
        }
        redirect('admin_recommandation_show', ['id' => $reco->getId()]);
    }

    private function keepOld(array $post): array
    {
        unset($post['csrf_token']);
        return $post;
    }
}