# Pvidheop - Installation Guide

Professional PHP library for audio and video streaming, processing, and management.

## Requirements

- **PHP**: 8.0 or higher
- **Composer**: Latest version
- **FFmpeg**: For video/audio processing (optional but recommended)
- **FFprobe**: For media information extraction (optional but recommended)

### System Requirements

```bash
# Ubuntu/Debian
sudo apt-get update
sudo apt-get install php8.0-cli php8.0-curl php8.0-json
sudo apt-get install ffmpeg

# CentOS/RHEL
sudo yum install php80-cli php80-curl php80-json
sudo yum install ffmpeg

# macOS
brew install php ffmpeg
```

## Installation via Composer

### 1. Add to your project

```bash
composer require pvidheop/pvidheop
```

### 2. Verify Installation

```php
<?php
require_once 'vendor/autoload.php';

use Pvidheop\Pvidheop;

echo Pvidheop::version(); // Should output: 1.0.0
```

## Configuration

### Basic Configuration

```php
<?php
use Pvidheop\Pvidheop;

$config = [
    'streaming' => [
        'chunk_size' => 1024 * 1024,      // 1MB chunks
        'buffer_size' => 8192,
        'timeout' => 30,
        'enable_range_requests' => true,
        'enable_hls' => true,
        'enable_dash' => true,
    ],
    'processing' => [
        'ffmpeg_path' => '/usr/bin/ffmpeg',
        'ffprobe_path' => '/usr/bin/ffprobe',
        'resolutions' => [240, 360, 480, 720, 1080],
        'thumbnail_count' => 10,
    ],
    'security' => [
        'enable_token_auth' => true,
        'token_expiry' => 3600,
        'enable_anti_hotlink' => true,
        'allowed_domains' => ['example.com', 'app.example.com'],
    ],
    'media' => [
        'storage_path' => '/var/media',
        'temp_path' => '/tmp/pvidheop',
        'max_file_size' => 10 * 1024 * 1024 * 1024, // 10GB
    ],
];

$pvidheop = Pvidheop::init($config);
```

### Environment Variables

Set environment variables for sensitive configuration:

```bash
export JWT_SECRET="your-secret-key"
export FFMPEG_PATH="/usr/bin/ffmpeg"
export FFPROBE_PATH="/usr/bin/ffprobe"
```

## Directory Structure

Create the required directories:

```bash
mkdir -p /var/media/videos
mkdir -p /var/media/audio
mkdir -p /tmp/pvidheop
mkdir -p /var/log/pvidheop

# Set permissions
chmod 755 /var/media
chmod 755 /tmp/pvidheop
chmod 755 /var/log/pvidheop
```

## Verify FFmpeg Installation

```bash
# Check FFmpeg
ffmpeg -version

# Check FFprobe
ffprobe -version

# Or in PHP
<?php
exec('ffmpeg -version', $output);
echo implode("\n", $output);
?>
```

## Quick Start

```php
<?php
require_once 'vendor/autoload.php';

use Pvidheop\Pvidheop;
use Pvidheop\Media\MediaManager;

// Initialize
$pvidheop = Pvidheop::init();

// Register media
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

## Troubleshooting

### FFmpeg Not Found

```bash
# Find FFmpeg location
which ffmpeg
which ffprobe

# Update configuration with correct path
```

### Permission Denied

```bash
# Fix permissions
sudo chown -R www-data:www-data /var/media
sudo chown -R www-data:www-data /tmp/pvidheop
sudo chown -R www-data:www-data /var/log/pvidheop
```

### Memory Issues

Increase PHP memory limit in `php.ini`:

```ini
memory_limit = 512M
```

Or in code:

```php
ini_set('memory_limit', '512M');
```

## Next Steps

- Read the [Integration Guide](./INTEGRATION.md)
- Check [API Documentation](./API.md)
- Review [Examples](../examples/)
