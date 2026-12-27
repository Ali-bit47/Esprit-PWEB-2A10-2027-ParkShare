<?php
/**
 * app/Controllers/EntretienController.php
 * Module Entretien du matériel.
 *  - Back Office (permission entretiens.manage) : liste, fiche, modification, assignation,
 *    changement de statut (suivi). La création et la suppression sont réservées à l'administrateur :
 *    le technicien ne crée pas de demande, il confirme celles que les clients signalent.
 *  - Espace technicien (interventions.work) : confirmer une demande en choisissant le matériel,
 *    puis « Mes interventions » : choix des pièces, travaux effectués (CRUD), clôture.
 *  - Front Office (permission entretiens.report) : signaler une panne, suivre ses signalements.
 *
 * Le contrôleur ne contient aucune requête SQL : tout passe par EntretienRepository,
 * et les règles métier (statuts, validation) par EntretienModel.
 */

class EntretienController extends Controller
{
    protected string $page = 'admin_entretiens';

    private ?EntretienRepository $repo = null;

    private function repo(): EntretienRepository
    {
        return $this->repo ??= new EntretienRepository($this->db);
    }

    // ==================================================================
    // Back Office
    // ==================================================================

    // index.php?action=admin_entretiens
    public function index(): void
    {
        AuthController::requirePermission('entretiens.manage');

        $filters = $this->readFilters($_GET);
        $result  = $this->repo()->search($filters, max(1, (int) ($_GET['page'] ?? 1)));

        $this->render('back/entretiens/index', [
            'title'       => 'Entretiens & traitements',
            'entretiens'  => $result['items'],
            'total'       => $result['total'],
            'page'        => $result['page'],
            'pages'       => $result['pages'],
            'filters'     => $filters,
            'stats'       => $this->repo()->stats(),
            'technicians' => $this->repo()->technicians(),
        ], 'admin');
    }

    // index.php?action=entretien_etat — réparé / en cours / toujours en panne, avec le lieu
    public function etat(): void
    {
        AuthController::requirePermission('entretiens.manage');
        $this->render('back/entretiens/etat', [
            'title' => 'État des équipements',
            'board' => $this->repo()->board(),
        ], 'admin');
    }

    // index.php?action=entretien_create
    public function create(): void
    {
        AuthController::requirePermission('entretiens.manage');
        AuthController::requireRole('admin');   // le technicien ne crée pas de demande : il traite celles des clients
        $errors = [];
        $old = $this->emptyForm();

        if ($this->isPost()) {
            $this->requireCsrf();
            $old = $this->keepOld($_POST);
            [$errors, $data] = $this->validateReport($old);
            if (!$errors) {
                $id = $this->repo()->create($data, (int) $_SESSION['user_id']);
                flash('success', 'La demande ' . EntretienModel::code($id) . ' a été créée.');
                redirect('entretien_show', ['id' => $id]);
            }
        }

        $this->render('back/entretiens/form', [
            'title'     => 'Nouvelle demande d’entretien',
            'mode'      => 'create',
            'entretien' => null,
            'equipements' => $this->repo()->equipements(),
            'old'       => $old,
            'errors'    => $errors,
        ], 'admin');
    }

    // index.php?action=entretien_show&id=…
    public function show(): void
    {
        AuthController::requirePermission('entretiens.manage');
        $this->renderShow($this->findOr404());
    }

