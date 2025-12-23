<?php

namespace Pvidheop\WebRTC;

use Pvidheop\Utils\Logger;
use Pvidheop\Exceptions\PvidheopException;

/**
 * WebRTCStream
 * 
 * WebRTC streaming engine for low-latency live streaming
 * with peer-to-peer connection support.
 */
class WebRTCStream
{
    private Logger $logger;
    private array $streams = [];
    private array $peers = [];

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->logger = new Logger();
    }

    /**
     * Create new WebRTC stream
     */
    public function createStream(string $streamId, array $config = []): array
    {
        $defaults = [
            'codec' => 'vp9', // vp8, vp9, h264
            'bitrate' => 2500, // kbps
            'framerate' => 30,
            'resolution' => '1280x720',
            'audio_codec' => 'opus',
            'audio_bitrate' => 128,
            'ice_servers' => [
                'stun:stun.l.google.com:19302',
                'stun:stun1.l.google.com:19302',
            ],
        ];

        $config = array_merge($defaults, $config);

        $stream = [
            'id' => $streamId,
            'created_at' => time(),
            'config' => $config,
            'status' => 'idle',
            'viewers' => 0,
            'peers' => [],
            'stats' => [
                'bytes_sent' => 0,
                'bytes_received' => 0,
                'packets_sent' => 0,
                'packets_received' => 0,
                'packets_lost' => 0,
                'jitter' => 0,
                'round_trip_time' => 0,
            ],
        ];

        $this->streams[$streamId] = $stream;

        $this->logger->info("WebRTC stream created", [
            'stream_id' => $streamId,
            'config' => $config,
        ]);

        return $stream;
    }

    /**
     * Start streaming
     */
    public function startStream(string $streamId): bool
    {
        if (!isset($this->streams[$streamId])) {
            throw new PvidheopException(
                "Stream not found: {$streamId}",
                PvidheopException::STREAM_ERROR
            );
        }

        $this->streams[$streamId]['status'] = 'active';
        $this->streams[$streamId]['started_at'] = time();

        $this->logger->info("WebRTC stream started", [
            'stream_id' => $streamId,
        ]);

        return true;
    }

    /**
     * Stop streaming
     */
    public function stopStream(string $streamId): bool
    {
        if (!isset($this->streams[$streamId])) {
            throw new PvidheopException(
                "Stream not found: {$streamId}",
                PvidheopException::STREAM_ERROR
            );
        }

        $this->streams[$streamId]['status'] = 'stopped';
        $this->streams[$streamId]['stopped_at'] = time();

        // Close all peer connections
        foreach ($this->streams[$streamId]['peers'] as $peerId) {
            $this->closePeerConnection($streamId, $peerId);
        }

        $this->logger->info("WebRTC stream stopped", [
            'stream_id' => $streamId,
        ]);

        return true;
    }

    /**
     * Add peer to stream
     */
    public function addPeer(string $streamId, string $peerId, string $sdpOffer): string
    {
        if (!isset($this->streams[$streamId])) {
            throw new PvidheopException(
                "Stream not found: {$streamId}",
                PvidheopException::STREAM_ERROR
            );
        }

        $peer = [
            'id' => $peerId,
            'stream_id' => $streamId,
            'connected_at' => time(),
            'sdp_offer' => $sdpOffer,
            'sdp_answer' => $this->generateSDPAnswer($streamId, $peerId),
            'ice_candidates' => [],
            'stats' => [
                'bytes_sent' => 0,
                'bytes_received' => 0,
                'latency' => 0,
            ],
        ];

        $this->peers[$peerId] = $peer;
        $this->streams[$streamId]['peers'][] = $peerId;
        $this->streams[$streamId]['viewers']++;

        $this->logger->info("Peer added to stream", [
            'stream_id' => $streamId,
            'peer_id' => $peerId,
        ]);

        return $peer['sdp_answer'];
    }

    /**
     * Add ICE candidate
     */
    public function addICECandidate(string $peerId, array $candidate): bool
    {
        if (!isset($this->peers[$peerId])) {
            throw new PvidheopException(
                "Peer not found: {$peerId}",
                PvidheopException::STREAM_ERROR
            );
        }

        $this->peers[$peerId]['ice_candidates'][] = $candidate;

        $this->logger->debug("ICE candidate added", [
            'peer_id' => $peerId,
            'candidate' => $candidate,
        ]);

        return true;
    }

    /**
     * Close peer connection
     */
    public function closePeerConnection(string $streamId, string $peerId): bool
    {
        if (!isset($this->peers[$peerId])) {
            return false;
        }

        unset($this->peers[$peerId]);

        if (isset($this->streams[$streamId])) {
            $key = array_search($peerId, $this->streams[$streamId]['peers']);
            if ($key !== false) {
                unset($this->streams[$streamId]['peers'][$key]);
                $this->streams[$streamId]['viewers']--;
            }
        }

        $this->logger->info("Peer connection closed", [
            'stream_id' => $streamId,
            'peer_id' => $peerId,
        ]);

        return true;
    }

    /**
     * Update stream stats
     */
    public function updateStreamStats(string $streamId, array $stats): bool
    {
        if (!isset($this->streams[$streamId])) {
            throw new PvidheopException(
                "Stream not found: {$streamId}",
                PvidheopException::STREAM_ERROR
            );
        }

        $this->streams[$streamId]['stats'] = array_merge(
            $this->streams[$streamId]['stats'],
            $stats
        );

        return true;
    }

    /**
     * Update peer stats
     */
    public function updatePeerStats(string $peerId, array $stats): bool
    {
        if (!isset($this->peers[$peerId])) {
            throw new PvidheopException(
                "Peer not found: {$peerId}",
                PvidheopException::STREAM_ERROR
            );
        }

        $this->peers[$peerId]['stats'] = array_merge(
            $this->peers[$peerId]['stats'],
            $stats
        );

        return true;
    }

    /**
     * Get stream info
     */
    public function getStreamInfo(string $streamId): array
    {
        if (!isset($this->streams[$streamId])) {
            throw new PvidheopException(
                "Stream not found: {$streamId}",
                PvidheopException::STREAM_ERROR
            );
        }

        return $this->streams[$streamId];
    }

    /**
     * Get peer info
     */
    public function getPeerInfo(string $peerId): array
    {
        if (!isset($this->peers[$peerId])) {
            throw new PvidheopException(
                "Peer not found: {$peerId}",
                PvidheopException::STREAM_ERROR
            );
        }

        return $this->peers[$peerId];
    }

    /**
     * Get all active streams
     */
    public function getActiveStreams(): array
    {
        return array_filter($this->streams, function ($stream) {
            return $stream['status'] === 'active';
        });
    }

    /**
     * Get stream viewers count
     */
    public function getViewersCount(string $streamId): int
    {
        if (!isset($this->streams[$streamId])) {
            return 0;
        }

        return $this->streams[$streamId]['viewers'];
    }

    /**
     * Generate SDP answer
     */
    private function generateSDPAnswer(string $streamId, string $peerId): string
    {
        $stream = $this->streams[$streamId];
        $config = $stream['config'];

        $sdp = "v=0\r\n";
        $sdp .= "o=pvidheop " . time() . " 0 IN IP4 127.0.0.1\r\n";
        $sdp .= "s=Pvidheop WebRTC Stream\r\n";
        $sdp .= "t=0 0\r\n";
        $sdp .= "a=group:BUNDLE 0 1\r\n";
        $sdp .= "a=extmap-allow-mixed\r\n";
        $sdp .= "a=msid-semantic: WMS stream\r\n";

        // Video
        $sdp .= "m=video 9 UDP/TLS/RTP/SAVPF 96 97 98 99 100 101 102 121 127 120 125 107 108 109 35 36 124 119 123\r\n";
        $sdp .= "c=IN IP4 0.0.0.0\r\n";
        $sdp .= "a=rtcp:9 IN IP4 0.0.0.0\r\n";
        $sdp .= "a=ice-ufrag:pvidheop\r\n";
        $sdp .= "a=ice-pwd:pvidheop" . bin2hex(random_bytes(16)) . "\r\n";
        $sdp .= "a=fingerprint:sha-256 " . $this->generateFingerprint() . "\r\n";
        $sdp .= "a=setup:active\r\n";
        $sdp .= "a=mid:0\r\n";
        $sdp .= "a=sendrecv\r\n";
        $sdp .= "a=rtcp-mux\r\n";

        // Audio
        $sdp .= "m=audio 9 UDP/TLS/RTP/SAVPF 111 63 103 104 9 0 8 106 105 13 110 112 113 114\r\n";
        $sdp .= "c=IN IP4 0.0.0.0\r\n";
        $sdp .= "a=rtcp:9 IN IP4 0.0.0.0\r\n";
        $sdp .= "a=ice-ufrag:pvidheop\r\n";
        $sdp .= "a=ice-pwd:pvidheop" . bin2hex(random_bytes(16)) . "\r\n";
        $sdp .= "a=fingerprint:sha-256 " . $this->generateFingerprint() . "\r\n";
        $sdp .= "a=setup:active\r\n";
        $sdp .= "a=mid:1\r\n";
        $sdp .= "a=sendrecv\r\n";
        $sdp .= "a=rtcp-mux\r\n";

        return $sdp;
    }

    /**
     * Generate fingerprint
     */
    private function generateFingerprint(): string
    {
        // Generate a dummy fingerprint for demonstration
        $hash = hash('sha256', 'pvidheop' . time(), true);
        $hex = bin2hex($hash);

        return strtoupper(implode(':', str_split($hex, 2)));
    }

    /**
     * Get stream statistics
     */
    public function getStreamStatistics(string $streamId): array
    {
        if (!isset($this->streams[$streamId])) {
            throw new PvidheopException(
                "Stream not found: {$streamId}",
                PvidheopException::STREAM_ERROR
            );
        }

        $stream = $this->streams[$streamId];
        $stats = [
            'stream_id' => $streamId,
            'status' => $stream['status'],
            'viewers' => $stream['viewers'],
            'uptime' => $stream['status'] === 'active' ? time() - $stream['started_at'] : 0,
            'stats' => $stream['stats'],
            'peers' => count($stream['peers']),
        ];

        return $stats;
    }

    /**
     * Export stream data
     */
    public function exportStreamData(string $streamId): string
    {
        $stream = $this->getStreamInfo($streamId);
        return json_encode($stream, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }
}
