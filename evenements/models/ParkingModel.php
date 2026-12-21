<?php

declare(strict_types=1);

final class ParkingModel
{
    private string $nom;
    private int $niveaux;

    public function __construct(
        string $nom,
        int $niveaux
    ) {
        $this->nom = $nom;
        $this->niveaux = $niveaux;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function setNom(string $nom): void
    {
        $this->nom = $nom;
    }

    public function getNiveaux(): int
    {
        return $this->niveaux;
    }

    public function setNiveaux(int $niveaux): void
    {
        $this->niveaux = $niveaux;
    }
}