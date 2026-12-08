<?php

class PlaceSpot
{
    public const TYPES = [
        'standard'   => 'Standard',
        'pmr'        => 'PMR (mobilité réduite)',
        'electrique' => 'Borne électrique',
        'moto'       => 'Moto',
    ];
    public const STATUTS = ['actif' => 'Active', 'inactif' => 'Hors service'];

    private int $id = 0;
    private int $parkingId = 0;
    private string $numero = '';
    private string $type = 'standard';
    private string $statut = 'actif';
    private ?float $prixHeure = null;
    private int $ligne = 0;
    private int $colonne = 0;

    public static function fromRow(array $r): self
    {
        $s = new self();
        $s->id        = (int) ($r['id'] ?? 0);
        $s->parkingId = (int) ($r['parking_id'] ?? 0);
        $s->numero    = (string) ($r['numero'] ?? '');
        $s->type      = (string) ($r['type'] ?? 'standard');
        $s->statut    = (string) ($r['statut'] ?? 'actif');
        $s->prixHeure = isset($r['prix_heure']) ? (float) $r['prix_heure'] : null;
        $s->ligne     = (int) ($r['ligne'] ?? 0);
        $s->colonne   = (int) ($r['colonne'] ?? 0);
        return $s;
    }

    public function getId(): int { return $this->id; }
    public function getParkingId(): int { return $this->parkingId; }
    public function getNumero(): string { return $this->numero; }
    public function getType(): string { return $this->type; }
    public function getTypeLabel(): string { return self::TYPES[$this->type] ?? $this->type; }
    public function getStatut(): string { return $this->statut; }
    public function getPrixHeure(): ?float { return $this->prixHeure; }
    public function getLigne(): int { return $this->ligne; }
    public function getColonne(): int { return $this->colonne; }
}
