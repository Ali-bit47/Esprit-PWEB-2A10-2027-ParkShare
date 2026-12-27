<?php
/**
 * app/Models/EntretienModel.php
 * Représente une demande d'entretien, sans accès à la base de données.
 * Contient aussi les règles métier pures (statuts, transitions, validation),
 * donc testables sans base (voir tests/EntretienModelTest.php).
 */

class EntretienModel
{
    public const STATUS_PENDING   = 'en_attente';
    public const STATUS_PROGRESS  = 'en_cours';
    public const STATUS_DONE      = 'traite';
    public const STATUS_CANCELLED = 'annule';

    public const STATUS_LABELS = [
        self::STATUS_PENDING   => 'En attente',
        self::STATUS_PROGRESS  => 'En cours',
        self::STATUS_DONE      => 'Traité',
        self::STATUS_CANCELLED => 'Annulé',
    ];

    public const PRIORITY_LABELS = [
        'basse'   => 'Basse',
        'normale' => 'Normale',
        'haute'   => 'Haute',
        'urgente' => 'Urgente',
    ];

    public const RESULT_LABELS = [
        'repare'       => 'Réparé, remis en service',
        'hors_service' => 'Irréparable, hors service',
    ];

    /** Lieux proposés dans les formulaires (la saisie reste libre). */
    public const PLACE_SUGGESTIONS = ['Jardin', 'Parking', 'Entrée', 'Devant le bâtiment', 'Sortie', 'Local technique'];

    /**
     * Regroupement affiché sur la vue « état » : la situation réelle de l'équipement.
     * @var array<string,string> clé du groupe => libellé
     */
    public const BOARD_LABELS = [
        'en_attente' => 'Toujours en panne',
        'en_cours'   => 'En cours de réparation',
        'traite'     => 'Réparé',
    ];

    /** Machine à états : statut actuel => statuts atteignables. */
    private const TRANSITIONS = [
        self::STATUS_PENDING   => [self::STATUS_PROGRESS, self::STATUS_CANCELLED],
        self::STATUS_PROGRESS  => [self::STATUS_DONE, self::STATUS_CANCELLED],
        self::STATUS_DONE      => [],
        self::STATUS_CANCELLED => [],
    ];

    private int $id = 0;
    private int $equipementId = 0;
    private string $equipementNom = '';
    private ?int $demandeurId = null;
    private string $demandeurNom = '';
    private ?int $technicienId = null;
    private string $technicienNom = '';
    private string $lieu = '';
    private string $titre = '';
    private string $description = '';
    private string $priorite = 'normale';
    private string $statut = self::STATUS_PENDING;
    private ?string $resultat = null;
    private ?string $dateDebut = null;
    private ?string $dateCloture = null;
    private string $createdAt = '';
    private string $updatedAt = '';

