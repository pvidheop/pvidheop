# Pvidheop Player - Complete Documentation

Professional HTML5 video and audio player with Font Awesome icons and comprehensive controls.

## Features

### Video Player Features

- **Modern UI**: Beautiful, responsive player interface with Font Awesome icons
- **Full Screen**: Native full-screen support
- **Picture-in-Picture**: Multi-window playback capability
- **Quality Selection**: Adaptive bitrate selection
- **Keyboard Shortcuts**: Full keyboard control
- **Subtitle Support**: Multiple subtitle track support
- **Playback Speed**: Variable playback speed control (0.5x to 2x)
- **Volume Control**: Advanced volume management with visual feedback
- **Progress Bar**: Interactive progress bar with hover preview
- **Time Display**: Current time and total duration display

### Audio Player Features

- **Modern UI**: Gradient background with professional design
- **Playback Controls**: Play, pause, and seek controls
- **Volume Control**: Full volume management
- **Progress Bar**: Interactive progress tracking
- **Playback Speed**: Variable speed control
- **Time Display**: Current time and total duration
- **Responsive Design**: Works on all screen sizes

## Installation

### Include Font Awesome

The player automatically includes Font Awesome from CDN. No additional setup required.

```html
<!-- Font Awesome is loaded automatically by the player -->
```

## Basic Usage

### Video Player

```php
<?php
use Pvidheop\Pvidheop;

$pvidheop = Pvidheop::init();

// Register video
$pvidheop->registerMedia(
    'video-001',
    '/var/media/videos/movie.mp4',
    'video',
    ['title' => 'My Video'],
    'public'
);

// Render player
echo $pvidheop->renderVideo('video-001');
?>
```

### Audio Player

```php
<?php
use Pvidheop\Pvidheop;

$pvidheop = Pvidheop::init();

// Register audio
$pvidheop->registerMedia(
    'audio-001',
    '/var/media/audio/song.mp3',
    'audio',
    ['title' => 'My Song'],
    'public'
);

// Render player
echo $pvidheop->renderAudio('audio-001');
?>
```

## Player Options

### Available Options

```php
$options = [
    'width' => '100%',              // Player width
    'height' => '600px',            // Player height (video only)
    'autoplay' => false,            // Auto-play on load
    'controls' => true,             // Show controls
    'muted' => false,               // Mute on load
    'loop' => false,                // Loop playback
    'preload' => 'metadata',        // Preload strategy
    'poster' => '',                 // Poster image (video only)
    'playbackRate' => 1.0,          // Initial playback speed
    'volume' => 1.0,                // Initial volume (0-1)
    'quality' => 'auto',            // Quality selection
    'fullscreen' => true,           // Enable fullscreen (video only)
    'pip' => true,                  // Picture in Picture (video only)
    'keyboard' => true,             // Keyboard shortcuts
    'contextMenu' => true,          // Context menu
];
```

### Custom Options

```php
<?php
$pvidheop->renderVideo('video-001', [
    'width' => '800px',
    'height' => '450px',
    'autoplay' => true,
    'controls' => true,
    'poster' => '/images/poster.jpg',
    'volume' => 0.8,
]);
?>
```

## Keyboard Shortcuts

| Key | Action |
|-----|--------|
| **Space** | Play/Pause |
| **F** | Toggle Fullscreen |
| **M** | Toggle Mute |
| **← Arrow** | Seek backward 5s |
| **→ Arrow** | Seek forward 5s |
| **↑ Arrow** | Increase volume |
| **↓ Arrow** | Decrease volume |
| **>** | Increase playback speed |
| **<** | Decrease playback speed |

## Player Controls

### Video Player Controls

The video player includes the following controls:

#### Play/Pause Button
- **Icon**: <i class="fas fa-play"></i> / <i class="fas fa-pause"></i>
- **Function**: Toggle between play and pause states
- **Keyboard**: Space

#### Volume Control
- **Icon**: <i class="fas fa-volume-high"></i> / <i class="fas fa-volume-low"></i> / <i class="fas fa-volume-xmark"></i>
- **Function**: Mute/unmute and adjust volume
- **Slider**: Visual volume adjustment

#### Time Display
- **Format**: `MM:SS / MM:SS`
- **Function**: Shows current time and total duration

#### Playback Speed
- **Icon**: <i class="fas fa-gauge"></i>
- **Options**: 0.5x, 0.75x, 1x (Normal), 1.25x, 1.5x, 2x
- **Function**: Adjust playback speed

#### Picture in Picture
- **Icon**: <i class="fas fa-window-restore"></i>
- **Function**: Enable floating window playback
- **Support**: Modern browsers only

#### Fullscreen
- **Icon**: <i class="fas fa-expand"></i> / <i class="fas fa-compress"></i>
- **Function**: Toggle fullscreen mode

### Audio Player Controls

The audio player includes:

- Play/Pause button
- Volume control with slider
- Progress bar with time display
- Playback speed selector
- Responsive design for mobile

## Secure Playback

### Token-Based Access

