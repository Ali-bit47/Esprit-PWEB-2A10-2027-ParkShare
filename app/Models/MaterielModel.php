<?php

class MaterielModel
{
    
    public const ETATS = [
        'en_service'     => 'En service',
        'en_panne'       => 'En panne',
        'en_maintenance' => 'En maintenance',
        'hors_service'   => 'Hors service',
    ];
    private int $id = 0;
    private int $categorieId = 0;
    private string $categorieNom = '';
    private string $reference = '';
    private string $nom = '';
    private ?string $description = null;
    private int $quantite = 1;
    private string $etat = 'en_service';
    private ?string $emplacement = null;
    private ?string $dateAcquisition = null; 
    private ?string $prixUnitaire = null;  
    private ?string $image = null;     
    private string $createdAt = '';

    public function __construct()
    {
    }

    public function getId(): int { return $this->id; }
    public function getCategorieId(): int { return $this->categorieId; }
    public function getCategorieNom(): string { return $this->categorieNom; }
    public function getReference(): string { return $this->reference; }
    public function getNom(): string { return $this->nom; }
    public function getDescription(): ?string { return $this->description; }
    public function getQuantite(): int { return $this->quantite; }
    public function getEtat(): string { return $this->etat; }
    public function getEtatLabel(): string { return self::ETATS[$this->etat] ?? $this->etat; }
    public function getEtatBadge(): string
    {
        return [
            'en_service'     => 'badge-actif',
            'en_panne'       => 'badge-bloque',
            'en_maintenance' => 'badge-proprietaire',
            'hors_service'   => 'badge-client',
        ][$this->etat] ?? 'badge-client';
    }
    public function getEmplacement(): ?string { return $this->emplacement; }
    public function getDateAcquisition(): ?string { return $this->dateAcquisition; }
    public function getPrixUnitaire(): ?string { return $this->prixUnitaire; }
    public function getImage(): ?string { return $this->image; }

    public function getImageUrl(): ?string { return $this->image ? 'uploads/materiel/' . $this->image : null; }
    public function getCreatedAt(): string { return $this->createdAt; }

    public function setId(int $id): void { $this->id = $id; }
    public function setCategorieId(int $id): void { $this->categorieId = $id; }
    public function setCategorieNom(string $nom): void { $this->categorieNom = $nom; }
    public function setReference(string $reference): void { $this->reference = $reference; }
    public function setNom(string $nom): void { $this->nom = $nom; }
    public function setDescription(?string $description): void { $this->description = $description; }
    public function setQuantite(int $quantite): void { $this->quantite = $quantite; }
    public function setEtat(string $etat): void { $this->etat = $etat; }
    public function setEmplacement(?string $emplacement): void { $this->emplacement = $emplacement; }
    public function setDateAcquisition(?string $date): void { $this->dateAcquisition = $date; }
    public function setPrixUnitaire(?string $prix): void { $this->prixUnitaire = $prix; }
    public function setImage(?string $image): void { $this->image = $image; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }
    public static function fromArray(array $row): self
    {
        $m = new self();
        $m->setId((int) ($row['id'] ?? 0));
        $m->setCategorieId((int) ($row['categorie_id'] ?? 0));
        $m->setCategorieNom((string) ($row['categorie_nom'] ?? ''));
        $m->setReference((string) ($row['reference'] ?? ''));
        $m->setNom((string) ($row['nom'] ?? ''));
        $m->setDescription(isset($row['description']) ? (string) $row['description'] : null);
        $m->setQuantite((int) ($row['quantite'] ?? 1));
        $m->setEtat((string) ($row['etat'] ?? 'en_service'));
        $m->setEmplacement(isset($row['emplacement']) ? (string) $row['emplacement'] : null);
        $m->setDateAcquisition(isset($row['date_acquisition']) ? (string) $row['date_acquisition'] : null);
        $m->setPrixUnitaire(isset($row['prix_unitaire']) ? (string) $row['prix_unitaire'] : null);
        $m->setImage(!empty($row['image']) ? (string) $row['image'] : null);
        $m->setCreatedAt((string) ($row['created_at'] ?? ''));
        return $m;
    }
}
