<?php

/**
 * Pvidheop - Advanced Player Usage Examples
 * 
 * This file demonstrates advanced player usage including
 * security, custom options, and JavaScript API integration.
 */

require_once __DIR__ . '/../vendor/autoload.php';

use Pvidheop\Pvidheop;
use Pvidheop\Media\MediaManager;
use Pvidheop\Security\TokenManager;

// ============================================================================
// 1. INITIALIZATION
// ============================================================================

$pvidheop = Pvidheop::init([
    'streaming' => [
        'chunk_size' => 2 * 1024 * 1024,
    ],
    'security' => [
        'token_expiry' => 7200,
    ],
]);

// ============================================================================
// 2. REGISTER SAMPLE MEDIA
// ============================================================================

// Register public video
$pvidheop->registerMedia(
    'public-video',
    '/var/media/videos/public.mp4',
    'video',
    [
        'title' => 'Public Video',
        'description' => 'A video available to everyone',
        'duration' => 3600,
    ],
    MediaManager::PRIVACY_PUBLIC
);

// Register protected video
$pvidheop->registerMedia(
    'protected-video',
    '/var/media/videos/protected.mp4',
    'video',
    [
        'title' => 'Protected Video',
        'description' => 'A video that requires authentication',
    ],
    MediaManager::PRIVACY_PROTECTED,
    'user-123'
);

// Register audio
$pvidheop->registerMedia(
    'podcast-001',
    '/var/media/audio/podcast.mp3',
    'audio',
    [
        'title' => 'Podcast Episode 1',
        'artist' => 'Podcast Creator',
        'duration' => 1800,
    ],
    MediaManager::PRIVACY_PUBLIC
);

// ============================================================================
// 3. BASIC PLAYER RENDERING
// ============================================================================

echo "<!-- Basic Video Player -->\n";
echo $pvidheop->renderVideo('public-video');

echo "\n<!-- Basic Audio Player -->\n";
echo $pvidheop->renderAudio('podcast-001');

// ============================================================================
// 4. CUSTOM PLAYER OPTIONS
// ============================================================================

echo "\n<!-- Video Player with Custom Options -->\n";
echo $pvidheop->renderVideo('public-video', [
    'width' => '800px',
    'height' => '450px',
    'autoplay' => false,
    'controls' => true,
    'poster' => '/images/poster.jpg',
    'playbackRate' => 1.0,
    'volume' => 0.8,
]);

echo "\n<!-- Fullscreen Video Player -->\n";
echo $pvidheop->renderVideo('public-video', [
    'width' => '100%',
    'height' => '100vh',
    'autoplay' => true,
    'controls' => true,
    'fullscreen' => true,
]);

echo "\n<!-- Mobile-Optimized Player -->\n";
echo $pvidheop->renderVideo('public-video', [
    'width' => '100%',
    'height' => 'auto',
    'autoplay' => false,
    'controls' => true,
    'preload' => 'metadata',
]);

// ============================================================================
// 5. SECURE PLAYBACK WITH TOKENS
// ============================================================================

// Generate token for protected video
$token = $pvidheop->generateToken('protected-video', 3600);

echo "\n<!-- Protected Video Player with Token -->\n";
echo $pvidheop->renderVideo('protected-video', [
    'width' => '100%',
    'height' => '600px',
    'controls' => true,
], $token);

// ============================================================================
// 6. SIGNED URLS FOR SECURE STREAMING
// ============================================================================

$signedUrl = $pvidheop->generateSignedUrl(
    'https://example.com/stream/public-video',
    'public-video',
    3600
);

echo "\n<!-- Signed URL for Streaming -->\n";
echo "Signed URL: " . $signedUrl . "\n";

// ============================================================================
// 7. MULTIPLE PLAYERS ON SAME PAGE
// ============================================================================

echo "\n<!-- Multiple Players Layout -->\n";
echo "<div style='display: grid; grid-template-columns: 1fr 1fr; gap: 20px;'>\n";
echo "  <div>\n";
echo "    <h3>Video 1</h3>\n";
echo $pvidheop->renderVideo('public-video', ['width' => '100%', 'height' => '300px']);
echo "  </div>\n";
echo "  <div>\n";
echo "    <h3>Audio 1</h3>\n";
echo $pvidheop->renderAudio('podcast-001', ['width' => '100%']);
echo "  </div>\n";
echo "</div>\n";

// ============================================================================
// 8. RESPONSIVE PLAYER
// ============================================================================

echo "\n<!-- Responsive Player with CSS -->\n";
echo <<<HTML
<style>
.player-container {
    position: relative;
    width: 100%;
    padding-bottom: 56.25%; /* 16:9 aspect ratio */
    height: 0;
    overflow: hidden;
}

.player-container > * {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
}
</style>

<div class="player-container">
HTML;
echo $pvidheop->renderVideo('public-video', [
    'width' => '100%',
    'height' => '100%',
    'controls' => true,
]);
echo "</div>\n";

// ============================================================================
// 9. PLAYER WITH JAVASCRIPT API
// ============================================================================

echo "\n<!-- Player with JavaScript API -->\n";
echo <<<HTML
<div id="api-player-container">
HTML;
echo $pvidheop->renderVideo('public-video', [
    'width' => '100%',
    'height' => '600px',
    'controls' => true,
]);
echo <<<HTML
</div>