    // index.php?action=entretien_edit&id=…
    public function edit(): void
    {
        AuthController::requirePermission('entretiens.manage');
        $entretien = $this->findOr404();
        if (!$entretien->isOpen()) {
            flash('error', 'Une demande clôturée ne peut plus être modifiée.');
            redirect('entretien_show', ['id' => $entretien->getId()]);
        }

        $errors = [];
        $old = [
            'equipement_id' => (string) $entretien->getEquipementId(),
            'lieu'        => $entretien->getLieu(),
            'titre'       => $entretien->getTitre(),
            'description' => $entretien->getDescription(),
            'priorite'    => $entretien->getPriorite(),
        ];

        if ($this->isPost()) {
            $this->requireCsrf();
            $old = $this->keepOld($_POST);
            [$errors, $data] = $this->validateReport($old);
            if (!$errors) {
                if ($this->repo()->update($entretien->getId(), $data)) {
                    flash('success', 'La demande a été mise à jour.');
                } else {
                    flash('error', 'La demande a été clôturée entre-temps : modification impossible.');
                }
                redirect('entretien_show', ['id' => $entretien->getId()]);
            }
        }

        $this->render('back/entretiens/form', [
            'title'     => 'Modifier la demande ' . $entretien->getCode(),
            'mode'      => 'edit',
            'entretien' => $entretien,
            'equipements' => $this->repo()->equipements(),
            'old'       => $old,
            'errors'    => $errors,
        ], 'admin');
    }

    // POST index.php?action=entretien_assign
    public function assign(): void
    {
        AuthController::requirePermission('entretiens.manage');
        $this->requirePost();
        $this->requireCsrf();
        $entretien = $this->findOr404((int) ($_POST['id'] ?? 0));

        $technicianId = (int) ($_POST['technicien_id'] ?? 0);
        if (!$this->repo()->isActiveTechnician($technicianId)) {
            flash('error', 'Sélectionnez un technicien actif.');
        } elseif ($this->repo()->assign($entretien->getId(), $technicianId)) {
            flash('success', 'Le technicien a été assigné.');
        } else {
            flash('error', 'Cette demande est clôturée : assignation impossible.');
        }
        redirect('entretien_show', ['id' => $entretien->getId()]);
    }

    // POST index.php?action=entretien_transition — suivi : démarrer, clôturer, annuler
    public function transition(): void
    {
        AuthController::requirePermission('entretiens.manage');
        $this->requirePost();
        $this->requireCsrf();
        $entretien = $this->findOr404((int) ($_POST['id'] ?? 0));

        // Un technicien qui démarre sans choisir personne s'assigne la demande ;
        // sinon on garde le technicien déjà assigné.
        $default = $entretien->getTechnicienId()
            ?? (AuthController::hasRole('technicien') ? (int) $_SESSION['user_id'] : null);
        [$errors, $data] = EntretienModel::validateTransition($entretien->getStatut(), $_POST, $default);

        if (!$errors && $data['technicien_id'] && !$this->repo()->isActiveTechnician((int) $data['technicien_id'])) {
            $errors['technicien_id'] = 'Sélectionnez un technicien actif.';
        }
        if (isset($errors['statut'])) {            // requête falsifiée ou page périmée : pas de formulaire à ré-afficher
            flash('error', $errors['statut']);
            redirect('entretien_show', ['id' => $entretien->getId()]);
        }
        if ($errors) {
            $this->renderShow($entretien, $errors, $_POST);
            return;
        }
        // Clôture depuis « Mes interventions » : le technicien doit d'abord dire ce qu'il a fait
        $fromIntervention = ($_POST['from'] ?? '') === 'intervention';
        if ($fromIntervention && $data['statut'] === EntretienModel::STATUS_DONE && $this->repo()->countWorks($entretien->getId()) === 0) {
            flash('error', 'Avant de clôturer, décrivez les travaux effectués pour réparer.');
            redirect('intervention', ['id' => $entretien->getId()]);
        }

        try {
            $this->repo()->transition($entretien, $data, (int) $_SESSION['user_id']);
            flash('success', 'La demande ' . $entretien->getCode() . ' est maintenant « '
                . mb_strtolower(EntretienModel::STATUS_LABELS[$data['statut']]) . ' ».');
        } catch (DomainException $e) {
            flash('error', $e->getMessage());
        }
        // Action faite depuis l'espace technicien : on y reste
        redirect($fromIntervention ? 'intervention' : 'entretien_show', ['id' => $entretien->getId()]);
    }

