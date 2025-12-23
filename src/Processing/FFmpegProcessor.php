<?php

namespace Pvidheop\Processing;

use Pvidheop\Config\Config;
use Pvidheop\Exceptions\ProcessingException;
use Pvidheop\Utils\Logger;
use Symfony\Component\Process\Process;

/**
 * FFmpeg Processor
 * 
 * Handles video and audio processing using FFmpeg, including:
 * - Format conversion
 * - Resolution generation
 * - Thumbnail extraction
 * - Metadata extraction
 */
class FFmpegProcessor
{
    private string $ffmpegPath;
    private string $ffprobePath;
    private Logger $logger;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->ffmpegPath = Config::get('processing.ffmpeg_path', '/usr/bin/ffmpeg');
        $this->ffprobePath = Config::get('processing.ffprobe_path', '/usr/bin/ffprobe');
        $this->logger = new Logger();

        if (!file_exists($this->ffmpegPath)) {
            throw new ProcessingException(
                "FFmpeg not found at: {$this->ffmpegPath}",
                ProcessingException::PROCESSING_ERROR
            );
        }
    }

    /**
     * Extract media information
     */
    public function getMediaInfo(string $filePath): array
    {
        if (!file_exists($filePath)) {
            throw new ProcessingException(
                "File not found: {$filePath}",
                ProcessingException::PROCESSING_ERROR
            );
        }

        $process = new Process([
            $this->ffprobePath,
            '-v', 'error',
            '-show_format',
            '-show_streams',
            '-print_json',
            $filePath,
        ]);

        $process->run();

        if (!$process->isSuccessful()) {
            throw new ProcessingException(
                "Failed to extract media info: " . $process->getErrorOutput(),
                ProcessingException::PROCESSING_ERROR
            );
        }

        $output = json_decode($process->getOutput(), true);

        return [
            'format' => $output['format'] ?? [],
            'streams' => $output['streams'] ?? [],
            'duration' => (float)($output['format']['duration'] ?? 0),
            'bitrate' => (int)($output['format']['bit_rate'] ?? 0),
        ];
    }

    /**
     * Generate video at specific resolution
     */
    public function generateResolution(
        string $inputFile,
        string $outputFile,
        int $width,
        int $height,
        int $bitrate = 2500
    ): bool {
        $this->logger->info("Generating resolution", [
            'input' => basename($inputFile),
            'output' => basename($outputFile),
            'resolution' => "{$width}x{$height}",
            'bitrate' => $bitrate,
        ]);

        $process = new Process([
            $this->ffmpegPath,
            '-i', $inputFile,
            '-vf', "scale={$width}:{$height}:force_original_aspect_ratio=decrease",
            '-c:v', 'libx264',
            '-b:v', "{$bitrate}k",
            '-c:a', 'aac',
            '-b:a', '128k',
            '-preset', 'medium',
            '-y',
            $outputFile,
        ]);

        $process->setTimeout(Config::get('processing.max_processing_time', 3600));
        $process->run();

        if (!$process->isSuccessful()) {
            throw new ProcessingException(
                "Failed to generate resolution: " . $process->getErrorOutput(),
                ProcessingException::PROCESSING_ERROR
            );
        }

        return true;
    }

    /**
     * Extract thumbnail from video
     */
    public function extractThumbnail(
        string $inputFile,
        string $outputFile,
        int $width = 160,
        int $height = 90,
        float $timestamp = 5.0
    ): bool {
        $this->logger->info("Extracting thumbnail", [
            'input' => basename($inputFile),
            'output' => basename($outputFile),
            'timestamp' => $timestamp,
        ]);

        $process = new Process([
            $this->ffmpegPath,
            '-i', $inputFile,
            '-ss', (string)$timestamp,
            '-vf', "scale={$width}:{$height}:force_original_aspect_ratio=decrease",
            '-vframes', '1',
            '-y',
            $outputFile,
        ]);

        $process->setTimeout(30);
        $process->run();

        if (!$process->isSuccessful()) {
            throw new ProcessingException(
                "Failed to extract thumbnail: " . $process->getErrorOutput(),
                ProcessingException::PROCESSING_ERROR
            );
        }

        return true;
    }

    /**
     * Generate thumbnail strip (sprite sheet)
     */
    public function generateThumbnailStrip(
        string $inputFile,
        string $outputFile,
        int $count = 10,
        int $width = 160,
        int $height = 90
    ): bool {
        $this->logger->info("Generating thumbnail strip", [
            'input' => basename($inputFile),
            'count' => $count,
        ]);

        // Get duration
        $info = $this->getMediaInfo($inputFile);
        $duration = $info['duration'];
        $interval = $duration / $count;

        $fps = "1/{$interval}";

        $process = new Process([
            $this->ffmpegPath,
            '-i', $inputFile,
            '-vf', "fps={$fps},scale={$width}:{$height}:force_original_aspect_ratio=decrease,tile={$count}x1",
            '-y',
            $outputFile,
        ]);

        $process->setTimeout(Config::get('processing.max_processing_time', 3600));
        $process->run();

        if (!$process->isSuccessful()) {
            throw new ProcessingException(
                "Failed to generate thumbnail strip: " . $process->getErrorOutput(),
                ProcessingException::PROCESSING_ERROR
            );
        }

        return true;
    }

    /**
     * Convert audio format
     */
    public function convertAudio(
        string $inputFile,
        string $outputFile,
        string $format = 'mp3',
        int $bitrate = 192
    ): bool {
        $this->logger->info("Converting audio", [
            'input' => basename($inputFile),
            'format' => $format,
            'bitrate' => $bitrate,
        ]);

        $codec = match ($format) {
            'mp3' => 'libmp3lame',
            'aac' => 'aac',
            'flac' => 'flac',
            'opus' => 'libopus',
            default => 'libmp3lame',
        };

        $process = new Process([
            $this->ffmpegPath,
            '-i', $inputFile,
            '-c:a', $codec,
            '-b:a', "{$bitrate}k",
            '-y',
            $outputFile,
        ]);

        $process->setTimeout(Config::get('processing.max_processing_time', 3600));
        $process->run();

        if (!$process->isSuccessful()) {
            throw new ProcessingException(
                "Failed to convert audio: " . $process->getErrorOutput(),
                ProcessingException::PROCESSING_ERROR
            );
        }

        return true;
    }

    /**
     * Get video duration
     */
    public function getDuration(string $filePath): float
    {
        $info = $this->getMediaInfo($filePath);
        return $info['duration'];
    }

    /**
     * Get video dimensions
     */
    public function getDimensions(string $filePath): array
    {
        $info = $this->getMediaInfo($filePath);
        
        foreach ($info['streams'] as $stream) {
            if ($stream['codec_type'] === 'video') {
                return [
                    'width' => $stream['width'] ?? 0,
                    'height' => $stream['height'] ?? 0,
                ];
            }
        }

        return ['width' => 0, 'height' => 0];
    }
}
