<?php

namespace Pvidheop\Watermark;

use Pvidheop\Exceptions\ProcessingException;
use Pvidheop\Utils\Logger;

/**
 * WatermarkEngine
 * 
 * Advanced watermarking system for protecting video and audio content
 * with text, image, and dynamic watermarks.
 */
class WatermarkEngine
{
    private Logger $logger;
    private string $ffmpegPath;

    /**
     * Constructor
     */
    public function __construct(string $ffmpegPath = '/usr/bin/ffmpeg')
    {
        $this->logger = new Logger();
        $this->ffmpegPath = $ffmpegPath;
    }

    /**
     * Add text watermark to video
     */
    public function addTextWatermark(
        string $inputFile,
        string $outputFile,
        string $text,
        array $options = []
    ): bool {
        $defaults = [
            'position' => 'bottom-right', // top-left, top-right, bottom-left, bottom-right, center
            'font_size' => 24,
            'font_color' => 'white',
            'opacity' => 0.7,
            'font_file' => '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
        ];

        $options = array_merge($defaults, $options);

        try {
            $coords = $this->getCoordinates($options['position']);
            $fontColor = $this->hexToRGB($options['font_color']);

            $filterComplex = sprintf(
                "drawtext=textfile='%s':fontsize=%d:fontcolor=%s@%f:x=%s:y=%s:fontfile='%s'",
                $this->escapeText($text),
                $options['font_size'],
                $fontColor,
                $options['opacity'],
                $coords['x'],
                $coords['y'],
                $options['font_file']
            );

            $command = sprintf(
                '%s -i %s -vf "%s" -c:a copy %s -y 2>&1',
                $this->ffmpegPath,
                escapeshellarg($inputFile),
                $filterComplex,
                escapeshellarg($outputFile)
            );

            $output = [];
            $returnCode = 0;
            exec($command, $output, $returnCode);

            if ($returnCode !== 0) {
                throw new ProcessingException(
                    "Failed to add text watermark: " . implode("\n", $output),
                    ProcessingException::WATERMARK_ERROR
                );
            }

            $this->logger->info("Text watermark added", [
                'input' => $inputFile,
                'output' => $outputFile,
                'text' => $text,
            ]);

            return true;
        } catch (\Exception $e) {
            $this->logger->error("Error adding text watermark", [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Add image watermark to video
     */
    public function addImageWatermark(
        string $inputFile,
        string $watermarkFile,
        string $outputFile,
        array $options = []
    ): bool {
        $defaults = [
            'position' => 'bottom-right',
            'scale' => 0.15, // 15% of video width
            'opacity' => 0.8,
        ];

        $options = array_merge($defaults, $options);

        try {
            if (!file_exists($watermarkFile)) {
                throw new ProcessingException(
                    "Watermark file not found: {$watermarkFile}",
                    ProcessingException::WATERMARK_ERROR
                );
            }

            $coords = $this->getCoordinates($options['position']);

            $filterComplex = sprintf(
                "[0:v][1:v]overlay=%s:%s:enable='between(t,0,duration)':alpha=%f[out]",
                $coords['x'],
                $coords['y'],
                $options['opacity']
            );

            $command = sprintf(
                '%s -i %s -i %s -filter_complex "%s" -map "[out]" -map 0:a -c:a copy %s -y 2>&1',
                $this->ffmpegPath,
                escapeshellarg($inputFile),
                escapeshellarg($watermarkFile),
                $filterComplex,
                escapeshellarg($outputFile)
            );

            $output = [];
            $returnCode = 0;
            exec($command, $output, $returnCode);

            if ($returnCode !== 0) {
                throw new ProcessingException(
                    "Failed to add image watermark: " . implode("\n", $output),
                    ProcessingException::WATERMARK_ERROR
                );
            }

            $this->logger->info("Image watermark added", [
                'input' => $inputFile,
                'watermark' => $watermarkFile,
                'output' => $outputFile,
            ]);

            return true;
        } catch (\Exception $e) {
            $this->logger->error("Error adding image watermark", [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Add animated text watermark
     */
    public function addAnimatedWatermark(
        string $inputFile,
        string $outputFile,
        string $text,
        array $options = []
    ): bool {
        $defaults = [
            'animation' => 'fade', // fade, scroll, bounce, rotate
            'duration' => 5,
            'font_size' => 24,
            'font_color' => 'white',
            'position' => 'center',
        ];

        $options = array_merge($defaults, $options);

        try {
            $coords = $this->getCoordinates($options['position']);
            $animation = $this->getAnimationFilter($options['animation'], $options);

            $filterComplex = sprintf(
                "drawtext=text='%s':fontsize=%d:fontcolor=%s:x=%s:y=%s:%s",
                $this->escapeText($text),
                $options['font_size'],
                $options['font_color'],
                $coords['x'],
                $coords['y'],
                $animation
            );

            $command = sprintf(
                '%s -i %s -vf "%s" -c:a copy %s -y 2>&1',
                $this->ffmpegPath,
                escapeshellarg($inputFile),
                $filterComplex,
                escapeshellarg($outputFile)
            );

            $output = [];
            $returnCode = 0;
            exec($command, $output, $returnCode);

            if ($returnCode !== 0) {
                throw new ProcessingException(
                    "Failed to add animated watermark: " . implode("\n", $output),
                    ProcessingException::WATERMARK_ERROR
                );
            }

            $this->logger->info("Animated watermark added", [
                'input' => $inputFile,
                'output' => $outputFile,
                'animation' => $options['animation'],
            ]);

            return true;
        } catch (\Exception $e) {
            $this->logger->error("Error adding animated watermark", [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Add dynamic user watermark (with user info)
     */
    public function addDynamicWatermark(
        string $inputFile,
        string $outputFile,
        array $userData,
        array $options = []
    ): bool {
        $defaults = [
            'position' => 'top-right',
            'font_size' => 20,
            'opacity' => 0.6,
        ];

        $options = array_merge($defaults, $options);

        try {
            $text = sprintf(
                "User: %s | ID: %s | Date: %%{localtime}",
                $userData['name'] ?? 'Unknown',
                $userData['id'] ?? 'N/A'
            );

            return $this->addTextWatermark($inputFile, $outputFile, $text, $options);
        } catch (\Exception $e) {
            $this->logger->error("Error adding dynamic watermark", [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Get coordinates for watermark position
     */
    private function getCoordinates(string $position): array
    {
        $positions = [
            'top-left' => ['x' => '10', 'y' => '10'],
            'top-right' => ['x' => 'W-tw-10', 'y' => '10'],
            'bottom-left' => ['x' => '10', 'y' => 'H-th-10'],
            'bottom-right' => ['x' => 'W-tw-10', 'y' => 'H-th-10'],
            'center' => ['x' => '(W-tw)/2', 'y' => '(H-th)/2'],
        ];

        return $positions[$position] ?? $positions['bottom-right'];
    }

    /**
     * Get animation filter
     */
    private function getAnimationFilter(string $animation, array $options): string
    {
        $duration = $options['duration'] ?? 5;

        switch ($animation) {
            case 'fade':
                return "alpha='if(lt(t,1),0,if(lt(t,{$duration}),1,0))'";
            case 'scroll':
                return "x='if(lt(t,{$duration}),W-t*W/{$duration},W)'";
            case 'bounce':
                return "y='if(lt(t,{$duration}),(sin(t*pi/{$duration})*H/4),0)'";
            case 'rotate':
                return "rotation='t*360/{$duration}'";
            default:
                return "alpha=0.7";
        }
    }

    /**
     * Escape text for FFmpeg
     */
    private function escapeText(string $text): string
    {
        return addslashes(str_replace("'", "\\'", $text));
    }

    /**
     * Convert hex color to RGB
     */
    private function hexToRGB(string $hex): string
    {
        $hex = ltrim($hex, '#');
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        return "rgb({$r},{$g},{$b})";
    }

    /**
     * Generate watermark image
     */
    public function generateWatermarkImage(
        string $text,
        string $outputFile,
        array $options = []
    ): bool {
        $defaults = [
            'width' => 400,
            'height' => 100,
            'background_color' => '#000000',
            'text_color' => '#FFFFFF',
            'font_size' => 30,
            'opacity' => 0.7,
        ];

        $options = array_merge($defaults, $options);

        try {
            // Create image using GD
            $image = imagecreatetruecolor($options['width'], $options['height']);

            // Parse colors
            $bgColor = $this->parseColor($image, $options['background_color']);
            $textColor = $this->parseColor($image, $options['text_color']);

            // Fill background
            imagefilledrectangle($image, 0, 0, $options['width'], $options['height'], $bgColor);

            // Add text
            $fontFile = '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf';
            if (file_exists($fontFile)) {
                imagettftext(
                    $image,
                    $options['font_size'],
                    0,
                    10,
                    50,
                    $textColor,
                    $fontFile,
                    $text
                );
            }

            // Save image
            imagepng($image, $outputFile);
            imagedestroy($image);

            $this->logger->info("Watermark image generated", [
                'output' => $outputFile,
                'text' => $text,
            ]);

            return true;
        } catch (\Exception $e) {
            $this->logger->error("Error generating watermark image", [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Parse color for GD
     */
    private function parseColor($image, string $color): int
    {
        $hex = ltrim($color, '#');
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        return imagecolorallocate($image, $r, $g, $b);
    }
}
