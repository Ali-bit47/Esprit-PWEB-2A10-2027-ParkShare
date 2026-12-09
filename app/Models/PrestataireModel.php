<?php

/**
 * app/Models/PrestataireModel.php
 * Représente UN prestataire de services.
 * Attributs privés + getters/setters + fromArray() uniquement (aucune requête SQL).
 * Les champs « nbServices » et « services » sont optionnels : ils proviennent
 * des jointures/agrégats pour l'affichage et ne sont pas stockés dans la table.
 */
class PrestataireModel
{
    public const STATUTS = ['actif', 'inactif'];

    private int $id = 0;
    private string $nom = '';
    private string $email = '';
    private string $telephone = '';
    private ?string $adresse = null;
    private ?string $description = null;
    private ?string $siteWeb = null;
    private string $statut = 'actif';
    private string $createdAt = '';
    private string $updatedAt = '';
    private int $nbServices = 0;
    private array $services = [];

    public function __construct()
    {
    }

    public function getId(): int { return $this->id; }
    public function getNom(): string { return $this->nom; }
    public function getEmail(): string { return $this->email; }
    public function getTelephone(): string { return $this->telephone; }
    public function getAdresse(): ?string { return $this->adresse; }
    public function getDescription(): ?string { return $this->description; }
    public function getSiteWeb(): ?string { return $this->siteWeb; }
    public function getStatut(): string { return $this->statut; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getUpdatedAt(): string { return $this->updatedAt; }
    public function getNbServices(): int { return $this->nbServices; }
    public function getServices(): array { return $this->services; }

    public function setId(int $id): void { $this->id = $id; }
    public function setNom(string $nom): void { $this->nom = $nom; }
    public function setEmail(string $email): void { $this->email = $email; }
    public function setTelephone(string $telephone): void { $this->telephone = $telephone; }
    public function setAdresse(?string $adresse): void { $this->adresse = $adresse; }
    public function setDescription(?string $description): void { $this->description = $description; }
    public function setSiteWeb(?string $siteWeb): void { $this->siteWeb = $siteWeb; }
    public function setStatut(string $statut): void { $this->statut = $statut; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }
    public function setUpdatedAt(string $updatedAt): void { $this->updatedAt = $updatedAt; }
    public function setNbServices(int $n): void { $this->nbServices = $n; }
    public function setServices(array $services): void { $this->services = $services; }

    public static function statutLabel(string $statut): string
    {
        return ['actif' => 'Actif', 'inactif' => 'Inactif'][$statut] ?? $statut;
    }

    public static function fromArray(array $row): self
    {
        $prestataire = new self();
        $prestataire->setId((int) ($row['id'] ?? 0));
        $prestataire->setNom((string) ($row['nom'] ?? ''));
        $prestataire->setEmail((string) ($row['email'] ?? ''));
        $prestataire->setTelephone((string) ($row['telephone'] ?? ''));
        $prestataire->setAdresse($row['adresse'] ?? null);
        $prestataire->setDescription($row['description'] ?? null);
        $prestataire->setSiteWeb($row['site_web'] ?? null);
        $prestataire->setStatut((string) ($row['statut'] ?? 'actif'));
        $prestataire->setCreatedAt((string) ($row['created_at'] ?? ''));
        $prestataire->setUpdatedAt((string) ($row['updated_at'] ?? ''));
        if (array_key_exists('nb_services', $row)) {
            $prestataire->setNbServices((int) $row['nb_services']);
        }
        return $prestataire;
    }
}