    // index.php?action=entretien_confirm&id=… — le technicien confirme un signalement et choisit le matériel
    public function confirm(): void
    {
        $this->page = 'admin_entretiens';
        AuthController::requirePermission('interventions.work');
        $entretien = $this->findForWork();
        $errors = [];

        if ($entretien->getStatut() !== EntretienModel::STATUS_PENDING) {
            flash('error', 'Cette demande a déjà été confirmée ou clôturée.');
            redirect($entretien->isOpen() ? 'intervention' : 'entretien_show', ['id' => $entretien->getId()]);
        }

        if ($this->isPost()) {
            $this->requireCsrf();
            $isTechnician = AuthController::hasRole('technicien');
            // Un technicien se prend la demande ; l'administrateur désigne le technicien.
            $technicianId = $isTechnician ? (int) $_SESSION['user_id'] : (int) ($_POST['technicien_id'] ?? 0);
            if (!$this->repo()->isActiveTechnician($technicianId)) {
                $errors['technicien_id'] = 'Sélectionnez un technicien actif.';
            }
            $materialIds = array_values(array_unique(array_filter(
                array_map('intval', is_array($_POST['materiel'] ?? null) ? $_POST['materiel'] : []),
                fn(int $id) => $id > 0
            )));
            if (!$errors) {
                try {
                    $this->repo()->confirm($entretien, $technicianId, $materialIds, (int) $_SESSION['user_id']);
                    flash('success', 'Demande ' . $entretien->getCode() . ' confirmée : racontez ici ce que vous faites pour la réparer.');
                    redirect('intervention', ['id' => $entretien->getId()]);
                } catch (DomainException $e) {
                    flash('error', $e->getMessage());
                    redirect('admin_entretiens');
                }
            }
        }

        $this->render('back/entretiens/confirm', [
            'title'       => 'Confirmer la demande ' . $entretien->getCode(),
            'entretien'   => $entretien,
            'materials'   => $this->repo()->workMaterials(),
            'technicians' => AuthController::hasRole('technicien') ? [] : $this->repo()->technicians(),
            'chosen'      => $this->isPost() && is_array($_POST['materiel'] ?? null) ? array_map('intval', $_POST['materiel']) : [],
            'errors'      => $errors,
        ], 'admin');
    }

    // POST index.php?action=entretien_piece — consommer une pièce de rechange pour cette intervention
    public function usePart(): void
    {
        AuthController::requirePermission('entretiens.manage');
        AuthController::requirePermission('pieces.manage');
        $this->requirePost();
        $this->requireCsrf();
        $entretien = $this->findOr404((int) ($_POST['id'] ?? 0));
        $back = ['id' => $entretien->getId()];

        if ($entretien->getStatut() !== EntretienModel::STATUS_PROGRESS) {
            flash('error', 'Les pièces se déclarent pendant l’intervention (statut « en cours »).');
            redirect('entretien_show', $back);
        }
        [$errors, $data] = PieceModel::validateMovement(['type' => PieceModel::TYPE_OUT] + $_POST);
        $pieceId = (int) ($_POST['piece_id'] ?? 0);
        if ($pieceId < 1) {
            $errors['piece_id'] = 'Sélectionnez la pièce utilisée.';
        }
        if ($errors) {
            flash('error', reset($errors));
            redirect('entretien_show', $back);
        }

        try {
            (new PieceRepository($this->db))->move(
                $pieceId, PieceModel::TYPE_OUT, $data['quantite'], (int) $_SESSION['user_id'],
                'Utilisée pour ' . $entretien->getCode(), $entretien->getId()
            );
            flash('success', 'Pièce enregistrée pour ' . $entretien->getCode() . ' : le stock a été mis à jour.');
        } catch (DomainException $e) {
            flash('error', $e->getMessage());
        }
        redirect('entretien_show', $back);
    }

    // ------------------------------------------------------------------
    // Espace technicien : choisir les pièces nécessaires pour réparer
    // ------------------------------------------------------------------

