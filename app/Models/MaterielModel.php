<?php
/**
 * app/Models/MaterielModel.php
 * Représente un équipement, sans accès à la base de données.
 */

class MaterielModel
{
    private int $id = 0;
    private string $reference = '';
    private string $nom = '';
    private string $description = '';
    private int $categorieId = 0;
    private string $categorieNom = '';
    private int $quantite = 0;
    private string $etat = 'en_service';
    private string $emplacement = '';
    private string $createdAt = '';
    private string $updatedAt = '';

    public function getId(): int { return $this->id; }
    public function getReference(): string { return $this->reference; }
    public function getNom(): string { return $this->nom; }
    public function getDescription(): string { return $this->description; }
    public function getCategorieId(): int { return $this->categorieId; }
    public function getCategorieNom(): string { return $this->categorieNom; }
    public function getQuantite(): int { return $this->quantite; }
    public function getEtat(): string { return $this->etat; }
    public function getEmplacement(): string { return $this->emplacement; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getUpdatedAt(): string { return $this->updatedAt; }

    public function setId(int $id): void { $this->id = $id; }
    public function setReference(string $reference): void { $this->reference = $reference; }
    public function setNom(string $nom): void { $this->nom = $nom; }
    public function setDescription(string $description): void { $this->description = $description; }
    public function setCategorieId(int $categorieId): void { $this->categorieId = $categorieId; }
    public function setCategorieNom(string $categorieNom): void { $this->categorieNom = $categorieNom; }
    public function setQuantite(int $quantite): void { $this->quantite = $quantite; }
    public function setEtat(string $etat): void { $this->etat = $etat; }
    public function setEmplacement(string $emplacement): void { $this->emplacement = $emplacement; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }
    public function setUpdatedAt(string $updatedAt): void { $this->updatedAt = $updatedAt; }

    public static function fromArray(array $row): self
    {
        $materiel = new self();
        $materiel->setId((int) ($row['id'] ?? 0));
        $materiel->setReference((string) ($row['reference'] ?? ''));
        $materiel->setNom((string) ($row['nom'] ?? ''));
        $materiel->setDescription((string) ($row['description'] ?? ''));
        $materiel->setCategorieId((int) ($row['categorie_id'] ?? 0));
        $materiel->setCategorieNom((string) ($row['categorie_nom'] ?? ''));
        $materiel->setQuantite((int) ($row['quantite'] ?? 0));
        $materiel->setEtat((string) ($row['etat'] ?? 'en_service'));
        $materiel->setEmplacement((string) ($row['emplacement'] ?? ''));
        $materiel->setCreatedAt((string) ($row['created_at'] ?? ''));
        $materiel->setUpdatedAt((string) ($row['updated_at'] ?? ''));
        return $materiel;
    }
}