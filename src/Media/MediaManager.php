<?php

namespace Pvidheop\Media;

use Pvidheop\Config\Config;
use Pvidheop\Exceptions\PvidheopException;
use Pvidheop\Utils\Logger;

/**
 * Media Manager
 * 
 * Handles media registration, retrieval, categorization, and privacy control.
 * Supports metadata management, tagging, and access control.
 */
class MediaManager
{
    private Logger $logger;
    private array $mediaRegistry = [];

    /**
     * Privacy levels
     */
    public const PRIVACY_PUBLIC = 'public';
    public const PRIVACY_PRIVATE = 'private';
    public const PRIVACY_PROTECTED = 'protected';

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->logger = new Logger();
    }

    /**
     * Register new media
     */
    public function registerMedia(
        string $mediaId,
        string $filePath,
        string $type,
        array $metadata = [],
        string $privacy = self::PRIVACY_PUBLIC,
        ?string $owner = null,
        array $tags = [],
        array $categories = []
    ): Media {
        if (isset($this->mediaRegistry[$mediaId])) {
            throw new PvidheopException(
                "Media with ID '{$mediaId}' already registered",
                PvidheopException::MEDIA_ERROR
            );
        }

        $media = new Media(
            $mediaId,
            $filePath,
            $type,
            $metadata,
            $privacy,
            $owner,
            $tags,
            $categories
        );

        $this->mediaRegistry[$mediaId] = $media;

        $this->logger->info("Media registered", [
            'media_id' => $mediaId,
            'type' => $type,
            'privacy' => $privacy,
        ]);

        return $media;
    }

    /**
     * Get media by ID
     */
    public function getMedia(string $mediaId): ?Media
    {
        return $this->mediaRegistry[$mediaId] ?? null;
    }

    /**
     * Get all media
     */
    public function getAllMedia(): array
    {
        return $this->mediaRegistry;
    }

    /**
     * Get media by owner
     */
    public function getMediaByOwner(string $owner): array
    {
        return array_filter($this->mediaRegistry, function (Media $media) use ($owner) {
            return $media->getOwner() === $owner;
        });
    }

    /**
     * Get media by privacy level
     */
    public function getMediaByPrivacy(string $privacy): array
    {
        return array_filter($this->mediaRegistry, function (Media $media) use ($privacy) {
            return $media->getPrivacy() === $privacy;
        });
    }

    /**
     * Get media by tag
     */
    public function getMediaByTag(string $tag): array
    {
        return array_filter($this->mediaRegistry, function (Media $media) use ($tag) {
            return in_array($tag, $media->getTags());
        });
    }

    /**
     * Get media by category
     */
    public function getMediaByCategory(string $category): array
    {
        return array_filter($this->mediaRegistry, function (Media $media) use ($category) {
            return in_array($category, $media->getCategories());
        });
    }

    /**
     * Update media metadata
     */
    public function updateMediaMetadata(string $mediaId, array $metadata): void
    {
        $media = $this->getMedia($mediaId);
        if (!$media) {
            throw new PvidheopException(
                "Media with ID '{$mediaId}' not found",
                PvidheopException::MEDIA_ERROR
            );
        }

        $media->updateMetadata($metadata);
        $this->logger->info("Media metadata updated", ['media_id' => $mediaId]);
    }

    /**
     * Update media privacy
     */
    public function updateMediaPrivacy(string $mediaId, string $privacy): void
    {
        $media = $this->getMedia($mediaId);
        if (!$media) {
            throw new PvidheopException(
                "Media with ID '{$mediaId}' not found",
                PvidheopException::MEDIA_ERROR
            );
        }

        $media->setPrivacy($privacy);
        $this->logger->info("Media privacy updated", [
            'media_id' => $mediaId,
            'privacy' => $privacy,
        ]);
    }

    /**
     * Add tag to media
     */
    public function addTag(string $mediaId, string $tag): void
    {
        $media = $this->getMedia($mediaId);
        if (!$media) {
            throw new PvidheopException(
                "Media with ID '{$mediaId}' not found",
                PvidheopException::MEDIA_ERROR
            );
        }

        $media->addTag($tag);
    }

    /**
     * Add category to media
     */
    public function addCategory(string $mediaId, string $category): void
    {
        $media = $this->getMedia($mediaId);
        if (!$media) {
            throw new PvidheopException(
                "Media with ID '{$mediaId}' not found",
                PvidheopException::MEDIA_ERROR
            );
        }

        $media->addCategory($category);
    }

    /**
     * Delete media
     */
    public function deleteMedia(string $mediaId): void
    {
        if (!isset($this->mediaRegistry[$mediaId])) {
            throw new PvidheopException(
                "Media with ID '{$mediaId}' not found",
                PvidheopException::MEDIA_ERROR
            );
        }

        unset($this->mediaRegistry[$mediaId]);
        $this->logger->info("Media deleted", ['media_id' => $mediaId]);
    }

    /**
     * Search media
     */
    public function search(string $query): array
    {
        $query = strtolower($query);
        return array_filter($this->mediaRegistry, function (Media $media) use ($query) {
            $title = strtolower($media->getMetadata('title', ''));
            $description = strtolower($media->getMetadata('description', ''));
            return strpos($title, $query) !== false || strpos($description, $query) !== false;
        });
    }
}
