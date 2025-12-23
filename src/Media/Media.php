<?php

namespace Pvidheop\Media;

use DateTime;

/**
 * Media class represents a multimedia resource
 * 
 * Encapsulates media metadata, privacy settings, ownership,
 * and categorization information.
 */
class Media
{
    private string $id;
    private string $filePath;
    private string $type; // 'video' or 'audio'
    private array $metadata;
    private string $privacy;
    private ?string $owner;
    private array $tags;
    private array $categories;
    private DateTime $createdAt;
    private DateTime $updatedAt;
    private ?DateTime $expiresAt;

    /**
     * Constructor
     */
    public function __construct(
        string $id,
        string $filePath,
        string $type,
        array $metadata = [],
        string $privacy = 'public',
        ?string $owner = null,
        array $tags = [],
        array $categories = [],
        ?DateTime $expiresAt = null
    ) {
        $this->id = $id;
        $this->filePath = $filePath;
        $this->type = $type;
        $this->metadata = $metadata;
        $this->privacy = $privacy;
        $this->owner = $owner;
        $this->tags = $tags;
        $this->categories = $categories;
        $this->createdAt = new DateTime();
        $this->updatedAt = new DateTime();
        $this->expiresAt = $expiresAt;
    }

    /**
     * Getters
     */
    public function getId(): string
    {
        return $this->id;
    }

    public function getFilePath(): string
    {
        return $this->filePath;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getMetadata(string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->metadata;
        }
        return $this->metadata[$key] ?? $default;
    }

    public function getPrivacy(): string
    {
        return $this->privacy;
    }

    public function getOwner(): ?string
    {
        return $this->owner;
    }

    public function getTags(): array
    {
        return $this->tags;
    }

    public function getCategories(): array
    {
        return $this->categories;
    }

    public function getCreatedAt(): DateTime
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): DateTime
    {
        return $this->updatedAt;
    }

    public function getExpiresAt(): ?DateTime
    {
        return $this->expiresAt;
    }

    /**
     * Setters
     */
    public function setPrivacy(string $privacy): self
    {
        $this->privacy = $privacy;
        $this->updatedAt = new DateTime();
        return $this;
    }

    public function setOwner(?string $owner): self
    {
        $this->owner = $owner;
        $this->updatedAt = new DateTime();
        return $this;
    }

    public function setExpiresAt(?DateTime $expiresAt): self
    {
        $this->expiresAt = $expiresAt;
        $this->updatedAt = new DateTime();
        return $this;
    }

    /**
     * Update metadata
     */
    public function updateMetadata(array $metadata): self
    {
        $this->metadata = array_merge($this->metadata, $metadata);
        $this->updatedAt = new DateTime();
        return $this;
    }

    /**
     * Add tag
     */
    public function addTag(string $tag): self
    {
        if (!in_array($tag, $this->tags)) {
            $this->tags[] = $tag;
            $this->updatedAt = new DateTime();
        }
        return $this;
    }

    /**
     * Remove tag
     */
    public function removeTag(string $tag): self
    {
        $this->tags = array_filter($this->tags, fn($t) => $t !== $tag);
        $this->updatedAt = new DateTime();
        return $this;
    }

    /**
     * Add category
     */
    public function addCategory(string $category): self
    {
        if (!in_array($category, $this->categories)) {
            $this->categories[] = $category;
            $this->updatedAt = new DateTime();
        }
        return $this;
    }

    /**
     * Remove category
     */
    public function removeCategory(string $category): self
    {
        $this->categories = array_filter($this->categories, fn($c) => $c !== $category);
        $this->updatedAt = new DateTime();
        return $this;
    }

    /**
     * Check if media is expired
     */
    public function isExpired(): bool
    {
        if ($this->expiresAt === null) {
            return false;
        }
        return new DateTime() > $this->expiresAt;
    }

    /**
     * Check if media is accessible
     */
    public function isAccessible(?string $userId = null): bool
    {
        if ($this->isExpired()) {
            return false;
        }

        return match ($this->privacy) {
            'public' => true,
            'private' => $userId === $this->owner,
            'protected' => $userId !== null,
            default => false,
        };
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'filePath' => $this->filePath,
            'type' => $this->type,
            'metadata' => $this->metadata,
            'privacy' => $this->privacy,
            'owner' => $this->owner,
            'tags' => $this->tags,
            'categories' => $this->categories,
            'createdAt' => $this->createdAt->toDateTimeString(),
            'updatedAt' => $this->updatedAt->toDateTimeString(),
            'expiresAt' => $this->expiresAt?->toDateTimeString(),
        ];
    }
}
