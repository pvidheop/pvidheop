# Pvidheop - Integration Guide

Complete guide for integrating Pvidheop into your PHP application.

## Table of Contents

1. [Basic Integration](#basic-integration)
2. [Media Management](#media-management)
3. [Player Rendering](#player-rendering)
4. [Security](#security)
5. [Streaming](#streaming)
6. [Processing](#processing)
7. [API Integration](#api-integration)
8. [Advanced Usage](#advanced-usage)

## Basic Integration

### Initialize Pvidheop

```php
<?php
require_once 'vendor/autoload.php';

use Pvidheop\Pvidheop;

// Initialize with default configuration
$pvidheop = Pvidheop::getInstance();

// Or initialize with custom configuration
$pvidheop = Pvidheop::init([
    'streaming' => [
        'chunk_size' => 2 * 1024 * 1024, // 2MB
    ],
    'security' => [
        'token_expiry' => 7200, // 2 hours
    ],
]);
?>
```

## Media Management

### Register Media

```php
<?php
use Pvidheop\Media\MediaManager;

// Register video
$pvidheop->registerMedia(
    'video-001',
    '/var/media/videos/movie.mp4',
    'video',
    [
        'title' => 'Amazing Movie',
        'description' => 'A great movie',
        'duration' => 7200,
        'thumbnail' => '/media/thumbnails/movie.jpg',
    ],
    MediaManager::PRIVACY_PUBLIC,
    'user-123'
);

// Register audio
$pvidheop->registerMedia(
    'audio-001',
    '/var/media/audio/song.mp3',
    'audio',
    [
        'title' => 'Beautiful Song',
        'artist' => 'Artist Name',
        'album' => 'Album Name',
    ],
    MediaManager::PRIVACY_PUBLIC
);

// Register private media
$pvidheop->registerMedia(
    'private-video-001',
    '/var/media/videos/private.mp4',
    'video',
    ['title' => 'Private Video'],
    MediaManager::PRIVACY_PRIVATE,
    'user-123'
);

// Register protected media (token required)
$pvidheop->registerMedia(
    'protected-video-001',
    '/var/media/videos/protected.mp4',
    'video',
    ['title' => 'Protected Video'],
    MediaManager::PRIVACY_PROTECTED,
    'user-123'
);
?>
```

### Retrieve Media

```php
<?php
// Get media by ID
$media = $pvidheop->getMedia('video-001');

if ($media) {
    echo $media->getMetadata('title');
    echo $media->getPrivacy();
    echo $media->getOwner();
}

// Get all media
$mediaManager = $pvidheop->getMediaManager();
$allMedia = $mediaManager->getAllMedia();

// Get media by owner
$userMedia = $mediaManager->getMediaByOwner('user-123');

// Get media by privacy level
$publicMedia = $mediaManager->getMediaByPrivacy('public');
$privateMedia = $mediaManager->getMediaByPrivacy('private');

// Get media by tag
$taggedMedia = $mediaManager->getMediaByTag('tutorial');

// Get media by category
$categoryMedia = $mediaManager->getMediaByCategory('movies');

// Search media
$results = $mediaManager->search('amazing');
?>
```

### Update Media

```php
<?php
// Update metadata
$pvidheop->getMediaManager()->updateMediaMetadata('video-001', [
    'title' => 'Updated Title',
    'description' => 'Updated description',
]);

// Update privacy
$pvidheop->getMediaManager()->updateMediaPrivacy('video-001', 'private');

// Add tags
$pvidheop->getMediaManager()->addTag('video-001', 'tutorial');
$pvidheop->getMediaManager()->addTag('video-001', 'educational');

// Add categories
$pvidheop->getMediaManager()->addCategory('video-001', 'movies');
$pvidheop->getMediaManager()->addCategory('video-001', 'documentaries');
?>
```

## Player Rendering

### Video Player

```php
<?php
// Simple video player
echo $pvidheop->renderVideo('video-001');

// Video player with custom options
echo $pvidheop->renderVideo('video-001', [
    'width' => '100%',
    'height' => '600px',
    'autoplay' => true,
    'controls' => true,
    'muted' => false,
    'loop' => false,
    'preload' => 'metadata',
    'poster' => '/images/poster.jpg',
    'fullscreen' => true,
    'pip' => true, // Picture in Picture
]);

// Video player with token
$token = $pvidheop->generateToken('protected-video-001', 3600);
echo $pvidheop->renderVideo('protected-video-001', [], $token);
?>
```

### Audio Player

```php
<?php
// Simple audio player
echo $pvidheop->renderAudio('audio-001');

// Audio player with custom options
echo $pvidheop->renderAudio('audio-001', [
    'width' => '100%',
    'autoplay' => false,
    'controls' => true,
    'muted' => false,
    'loop' => false,
    'preload' => 'metadata',
]);

// Audio player with token
$token = $pvidheop->generateToken('protected-audio-001', 3600);
echo $pvidheop->renderAudio('protected-audio-001', [], $token);
?>
```

## Security

### Token-Based Access

```php
<?php
use Pvidheop\Security\TokenManager;

$tokenManager = $pvidheop->getTokenManager();

// Generate token
$token = $tokenManager->generateToken('video-001', 3600); // 1 hour

// Validate token
try {
    $decoded = $tokenManager->validateToken($token);
    echo $decoded['media_id']; // video-001
} catch (\Exception $e) {
    echo "Invalid token: " . $e->getMessage();
}

// Check if token is expired
if ($tokenManager->isTokenExpired($token)) {
    echo "Token is expired";
}

// Refresh token
$newToken = $tokenManager->refreshToken($token, 7200); // 2 hours
?>
```

### Signed URLs

```php
<?php
use Pvidheop\Security\SignedUrl;

$signedUrl = $pvidheop->getSignedUrl();

// Generate signed URL
$url = $signedUrl->generateSignedUrl(
    'https://example.com/stream/video-001',
    'video-001',
    3600, // 1 hour expiry
    ['quality' => 'hd'] // Additional parameters
);

// Validate signed URL
try {
    $params = parse_url($url, PHP_URL_QUERY);
    parse_str($params, $urlParams);
    
    $signedUrl->validateSignedUrl($urlParams);
    echo "URL is valid";
} catch (\Exception $e) {
    echo "Invalid URL: " . $e->getMessage();
}

// Check if URL is expired
if ($signedUrl->isExpired($urlParams)) {
    echo "URL has expired";
}
?>
```

### Anti-Hotlink Protection

```php
<?php
use Symfony\Component\HttpFoundation\Request;

$antiHotlink = $pvidheop->getAntiHotlink();

// Add allowed domains
$antiHotlink->addAllowedDomain('example.com');
$antiHotlink->addAllowedDomain('app.example.com');
$antiHotlink->addAllowedDomain('*.example.com'); // Wildcard support

// Validate request
$request = Request::createFromGlobals();

try {
    $antiHotlink->validateRequest($request);
    echo "Request is allowed";
} catch (\Exception $e) {
    echo "Access denied: " . $e->getMessage();
}
?>
```

## Streaming

### Progressive Streaming

```php
<?php
use Symfony\Component\HttpFoundation\Request;

// Get stream server
$streamServer = $pvidheop->getStreamServer('/var/media/videos/movie.mp4');

// Serve with HTTP Range support
$request = Request::createFromGlobals();
$response = $streamServer->serveProgressive($request);

// Send response
$response->send();
?>
```

### Stream with Security

```php
<?php
use Symfony\Component\HttpFoundation\Request;

$request = Request::createFromGlobals();

// Validate token
$token = $request->query->get('token');
if ($token) {
    try {
        $pvidheop->getTokenManager()->validateToken($token);
    } catch (\Exception $e) {
        http_response_code(403);
        exit("Access denied");
    }
}

// Validate anti-hotlink
try {
    $pvidheop->getAntiHotlink()->validateRequest($request);
} catch (\Exception $e) {
    http_response_code(403);
    exit("Access denied");
}

// Stream file
$response = $pvidheop->stream('/var/media/videos/movie.mp4', $request);
$response->send();
?>
```

## Processing

### Extract Media Information

```php
<?php
$processor = $pvidheop->getProcessor();

// Get complete media info
$info = $processor->getMediaInfo('/var/media/videos/movie.mp4');
echo "Duration: " . $info['duration'] . " seconds";
echo "Bitrate: " . $info['bitrate'] . " bps";

// Get duration
$duration = $processor->getDuration('/var/media/videos/movie.mp4');

// Get dimensions
$dimensions = $processor->getDimensions('/var/media/videos/movie.mp4');
echo "Resolution: " . $dimensions['width'] . "x" . $dimensions['height'];
?>
```

### Generate Resolutions

```php
<?php
$processor = $pvidheop->getProcessor();

// Generate 720p version
$processor->generateResolution(
    '/var/media/videos/movie.mp4',
    '/var/media/videos/movie-720p.mp4',
    1280,
    720,
    2500 // bitrate in kbps
);

// Generate multiple resolutions
$resolutions = [
    ['width' => 1280, 'height' => 720, 'bitrate' => 2500],
    ['width' => 854, 'height' => 480, 'bitrate' => 1500],
    ['width' => 426, 'height' => 240, 'bitrate' => 500],
];

foreach ($resolutions as $res) {
    $processor->generateResolution(
        '/var/media/videos/movie.mp4',
        "/var/media/videos/movie-{$res['height']}p.mp4",
        $res['width'],
        $res['height'],
        $res['bitrate']
    );
}
?>
```

### Extract Thumbnails

```php
<?php
$processor = $pvidheop->getProcessor();

// Extract single thumbnail
$processor->extractThumbnail(
    '/var/media/videos/movie.mp4',
    '/var/media/thumbnails/movie-thumb.jpg',
    160,
    90,
    5.0 // timestamp in seconds
);

// Generate thumbnail strip (sprite sheet)
$processor->generateThumbnailStrip(
    '/var/media/videos/movie.mp4',
    '/var/media/thumbnails/movie-strip.jpg',
    10, // 10 thumbnails
    160,
    90
);
?>
```

### Convert Audio

```php
<?php
$processor = $pvidheop->getProcessor();

// Convert to MP3
$processor->convertAudio(
    '/var/media/audio/song.wav',
    '/var/media/audio/song.mp3',
    'mp3',
    192 // bitrate in kbps
);

// Convert to FLAC
$processor->convertAudio(
    '/var/media/audio/song.mp3',
    '/var/media/audio/song.flac',
    'flac'
);
?>
```

## API Integration

### REST API Endpoints

```php
<?php
$apiController = $pvidheop->getApiController();

// Get media
$response = $apiController->getMedia('video-001');
echo $response->getContent();

// List media
$request = new \Symfony\Component\HttpFoundation\Request();
$response = $apiController->listMedia($request);

// Register media
$request = new \Symfony\Component\HttpFoundation\Request(
    [],
    [],
    [],
    [],
    [],
    [],
    json_encode([
        'mediaId' => 'video-002',
        'filePath' => '/var/media/videos/movie2.mp4',
        'type' => 'video',
        'metadata' => ['title' => 'Movie 2'],
    ])
);
$response = $apiController->registerMedia($request);

// Generate token
$request = new \Symfony\Component\HttpFoundation\Request(
    [],
    [],
    [],
    [],
    [],
    [],
    json_encode(['expiryTime' => 3600])
);
$response = $apiController->generateToken('video-001', $request);

// Generate signed URL
$request = new \Symfony\Component\HttpFoundation\Request(
    [],
    [],
    [],
    [],
    [],
    [],
    json_encode([
        'baseUrl' => 'https://example.com/stream/video-001',
        'expiryTime' => 3600,
    ])
);
$response = $apiController->generateSignedUrl('video-001', $request);
?>
```

## Advanced Usage

### Custom Configuration

```php
<?php
use Pvidheop\Config\Config;

// Get configuration value
$chunkSize = Config::get('streaming.chunk_size');

// Set configuration value
Config::set('streaming.chunk_size', 2 * 1024 * 1024);

// Get all configuration
$allConfig = Config::all();

// Reset to defaults
Config::reset();
?>
```

### Logging

```php
<?php
$logger = $pvidheop->getLogger();

// Log messages
$logger->info("User accessed video", ['user_id' => 123, 'video_id' => 'video-001']);
$logger->warning("Suspicious access attempt", ['ip' => '192.168.1.1']);
$logger->error("Processing failed", ['error' => 'FFmpeg error']);
?>
```

## Next Steps

- Check [API Documentation](./API.md)
- Review [Examples](../examples/)
- Read [Security Best Practices](./SECURITY.md)
