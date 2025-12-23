<?php

namespace Pvidheop\API;

use Pvidheop\Config\Config;
use Pvidheop\Exceptions\PvidheopException;
use Pvidheop\Media\MediaManager;
use Pvidheop\Security\TokenManager;
use Pvidheop\Security\SignedUrl;
use Pvidheop\Utils\Logger;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * API Controller
 * 
 * Handles REST API endpoints for media management, streaming,
 * and access control.
 */
class ApiController
{
    private MediaManager $mediaManager;
    private TokenManager $tokenManager;
    private SignedUrl $signedUrl;
    private Logger $logger;

    /**
     * Constructor
     */
    public function __construct(
        MediaManager $mediaManager,
        TokenManager $tokenManager = null,
        SignedUrl $signedUrl = null
    ) {
        $this->mediaManager = $mediaManager;
        $this->tokenManager = $tokenManager ?? new TokenManager();
        $this->signedUrl = $signedUrl ?? new SignedUrl();
        $this->logger = new Logger();
    }

    /**
     * GET /api/media/{id}
     * Get media information
     */
    public function getMedia(string $mediaId): JsonResponse
    {
        try {
            $media = $this->mediaManager->getMedia($mediaId);

            if (!$media) {
                return $this->errorResponse("Media not found", 404);
            }

            return $this->successResponse($media->toArray());
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * GET /api/media
     * List all media
     */
    public function listMedia(Request $request): JsonResponse
    {
        try {
            $privacy = $request->query->get('privacy');
            $owner = $request->query->get('owner');
            $tag = $request->query->get('tag');
            $category = $request->query->get('category');
            $search = $request->query->get('search');

            $media = $this->mediaManager->getAllMedia();

            if ($privacy) {
                $media = array_filter($media, fn($m) => $m->getPrivacy() === $privacy);
            }

            if ($owner) {
                $media = array_filter($media, fn($m) => $m->getOwner() === $owner);
            }

            if ($tag) {
                $media = array_filter($media, fn($m) => in_array($tag, $m->getTags()));
            }

            if ($category) {
                $media = array_filter($media, fn($m) => in_array($category, $m->getCategories()));
            }

            if ($search) {
                $media = $this->mediaManager->search($search);
            }

            $mediaArray = array_map(fn($m) => $m->toArray(), $media);

            return $this->successResponse([
                'count' => count($mediaArray),
                'media' => $mediaArray,
            ]);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * POST /api/media
     * Register new media
     */
    public function registerMedia(Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);

            $required = ['mediaId', 'filePath', 'type'];
            foreach ($required as $field) {
                if (!isset($data[$field])) {
                    return $this->errorResponse("Missing required field: {$field}", 400);
                }
            }

            $media = $this->mediaManager->registerMedia(
                $data['mediaId'],
                $data['filePath'],
                $data['type'],
                $data['metadata'] ?? [],
                $data['privacy'] ?? 'public',
                $data['owner'] ?? null,
                $data['tags'] ?? [],
                $data['categories'] ?? []
            );

            return $this->successResponse($media->toArray(), 201);
        } catch (PvidheopException $e) {
            return $this->errorResponse($e->getMessage(), 400);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * PUT /api/media/{id}
     * Update media
     */
    public function updateMedia(string $mediaId, Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);

            $media = $this->mediaManager->getMedia($mediaId);
            if (!$media) {
                return $this->errorResponse("Media not found", 404);
            }

            if (isset($data['metadata'])) {
                $this->mediaManager->updateMediaMetadata($mediaId, $data['metadata']);
            }

            if (isset($data['privacy'])) {
                $this->mediaManager->updateMediaPrivacy($mediaId, $data['privacy']);
            }

            if (isset($data['tags'])) {
                foreach ($data['tags'] as $tag) {
                    $this->mediaManager->addTag($mediaId, $tag);
                }
            }

            if (isset($data['categories'])) {
                foreach ($data['categories'] as $category) {
                    $this->mediaManager->addCategory($mediaId, $category);
                }
            }

            $media = $this->mediaManager->getMedia($mediaId);
            return $this->successResponse($media->toArray());
        } catch (PvidheopException $e) {
            return $this->errorResponse($e->getMessage(), 400);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * DELETE /api/media/{id}
     * Delete media
     */
    public function deleteMedia(string $mediaId): JsonResponse
    {
        try {
            $this->mediaManager->deleteMedia($mediaId);
            return $this->successResponse(['message' => 'Media deleted successfully']);
        } catch (PvidheopException $e) {
            return $this->errorResponse($e->getMessage(), 400);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * POST /api/media/{id}/token
     * Generate access token
     */
    public function generateToken(string $mediaId, Request $request): JsonResponse
    {
        try {
            $media = $this->mediaManager->getMedia($mediaId);
            if (!$media) {
                return $this->errorResponse("Media not found", 404);
            }

            $data = json_decode($request->getContent(), true) ?? [];
            $expiryTime = $data['expiryTime'] ?? Config::get('security.token_expiry', 3600);

            $token = $this->tokenManager->generateToken($mediaId, $expiryTime);

            return $this->successResponse([
                'token' => $token,
                'mediaId' => $mediaId,
                'expiresIn' => $expiryTime,
            ]);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * POST /api/media/{id}/signed-url
     * Generate signed URL
     */
    public function generateSignedUrl(string $mediaId, Request $request): JsonResponse
    {
        try {
            $media = $this->mediaManager->getMedia($mediaId);
            if (!$media) {
                return $this->errorResponse("Media not found", 404);
            }

            $data = json_decode($request->getContent(), true) ?? [];
            $baseUrl = $data['baseUrl'] ?? $request->getSchemeAndHttpHost() . '/stream/' . $mediaId;
            $expiryTime = $data['expiryTime'] ?? Config::get('security.token_expiry', 3600);

            $signedUrl = $this->signedUrl->generateSignedUrl(
                $baseUrl,
                $mediaId,
                $expiryTime,
                $data['parameters'] ?? []
            );

            return $this->successResponse([
                'signedUrl' => $signedUrl,
                'mediaId' => $mediaId,
                'expiresIn' => $expiryTime,
            ]);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Success response
     */
    private function successResponse(array $data, int $statusCode = 200): JsonResponse
    {
        return new JsonResponse([
            'success' => true,
            'data' => $data,
        ], $statusCode);
    }

    /**
     * Error response
     */
    private function errorResponse(string $message, int $statusCode = 400): JsonResponse
    {
        return new JsonResponse([
            'success' => false,
            'error' => $message,
        ], $statusCode);
    }
}
