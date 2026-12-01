<?php
/**
 * app/Models/CategorieMaterielModel.php
 * Représente une catégorie de matériel, sans accès à la base de données.
 */

class CategorieMaterielModel
{
    private int $id = 0;
    private string $nom = '';
    private string $description = '';
    private string $createdAt = '';
    private int $materielCount = 0;

    public function getId(): int { return $this->id; }
    public function getNom(): string { return $this->nom; }
    public function getDescription(): string { return $this->description; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getMaterielCount(): int { return $this->materielCount; }

    public function setId(int $id): void { $this->id = $id; }
    public function setNom(string $nom): void { $this->nom = $nom; }
    public function setDescription(string $description): void { $this->description = $description; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }
    public function setMaterielCount(int $materielCount): void { $this->materielCount = $materielCount; }

    public static function fromArray(array $row): self
    {
        $category = new self();
        $category->setId((int) ($row['id'] ?? 0));
        $category->setNom((string) ($row['nom'] ?? ''));
        $category->setDescription((string) ($row['description'] ?? ''));
        $category->setCreatedAt((string) ($row['created_at'] ?? ''));
        $category->setMaterielCount((int) ($row['materiel_count'] ?? 0));
        return $category;
    }
}