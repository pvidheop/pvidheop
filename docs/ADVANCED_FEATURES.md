# Pvidheop - Advanced Features Documentation

Complete guide to advanced features including analytics, watermarking, WebRTC, and persistence.

## Table of Contents

1. [Analytics Engine](#analytics-engine)
2. [Watermark System](#watermark-system)
3. [WebRTC Streaming](#webrtc-streaming)
4. [Playback Persistence](#playback-persistence)
5. [Animations](#animations)

## Analytics Engine

### Overview

The Analytics Engine provides comprehensive tracking and reporting of playback statistics, user behavior, and content performance.

### Features

- **Playback Tracking**: Track play, pause, seek, and completion events
- **User Analytics**: Monitor user behavior and engagement
- **Quality Metrics**: Track quality selection and performance
- **Dashboard**: Real-time analytics dashboard with charts
- **Export**: Export data as JSON or CSV

### Usage

```php
<?php
use Pvidheop\Analytics\AnalyticsEngine;

$analytics = new AnalyticsEngine('/tmp/pvidheop_analytics.json');

// Track events
$analytics->trackPlay('video-001', 'user-123', 0);
$analytics->trackPause('video-001', 'user-123', 45.5);
$analytics->trackSeek('video-001', 'user-123', 45.5, 120);
$analytics->trackCompletion('video-001', 'user-123', 3600);
$analytics->trackQualityChange('video-001', 'user-123', '720p');

// Get statistics
$mediaStats = $analytics->getMediaStats('video-001');
$userStats = $analytics->getUserStats('user-123');
$dashboardData = $analytics->getDashboardData();

// Export data
$json = $analytics->exportJSON();
$csv = $analytics->exportCSV();
?>
```

### Dashboard

Access the analytics dashboard at `/src/Analytics/dashboard.html`:

- **Real-time Statistics**: Total plays, completions, unique users, watch time
- **Quality Distribution**: Pie chart of quality selection
- **Hourly Distribution**: Line chart of playback activity
- **Top Content**: Table of most popular media
- **Export Options**: Download data as JSON or CSV

### API Endpoints

```bash
# Get media statistics
GET /api/analytics/media/{media_id}

# Get user statistics
GET /api/analytics/user/{user_id}

# Get dashboard data
GET /api/analytics/dashboard

# Export analytics
GET /api/analytics/export?format=json|csv
```

## Watermark System

### Overview

The Watermark Engine provides multiple watermarking options to protect content from unauthorized use and distribution.

### Features

- **Text Watermarks**: Static and animated text overlays
- **Image Watermarks**: PNG/JPG watermark overlays
- **Dynamic Watermarks**: User-specific watermarks with metadata
- **Animated Watermarks**: Fade, scroll, bounce, rotate animations
- **Customizable Positioning**: Multiple position options
- **Opacity Control**: Adjustable transparency

### Usage

```php
<?php
use Pvidheop\Watermark\WatermarkEngine;

$watermark = new WatermarkEngine('/usr/bin/ffmpeg');

// Add text watermark
$watermark->addTextWatermark(
    '/path/to/video.mp4',
    '/path/to/watermarked.mp4',
    'Copyright © 2024',
    [
        'position' => 'bottom-right',
        'font_size' => 24,
        'font_color' => 'white',
        'opacity' => 0.7,
    ]
);

// Add image watermark
$watermark->addImageWatermark(
    '/path/to/video.mp4',
    '/path/to/logo.png',
    '/path/to/watermarked.mp4',
    [
        'position' => 'top-right',
        'scale' => 0.15,
        'opacity' => 0.8,
    ]
);

// Add animated watermark
$watermark->addAnimatedWatermark(
    '/path/to/video.mp4',
    '/path/to/watermarked.mp4',
    'Confidential',
    [
        'animation' => 'fade', // fade, scroll, bounce, rotate
        'duration' => 5,
        'position' => 'center',
    ]
);

// Add dynamic user watermark
$watermark->addDynamicWatermark(
    '/path/to/video.mp4',
    '/path/to/watermarked.mp4',
    [
        'name' => 'John Doe',
        'id' => 'user-123',
    ],
    [
        'position' => 'top-right',
        'font_size' => 20,
    ]
);

// Generate watermark image
$watermark->generateWatermarkImage(
    'My Watermark',
    '/path/to/watermark.png',
    [
        'width' => 400,
        'height' => 100,
        'background_color' => '#000000',
        'text_color' => '#FFFFFF',
        'font_size' => 30,
    ]
);
?>
```

### Positions

- `top-left`: Upper left corner
- `top-right`: Upper right corner
- `bottom-left`: Lower left corner
- `bottom-right`: Lower right corner
- `center`: Center of video

### Animations

- `fade`: Fade in and out
- `scroll`: Scroll across video
- `bounce`: Bouncing motion
- `rotate`: Rotation animation

## WebRTC Streaming

### Overview

WebRTC streaming enables low-latency live streaming with peer-to-peer connections for real-time communication.

### Features

- **Low Latency**: Sub-second latency for live streams
- **Peer-to-Peer**: Direct connections between peers
- **Adaptive Bitrate**: Automatic quality adjustment
- **ICE Candidates**: NAT traversal support
- **Statistics**: Real-time connection metrics
- **Multiple Codecs**: VP8, VP9, H.264 support

### Usage

```php
<?php
use Pvidheop\WebRTC\WebRTCStream;

$webrtc = new WebRTCStream();

// Create stream
$stream = $webrtc->createStream('stream-001', [
    'codec' => 'vp9',
    'bitrate' => 2500,
    'framerate' => 30,
    'resolution' => '1280x720',
]);

// Start streaming
$webrtc->startStream('stream-001');

// Add peer
$sdpAnswer = $webrtc->addPeer('stream-001', 'peer-001', $sdpOffer);

// Add ICE candidate
$webrtc->addICECandidate('peer-001', $iceCandidate);

// Update stats
$webrtc->updateStreamStats('stream-001', [
    'bytes_sent' => 1024000,
    'packets_sent' => 5000,
]);

// Get info
$streamInfo = $webrtc->getStreamInfo('stream-001');
$peerInfo = $webrtc->getPeerInfo('peer-001');

// Stop streaming
$webrtc->stopStream('stream-001');
?>
```

### JavaScript Client

```javascript
// Initialize WebRTC client
const client = new PvidheopWebRTCClient({
    signalingServer: 'ws://localhost:8080',
    video: true,
    audio: true,
});

// Initialize
await client.init();

// Create offer
await client.createOffer('peer-001');

// Listen for events
client.on('track:received', (data) => {
    console.log('Received track:', data.track.kind);
    // Attach stream to video element
    document.getElementById('video').srcObject = data.stream;
});

client.on('stats:updated', (data) => {
    console.log('Stats:', data.stats);
});

// Mute/unmute
client.muteAudio(true);
client.muteVideo(false);

// Close
client.close();
```

## Playback Persistence

### Overview

Playback persistence automatically saves and restores playback state, allowing users to resume watching from where they left off.

### Features

- **Automatic Saving**: Saves state every 5 seconds
- **localStorage Support**: Browser-based persistence
- **Restore on Load**: Automatically resumes playback
- **Volume Persistence**: Saves volume level
- **Playback Rate**: Saves speed preference
- **Current Time**: Saves exact position

### Usage

```php
<?php
// Use enhanced player with persistence
echo $pvidheop->renderVideo('video-001', [
    'persistPlayback' => true,
    'mediaId' => 'video-001', // Required for persistence
]);
?>
```

### JavaScript

```javascript
// Initialize with persistence
const player = new PvidheopEnhancedPlayer('player-id', {
    mediaId: 'video-001',
    persistPlayback: true,
});

// Manual save
player.savePlaybackState();

// Manual restore
player.restorePlaybackState();

// Clear saved state
player.clearPlaybackState();
```

### Storage Format

Playback state is stored as JSON in localStorage:

```json
{
    "currentTime": 125.5,
    "volume": 0.8,
    "playbackRate": 1.25,
    "timestamp": 1705315800000
}
```

## Animations

### Overview

Comprehensive animation system for smooth, professional player interactions.

### Features

- **Fade Animations**: Smooth opacity transitions
- **Slide Animations**: Directional movement
- **Scale Animations**: Size transitions
- **Rotation Animations**: Spinning effects
- **Progress Animations**: Progress bar fills
- **Button Animations**: Interactive button effects
- **Menu Animations**: Dropdown menu effects
- **Loading Animations**: Loading indicators
- **Notification Animations**: Toast notifications

### CSS Classes

```html
<!-- Fade animations -->
<div class="animate-fade-in">Content</div>
<div class="animate-fade-out">Content</div>

<!-- Slide animations -->
<div class="animate-slide-up">Content</div>
<div class="animate-slide-down">Content</div>

<!-- Scale animations -->
<div class="animate-scale-in">Content</div>

<!-- Effects -->
<div class="animate-pulse">Content</div>
<div class="animate-bounce">Content</div>
<div class="animate-spin">Content</div>
```

### Animation Keyframes

```css
/* Fade in animation */
@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

/* Slide up animation */
@keyframes slideInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Scale animation */
@keyframes scaleIn {
    from {
        opacity: 0;
        transform: scale(0.9);
    }
    to {
        opacity: 1;
        transform: scale(1);
    }
}
```

### Player Animations

The enhanced player includes built-in animations for:

- **Control Appearance**: Smooth fade-in when hovering
- **Button Hover**: Scale effect on mouse over
- **Progress Bar**: Smooth width transitions
- **Menu Dropdown**: Slide-down animation
- **Volume Slider**: Smooth transitions

### Performance

Animations use GPU acceleration for smooth performance:

```css
.gpu-accelerated {
    transform: translateZ(0);
    backface-visibility: hidden;
    perspective: 1000px;
}

.will-animate {
    will-change: transform, opacity;
}
```

### Reduced Motion Support

Respects user preferences for reduced motion:

```css
@media (prefers-reduced-motion: reduce) {
    * {
        animation-duration: 0.01ms !important;
        transition-duration: 0.01ms !important;
    }
}
```

## Integration Examples

### Complete Setup

```php
<?php
require_once 'vendor/autoload.php';

use Pvidheop\Pvidheop;
use Pvidheop\Analytics\AnalyticsEngine;
use Pvidheop\Watermark\WatermarkEngine;
use Pvidheop\WebRTC\WebRTCStream;

// Initialize Pvidheop
$pvidheop = Pvidheop::init();

// Initialize advanced modules
$analytics = new AnalyticsEngine();
$watermark = new WatermarkEngine();
$webrtc = new WebRTCStream();

// Register media
$pvidheop->registerMedia('video-001', '/path/to/video.mp4', 'video');

// Add watermark
$watermark->addTextWatermark(
    '/path/to/video.mp4',
    '/path/to/watermarked.mp4',
    'Protected Content'
);

// Render player with persistence
echo $pvidheop->renderVideo('video-001', [
    'persistPlayback' => true,
    'mediaId' => 'video-001',
]);

// Track analytics
$analytics->trackPlay('video-001', 'user-123');
?>
```

### JavaScript Integration

```html
<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="animations.css">
</head>
<body>
    <div id="player"></div>

    <script src="player-enhanced.js"></script>
    <script src="webrtc-client.js"></script>
    <script>
        // Initialize enhanced player with all features
        const player = new PvidheopEnhancedPlayer('player', {
            mediaId: 'video-001',
            persistPlayback: true,
            autoplay: false,
        });

        // Track analytics
        player.on('play', () => {
            // Send analytics event
            fetch('/api/analytics/play', {
                method: 'POST',
                body: JSON.stringify({
                    mediaId: 'video-001',
                    userId: 'user-123',
                })
            });
        });
    </script>
</body>
</html>
```

## Best Practices

### Analytics

- Track meaningful events (play, pause, completion)
- Use consistent user IDs for accurate tracking
- Export data regularly for analysis
- Monitor completion rates for content quality

### Watermarking

- Use watermarks for sensitive content
- Balance visibility with user experience
- Test watermarks on different devices
- Update watermarks periodically

### WebRTC

- Use STUN/TURN servers for NAT traversal
- Monitor connection quality metrics
- Implement fallback to HTTP streaming
- Test with multiple browsers

### Persistence

- Always provide media ID for persistence
- Clear old data periodically
- Respect user privacy preferences
- Test across browsers

### Animations

- Use animations to enhance, not distract
- Respect reduced motion preferences
- Test performance on low-end devices
- Use GPU acceleration for smooth playback

## Troubleshooting

### Analytics Not Recording

- Check storage file permissions
- Verify analytics engine is initialized
- Check browser console for errors
- Ensure events are being called

### Watermark Not Appearing

- Verify FFmpeg is installed
- Check file paths are correct
- Ensure video format is supported
- Check watermark positioning

### WebRTC Connection Issues

- Verify signaling server is running
- Check ICE server configuration
- Test with different browsers
- Monitor connection state changes

### Playback Not Persisting

- Verify localStorage is enabled
- Check mediaId is provided
- Clear browser cache if needed
- Check browser storage quota

### Animations Not Smooth

- Enable GPU acceleration
- Reduce animation complexity
- Test on target devices
- Check for JavaScript errors

## Support

For issues or questions, refer to the main documentation or check the examples.
