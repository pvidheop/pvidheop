<?php

namespace Pvidheop\Player;

use Pvidheop\Config\Config;
use Pvidheop\Exceptions\PvidheopException;
use Pvidheop\Media\MediaManager;
use Pvidheop\Security\TokenManager;
use Pvidheop\Utils\Logger;

/**
 * Player
 * 
 * Main player class for rendering embedded video and audio players
 * with comprehensive JavaScript API and UI controls.
 * 
 * Features Font Awesome icons for professional UI controls.
 */
class Player
{
    private MediaManager $mediaManager;
    private TokenManager $tokenManager;
    private Logger $logger;
    private string $playerId;
    private array $options;

    /**
     * Constructor
     */
    public function __construct(
        MediaManager $mediaManager = null,
        TokenManager $tokenManager = null,
        array $options = []
    ) {
        $this->mediaManager = $mediaManager ?? new MediaManager();
        $this->tokenManager = $tokenManager ?? new TokenManager();
        $this->logger = new Logger();
        $this->playerId = 'pvidheop-player-' . uniqid();
        $this->options = array_merge($this->getDefaultOptions(), $options);
    }

    /**
     * Render video player
     */
    public function renderVideo(
        string $mediaId,
        array $playerOptions = [],
        ?string $token = null
    ): string {
        $media = $this->mediaManager->getMedia($mediaId);
        if (!$media) {
            throw new PvidheopException(
                "Media with ID '{$mediaId}' not found",
                PvidheopException::MEDIA_ERROR
            );
        }

        $options = array_merge($this->options, $playerOptions);
        $streamUrl = $this->buildStreamUrl($mediaId, $token);

        $this->logger->info("Rendering video player", [
            'media_id' => $mediaId,
            'player_id' => $this->playerId,
        ]);

        return $this->generateVideoPlayerHTML($streamUrl, $options, $mediaId);
    }

    /**
     * Render audio player
     */
    public function renderAudio(
        string $mediaId,
        array $playerOptions = [],
        ?string $token = null
    ): string {
        $media = $this->mediaManager->getMedia($mediaId);
        if (!$media) {
            throw new PvidheopException(
                "Media with ID '{$mediaId}' not found",
                PvidheopException::MEDIA_ERROR
            );
        }

        $options = array_merge($this->options, $playerOptions);
        $streamUrl = $this->buildStreamUrl($mediaId, $token);

        $this->logger->info("Rendering audio player", [
            'media_id' => $mediaId,
            'player_id' => $this->playerId,
        ]);

        return $this->generateAudioPlayerHTML($streamUrl, $options, $mediaId);
    }

