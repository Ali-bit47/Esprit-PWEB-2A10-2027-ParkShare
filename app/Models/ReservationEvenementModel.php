<?php
/**
 * Représente une réservation d'événement (distincte des réservations de parking).
 */
class ReservationEvenementModel
{
    private int $id = 0;
    private int $evenementId = 0;
    private int $userId = 0;
    private string $statut = 'confirmee';
    private string $dateReservation = '';
    private string $evenementTitre = '';
    private string $evenementDate = '';
    private string $prenom = '';
    private string $nom = '';
    private string $email = '';

    public function getId(): int { return $this->id; }
    public function getEvenementId(): int { return $this->evenementId; }
    public function getUserId(): int { return $this->userId; }
    public function getStatut(): string { return $this->statut; }
    public function getDateReservation(): string { return $this->dateReservation; }
    public function getEvenementTitre(): string { return $this->evenementTitre; }
    public function getEvenementDate(): string { return $this->evenementDate; }
    public function getPrenom(): string { return $this->prenom; }
    public function getNom(): string { return $this->nom; }
    public function getEmail(): string { return $this->email; }

    public static function fromArray(array $row): self
    {
        $reservation = new self();
        $reservation->id = (int) ($row['id'] ?? 0);
        $reservation->evenementId = (int) ($row['evenement_id'] ?? 0);
        $reservation->userId = (int) ($row['user_id'] ?? 0);
        $reservation->statut = (string) ($row['statut'] ?? 'confirmee');
        $reservation->dateReservation = (string) ($row['date_reservation'] ?? '');
        $reservation->evenementTitre = (string) ($row['evenement_titre'] ?? '');
        $reservation->evenementDate = (string) ($row['evenement_date'] ?? '');
        $reservation->prenom = (string) ($row['prenom'] ?? '');
        $reservation->nom = (string) ($row['nom'] ?? '');
        $reservation->email = (string) ($row['email'] ?? '');
        return $reservation;
    }
}
