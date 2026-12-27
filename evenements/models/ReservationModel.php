<?php

declare(strict_types=1);

final class ReservationModel
{
    private int $id;
    private ?string $participant;
    private string $statut;
    private ?string $prenom;
    private ?string $nom;
    private ?string $telephone;
    private int $quantite;

    public function __construct(
        int $id,
        ?string $participant,
        string $statut,
        ?string $prenom,
        ?string $nom,
        ?string $telephone,
        int $quantite
    ) {
        $this->id = $id;
        $this->participant = $participant;
        $this->statut = $statut;
        $this->prenom = $prenom;
        $this->nom = $nom;
        $this->telephone = $telephone;
        $this->quantite = $quantite;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getParticipant(): ?string
    {
        return $this->participant;
    }

    public function setParticipant(?string $participant): void
    {
        $this->participant = $participant;
    }

    public function getStatut(): string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): void
    {
        $this->statut = $statut;
    }

    public function getPrenom(): ?string
    {
        return $this->prenom;
    }

    public function setPrenom(?string $prenom): void
    {
        $this->prenom = $prenom;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(?string $nom): void
    {
        $this->nom = $nom;
    }

    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    public function setTelephone(?string $telephone): void
    {
        $this->telephone = $telephone;
    }

    public function getQuantite(): int
    {
        return $this->quantite;
    }

    public function setQuantite(int $quantite): void
    {
        $this->quantite = $quantite;
    }
}