<script>
// Wait for player to initialize
document.addEventListener('DOMContentLoaded', function() {
    // Access player instance (if exposed)
    // const player = window.pvidheopPlayers['api-player-container'];
    
    // Or use standard HTML5 video API
    const video = document.querySelector('#api-player-container video');
    
    if (video) {
        // Example: Log playback events
        video.addEventListener('play', () => {
            console.log('Video started playing');
        });
        
        video.addEventListener('pause', () => {
            console.log('Video paused');
        });
        
        video.addEventListener('timeupdate', () => {
            console.log('Current time:', video.currentTime);
        });
        
        video.addEventListener('ended', () => {
            console.log('Video ended');
        });
        
        // Example: Control playback
        // video.play();
        // video.pause();
        // video.currentTime = 30;
        // video.volume = 0.5;
        // video.playbackRate = 1.5;
    }
});
</script>
HTML;

// ============================================================================
// 10. PLAYER WITH ANALYTICS
// ============================================================================

echo "\n<!-- Player with Analytics Tracking -->\n";
echo <<<HTML
<div id="analytics-player">
HTML;
echo $pvidheop->renderVideo('public-video', [
    'width' => '100%',
    'height' => '600px',
    'controls' => true,
]);
echo <<<HTML
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const video = document.querySelector('#analytics-player video');
    const analytics = {
        mediaId: 'public-video',
        startTime: new Date(),
        events: []
    };
    
    // Track play events
    video.addEventListener('play', () => {
        analytics.events.push({
            event: 'play',
            timestamp: new Date(),
            currentTime: video.currentTime
        });
    });
    
    // Track pause events
    video.addEventListener('pause', () => {
        analytics.events.push({
            event: 'pause',
            timestamp: new Date(),
            currentTime: video.currentTime
        });
    });
    
    // Track completion
    video.addEventListener('ended', () => {
        analytics.events.push({
            event: 'ended',
            timestamp: new Date(),
            duration: video.duration
        });
        
        // Send analytics to server
        console.log('Analytics:', analytics);
        // fetch('/analytics', { method: 'POST', body: JSON.stringify(analytics) });
    });
    
    // Track seek events
    video.addEventListener('seeking', () => {
        analytics.events.push({
            event: 'seek',
            timestamp: new Date(),
            seekTo: video.currentTime
        });
    });
});
</script>
HTML;

// ============================================================================
// 11. PLAYLIST EXAMPLE
// ============================================================================

echo "\n<!-- Playlist Example -->\n";
$playlist = [
    ['id' => 'video-1', 'title' => 'Video 1'],
    ['id' => 'video-2', 'title' => 'Video 2'],
    ['id' => 'video-3', 'title' => 'Video 3'],
];

echo <<<HTML
<div style="display: flex; gap: 20px;">
    <div style="flex: 1;">
        <div id="playlist-player">
HTML;
echo $pvidheop->renderVideo('public-video', [
    'width' => '100%',
    'height' => '400px',
    'controls' => true,
]);
echo <<<HTML
        </div>
    </div>
    <div style="width: 300px; border: 1px solid #ccc; border-radius: 8px; overflow: hidden;">
        <div style="background: #f5f5f5; padding: 15px; font-weight: bold;">Playlist</div>
        <div id="playlist-items">
HTML;

foreach ($playlist as $item) {
    echo <<<HTML
            <div style="padding: 10px 15px; cursor: pointer; border-bottom: 1px solid #eee; transition: background 0.2s;" 
                 onclick="playVideo('{$item['id']}')">
                {$item['title']}
            </div>
HTML;
}

echo <<<HTML
        </div>
    </div>
</div>

<script>
function playVideo(videoId) {
    console.log('Playing:', videoId);
    // Update player source
    // player.src = '/stream/' + videoId;
    // player.play();
}
</script>
HTML;

// ============================================================================
// 12. FULL PAGE EXAMPLE
// ============================================================================

echo "\n<!-- Full Page Example -->\n";
echo <<<HTML
<!DOCTYPE html>
<html>
<head>
    <title>Pvidheop Player - Full Page Example</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #f5f5f5;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .player-section {
            background: #fff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .player-wrapper {
            position: relative;
            width: 100%;
            padding-bottom: 56.25%;
            height: 0;
            overflow: hidden;
            background: #000;
        }
        
        .player-wrapper > * {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
        }
        
        .video-info {
            padding: 20px;
        }
        
        .video-title {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .video-description {
            color: #666;
            line-height: 1.6;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Pvidheop Player Examples</h1>
        
        <div class="player-section">
            <div class="player-wrapper">
HTML;

echo $pvidheop->renderVideo('public-video', [
    'width' => '100%',
    'height' => '100%',
    'controls' => true,
    'poster' => '/images/poster.jpg',
]);

echo <<<HTML
            </div>
            <div class="video-info">
                <div class="video-title">Public Video</div>
                <div class="video-description">
                    This is a sample video player demonstrating Pvidheop's capabilities
                    with Font Awesome icons and professional controls.
                </div>
            </div>
        </div>
    </div>
</body>
</html>
HTML;
?>
