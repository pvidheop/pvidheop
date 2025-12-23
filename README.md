# Pvidheop - Professional PHP Video & Audio Streaming Library

[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://opensource.org/licenses/MIT)
[![PHP Version](https://img.shields.io/badge/PHP-8.0+-blue.svg)](https://www.php.net/)
[![Composer](https://img.shields.io/badge/Composer-Ready-green.svg)](https://getcomposer.org/)

**Pvidheop** is a professional, production-ready PHP library for audio and video streaming, processing, and management. It provides advanced features for modern platforms with comprehensive streaming capabilities, security controls, and media processing.

## Features

### 🎬 Streaming

- **Progressive Streaming**: HTTP Range request support for efficient streaming
- **HLS Support**: HTTP Live Streaming for adaptive bitrate
- **DASH Support**: Dynamic Adaptive Streaming over HTTP
- **Intelligent Buffering**: Smart buffer management for optimal performance
- **CDN Compatible**: Works seamlessly with CDN services

### 🎥 Video Processing

- **Multi-Resolution Generation**: Automatic generation of 240p, 360p, 480p, 720p, 1080p, and 4K
- **Format Support**: MP4, MKV, AVI, WebM, MOV, FLV
- **Thumbnail Extraction**: Automatic thumbnail generation and sprite sheets
- **Metadata Extraction**: Complete media information extraction
- **Auto-Conversion**: Automatic format conversion when needed

### 🎵 Audio Processing

- **Format Support**: MP3, WAV, AAC, FLAC, M4A, OGG
- **Audio Conversion**: Convert between audio formats
- **Metadata Handling**: ID3 tag support
- **Live Streaming**: Real-time audio streaming capabilities

### 🔐 Security

- **JWT Tokens**: Secure token-based access control
- **Signed URLs**: Cryptographically signed URLs with expiration
- **Anti-Hotlink Protection**: Domain-based access control
- **Rate Limiting**: Built-in rate limiting for API protection
- **Access Control**: Public, private, and protected privacy levels

### 🎮 Player Features

- **Modern UI**: Beautiful, responsive player interface
- **Full Screen**: Native full-screen support
- **Picture-in-Picture**: Multi-window playback
- **Quality Selection**: Adaptive bitrate selection
- **Keyboard Shortcuts**: Full keyboard control
- **Subtitle Support**: Multiple subtitle track support
- **Playback Speed**: Variable playback speed control
- **Volume Control**: Advanced volume management

### 📊 Media Management

- **Media Registry**: Centralized media management
- **Categorization**: Tag and category support
- **Ownership**: User-based ownership tracking
- **Expiration**: Time-based media expiration
- **Search**: Full-text search capabilities

### 🔌 API

- **REST API**: Complete REST API for media management
- **JSON Format**: Standard JSON responses
- **Error Handling**: Comprehensive error reporting
- **Documentation**: Full API documentation included

## Installation

### Requirements

- PHP 8.0 or higher
- Composer
- FFmpeg (optional but recommended)

### Install via Composer

```bash
composer require pvidheop/pvidheop
```

### Verify Installation

```php
<?php
require_once 'vendor/autoload.php';

use Pvidheop\Pvidheop;

echo Pvidheop::version(); // 1.0.0
?>
```

## Quick Start

### Basic Usage

```php
<?php
require_once 'vendor/autoload.php';

use Pvidheop\Pvidheop;
use Pvidheop\Media\MediaManager;

// Initialize Pvidheop
$pvidheop = Pvidheop::init();

// Register a video
$pvidheop->registerMedia(
    'movie-001',
    '/var/media/videos/movie.mp4',
    'video',
    ['title' => 'Amazing Movie'],
    MediaManager::PRIVACY_PUBLIC
);

// Render video player
echo $pvidheop->renderVideo('movie-001');
?>
```

### Streaming with Security

```php
<?php
use Symfony\Component\HttpFoundation\Request;

// Generate access token
$token = $pvidheop->generateToken('movie-001', 3600);

// Render player with token
echo $pvidheop->renderVideo('movie-001', [], $token);

// Stream file with security checks
$request = Request::createFromGlobals();
$response = $pvidheop->stream('/var/media/videos/movie.mp4', $request);
$response->send();
?>
```

### Media Processing

```php
<?php
$processor = $pvidheop->getProcessor();

// Get media information
$info = $processor->getMediaInfo('/var/media/videos/movie.mp4');
echo "Duration: " . $info['duration'] . " seconds";

// Generate 720p version
$processor->generateResolution(
    '/var/media/videos/movie.mp4',
    '/var/media/videos/movie-720p.mp4',
    1280,
    720,
    2500
);

// Extract thumbnail
$processor->extractThumbnail(
    '/var/media/videos/movie.mp4',
    '/var/media/thumbnails/thumb.jpg'
);
?>
```

## Documentation

- **[Installation Guide](./docs/INSTALLATION.md)** - Setup and configuration
- **[Integration Guide](./docs/INTEGRATION.md)** - Complete integration examples
- **[API Documentation](./docs/API.md)** - REST API reference
- **[Examples](./examples/)** - Real-world usage examples

## Architecture

### Core Modules

| Module | Purpose |
|--------|---------|
| **Streaming** | Progressive, HLS, and DASH streaming |
| **Processing** | FFmpeg-based media processing |
| **Security** | Token management and access control |
| **Media** | Media registration and management |
| **Player** | HTML5 player rendering |
| **API** | REST API endpoints |

### Design Principles

- **SOLID Principles**: Clean, maintainable code architecture
- **Modular Design**: Independent, reusable components
- **Exception Handling**: Comprehensive error handling
- **Logging**: Built-in logging for debugging
- **Configuration**: Flexible configuration system

## Configuration

### Default Configuration

```php
$config = [
    'streaming' => [
        'chunk_size' => 1024 * 1024,      // 1MB
        'enable_hls' => true,
        'enable_dash' => true,
    ],
    'processing' => [
        'ffmpeg_path' => '/usr/bin/ffmpeg',
        'resolutions' => [240, 360, 480, 720, 1080],
    ],
    'security' => [
        'enable_token_auth' => true,
        'token_expiry' => 3600,
        'enable_anti_hotlink' => true,
    ],
];

$pvidheop = Pvidheop::init($config);
```

## API Examples

### Register Media

```bash
curl -X POST "https://example.com/pvidheop/api/v1/media" \
  -H "Content-Type: application/json" \
  -d '{
    "mediaId": "video-001",
    "filePath": "/var/media/videos/movie.mp4",
    "type": "video",
    "metadata": {"title": "My Video"},
    "privacy": "public"
  }'
```

### Get Media

```bash
curl -X GET "https://example.com/pvidheop/api/v1/media/video-001"
```

### Generate Token

```bash
curl -X POST "https://example.com/pvidheop/api/v1/media/video-001/token" \
  -H "Content-Type: application/json" \
  -d '{"expiryTime": 3600}'
```

## Performance

- **Efficient Streaming**: Optimized chunk-based streaming
- **Memory Management**: Low memory footprint
- **Caching**: Built-in caching support
- **Scalability**: Designed for high-traffic scenarios

## Security Features

- **Token-Based Access**: JWT tokens for secure access
- **Signed URLs**: Cryptographic URL signing
- **Anti-Hotlink**: Domain-based protection
- **Rate Limiting**: API rate limiting
- **HTTPS Support**: Full HTTPS support

## Browser Support

- Chrome 60+
- Firefox 55+
- Safari 11+
- Edge 79+
- iOS Safari 11+
- Android Chrome 60+

## Requirements

### System Requirements

- PHP 8.0 or higher
- ext-json
- ext-curl
- ext-fileinfo

### Recommended

- FFmpeg 4.0+
- FFprobe 4.0+
- Redis (for caching)
- Nginx or Apache

## Contributing

Contributions are welcome! Please follow the SOLID principles and include tests for new features.

## License

MIT License - see LICENSE file for details

## Support

For issues, questions, or suggestions, please visit the [documentation](./docs/) or open an issue on GitHub.

## Changelog

### Version 1.0.0 (2024-01-15)

- Initial release
- Core streaming functionality
- Video and audio processing
- Security and access control
- REST API
- Player rendering
- Comprehensive documentation

## Roadmap

- [ ] HLS/DASH streaming optimization
- [ ] WebRTC support
- [ ] Advanced analytics
- [ ] Admin dashboard
- [ ] Database integration
- [ ] Webhook support
- [ ] Real-time notifications
- [ ] Advanced watermarking

## Author

**Pvidheop Team**

Professional video and audio streaming solutions for PHP.

---

**Made with ❤️ for developers who care about quality streaming.**
