<?php
/**
 * Represents a parking place; database queries remain in the controllers.
 */
class PlaceModel
{
    private int $id = 0;
    private int $ownerId = 0;
    private string $title = '';
    private string $description = '';
    private string $address = '';
    private string $city = '';
    private float $hourlyRate = 0.0;
    private string $status = 'active';
    private string $createdAt = '';
    private string $ownerName = '';
    private int $reservationCount = 0;

    public function getId(): int { return $this->id; }
    public function getOwnerId(): int { return $this->ownerId; }
    public function getTitle(): string { return $this->title; }
    public function getDescription(): string { return $this->description; }
    public function getAddress(): string { return $this->address; }
    public function getCity(): string { return $this->city; }
    public function getHourlyRate(): float { return $this->hourlyRate; }
    public function getStatus(): string { return $this->status; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getOwnerName(): string { return $this->ownerName; }
    public function getReservationCount(): int { return $this->reservationCount; }

    public function setId(int $id): void { $this->id = $id; }
    public function setOwnerId(int $ownerId): void { $this->ownerId = $ownerId; }
    public function setTitle(string $title): void { $this->title = $title; }
    public function setDescription(string $description): void { $this->description = $description; }
    public function setAddress(string $address): void { $this->address = $address; }
    public function setCity(string $city): void { $this->city = $city; }
    public function setHourlyRate(float $hourlyRate): void { $this->hourlyRate = $hourlyRate; }
    public function setStatus(string $status): void { $this->status = $status; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }
    public function setOwnerName(string $ownerName): void { $this->ownerName = $ownerName; }
    public function setReservationCount(int $reservationCount): void { $this->reservationCount = $reservationCount; }

    public static function fromArray(array $row): self
    {
        $place = new self();
        $place->setId((int) ($row['id'] ?? 0));
        $place->setOwnerId((int) ($row['owner_id'] ?? 0));
        $place->setTitle((string) ($row['title'] ?? ''));
        $place->setDescription((string) ($row['description'] ?? ''));
        $place->setAddress((string) ($row['address'] ?? ''));
        $place->setCity((string) ($row['city'] ?? ''));
        $place->setHourlyRate((float) ($row['hourly_rate'] ?? 0));
        $place->setStatus((string) ($row['status'] ?? 'active'));
        $place->setCreatedAt((string) ($row['created_at'] ?? ''));
        $place->setOwnerName((string) ($row['owner_name'] ?? ''));
        $place->setReservationCount((int) ($row['reservation_count'] ?? 0));
        return $place;
    }
}
