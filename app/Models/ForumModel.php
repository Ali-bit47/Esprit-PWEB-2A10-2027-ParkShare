<?php








class ForumModel
{



    private int $id = 0;
    private string $name = '';
    private string $description = '';
    private string $status = 'open';
    private ?int $createdBy = null;
    private string $createdAt = '';


    private string $creatorName = '';
    private int $publicationCount = 0;
    private int $pendingCount = 0;
    private ?string $lastPublicationAt = null;

    public function __construct()
    {
    }




    public function getId(): int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getDescription(): string { return $this->description; }
    public function getStatus(): string { return $this->status; }
    public function getCreatedBy(): ?int { return $this->createdBy; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getCreatorName(): string { return $this->creatorName; }
    public function getPublicationCount(): int { return $this->publicationCount; }
    public function getPendingCount(): int { return $this->pendingCount; }
    public function getLastPublicationAt(): ?string { return $this->lastPublicationAt; }


    public function isOpen(): bool { return $this->status === 'open'; }




    public function setId(int $id): void { $this->id = $id; }
    public function setName(string $name): void { $this->name = $name; }
    public function setDescription(string $description): void { $this->description = $description; }
    public function setStatus(string $status): void { $this->status = $status; }
    public function setCreatedBy(?int $createdBy): void { $this->createdBy = $createdBy; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }
    public function setCreatorName(string $creatorName): void { $this->creatorName = $creatorName; }
    public function setPublicationCount(int $count): void { $this->publicationCount = $count; }
    public function setPendingCount(int $count): void { $this->pendingCount = $count; }
    public function setLastPublicationAt(?string $date): void { $this->lastPublicationAt = $date; }




    public static function fromArray(array $row): self
    {
        $forum = new self();
        $forum->setId((int) ($row['id'] ?? 0));
        $forum->setName((string) ($row['name'] ?? ''));
        $forum->setDescription((string) ($row['description'] ?? ''));
        $forum->setStatus((string) ($row['status'] ?? 'open'));
        $forum->setCreatedBy(isset($row['created_by']) ? (int) $row['created_by'] : null);
        $forum->setCreatedAt((string) ($row['created_at'] ?? ''));
        $forum->setCreatorName(trim((string) ($row['creator_name'] ?? '')));
        $forum->setPublicationCount((int) ($row['publication_count'] ?? 0));
        $forum->setPendingCount((int) ($row['pending_count'] ?? 0));
        $forum->setLastPublicationAt($row['last_publication_at'] ?? null);
        return $forum;
    }
}
