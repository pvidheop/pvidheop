# Pvidheop - Quick Start Guide

Get started with Pvidheop in 5 minutes!

## Installation

```bash
composer require pvidheop/pvidheop
```

## Basic Setup

```php
<?php
require_once 'vendor/autoload.php';

use Pvidheop\Pvidheop;
use Pvidheop\Media\MediaManager;

// Initialize
$pvidheop = Pvidheop::init();

// Register a video
$pvidheop->registerMedia(
    'video-001',
    '/var/media/videos/movie.mp4',
    'video',
    ['title' => 'My Video'],
    MediaManager::PRIVACY_PUBLIC
);

// Render player
echo $pvidheop->renderVideo('video-001');
?>
```

## Common Tasks

### Register Media

```php
<?php
// Video
$pvidheop->registerMedia('video-001', '/path/to/video.mp4', 'video', ['title' => 'Video']);

// Audio
$pvidheop->registerMedia('audio-001', '/path/to/audio.mp3', 'audio', ['title' => 'Audio']);
?>
```

### Render Players

```php
<?php
// Video player
echo $pvidheop->renderVideo('video-001');

// Audio player
echo $pvidheop->renderAudio('audio-001');

// With options
echo $pvidheop->renderVideo('video-001', [
    'width' => '800px',
    'height' => '450px',
    'autoplay' => true,
]);
?>
```

### Secure Access

```php
<?php
// Generate token
$token = $pvidheop->generateToken('video-001', 3600);

// Render with token
echo $pvidheop->renderVideo('video-001', [], $token);

// Generate signed URL
$signedUrl = $pvidheop->generateSignedUrl(
    'https://example.com/stream/video-001',
    'video-001',
    3600
);
?>
```

### Process Media

```php
<?php
$processor = $pvidheop->getProcessor();

// Get info
$info = $processor->getMediaInfo('/path/to/video.mp4');

// Generate resolution
$processor->generateResolution(
    '/path/to/video.mp4',
    '/path/to/video-720p.mp4',
    1280, 720, 2500
);

// Extract thumbnail
$processor->extractThumbnail(
    '/path/to/video.mp4',
    '/path/to/thumb.jpg'
);
?>
```

## Player Controls

The player includes Font Awesome icons for:

- **Play/Pause**: <i class="fas fa-play"></i> / <i class="fas fa-pause"></i>
- **Volume**: <i class="fas fa-volume-high"></i> / <i class="fas fa-volume-xmark"></i>
- **Speed**: <i class="fas fa-gauge"></i>
- **Picture in Picture**: <i class="fas fa-window-restore"></i>
- **Fullscreen**: <i class="fas fa-expand"></i>

## Keyboard Shortcuts

- **Space**: Play/Pause
- **F**: Fullscreen
- **M**: Mute
- **Arrow Keys**: Seek and volume
- **> / <**: Speed control

## Configuration

```php
<?php
$pvidheop = Pvidheop::init([
    'streaming' => [
        'chunk_size' => 1024 * 1024,
        'enable_hls' => true,
    ],
    'security' => [
        'token_expiry' => 3600,
        'enable_anti_hotlink' => true,
    ],
    'processing' => [
        'ffmpeg_path' => '/usr/bin/ffmpeg',
        'resolutions' => [240, 360, 480, 720, 1080],
    ],
]);
?>
```

## API Endpoints

```bash
# Get media
GET /pvidheop/api/v1/media/{id}

# List media
GET /pvidheop/api/v1/media

# Register media
POST /pvidheop/api/v1/media

# Generate token
POST /pvidheop/api/v1/media/{id}/token

# Generate signed URL
POST /pvidheop/api/v1/media/{id}/signed-url
```

## Next Steps

- Read [Installation Guide](./docs/INSTALLATION.md)
- Check [Integration Guide](./docs/INTEGRATION.md)
- Review [Player Documentation](./docs/PLAYER.md)
- Study [Security Best Practices](./docs/SECURITY.md)
- Explore [Examples](./examples/)

## Support

For more information, visit the [full documentation](./docs/).
