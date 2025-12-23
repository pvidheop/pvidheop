<?php

namespace Pvidheop\Config;

use Pvidheop\Exceptions\PvidheopException;

/**
 * Configuration manager for Pvidheop library
 * 
 * Handles all configuration settings for streaming, processing,
 * security, and media management.
 */
class Config
{
    /**
     * Configuration storage
     */
    private static array $config = [];

    /**
     * Default configuration values
     */
    private static array $defaults = [
        // Streaming configuration
        'streaming' => [
            'chunk_size' => 1024 * 1024, // 1MB chunks
            'buffer_size' => 8192,
            'timeout' => 30,
            'enable_range_requests' => true,
            'enable_hls' => true,
            'enable_dash' => true,
            'hls_segment_duration' => 10,
            'dash_segment_duration' => 10,
        ],
        
        // Processing configuration
        'processing' => [
            'ffmpeg_path' => '/usr/bin/ffmpeg',
            'ffprobe_path' => '/usr/bin/ffprobe',
            'enable_auto_conversion' => true,
            'resolutions' => [240, 360, 480, 720, 1080],
            'thumbnail_count' => 10,
            'thumbnail_width' => 160,
            'thumbnail_height' => 90,
            'max_processing_time' => 3600,
        ],
        
        // Security configuration
        'security' => [
            'enable_token_auth' => true,
            'token_expiry' => 3600,
            'enable_anti_hotlink' => true,
            'allowed_domains' => [],
            'enable_signed_urls' => true,
            'signature_algorithm' => 'sha256',
            'enable_watermark' => false,
        ],
        
        // Media configuration
        'media' => [
            'storage_path' => '/var/media',
            'temp_path' => '/tmp/pvidheop',
            'max_file_size' => 10 * 1024 * 1024 * 1024, // 10GB
            'allowed_video_formats' => ['mp4', 'mkv', 'avi', 'webm', 'mov', 'flv'],
            'allowed_audio_formats' => ['mp3', 'wav', 'aac', 'flac', 'm4a', 'ogg'],
        ],
        
        // API configuration
        'api' => [
            'enable_api' => true,
            'api_prefix' => '/pvidheop/api',
            'api_version' => 'v1',
            'rate_limit' => 1000,
            'rate_limit_window' => 3600,
        ],
        
        // Logging configuration
        'logging' => [
            'enabled' => true,
            'level' => 'info',
            'path' => '/var/log/pvidheop',
        ],
    ];

    /**
     * Initialize configuration with custom values
     */
    public static function init(array $config = []): void
    {
        self::$config = array_replace_recursive(self::$defaults, $config);
    }

    /**
     * Get configuration value
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        if (empty(self::$config)) {
            self::init();
        }

        $keys = explode('.', $key);
        $value = self::$config;

        foreach ($keys as $k) {
            if (is_array($value) && array_key_exists($k, $value)) {
                $value = $value[$k];
            } else {
                return $default;
            }
        }

        return $value;
    }

    /**
     * Set configuration value
     */
    public static function set(string $key, mixed $value): void
    {
        if (empty(self::$config)) {
            self::init();
        }

        $keys = explode('.', $key);
        $config = &self::$config;

        foreach ($keys as $k) {
            if (!isset($config[$k])) {
                $config[$k] = [];
            }
            $config = &$config[$k];
        }

        $config = $value;
    }

    /**
     * Get all configuration
     */
    public static function all(): array
    {
        if (empty(self::$config)) {
            self::init();
        }
        return self::$config;
    }

    /**
     * Get default configuration
     */
    public static function defaults(): array
    {
        return self::$defaults;
    }

    /**
     * Reset to defaults
     */
    public static function reset(): void
    {
        self::$config = [];
    }
}