    public function getId(): int { return $this->id; }
    public function getEquipementId(): int { return $this->equipementId; }
    public function getEquipementNom(): string { return $this->equipementNom; }
    public function getDemandeurId(): ?int { return $this->demandeurId; }
    public function getDemandeurNom(): string { return $this->demandeurNom; }
    public function getTechnicienId(): ?int { return $this->technicienId; }
    public function getTechnicienNom(): string { return $this->technicienNom; }
    public function getLieu(): string { return $this->lieu; }
    public function getTitre(): string { return $this->titre; }
    public function getDescription(): string { return $this->description; }
    public function getPriorite(): string { return $this->priorite; }
    public function getStatut(): string { return $this->statut; }
    public function getResultat(): ?string { return $this->resultat; }
    public function getDateDebut(): ?string { return $this->dateDebut; }
    public function getDateCloture(): ?string { return $this->dateCloture; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getUpdatedAt(): string { return $this->updatedAt; }

    /** Code affiché à l'écran : E-0042 */
    public function getCode(): string { return self::code($this->id); }

    public function isOpen(): bool { return !self::isFinal($this->statut); }

    public function statusLabel(): string { return self::STATUS_LABELS[$this->statut] ?? $this->statut; }
    public function priorityLabel(): string { return self::PRIORITY_LABELS[$this->priorite] ?? $this->priorite; }

    public static function code(int $id): string
    {
        return 'E-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
    }

    public static function isFinal(string $status): bool
    {
        return (self::TRANSITIONS[$status] ?? []) === [];
    }

    /** @return string[] statuts atteignables depuis $from */
    public static function nextStatuses(string $from): array
    {
        return self::TRANSITIONS[$from] ?? [];
    }

    public static function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    /** Prénom + nom depuis les colonnes {prefix}_prenom / {prefix}_nom (jointures sur users). */
    private static function fullName(array $row, string $prefix): string
    {
        return trim(($row[$prefix . '_prenom'] ?? '') . ' ' . ($row[$prefix . '_nom'] ?? ''));
    }

    public static function fromArray(array $row): self
    {
        $e = new self();
        $e->id                = (int) ($row['id'] ?? 0);
        $e->equipementId      = (int) ($row['equipement_id'] ?? 0);
        $e->equipementNom     = (string) ($row['equipement_nom'] ?? '');
        $e->demandeurId       = isset($row['demandeur_id']) ? (int) $row['demandeur_id'] : null;
        $e->demandeurNom      = self::fullName($row, 'demandeur');
        $e->technicienId      = isset($row['technicien_id']) ? (int) $row['technicien_id'] : null;
        $e->technicienNom     = self::fullName($row, 'technicien');
        $e->lieu              = (string) ($row['lieu'] ?? '');
        $e->titre             = (string) ($row['titre'] ?? '');
        $e->description       = (string) ($row['description'] ?? '');
        $e->priorite          = (string) ($row['priorite'] ?? 'normale');
        $e->statut            = (string) ($row['statut'] ?? self::STATUS_PENDING);
        $e->resultat          = isset($row['resultat']) ? (string) $row['resultat'] : null;
        $e->dateDebut         = isset($row['date_debut']) ? (string) $row['date_debut'] : null;
        $e->dateCloture       = isset($row['date_cloture']) ? (string) $row['date_cloture'] : null;
        $e->createdAt         = (string) ($row['created_at'] ?? '');
        $e->updatedAt         = (string) ($row['updated_at'] ?? '');
        return $e;
    }

    // ------------------------------------------------------------------
    // Validation (pure : aucune requête SQL, l'existence de l'équipement est vérifiée par le contrôleur)
    // ------------------------------------------------------------------

    /**
     * Valide le formulaire de signalement / de modification.
     * @return array{0: array<string,string>, 1: array<string,mixed>} [erreurs, données nettoyées]
     */
    public static function validate(array $input): array
    {
        $data = [
            'equipement_id' => (int) ($input['equipement_id'] ?? 0),
            'lieu'          => trim((string) ($input['lieu'] ?? '')),
            'titre'         => trim((string) ($input['titre'] ?? '')),
            'description'   => trim((string) ($input['description'] ?? '')),
            'priorite'      => (string) ($input['priorite'] ?? 'normale'),
        ];
        $errors = [];

        if ($data['equipement_id'] < 1) {
            $errors['equipement_id'] = 'Sélectionnez l’élément à réparer (barrière, caméra, route…).';
        }
        $len = mb_strlen($data['lieu']);
        if ($len < 2 || $len > 100) {
            $errors['lieu'] = 'Indiquez le lieu du problème (2 à 100 caractères) : jardin, parking, entrée…';
        }
        $len = mb_strlen($data['titre']);
        if ($len < 3 || $len > 120) {
            $errors['titre'] = 'Le titre est obligatoire (3 à 120 caractères).';
        }
        $len = mb_strlen($data['description']);
        if ($len < 10 || $len > 1000) {
            $errors['description'] = 'Décrivez le problème en 10 à 1000 caractères.';
        }
        if (!isset(self::PRIORITY_LABELS[$data['priorite']])) {
            $errors['priorite'] = 'Sélectionnez une priorité valide.';
        }
        return [$errors, $data];
    }

    /**
     * Valide une demande de changement de statut.
     * - passage « en cours » : un technicien doit être assigné ;
     * - passage « traité »  : le résultat de l'intervention est obligatoire ;
     * - annulation / clôture : commentaire facultatif (1000 caractères max).
     * @return array{0: array<string,string>, 1: array<string,mixed>}
     */
    public static function validateTransition(string $from, array $input, ?int $currentTechnicianId): array
    {
        $to = (string) ($input['statut'] ?? '');
        $data = [
            'statut'        => $to,
            'technicien_id' => (int) ($input['technicien_id'] ?? 0) ?: $currentTechnicianId,
            'resultat'      => (string) ($input['resultat'] ?? ''),
            'commentaire'   => trim((string) ($input['commentaire'] ?? '')),
        ];
        $errors = [];

        if (!self::canTransition($from, $to)) {
            $errors['statut'] = 'Ce changement de statut n’est pas autorisé.';
            return [$errors, $data];
        }
        if ($to === self::STATUS_PROGRESS && !$data['technicien_id']) {
            $errors['technicien_id'] = 'Assignez un technicien avant de démarrer l’intervention.';
        }
        if ($to === self::STATUS_DONE && !isset(self::RESULT_LABELS[$data['resultat']])) {
            $errors['resultat'] = 'Indiquez le résultat de l’intervention.';
        }
        if ($to !== self::STATUS_DONE) {
            $data['resultat'] = '';
        }
        if (mb_strlen($data['commentaire']) > 1000) {
            $errors['commentaire'] = 'Le commentaire ne peut pas dépasser 1000 caractères.';
        }
        return [$errors, $data];
    }

    /**
     * Valide la saisie d'un travail effectué (ce que le technicien a fait pour réparer).
     * @return array{0: array<string,string>, 1: array<string,string>} [erreurs, données nettoyées]
     */
    public static function validateWork(array $input): array
    {
        $data = ['description' => trim((string) ($input['description'] ?? ''))];
        $errors = [];
        $len = mb_strlen($data['description']);
        if ($len < 5 || $len > 1000) {
            $errors['description'] = 'Décrivez ce que vous avez fait (5 à 1000 caractères).';
        }
        return [$errors, $data];
    }
}
