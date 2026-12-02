<?php
/**
 * Represents a forum category and its display metadata.
 */
class ForumModel
{
    private int $id = 0;
    private string $name = '';
    private string $description = '';
    private string $createdAt = '';
    private int $publicationCount = 0;

    public function getId(): int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getDescription(): string { return $this->description; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getPublicationCount(): int { return $this->publicationCount; }

    public function setId(int $id): void { $this->id = $id; }
    public function setName(string $name): void { $this->name = $name; }
    public function setDescription(string $description): void { $this->description = $description; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }
    public function setPublicationCount(int $count): void { $this->publicationCount = $count; }

    public static function fromArray(array $row): self
    {
        $forum = new self();
        $forum->setId((int) ($row['id'] ?? 0));
        $forum->setName((string) ($row['name'] ?? ''));
        $forum->setDescription((string) ($row['description'] ?? ''));
        $forum->setCreatedAt((string) ($row['created_at'] ?? ''));
        $forum->setPublicationCount((int) ($row['publication_count'] ?? 0));
        return $forum;
    }
}
