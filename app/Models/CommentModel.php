<?php

class CommentModel
{
    private int $id = 0;
    private int $publicationId = 0;
    private int $userId = 0;
    private string $content = '';
    private string $createdAt = '';

    private string $authorName = '';
    private string $authorUsername = '';
    private string $publicationTitle = '';

    public function __construct()
    {
    }

    public function getId(): int { return $this->id; }
    public function getPublicationId(): int { return $this->publicationId; }
    public function getUserId(): int { return $this->userId; }
    public function getContent(): string { return $this->content; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getAuthorName(): string { return $this->authorName; }
    public function getAuthorUsername(): string { return $this->authorUsername; }
    public function getPublicationTitle(): string { return $this->publicationTitle; }

    public function setId(int $id): void { $this->id = $id; }
    public function setPublicationId(int $publicationId): void { $this->publicationId = $publicationId; }
    public function setUserId(int $userId): void { $this->userId = $userId; }
    public function setContent(string $content): void { $this->content = $content; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }
    public function setAuthorName(string $authorName): void { $this->authorName = $authorName; }
    public function setAuthorUsername(string $authorUsername): void { $this->authorUsername = $authorUsername; }
    public function setPublicationTitle(string $title): void { $this->publicationTitle = $title; }

    public static function fromArray(array $row): self
    {
        $comment = new self();
        $comment->setId((int) ($row['id'] ?? 0));
        $comment->setPublicationId((int) ($row['publication_id'] ?? 0));
        $comment->setUserId((int) ($row['user_id'] ?? 0));
        $comment->setContent((string) ($row['content'] ?? ''));
        $comment->setCreatedAt((string) ($row['created_at'] ?? ''));
        $comment->setAuthorName(trim((string) ($row['author_name'] ?? '')));
        $comment->setAuthorUsername((string) ($row['author_username'] ?? ''));
        $comment->setPublicationTitle((string) ($row['publication_title'] ?? ''));
        return $comment;
    }
}