    /**
     * Generate video player HTML with Font Awesome icons
     */
    private function generateVideoPlayerHTML(string $streamUrl, array $options, string $mediaId): string
    {
        $playerId = $this->playerId;
        $width = $options['width'] ?? '100%';
        $height = $options['height'] ?? '600px';
        $poster = $options['poster'] ?? '';
        $posterAttr = $poster ? "poster=\"{$poster}\"" : '';
        $autoplay = $options['autoplay'] ? 'autoplay' : '';
        $controls = $options['controls'] ? 'controls' : '';
        $muted = $options['muted'] ? 'muted' : '';
        $preload = $options['preload'] ?? 'metadata';

        $html = <<<HTML
<!-- Pvidheop Video Player -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<div id="{$playerId}" class="pvidheop-player-container" style="width: {$width}; height: {$height}; max-width: 100%;">
    <video 
        id="{$playerId}-video"
        class="pvidheop-video-player"
        style="width: 100%; height: 100%; display: block;"
        {$autoplay}
        {$muted}
        preload="{$preload}"
        {$posterAttr}
    >
        <source src="{$streamUrl}" type="video/mp4">
        Your browser does not support the video tag.
    </video>
</div>

<style>
.pvidheop-wrapper {
    position: relative;
    width: 100%;
    height: 100%;
    background: #000;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
}

.pvidheop-controls {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    background: linear-gradient(to top, rgba(0,0,0,0.8), transparent);
    padding: 20px 15px 15px;
    display: flex;
    flex-direction: column;
    gap: 10px;
    opacity: 0;
    transition: opacity 0.3s ease;
    z-index: 100;
}

.pvidheop-wrapper:hover .pvidheop-controls {
    opacity: 1;
}

.pvidheop-progress {
    width: 100%;
    height: 5px;
    background: rgba(255,255,255,0.2);
    border-radius: 2.5px;
    cursor: pointer;
    position: relative;
    transition: height 0.2s;
}

.pvidheop-progress:hover {
    height: 8px;
}

.pvidheop-progress-fill {
    height: 100%;
    background: linear-gradient(90deg, #e74c3c, #c0392b);
    border-radius: 2.5px;
    width: 0%;
    transition: width 0.1s;
}

.pvidheop-control-buttons {
    display: flex;
    align-items: center;
    justify-content: space-between;
    color: #fff;
    font-size: 14px;
    gap: 15px;
}

.pvidheop-button {
    background: none;
    border: none;
    color: #fff;
    cursor: pointer;
    font-size: 16px;
    padding: 8px;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 4px;
}

.pvidheop-button:hover {
    background: rgba(255,255,255,0.1);
    transform: scale(1.15);
}

.pvidheop-button:active {
    transform: scale(0.95);
}

.pvidheop-time {
    font-size: 12px;
    font-variant-numeric: tabular-nums;
    min-width: 80px;
}

.pvidheop-left-controls,
.pvidheop-right-controls {
    display: flex;
    align-items: center;
    gap: 10px;
}

.pvidheop-volume-control {
    display: flex;
    align-items: center;
    gap: 8px;
}

.pvidheop-volume-slider {
    width: 80px;
    cursor: pointer;
}

.pvidheop-menu {
    position: absolute;
    bottom: 50px;
    background: rgba(0,0,0,0.95);
    border-radius: 5px;
    min-width: 120px;
    display: none;
    z-index: 102;
    border: 1px solid rgba(255,255,255,0.1);
}

.pvidheop-menu-item {
    padding: 10px 15px;
    cursor: pointer;
    transition: background 0.2s ease;
    font-size: 13px;
    border-bottom: 1px solid rgba(255,255,255,0.05);
}

.pvidheop-menu-item:last-child {
    border-bottom: none;
}

.pvidheop-menu-item:hover {
    background: rgba(255,255,255,0.15);
}

.pvidheop-preview {
    position: absolute;
    bottom: 15px;
    background: rgba(0,0,0,0.9);
    color: #fff;
    padding: 6px 10px;
    border-radius: 3px;
    font-size: 12px;
    pointer-events: none;
    display: none;
    white-space: nowrap;
    z-index: 101;
    border: 1px solid rgba(255,255,255,0.2);
}

@media (max-width: 600px) {
    .pvidheop-controls {
        padding: 15px 10px 10px;
    }

    .pvidheop-button {
        font-size: 14px;
        padding: 6px;
    }

    .pvidheop-volume-slider {
        width: 60px;
    }

    .pvidheop-time {
        font-size: 11px;
    }
}
</style>

<script>
// Initialize player when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    if (typeof PvidheopPlayer !== 'undefined') {
        new PvidheopPlayer('{$playerId}', {
            autoplay: {$this->boolToJs($options['autoplay'])},
            controls: {$this->boolToJs($options['controls'])},
            muted: {$this->boolToJs($options['muted'])},
            loop: {$this->boolToJs($options['loop'])},
            preload: '{$preload}',
            volume: {$options['volume']},
            playbackRate: {$options['playbackRate']},
            keyboard: {$this->boolToJs($options['keyboard'])},
        });
    }
});
</script>
HTML;

        return $html;
    }

    /**
     * Generate audio player HTML with Font Awesome icons
     */
    private function generateAudioPlayerHTML(string $streamUrl, array $options, string $mediaId): string
    {
        $playerId = $this->playerId;
        $width = $options['width'] ?? '100%';
        $autoplay = $options['autoplay'] ? 'autoplay' : '';
        $muted = $options['muted'] ? 'muted' : '';
        $preload = $options['preload'] ?? 'metadata';

        $html = <<<HTML
<!-- Pvidheop Audio Player -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<div id="{$playerId}" class="pvidheop-audio-player-container" style="width: {$width};">
    <audio 
        id="{$playerId}-audio"
        class="pvidheop-audio-player"
        {$autoplay}
        {$muted}
        preload="{$preload}"
    >
        <source src="{$streamUrl}" type="audio/mpeg">
        Your browser does not support the audio element.
    </audio>
</div>

<style>
.pvidheop-audio-player-container {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 8px;
    padding: 20px;
    box-shadow: 0 8px 32px rgba(0,0,0,0.2);
}

.pvidheop-audio-wrapper {
    position: relative;
    width: 100%;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
}

.pvidheop-audio-controls {
    display: flex;
    align-items: center;
    gap: 15px;
    color: #fff;
}

.pvidheop-audio-progress {
    flex: 1;
    height: 6px;
    background: rgba(255,255,255,0.2);
    border-radius: 3px;
    cursor: pointer;
    position: relative;
}

.pvidheop-audio-progress-fill {
    height: 100%;
    background: #fff;
    border-radius: 3px;
    width: 0%;
    transition: width 0.1s;
}

.pvidheop-audio-time {
    font-size: 12px;
    font-variant-numeric: tabular-nums;
    min-width: 80px;
}

.pvidheop-audio-button {
    background: rgba(255,255,255,0.2);
    border: none;
    color: #fff;
    cursor: pointer;
    font-size: 16px;
    padding: 8px 12px;
    border-radius: 4px;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    justify-content: center;
}

.pvidheop-audio-button:hover {
    background: rgba(255,255,255,0.3);
    transform: scale(1.1);
}

.pvidheop-audio-button:active {
    transform: scale(0.95);
}

@media (max-width: 600px) {
    .pvidheop-audio-player-container {
        padding: 15px;
    }

    .pvidheop-audio-controls {
        gap: 10px;
    }

    .pvidheop-audio-button {
        padding: 6px 10px;
        font-size: 14px;
    }
}
</style>

<script>
// Initialize audio player when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    if (typeof PvidheopAudioPlayer !== 'undefined') {
        new PvidheopAudioPlayer('{$playerId}', {
            autoplay: {$this->boolToJs($options['autoplay'])},
            controls: {$this->boolToJs($options['controls'])},
            muted: {$this->boolToJs($options['muted'])},
            loop: {$this->boolToJs($options['loop'])},
            preload: '{$preload}',
            volume: {$options['volume']},
            playbackRate: {$options['playbackRate']},
            keyboard: {$this->boolToJs($options['keyboard'])},
        });
    }
});
</script>
HTML;

        return $html;
    }

    /**
     * Build stream URL
     */
    private function buildStreamUrl(string $mediaId, ?string $token = null): string
    {
        $baseUrl = Config::get('api.api_prefix', '/pvidheop/api');
        $url = "{$baseUrl}/stream/{$mediaId}";

        if ($token) {
            $url .= "?token={$token}";
        }

        return $url;
    }

    /**
     * Get default player options
     */
    private function getDefaultOptions(): array
    {
        return [
            'width' => '100%',
            'height' => '600px',
            'autoplay' => false,
            'controls' => true,
            'muted' => false,
            'loop' => false,
            'preload' => 'metadata',
            'poster' => '',
            'playbackRate' => 1.0,
            'volume' => 1.0,
            'quality' => 'auto',
            'fullscreen' => true,
            'pip' => true, // Picture in Picture
            'keyboard' => true,
            'contextMenu' => true,
        ];
    }

    /**
     * Convert boolean to JavaScript
     */
    private function boolToJs(bool $value): string
    {
        return $value ? 'true' : 'false';
    }

    /**
     * Set player option
     */
    public function setOption(string $key, mixed $value): self
    {
        $this->options[$key] = $value;
        return $this;
    }

    /**
     * Get player option
     */
    public function getOption(string $key, mixed $default = null): mixed
    {
        return $this->options[$key] ?? $default;
    }

    /**
     * Get player ID
     */
    public function getPlayerId(): string
    {
        return $this->playerId;
    }
}
