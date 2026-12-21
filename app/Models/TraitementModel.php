<?php

class TraitementModel
{
    private int $id = 0;
    private int $entretienId = 0;
    private ?int $auteurId = null;
    private string $description = '';
    private string $ancienStatut = '';
    private string $nouveauStatut = '';
    private string $auteurNom = 'Utilisateur supprimé';
    private string $createdAt = '';

    public static function fromArray(array $row): self
    {
        $traitement = new self();
        $traitement->id = (int) ($row['id'] ?? 0);
        $traitement->entretienId = (int) ($row['entretien_id'] ?? 0);
        $traitement->auteurId = isset($row['auteur_id']) ? (int) $row['auteur_id'] : null;
        $traitement->description = (string) ($row['description'] ?? '');
        $traitement->ancienStatut = (string) ($row['ancien_statut'] ?? '');
        $traitement->nouveauStatut = (string) ($row['nouveau_statut'] ?? '');
        $traitement->auteurNom = (string) ($row['auteur_nom'] ?? 'Utilisateur supprimé');
        $traitement->createdAt = (string) ($row['created_at'] ?? '');
        return $traitement;
    }

    public function getId(): int { return $this->id; }
    public function getEntretienId(): int { return $this->entretienId; }
    public function getAuteurId(): ?int { return $this->auteurId; }
    public function getDescription(): string { return $this->description; }
    public function getAncienStatut(): string { return $this->ancienStatut; }
    public function getNouveauStatut(): string { return $this->nouveauStatut; }
    public function getAuteurNom(): string { return $this->auteurNom; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getAncienStatutLabel(): string { return EntretienModel::STATUSES[$this->ancienStatut] ?? $this->ancienStatut; }
    public function getNouveauStatutLabel(): string { return EntretienModel::STATUSES[$this->nouveauStatut] ?? $this->nouveauStatut; }
}