```php
<?php
// Generate access token
$token = $pvidheop->generateToken('video-001', 3600);

// Render player with token
echo $pvidheop->renderVideo('video-001', [], $token);
?>
```

### Signed URLs

```php
<?php
// Generate signed URL
$signedUrl = $pvidheop->generateSignedUrl(
    'https://example.com/stream/video-001',
    'video-001',
    3600
);

// Use in player
echo $pvidheop->renderVideo('video-001', [
    'src' => $signedUrl,
]);
?>
```

## JavaScript API

### Initialize Player Manually

```javascript
// Initialize video player
const player = new PvidheopPlayer('player-id', {
    autoplay: false,
    controls: true,
    muted: false,
    loop: false,
    volume: 1.0,
    playbackRate: 1.0,
    keyboard: true,
});

// Initialize audio player
const audioPlayer = new PvidheopAudioPlayer('audio-player-id', {
    autoplay: false,
    controls: true,
    volume: 1.0,
});
```

### Player Methods

```javascript
// Playback control
player.play();
player.pause();
player.togglePlay();

// Time control
player.getCurrentTime();           // Get current time
player.setCurrentTime(30);         // Seek to 30 seconds
player.getDuration();              // Get total duration

// Volume control
player.getVolume();                // Get current volume (0-1)
player.setVolume(0.5);             // Set volume to 50%
player.toggleMute();               // Toggle mute
player.isMuted();                  // Check if muted

// Playback rate
player.setPlaybackRate(1.5);       // Set speed to 1.5x

// State
player.isPlaying();                // Check if playing
```

## Styling

### Custom CSS

```css
/* Override default styles */
.pvidheop-wrapper {
    border-radius: 8px;
    overflow: hidden;
}

.pvidheop-controls {
    background: linear-gradient(to top, rgba(0,0,0,0.9), transparent);
}

.pvidheop-button:hover {
    background: rgba(255,255,255,0.2);
}

.pvidheop-progress-fill {
    background: linear-gradient(90deg, #e74c3c, #c0392b);
}
```

### Responsive Design

The player is fully responsive and adapts to all screen sizes:

```php
<?php
// Mobile-friendly player
echo $pvidheop->renderVideo('video-001', [
    'width' => '100%',
    'height' => 'auto',
    'poster' => '/images/poster-mobile.jpg',
]);
?>
```

## Accessibility

### ARIA Labels

All controls include proper ARIA labels for screen readers:

- Play/Pause button
- Volume control
- Fullscreen button
- Speed selector
- Progress bar

### Keyboard Navigation

- Tab through controls
- Enter/Space to activate buttons
- Arrow keys for seeking and volume
- Escape to exit fullscreen

## Browser Support

| Browser | Support | Notes |
|---------|---------|-------|
| Chrome | ✅ Full | All features supported |
| Firefox | ✅ Full | All features supported |
| Safari | ✅ Full | All features supported |
| Edge | ✅ Full | All features supported |
| iOS Safari | ✅ Full | Touch controls |
| Android Chrome | ✅ Full | Touch controls |

## Performance

### Optimization Tips

1. **Preload Strategy**: Use `preload="metadata"` for faster playback start
2. **Poster Image**: Provide a poster image to improve perceived performance
3. **Chunk Size**: Configure chunk size based on network conditions
4. **Caching**: Enable browser caching for media files

```php
<?php
$pvidheop->renderVideo('video-001', [
    'preload' => 'metadata',
    'poster' => '/images/poster.jpg',
]);
?>
```

## Events

### Player Events

The player emits standard HTML5 media events:

```javascript
const video = document.getElementById('player-id-video');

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
```

## Troubleshooting

### Player Not Loading

1. Check that Font Awesome CDN is accessible
2. Verify media file path is correct
3. Check browser console for errors
4. Ensure JavaScript is enabled

### Controls Not Showing

1. Verify `controls: true` option is set
2. Check CSS is not being overridden
3. Ensure Font Awesome icons are loading
4. Check z-index conflicts with other elements

### Playback Issues

1. Verify media format is supported
2. Check CORS headers if streaming from CDN
3. Test with different browser
4. Check network tab for failed requests

## Advanced Usage

### Custom Player Initialization

```php
<?php
// Create custom player instance
$player = $pvidheop->getPlayer();
$player->setOption('width', '1280px');
$player->setOption('height', '720px');
$player->setOption('autoplay', true);

echo $player->renderVideo('video-001');
?>
```

### Multiple Players

```php
<?php
// Render multiple players on same page
echo $pvidheop->renderVideo('video-001', ['width' => '50%']);
echo $pvidheop->renderVideo('video-002', ['width' => '50%']);
echo $pvidheop->renderAudio('audio-001', ['width' => '100%']);
?>
```

## Best Practices

1. **Always provide a poster image** for better UX
2. **Use appropriate preload strategy** for your use case
3. **Test on multiple browsers** for compatibility
4. **Optimize media files** for web delivery
5. **Use HTTPS** for secure streaming
6. **Implement proper error handling** for failed playback
7. **Monitor playback metrics** for performance analysis

## Support

For issues or questions, refer to the main [documentation](./README.md) or check the [examples](../examples/).
