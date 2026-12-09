<?php

/**
 * app/Models/ServiceModel.php
 * Représente UN service proposé par des prestataires.
 * Attributs privés + getters/setters + fromArray() uniquement (aucune requête SQL).
 * Les champs « nbPrestataires » et « prestataires » sont optionnels : ils proviennent
 * des jointures/agrégats pour l'affichage et ne sont pas stockés dans la table.
 */
class ServiceModel
{
    public const STATUTS = ['actif', 'inactif'];
    public const UNITES = ['forfait', 'heure', 'jour', 'mois'];

    private int $id = 0;
    private string $nom = '';
    private ?string $description = null;
    private float $prix = 0.0;
    private string $unite = 'forfait';
    private string $statut = 'actif';
    private string $createdAt = '';
    private string $updatedAt = '';
    private int $nbPrestataires = 0;
    private array $prestataires = [];

    public function __construct()
    {
    }

    public function getId(): int { return $this->id; }
    public function getNom(): string { return $this->nom; }
    public function getDescription(): ?string { return $this->description; }
    public function getPrix(): float { return $this->prix; }
    public function getUnite(): string { return $this->unite; }
    public function getStatut(): string { return $this->statut; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getUpdatedAt(): string { return $this->updatedAt; }
    public function getNbPrestataires(): int { return $this->nbPrestataires; }
    public function getPrestataires(): array { return $this->prestataires; }

    public function setId(int $id): void { $this->id = $id; }
    public function setNom(string $nom): void { $this->nom = $nom; }
    public function setDescription(?string $description): void { $this->description = $description; }
    public function setPrix(float $prix): void { $this->prix = $prix; }
    public function setUnite(string $unite): void { $this->unite = $unite; }
    public function setStatut(string $statut): void { $this->statut = $statut; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }
    public function setUpdatedAt(string $updatedAt): void { $this->updatedAt = $updatedAt; }
    public function setNbPrestataires(int $n): void { $this->nbPrestataires = $n; }
    public function setPrestataires(array $prestataires): void { $this->prestataires = $prestataires; }

    public static function statutLabel(string $statut): string
    {
        return ['actif' => 'Actif', 'inactif' => 'Inactif'][$statut] ?? $statut;
    }

    public static function uniteLabel(string $unite): string
    {
        return [
            'forfait' => 'Forfait',
            'heure'   => 'Heure',
            'jour'    => 'Jour',
            'mois'    => 'Mois',
        ][$unite] ?? $unite;
    }

    public static function fromArray(array $row): self
    {
        $service = new self();
        $service->setId((int) ($row['id'] ?? 0));
        $service->setNom((string) ($row['nom'] ?? ''));
        $service->setDescription($row['description'] ?? null);
        $service->setPrix((float) ($row['prix'] ?? 0.0));
        $service->setUnite((string) ($row['unite'] ?? 'forfait'));
        $service->setStatut((string) ($row['statut'] ?? 'actif'));
        $service->setCreatedAt((string) ($row['created_at'] ?? ''));
        $service->setUpdatedAt((string) ($row['updated_at'] ?? ''));
        if (array_key_exists('nb_prestataires', $row)) {
            $service->setNbPrestataires((int) $row['nb_prestataires']);
        }
        return $service;
    }
}