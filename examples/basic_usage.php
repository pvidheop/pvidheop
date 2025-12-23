<?php

/**
 * Pvidheop - Basic Usage Examples
 * 
 * This file demonstrates the basic usage of the Pvidheop library
 * for video and audio streaming.
 */

require_once __DIR__ . '/../vendor/autoload.php';

use Pvidheop\Pvidheop;
use Pvidheop\Media\MediaManager;
use Symfony\Component\HttpFoundation\Request;

// ============================================================================
// 1. INITIALIZATION
// ============================================================================

// Initialize Pvidheop with custom configuration
$config = [
    'streaming' => [
        'chunk_size' => 1024 * 1024, // 1MB chunks
        'enable_hls' => true,
    ],
    'processing' => [
        'ffmpeg_path' => '/usr/bin/ffmpeg',
        'resolutions' => [240, 360, 480, 720, 1080],
    ],
    'security' => [
        'enable_token_auth' => true,
        'token_expiry' => 3600,
    ],
];

$pvidheop = Pvidheop::init($config);

// ============================================================================
// 2. MEDIA REGISTRATION
// ============================================================================

// Register a video
$pvidheop->registerMedia(
    'movie-001',
    '/var/media/videos/movie.mp4',
    'video',
    [
        'title' => 'Amazing Movie',
        'description' => 'A great movie for everyone',
        'duration' => 7200,
    ],
    MediaManager::PRIVACY_PUBLIC,
    'user-123'
);

// Register an audio file
$pvidheop->registerMedia(
    'song-001',
    '/var/media/audio/song.mp3',
    'audio',
    [
        'title' => 'Beautiful Song',
        'artist' => 'Artist Name',
        'album' => 'Album Name',
    ],
    MediaManager::PRIVACY_PUBLIC
);

// ============================================================================
// 3. RENDERING PLAYERS
// ============================================================================

// Render video player
$videoPlayerHtml = $pvidheop->renderVideo('movie-001', [
    'width' => '100%',
    'height' => '600px',
    'autoplay' => false,
    'controls' => true,
]);

echo "Video Player:\n";
echo $videoPlayerHtml . "\n\n";

// Render audio player
$audioPlayerHtml = $pvidheop->renderAudio('song-001', [
    'width' => '100%',
    'autoplay' => false,
    'controls' => true,
]);

echo "Audio Player:\n";
echo $audioPlayerHtml . "\n\n";

// ============================================================================
// 4. SECURITY - TOKENS
// ============================================================================

// Generate access token for media
$token = $pvidheop->generateToken('movie-001', 3600); // 1 hour expiry
echo "Access Token: {$token}\n\n";

// Render player with token
$protectedPlayerHtml = $pvidheop->renderVideo('movie-001', [], $token);

// ============================================================================
// 5. SECURITY - SIGNED URLs
// ============================================================================

// Generate signed URL
$signedUrl = $pvidheop->generateSignedUrl(
    'https://example.com/stream/movie-001',
    'movie-001',
    3600 // 1 hour expiry
);

echo "Signed URL: {$signedUrl}\n\n";

// ============================================================================
// 6. STREAMING
// ============================================================================

// Stream file with HTTP Range support
$request = Request::createFromGlobals();
$response = $pvidheop->stream('/var/media/videos/movie.mp4', $request);

// Send response to client
// $response->send();

// ============================================================================
// 7. MEDIA MANAGEMENT
// ============================================================================

$mediaManager = $pvidheop->getMediaManager();

// Get media by ID
$media = $mediaManager->getMedia('movie-001');
if ($media) {
    echo "Media Title: " . $media->getMetadata('title') . "\n";
    echo "Privacy: " . $media->getPrivacy() . "\n";
    echo "Owner: " . $media->getOwner() . "\n\n";
}

// Get all public media
$publicMedia = $mediaManager->getMediaByPrivacy('public');
echo "Total public media: " . count($publicMedia) . "\n\n";

// Get media by owner
$userMedia = $mediaManager->getMediaByOwner('user-123');
echo "Media owned by user-123: " . count($userMedia) . "\n\n";

// ============================================================================
// 8. PROCESSING
// ============================================================================

$processor = $pvidheop->getProcessor();

// Get media information
try {
    $info = $processor->getMediaInfo('/var/media/videos/movie.mp4');
    echo "Duration: " . $info['duration'] . " seconds\n";
    echo "Bitrate: " . $info['bitrate'] . " bps\n\n";
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

// Get video dimensions
try {
    $dimensions = $processor->getDimensions('/var/media/videos/movie.mp4');
    echo "Resolution: " . $dimensions['width'] . "x" . $dimensions['height'] . "\n\n";
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

// ============================================================================
// 9. API CONTROLLER
// ============================================================================

$apiController = $pvidheop->getApiController();

// Get media via API
$mediaResponse = $apiController->getMedia('movie-001');
echo "API Response: " . $mediaResponse->getContent() . "\n\n";

// ============================================================================
// 10. LIBRARY INFO
// ============================================================================

$info = Pvidheop::info();
echo "Library Info:\n";
echo json_encode($info, JSON_PRETTY_PRINT) . "\n";
