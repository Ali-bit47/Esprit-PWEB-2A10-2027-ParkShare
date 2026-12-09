<?php










class PublicationModel
{



    private int $id = 0;
    private int $forumId = 0;
    private int $userId = 0;
    private string $title = '';
    private string $content = '';
    private ?string $image = null;
    private string $status = 'published';
    private ?string $moderationReason = null;
    private string $createdAt = '';
    private string $updatedAt = '';


    private string $forumName = '';
    private string $forumStatus = 'open';
    private string $authorName = '';
    private string $authorUsername = '';
    private int $reportCount = 0;
    private int $likeCount = 0;
    private int $commentCount = 0;
    private bool $likedByMe = false;
    private array $comments = [];
    private int $ageMinutes = 0;

    public function __construct()
    {
    }




    public function getId(): int { return $this->id; }
    public function getForumId(): int { return $this->forumId; }
    public function getUserId(): int { return $this->userId; }
    public function getTitle(): string { return $this->title; }
    public function getContent(): string { return $this->content; }
    public function getImage(): ?string { return $this->image; }
    public function getStatus(): string { return $this->status; }
    public function getModerationReason(): ?string { return $this->moderationReason; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getUpdatedAt(): string { return $this->updatedAt; }
    public function getForumName(): string { return $this->forumName; }
    public function getForumStatus(): string { return $this->forumStatus; }
    public function getAuthorName(): string { return $this->authorName; }
    public function getAuthorUsername(): string { return $this->authorUsername; }
    public function getReportCount(): int { return $this->reportCount; }
    public function getLikeCount(): int { return $this->likeCount; }
    public function getCommentCount(): int { return $this->commentCount; }
    public function isLikedByMe(): bool { return $this->likedByMe; }

    public function getComments(): array { return $this->comments; }
    public function getAgeMinutes(): int { return $this->ageMinutes; }

    public function isPublished(): bool { return $this->status === 'published'; }





    public function isWithinEditWindow(int $hours): bool
    {
        return $this->ageMinutes < $hours * 60;
    }




    public function setId(int $id): void { $this->id = $id; }
    public function setForumId(int $forumId): void { $this->forumId = $forumId; }
    public function setUserId(int $userId): void { $this->userId = $userId; }
    public function setTitle(string $title): void { $this->title = $title; }
    public function setContent(string $content): void { $this->content = $content; }
    public function setImage(?string $image): void { $this->image = $image; }
    public function setStatus(string $status): void { $this->status = $status; }
    public function setModerationReason(?string $reason): void { $this->moderationReason = $reason; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }
    public function setUpdatedAt(string $updatedAt): void { $this->updatedAt = $updatedAt; }
    public function setForumName(string $forumName): void { $this->forumName = $forumName; }
    public function setForumStatus(string $forumStatus): void { $this->forumStatus = $forumStatus; }
    public function setAuthorName(string $authorName): void { $this->authorName = $authorName; }
    public function setAuthorUsername(string $authorUsername): void { $this->authorUsername = $authorUsername; }
    public function setReportCount(int $count): void { $this->reportCount = $count; }
    public function setLikeCount(int $count): void { $this->likeCount = $count; }
    public function setCommentCount(int $count): void { $this->commentCount = $count; }
    public function setLikedByMe(bool $liked): void { $this->likedByMe = $liked; }
    public function setComments(array $comments): void { $this->comments = $comments; }
    public function setAgeMinutes(int $minutes): void { $this->ageMinutes = $minutes; }




    public static function fromArray(array $row): self
    {
        $publication = new self();
        $publication->setId((int) ($row['id'] ?? 0));
        $publication->setForumId((int) ($row['forum_id'] ?? 0));
        $publication->setUserId((int) ($row['user_id'] ?? 0));
        $publication->setTitle((string) ($row['title'] ?? ''));
        $publication->setContent((string) ($row['content'] ?? ''));
        $publication->setImage(!empty($row['image']) ? (string) $row['image'] : null);
        $publication->setStatus((string) ($row['status'] ?? 'published'));
        $publication->setModerationReason($row['moderation_reason'] ?? null);
        $publication->setCreatedAt((string) ($row['created_at'] ?? ''));
        $publication->setUpdatedAt((string) ($row['updated_at'] ?? ''));
        $publication->setForumName((string) ($row['forum_name'] ?? ''));
        $publication->setForumStatus((string) ($row['forum_status'] ?? 'open'));
        $publication->setAuthorName(trim((string) ($row['author_name'] ?? '')));
        $publication->setAuthorUsername((string) ($row['author_username'] ?? ''));
        $publication->setReportCount((int) ($row['report_count'] ?? 0));
        $publication->setLikeCount((int) ($row['like_count'] ?? 0));
        $publication->setCommentCount((int) ($row['comment_count'] ?? 0));
        $publication->setLikedByMe(!empty($row['liked_by_me']));
        $publication->setAgeMinutes((int) ($row['age_minutes'] ?? 0));
        return $publication;
    }
}
