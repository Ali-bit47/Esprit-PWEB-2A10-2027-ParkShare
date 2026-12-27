<?php

declare(strict_types=1);

final class EvenementModel
{
    private int $id;
    private string $titre;
    private string $lieu;
    private string $dateDebut;
    private int $capacite;
    private string $statut;
    private ?string $proposePar;
    private string $imageUrl;
    private int $placesConfirmees;
    private string $categorie;

    public function __construct(
        int $id,
        string $titre,
        string $lieu,
        string $dateDebut,
        int $capacite,
        string $statut,
        ?string $proposePar,
        string $imageUrl,
        int $placesConfirmees,
        string $categorie = '',
        private ?array $position = null,
        public readonly ?array $creditPhoto = null,
        public readonly string $description = '',
        public readonly ?string $dateFin = null,
        public readonly string $adresse = '',
        public readonly string $organisateur = '',
        public readonly string $infosPratiques = ''
    ) {
        $this->id = $id;
        $this->titre = $titre;
        $this->lieu = $lieu;
        $this->dateDebut = $dateDebut;
        $this->capacite = $capacite;
        $this->statut = $statut;
        $this->proposePar = $proposePar;
        $this->imageUrl = $imageUrl;
        $this->placesConfirmees = $placesConfirmees;
        $this->categorie = $categorie;
    }

    public function getPosition(): ?array
    {
        return $this->position;
    }

    public function getCategorie(): string
    {
        return $this->categorie;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getTitre(): string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): void
    {
        $this->titre = $titre;
    }

    public function getLieu(): string
    {
        return $this->lieu;
    }

    public function setLieu(string $lieu): void
    {
        $this->lieu = $lieu;
    }

    public function getDateDebut(): string
    {
        return $this->dateDebut;
    }

    public function setDateDebut(string $dateDebut): void
    {
        $this->dateDebut = $dateDebut;
    }

    public function getCapacite(): int
    {
        return $this->capacite;
    }

    public function setCapacite(int $capacite): void
    {
        $this->capacite = $capacite;
    }

    public function getStatut(): string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): void
    {
        $this->statut = $statut;
    }

    public function getProposePar(): ?string
    {
        return $this->proposePar;
    }

    public function setProposePar(?string $proposePar): void
    {
        $this->proposePar = $proposePar;
    }

    public function getImageUrl(): string
    {
        return $this->imageUrl;
    }

    public function setImageUrl(string $imageUrl): void
    {
        $this->imageUrl = $imageUrl;
    }

    public function getPlacesConfirmees(): int
    {
        return $this->placesConfirmees;
    }

    public function setPlacesConfirmees(int $placesConfirmees): void
    {
        $this->placesConfirmees = $placesConfirmees;
    }
}