    // index.php?action=mes_interventions — mes demandes + demandes à prendre
    public function workspace(): void
    {
        $this->page = 'mes_interventions';
        AuthController::requirePermission('interventions.work');
        $me = (int) $_SESSION['user_id'];

        $this->render('back/interventions/index', [
            'title'      => 'Mes interventions',
            'mine'       => $this->repo()->openAssignedTo($me),
            'unassigned' => $this->repo()->openUnassigned(),
        ], 'admin');
    }

    // index.php?action=intervention&id=… — fiche de travail : pièces déjà utilisées + choix des pièces
    public function intervention(): void
    {
        $this->page = 'intervention';
        AuthController::requirePermission('interventions.work');
        $this->renderIntervention($this->findForWork());
    }

    // POST index.php?action=entretien_pieces — déclare toutes les pièces choisies en une fois (tout ou rien)
    public function useParts(): void
    {
        $this->page = 'intervention';
        AuthController::requirePermission('interventions.work');
        AuthController::requirePermission('pieces.manage');
        $this->requirePost();
        $this->requireCsrf();
        $entretien = $this->findForWork((int) ($_POST['id'] ?? 0));

        if ($entretien->getStatut() !== EntretienModel::STATUS_PROGRESS) {
            flash('error', 'Démarrez d’abord l’intervention : les pièces se choisissent quand la demande est « en cours ».');
            redirect('intervention', ['id' => $entretien->getId()]);
        }

        [$errors, $lines] = PieceModel::validateSelection($_POST);
        if (!$errors) {
            try {
                $count = (new PieceRepository($this->db))->moveMany(
                    $lines, (int) $_SESSION['user_id'], $entretien->getId(), 'Utilisée pour ' . $entretien->getCode()
                );
                flash('success', $count . ' pièce(s) enregistrée(s) pour ' . $entretien->getCode() . ' : le stock a été mis à jour.');
                redirect('intervention', ['id' => $entretien->getId()]);
            } catch (DomainException $e) {
                $errors['selection'] = $e->getMessage() . ' Aucune pièce n’a été enregistrée.';
            }
        }
        $this->renderIntervention($entretien, $errors, is_array($_POST['qty'] ?? null) ? $_POST['qty'] : []);
    }

    // ------------------------------------------------------------------
    // Travaux effectués (CRUD du technicien sur sa fiche d'intervention)
    // ------------------------------------------------------------------

    // POST index.php?action=travail_create
    public function workCreate(): void
    {
        $this->page = 'intervention';
        AuthController::requirePermission('interventions.work');
        $this->requirePost();
        $this->requireCsrf();
        $entretien = $this->findForWork((int) ($_POST['id'] ?? 0));
        $this->requireWorkable($entretien);

        [$errors, $data] = EntretienModel::validateWork($_POST);
        if ($errors) {
            $this->renderIntervention($entretien, ['travail' => $errors['description']], [], $data);
            return;
        }
        $this->repo()->addWork($entretien->getId(), (int) $_SESSION['user_id'], $data['description']);
        flash('success', 'Travail enregistré.');
        redirect('intervention', ['id' => $entretien->getId()]);
    }

    // index.php?action=travail_edit&id=… — modifier un travail déjà noté
    public function workEdit(): void
    {
        $this->page = 'intervention';
        AuthController::requirePermission('interventions.work');
        $work = $this->findWorkOr404();
        $entretien = $this->findForWork((int) $work['entretien_id']);
        $this->requireWorkable($entretien);
        $errors = [];
        $description = (string) $work['description'];

        if ($this->isPost()) {
            $this->requireCsrf();
            [$errors, $data] = EntretienModel::validateWork($_POST);
            $description = $data['description'];
            if (!$errors) {
                $this->repo()->updateWork((int) $work['id'], $data['description']);
                flash('success', 'Travail modifié.');
                redirect('intervention', ['id' => $entretien->getId()]);
            }
        }

        $this->render('back/interventions/work_form', [
            'title'       => 'Modifier un travail · ' . $entretien->getCode(),
            'entretien'   => $entretien,
            'work'        => $work,
            'description' => $description,
            'errors'      => $errors,
        ], 'admin');
    }

