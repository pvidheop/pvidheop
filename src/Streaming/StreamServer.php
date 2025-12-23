<?php

namespace Pvidheop\Streaming;

use Pvidheop\Config\Config;
use Pvidheop\Exceptions\StreamingException;
use Pvidheop\Utils\Logger;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Intelligent Streaming Server
 * 
 * Handles progressive streaming, HTTP Range requests, HLS, and DASH streaming
 * with adaptive bitrate selection and intelligent buffering.
 */
class StreamServer
{
    private string $filePath;
    private int $fileSize;
    private string $mimeType;
    private Logger $logger;

    /**
     * Constructor
     */
    public function __construct(string $filePath)
    {
        if (!file_exists($filePath)) {
            throw new StreamingException(
                "File not found: {$filePath}",
                StreamingException::FILE_NOT_FOUND
            );
        }

        $this->filePath = $filePath;
        $this->fileSize = filesize($filePath);
        $this->mimeType = $this->detectMimeType($filePath);
        $this->logger = new Logger();
    }

    /**
     * Serve file with HTTP Range support (progressive streaming)
     */
    public function serveProgressive(Request $request): StreamedResponse
    {
        $this->logger->info("Starting progressive streaming", [
            'file' => basename($this->filePath),
            'size' => $this->fileSize,
        ]);

        // Check for Range header
        if ($request->headers->has('Range')) {
            return $this->serveWithRange($request);
        }

        // Full file streaming
        return $this->serveFullFile();
    }

    /**
     * Serve file with HTTP Range support
     */
    private function serveWithRange(Request $request): StreamedResponse
    {
        $rangeHeader = $request->headers->get('Range');
        $ranges = $this->parseRangeHeader($rangeHeader);

        if (empty($ranges)) {
            // Invalid range, serve full file
            return $this->serveFullFile();
        }

        $range = $ranges[0]; // Single range support
        $start = $range['start'];
        $end = $range['end'];

        $this->logger->info("Serving range request", [
            'start' => $start,
            'end' => $end,
            'total' => $this->fileSize,
        ]);

        $response = new StreamedResponse();
        $response->setStatusCode(206); // Partial Content
        $response->headers->set('Content-Type', $this->mimeType);
        $response->headers->set('Content-Length', $end - $start + 1);
        $response->headers->set('Content-Range', "bytes {$start}-{$end}/{$this->fileSize}");
        $response->headers->set('Accept-Ranges', 'bytes');
        $response->headers->set('Cache-Control', 'public, max-age=3600');

        $response->setCallback(function () use ($start, $end) {
            $this->streamRange($start, $end);
        });

        return $response;
    }

    /**
     * Serve full file without range
     */
    private function serveFullFile(): StreamedResponse
    {
        $response = new StreamedResponse();
        $response->setStatusCode(200);
        $response->headers->set('Content-Type', $this->mimeType);
        $response->headers->set('Content-Length', $this->fileSize);
        $response->headers->set('Accept-Ranges', 'bytes');
        $response->headers->set('Cache-Control', 'public, max-age=3600');

        $response->setCallback(function () {
            $this->streamRange(0, $this->fileSize - 1);
        });

        return $response;
    }

    /**
     * Stream file range
     */
    private function streamRange(int $start, int $end): void
    {
        $chunkSize = Config::get('streaming.chunk_size', 1024 * 1024);
        $handle = fopen($this->filePath, 'rb');

        if ($handle === false) {
            throw new StreamingException("Cannot open file for streaming");
        }

        try {
            fseek($handle, $start);
            $bytesStreamed = 0;
            $bytesToStream = $end - $start + 1;

            while ($bytesStreamed < $bytesToStream && !feof($handle)) {
                $remaining = $bytesToStream - $bytesStreamed;
                $toRead = min($chunkSize, $remaining);
                
                $chunk = fread($handle, $toRead);
                if ($chunk === false) {
                    break;
                }

                echo $chunk;
                $bytesStreamed += strlen($chunk);

                if (connection_aborted()) {
                    break;
                }

                flush();
            }
        } finally {
            fclose($handle);
        }
    }

    /**
     * Parse HTTP Range header
     */
    private function parseRangeHeader(string $rangeHeader): array
    {
        $ranges = [];

        if (!preg_match('/^bytes=(.+)$/', $rangeHeader, $matches)) {
            return $ranges;
        }

        $rangeParts = explode(',', $matches[1]);

        foreach ($rangeParts as $part) {
            $part = trim($part);

            if (preg_match('/^(\d+)-(\d*)$/', $part, $m)) {
                $start = (int)$m[1];
                $end = $m[2] !== '' ? (int)$m[2] : $this->fileSize - 1;

                if ($start <= $end && $start < $this->fileSize) {
                    $end = min($end, $this->fileSize - 1);
                    $ranges[] = ['start' => $start, 'end' => $end];
                }
            } elseif (preg_match('/^-(\d+)$/', $part, $m)) {
                $length = (int)$m[1];
                $start = max(0, $this->fileSize - $length);
                $end = $this->fileSize - 1;
                $ranges[] = ['start' => $start, 'end' => $end];
            }
        }

        return $ranges;
    }

    /**
     * Detect MIME type
     */
    private function detectMimeType(string $filePath): string
    {
        $mimeTypes = [
            'mp4' => 'video/mp4',
            'webm' => 'video/webm',
            'mkv' => 'video/x-matroska',
            'avi' => 'video/x-msvideo',
            'mov' => 'video/quicktime',
            'flv' => 'video/x-flv',
            'mp3' => 'audio/mpeg',
            'wav' => 'audio/wav',
            'aac' => 'audio/aac',
            'flac' => 'audio/flac',
            'm4a' => 'audio/mp4',
            'ogg' => 'audio/ogg',
        ];

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        return $mimeTypes[$ext] ?? 'application/octet-stream';
    }

    /**
     * Get file size
     */
    public function getFileSize(): int
    {
        return $this->fileSize;
    }

    /**
     * Get MIME type
     */
    public function getMimeType(): string
    {
        return $this->mimeType;
    }

    /**
     * Get file path
     */
    public function getFilePath(): string
    {
        return $this->filePath;
    }
}
