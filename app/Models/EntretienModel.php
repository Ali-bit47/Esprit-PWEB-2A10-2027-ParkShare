<?php

class EntretienModel
{
    public const CATEGORIES = [
        'materiel' => 'Matériel',
        'securite' => 'Sécurité',
        'infrastructure' => 'Infrastructure',
        'autre' => 'Autre',
    ];

    public const PRIORITIES = [
        'basse' => 'Basse',
        'normale' => 'Normale',
        'haute' => 'Urgente',
    ];

    public const STATUSES = [
        'nouveau' => 'Nouveau',
        'assigne' => 'Assigné',
        'en_cours' => 'En cours',
        'en_attente' => 'En attente',
        'termine' => 'Terminé',
    ];

    private int $id = 0;
    private ?int $reporterId = null;
    private ?int $technicienId = null;
    private string $titre = '';
    private string $description = '';
    private string $emplacement = '';
    private string $categorie = 'autre';
    private string $priorite = 'normale';
    private string $statut = 'nouveau';
    private string $reporterNom = 'Utilisateur supprimé';
    private string $technicienNom = 'Non assigné';
    private string $createdAt = '';
    private string $updatedAt = '';

    public static function fromArray(array $row): self
    {
        $entretien = new self();
        $entretien->id = (int) ($row['id'] ?? 0);
        $entretien->reporterId = isset($row['reporter_id']) ? (int) $row['reporter_id'] : null;
        $entretien->technicienId = isset($row['technicien_id']) ? (int) $row['technicien_id'] : null;
        $entretien->titre = (string) ($row['titre'] ?? '');
        $entretien->description = (string) ($row['description'] ?? '');
        $entretien->emplacement = (string) ($row['emplacement'] ?? '');
        $entretien->categorie = (string) ($row['categorie'] ?? 'autre');
        $entretien->priorite = (string) ($row['priorite'] ?? 'normale');
        $entretien->statut = (string) ($row['statut'] ?? 'nouveau');
        $entretien->reporterNom = (string) ($row['reporter_nom'] ?? 'Utilisateur supprimé');
        $entretien->technicienNom = (string) ($row['technicien_nom'] ?? 'Non assigné');
        $entretien->createdAt = (string) ($row['created_at'] ?? '');
        $entretien->updatedAt = (string) ($row['updated_at'] ?? '');
        return $entretien;
    }

    public function getId(): int { return $this->id; }
    public function getReporterId(): ?int { return $this->reporterId; }
    public function getTechnicienId(): ?int { return $this->technicienId; }
    public function getTitre(): string { return $this->titre; }
    public function getDescription(): string { return $this->description; }
    public function getEmplacement(): string { return $this->emplacement; }
    public function getCategorie(): string { return $this->categorie; }
    public function getPriorite(): string { return $this->priorite; }
    public function getStatut(): string { return $this->statut; }
    public function getReporterNom(): string { return $this->reporterNom; }
    public function getTechnicienNom(): string { return $this->technicienNom; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getUpdatedAt(): string { return $this->updatedAt; }
    public function getCategorieLabel(): string { return self::CATEGORIES[$this->categorie] ?? $this->categorie; }
    public function getPrioriteLabel(): string { return self::PRIORITIES[$this->priorite] ?? $this->priorite; }
    public function getStatutLabel(): string { return self::STATUSES[$this->statut] ?? $this->statut; }
}