    // POST index.php?action=travail_delete
    public function workDelete(): void
    {
        $this->page = 'intervention';
        AuthController::requirePermission('interventions.work');
        $this->requirePost();
        $this->requireCsrf();
        $work = $this->findWorkOr404((int) ($_POST['id'] ?? 0));
        $entretien = $this->findForWork((int) $work['entretien_id']);
        $this->requireWorkable($entretien);
        $this->repo()->deleteWork((int) $work['id']);
        flash('success', 'Travail supprimé.');
        redirect('intervention', ['id' => $entretien->getId()]);
    }

    // POST index.php?action=entretien_delete (administrateur uniquement)
    public function delete(): void
    {
        AuthController::requirePermission('entretiens.manage');
        AuthController::requireRole('admin');
        $this->requirePost();
        $this->requireCsrf();
        $entretien = $this->findOr404((int) ($_POST['id'] ?? 0));
        $this->repo()->delete($entretien->getId());
        flash('success', 'La demande ' . $entretien->getCode() . ' a été supprimée.');
        redirect('admin_entretiens');
    }

    // ==================================================================
    // Front Office
    // ==================================================================

    // index.php?action=signalement — signaler une panne
    public function report(): void
    {
        $this->page = 'signalement';
        AuthController::requirePermission('entretiens.report');
        $errors = [];
        $old = $this->emptyForm();
        $old['equipement_id'] = (string) max(0, (int) ($_GET['equipement_id'] ?? 0));

        if ($this->isPost()) {
            $this->requireCsrf();
            $old = $this->keepOld($_POST);
            [$errors, $data] = $this->validateReport($old);
            if (!$errors) {
                $id = $this->repo()->create($data, (int) $_SESSION['user_id']);
                flash('success', 'Merci ! Votre signalement ' . EntretienModel::code($id) . ' a été transmis à l’équipe technique.');
                redirect('mes_signalements');
            }
        }

        $this->render('front/entretiens/report', [
            'title'     => 'Signaler une panne',
            'equipements' => $this->repo()->equipements(),
            'old'       => $old,
            'errors'    => $errors,
        ]);
    }

    // index.php?action=mes_signalements
    public function mine(): void
    {
        $this->page = 'signalement';
        AuthController::requirePermission('entretiens.report');
        $this->render('front/entretiens/mine', [
            'title'      => 'Mes signalements',
            'entretiens' => $this->repo()->byRequester((int) $_SESSION['user_id']),
        ]);
    }

    // ==================================================================
    // Interne
    // ==================================================================

    private function renderShow(EntretienModel $entretien, array $errors = [], array $old = []): void
    {
        // Pièces consommées : si le module stock n'est pas encore installé (pieces.sql), la fiche reste utilisable
        $parts = $partOptions = [];
        try {
            $pieces = new PieceRepository($this->db);
            $parts = $pieces->partsForEntretien($entretien->getId());
            $partOptions = $pieces->available();
        } catch (PDOException) {
        }
        $this->render('back/entretiens/show', [
            'title'       => $entretien->getCode() . ' · ' . $entretien->getTitre(),
            'entretien'   => $entretien,
            'history'     => $this->repo()->history($entretien->getId()),
            'technicians' => $this->repo()->technicians(),
            'parts'       => $parts,
            'materials'   => $this->repo()->materialsOf($entretien->getId()),
            'works'       => $this->repo()->works($entretien->getId()),
            'partOptions' => $entretien->getStatut() === EntretienModel::STATUS_PROGRESS ? $partOptions : [],
            'errors'      => $errors,
            'old'         => $old,
        ], 'admin');
    }

