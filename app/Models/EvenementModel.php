<?php
/**
 * Représente un événement du module événements.
 */
class EvenementModel
{
    private int $id = 0;
    private string $titre = '';
    private string $description = '';
    private string $lieu = '';
    private string $dateDebut = '';
    private string $dateFin = '';
    private int $capacite = 0;
    private string $statut = 'brouillon';
    private int $placesReservees = 0;

    public function getId(): int { return $this->id; }
    public function getTitre(): string { return $this->titre; }
    public function getDescription(): string { return $this->description; }
    public function getLieu(): string { return $this->lieu; }
    public function getDateDebut(): string { return $this->dateDebut; }
    public function getDateFin(): string { return $this->dateFin; }
    public function getCapacite(): int { return $this->capacite; }
    public function getStatut(): string { return $this->statut; }
    public function getPlacesReservees(): int { return $this->placesReservees; }
    public function getPlacesDisponibles(): int { return max(0, $this->capacite - $this->placesReservees); }

    public static function fromArray(array $row): self
    {
        $event = new self();
        $event->id = (int) ($row['id'] ?? 0);
        $event->titre = (string) ($row['titre'] ?? '');
        $event->description = (string) ($row['description'] ?? '');
        $event->lieu = (string) ($row['lieu'] ?? '');
        $event->dateDebut = (string) ($row['date_debut'] ?? '');
        $event->dateFin = (string) ($row['date_fin'] ?? '');
        $event->capacite = (int) ($row['capacite'] ?? 0);
        $event->statut = (string) ($row['statut'] ?? 'brouillon');
        $event->placesReservees = (int) ($row['places_reservees'] ?? 0);
        return $event;
    }
}
