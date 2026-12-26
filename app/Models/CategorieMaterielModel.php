<?php

class CategorieMaterielModel
{
    // ------------------------------------------------------------
    // ATTRIBUTS
    // ------------------------------------------------------------
    private int $id = 0;
    private string $nom = '';
    private ?string $description = null;
    private string $createdAt = '';
    private int $nbMateriel = 0;

    public function __construct()
    {
    }
    public function getId(): int { return $this->id; }
    public function getNom(): string { return $this->nom; }
    public function getDescription(): ?string { return $this->description; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getNbMateriel(): int { return $this->nbMateriel; }
    public function setId(int $id): void { $this->id = $id; }
    public function setNom(string $nom): void { $this->nom = $nom; }
    public function setDescription(?string $description): void { $this->description = $description; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }
    public function setNbMateriel(int $nb): void { $this->nbMateriel = $nb; }
    public static function fromArray(array $row): self
    {
        $c = new self();
        $c->setId((int) ($row['id'] ?? 0));
        $c->setNom((string) ($row['nom'] ?? ''));
        $c->setDescription(isset($row['description']) ? (string) $row['description'] : null);
        $c->setCreatedAt((string) ($row['created_at'] ?? ''));
        $c->setNbMateriel((int) ($row['nb_materiel'] ?? 0));
        return $c;
    }
}