    /**
     * Demande sur laquelle le technicien a le droit de travailler : la sienne ou une demande sans technicien.
     * L'administrateur peut ouvrir toutes les demandes.
     */
    private function findForWork(?int $id = null): EntretienModel
    {
        $entretien = $this->findOr404($id);
        $owner = $entretien->getTechnicienId();
        if (AuthController::hasRole('technicien') && $owner !== null && $owner !== (int) $_SESSION['user_id']) {
            $this->abort(403, 'Cette demande est assignée à un autre technicien.');
        }
        return $entretien;
    }

    /**
     * @param array<int|string,mixed> $old quantités saisies (id pièce => quantité) à ré-afficher en cas d'erreur
     * @param array<string,string> $workOld saisie du formulaire « travail effectué » à ré-afficher en cas d'erreur
     */
    private function renderIntervention(EntretienModel $entretien, array $errors = [], array $old = [], array $workOld = []): void
    {
        $parts = $catalog = [];
        try {
            $pieces  = new PieceRepository($this->db);
            $parts   = $pieces->partsForEntretien($entretien->getId());
            $catalog = $pieces->catalog();
        } catch (PDOException) {   // pieces.sql pas encore importé : la page reste utilisable
        }
        $this->render('back/interventions/show', [
            'title'     => 'Intervention ' . $entretien->getCode(),
            'entretien' => $entretien,
            'parts'     => $parts,
            'catalog'   => $catalog,
            'materials' => $this->repo()->materialsOf($entretien->getId()),
            'works'     => $this->repo()->works($entretien->getId()),
            'workOld'   => $workOld,
            'errors'    => $errors,
            'old'       => $old,
        ], 'admin');
    }

    /** Travail effectué introuvable => 404. */
    private function findWorkOr404(?int $id = null): array
    {
        $work = $this->repo()->findWork($id ?? (int) ($_GET['id'] ?? 0));
        if (!$work) {
            $this->abort(404, 'Ce travail n’existe pas ou a été supprimé.');
        }
        return $work;
    }

    /** Les travaux ne se notent que pendant l'intervention (demande « en cours »). */
    private function requireWorkable(EntretienModel $entretien): void
    {
        if ($entretien->getStatut() !== EntretienModel::STATUS_PROGRESS) {
            flash('error', 'Les travaux se notent quand la demande est « en cours » (confirmez-la d’abord).');
            redirect('intervention', ['id' => $entretien->getId()]);
        }
    }

    private function findOr404(?int $id = null): EntretienModel
    {
        $entretien = $this->repo()->find($id ?? (int) ($_GET['id'] ?? 0));
        if (!$entretien) {
            $this->abort(404, 'Cette demande d’entretien n’existe pas ou a été supprimée.');
        }
        return $entretien;
    }

    /** Validation du formulaire + vérification que le matériel existe. */
    private function validateReport(array $input): array
    {
        [$errors, $data] = EntretienModel::validate($input);
        if (!isset($errors['equipement_id']) && !$this->repo()->equipementExists($data['equipement_id'])) {
            $errors['equipement_id'] = 'Cet élément n’existe pas.';
        }
        return [$errors, $data];
    }

    private function readFilters(array $get): array
    {
        return [
            'q'             => mb_substr(trim((string) ($get['q'] ?? '')), 0, 100),
            'statut'        => isset(EntretienModel::STATUS_LABELS[$get['statut'] ?? '']) ? $get['statut'] : '',
            'priorite'      => isset(EntretienModel::PRIORITY_LABELS[$get['priorite'] ?? '']) ? $get['priorite'] : '',
            'technicien_id' => max(0, (int) ($get['technicien_id'] ?? 0)),
        ];
    }

    private function emptyForm(): array
    {
        return ['equipement_id' => '', 'lieu' => '', 'titre' => '', 'description' => '', 'priorite' => 'normale'];
    }

    private function keepOld(array $post): array
    {
        $old = $this->emptyForm();
        foreach ($old as $key => $default) {
            $old[$key] = trim((string) ($post[$key] ?? $default));
        }
        return $old;
    }
}
