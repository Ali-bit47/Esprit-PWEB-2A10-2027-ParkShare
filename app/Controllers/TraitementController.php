<?php

class TraitementController extends Controller
{
    protected string $page = 'admin_entretiens';

    private const TRANSITIONS = [
        'nouveau' => [],
        'assigne' => ['en_cours', 'en_attente', 'termine'],
        'en_cours' => ['en_attente', 'termine'],
        'en_attente' => ['en_cours', 'termine'],
        'termine' => [],
    ];

    public static function availableStatuses(string $current): array
    {
        return self::TRANSITIONS[$current] ?? [];
    }

    public function assign(): void
    {
        AuthController::requirePermission('entretiens.manage');
        $this->requirePost();
        $this->requireCsrf();

        $entretienId = $this->requestId($_POST['id'] ?? null);
        if ($entretienId < 1) {
            $this->abort(404, 'Ce signalement n’existe pas.');
        }

        $actorId = (int) $_SESSION['user_id'];
        $isAdmin = AuthController::hasRole('admin');
        $this->db->beginTransaction();
        try {
            $entretien = $this->lockEntretien($entretienId);
            if (!$entretien) {
                $this->db->rollBack();
                $this->abort(404, 'Ce signalement n’existe pas.');
            }
            if ($entretien['statut'] === 'termine') {
                $this->db->rollBack();
                $this->abort(409, 'Un signalement terminé ne peut pas être réassigné.');
            }
            if (!$isAdmin && $entretien['technicien_id'] !== null && (int) $entretien['technicien_id'] !== $actorId) {
                $this->db->rollBack();
                $this->abort(403, 'Ce signalement est déjà attribué à un autre technicien.');
            }

            $technicienId = $isAdmin
                ? $this->requestId($_POST['technicien_id'] ?? null)
                : $actorId;
            if (!$this->isActiveTechnicien($technicienId)) {
                $this->db->rollBack();
                $this->abort(400, 'Choisissez un technicien actif.');
            }

            $ancienStatut = (string) $entretien['statut'];
            $nouveauStatut = $ancienStatut === 'nouveau' ? 'assigne' : $ancienStatut;
            $stmt = $this->db->prepare(
                'UPDATE entretiens SET technicien_id = :technicien_id, statut = :statut WHERE id = :id'
            );
            $stmt->execute([
                'technicien_id' => $technicienId,
                'statut' => $nouveauStatut,
                'id' => $entretienId,
            ]);
            $this->appendTreatment(
                $entretienId,
                $actorId,
                $ancienStatut,
                $nouveauStatut,
                'Signalement attribué à un technicien.'
            );
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }

        flash('success', 'Le signalement a été attribué.');
        redirect('admin_entretien_show', ['id' => $entretienId]);
    }

    public function create(): void
    {
        AuthController::requirePermission('entretiens.manage');
        $this->requirePost();
        $this->requireCsrf();

        $entretienId = $this->requestId($_POST['id'] ?? null);
        $description = is_string($_POST['description'] ?? null) ? trim($_POST['description']) : '';
        $nouveauStatut = is_string($_POST['statut'] ?? null) ? $_POST['statut'] : '';

        if ($entretienId < 1) {
            $this->abort(404, 'Ce signalement n’existe pas.');
        }
        if (mb_strlen($description) < 10 || mb_strlen($description) > 2000) {
            flash('error', 'Le compte rendu doit contenir entre 10 et 2 000 caractères.');
            redirect('admin_entretien_show', ['id' => $entretienId]);
        }

        $actorId = (int) $_SESSION['user_id'];
        $isAdmin = AuthController::hasRole('admin');
        $this->db->beginTransaction();
        try {
            $entretien = $this->lockEntretien($entretienId);
            if (!$entretien) {
                $this->db->rollBack();
                $this->abort(404, 'Ce signalement n’existe pas.');
            }
            if (!$isAdmin && (int) ($entretien['technicien_id'] ?? 0) !== $actorId) {
                $this->db->rollBack();
                $this->abort(403, 'Seul le technicien attribué peut traiter ce signalement.');
            }
            if (!in_array($nouveauStatut, self::availableStatuses((string) $entretien['statut']), true)) {
                $this->db->rollBack();
                flash('error', 'Cette évolution du statut n’est pas autorisée.');
                redirect('admin_entretien_show', ['id' => $entretienId]);
            }

            $ancienStatut = (string) $entretien['statut'];
            $stmt = $this->db->prepare('UPDATE entretiens SET statut = :statut WHERE id = :id');
            $stmt->execute(['statut' => $nouveauStatut, 'id' => $entretienId]);
            $this->appendTreatment($entretienId, $actorId, $ancienStatut, $nouveauStatut, $description);
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }

        flash('success', 'Le compte rendu a été enregistré.');
        redirect('admin_entretien_show', ['id' => $entretienId]);
    }

    private function lockEntretien(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, statut, technicien_id FROM entretiens WHERE id = :id FOR UPDATE');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    private function isActiveTechnicien(int $id): bool
    {
        $stmt = $this->db->prepare(
            "SELECT 1 FROM users WHERE id = :id AND role = 'technicien' AND statut = 'actif'"
        );
        $stmt->execute(['id' => $id]);
        return (bool) $stmt->fetchColumn();
    }

    private function appendTreatment(
        int $entretienId,
        int $actorId,
        string $ancienStatut,
        string $nouveauStatut,
        string $description
    ): void {
        $stmt = $this->db->prepare(
            'INSERT INTO traitements (entretien_id, auteur_id, description, ancien_statut, nouveau_statut)
             VALUES (:entretien_id, :auteur_id, :description, :ancien_statut, :nouveau_statut)'
        );
        $stmt->execute([
            'entretien_id' => $entretienId,
            'auteur_id' => $actorId,
            'description' => $description,
            'ancien_statut' => $ancienStatut,
            'nouveau_statut' => $nouveauStatut,
        ]);
    }

    private function requestId(mixed $value): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT);
        return $id === false ? 0 : (int) $id;
    }
}
