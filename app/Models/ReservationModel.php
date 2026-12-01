<?php
/**
 * Represents a parking reservation; database queries remain in the controllers.
 */
class ReservationModel
{
    private int $id = 0;
    private int $placeId = 0;
    private int $userId = 0;
    private string $placeTitle = '';
    private string $address = '';
    private string $city = '';
    private string $startsAt = '';
    private string $endsAt = '';
    private float $totalPrice = 0.0;
    private string $status = 'confirmed';
    private string $createdAt = '';

    public function getId(): int { return $this->id; }
    public function getPlaceId(): int { return $this->placeId; }
    public function getUserId(): int { return $this->userId; }
    public function getPlaceTitle(): string { return $this->placeTitle; }
    public function getAddress(): string { return $this->address; }
    public function getCity(): string { return $this->city; }
    public function getStartsAt(): string { return $this->startsAt; }
    public function getEndsAt(): string { return $this->endsAt; }
    public function getTotalPrice(): float { return $this->totalPrice; }
    public function getStatus(): string { return $this->status; }
    public function getCreatedAt(): string { return $this->createdAt; }

    public function setId(int $id): void { $this->id = $id; }
    public function setPlaceId(int $placeId): void { $this->placeId = $placeId; }
    public function setUserId(int $userId): void { $this->userId = $userId; }
    public function setPlaceTitle(string $placeTitle): void { $this->placeTitle = $placeTitle; }
    public function setAddress(string $address): void { $this->address = $address; }
    public function setCity(string $city): void { $this->city = $city; }
    public function setStartsAt(string $startsAt): void { $this->startsAt = $startsAt; }
    public function setEndsAt(string $endsAt): void { $this->endsAt = $endsAt; }
    public function setTotalPrice(float $totalPrice): void { $this->totalPrice = $totalPrice; }
    public function setStatus(string $status): void { $this->status = $status; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }

    public static function fromArray(array $row): self
    {
        $reservation = new self();
        $reservation->setId((int) ($row['id'] ?? 0));
        $reservation->setPlaceId((int) ($row['place_id'] ?? 0));
        $reservation->setUserId((int) ($row['user_id'] ?? 0));
        $reservation->setPlaceTitle((string) ($row['place_title'] ?? ''));
        $reservation->setAddress((string) ($row['address'] ?? ''));
        $reservation->setCity((string) ($row['city'] ?? ''));
        $reservation->setStartsAt((string) ($row['starts_at'] ?? ''));
        $reservation->setEndsAt((string) ($row['ends_at'] ?? ''));
        $reservation->setTotalPrice((float) ($row['total_price'] ?? 0));
        $reservation->setStatus((string) ($row['status'] ?? 'confirmed'));
        $reservation->setCreatedAt((string) ($row['created_at'] ?? ''));
        return $reservation;
    }
}
