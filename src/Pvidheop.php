<?php

namespace Pvidheop;

use Pvidheop\API\ApiController;
use Pvidheop\Config\Config;
use Pvidheop\Media\MediaManager;
use Pvidheop\Player\Player;
use Pvidheop\Processing\FFmpegProcessor;
use Pvidheop\Security\AntiHotlink;
use Pvidheop\Security\SignedUrl;
use Pvidheop\Security\TokenManager;
use Pvidheop\Streaming\StreamServer;
use Pvidheop\Utils\Logger;

/**
 * Pvidheop - Main Library Class
 * 
 * Professional PHP library for audio and video streaming, processing,
 * and management with advanced features for modern platforms.
 * 
 * @version 1.0.0
 * @author Pvidheop Team
 * @license MIT
 */
class Pvidheop
{
    private static ?self $instance = null;
    private MediaManager $mediaManager;
    private TokenManager $tokenManager;
    private SignedUrl $signedUrl;
    private AntiHotlink $antiHotlink;
    private FFmpegProcessor $processor;
    private Player $player;
    private ApiController $apiController;
    private Logger $logger;

    /**
     * Singleton pattern - get instance
     */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct(array $config = [])
    {
        Config::init($config);
        
        $this->logger = new Logger();
        $this->mediaManager = new MediaManager();
        $this->tokenManager = new TokenManager();
        $this->signedUrl = new SignedUrl();
        $this->antiHotlink = new AntiHotlink();
        $this->processor = new FFmpegProcessor();
        $this->player = new Player($this->mediaManager, $this->tokenManager);
        $this->apiController = new ApiController(
            $this->mediaManager,
            $this->tokenManager,
            $this->signedUrl
        );

        $this->logger->info("Pvidheop library initialized");
    }

    /**
     * Initialize library with configuration
     */
    public static function init(array $config = []): self
    {
        self::$instance = new self($config);
        return self::$instance;
    }

    /**
     * Get Media Manager
     */
    public function getMediaManager(): MediaManager
    {
        return $this->mediaManager;
    }

    /**
     * Get Token Manager
     */
    public function getTokenManager(): TokenManager
    {
        return $this->tokenManager;
    }

    /**
     * Get Signed URL handler
     */
    public function getSignedUrl(): SignedUrl
    {
        return $this->signedUrl;
    }

    /**
     * Get Anti-Hotlink handler
     */
    public function getAntiHotlink(): AntiHotlink
    {
        return $this->antiHotlink;
    }

    /**
     * Get FFmpeg Processor
     */
    public function getProcessor(): FFmpegProcessor
    {
        return $this->processor;
    }

    /**
     * Get Player
     */
    public function getPlayer(): Player
    {
        return $this->player;
    }

    /**
     * Get API Controller
     */
    public function getApiController(): ApiController
    {
        return $this->apiController;
    }

    /**
     * Get Stream Server
     */
    public function getStreamServer(string $filePath): StreamServer
    {
        return new StreamServer($filePath);
    }

    /**
     * Get Logger
     */
    public function getLogger(): Logger
    {
        return $this->logger;
    }

    /**
     * Quick method: Register media
     */
    public function registerMedia(
        string $mediaId,
        string $filePath,
        string $type,
        array $metadata = [],
        string $privacy = 'public',
        ?string $owner = null
    ) {
        return $this->mediaManager->registerMedia(
            $mediaId,
            $filePath,
            $type,
            $metadata,
            $privacy,
            $owner
        );
    }

    /**
     * Quick method: Get media
     */
    public function getMedia(string $mediaId)
    {
        return $this->mediaManager->getMedia($mediaId);
    }

    /**
     * Quick method: Render video player
     */
    public function renderVideo(string $mediaId, array $options = [], ?string $token = null): string
    {
        return $this->player->renderVideo($mediaId, $options, $token);
    }

    /**
     * Quick method: Render audio player
     */
    public function renderAudio(string $mediaId, array $options = [], ?string $token = null): string
    {
        return $this->player->renderAudio($mediaId, $options, $token);
    }

    /**
     * Quick method: Generate access token
     */
    public function generateToken(string $mediaId, ?int $expiryTime = null): string
    {
        return $this->tokenManager->generateToken($mediaId, $expiryTime);
    }

    /**
     * Quick method: Generate signed URL
     */
    public function generateSignedUrl(
        string $baseUrl,
        string $mediaId,
        ?int $expiryTime = null
    ): string {
        return $this->signedUrl->generateSignedUrl($baseUrl, $mediaId, $expiryTime);
    }

    /**
     * Quick method: Stream file
     */
    public function stream(string $filePath, $request = null)
    {
        $server = $this->getStreamServer($filePath);
        
        if ($request === null) {
            // Create request from globals if not provided
            $request = \Symfony\Component\HttpFoundation\Request::createFromGlobals();
        }

        return $server->serveProgressive($request);
    }

    /**
     * Get version
     */
    public static function version(): string
    {
        return '1.0.0';
    }

    /**
     * Get library info
     */
    public static function info(): array
    {
        return [
            'name' => 'Pvidheop',
            'version' => self::version(),
            'description' => 'Professional PHP library for audio and video streaming',
            'author' => 'Pvidheop Team',
            'license' => 'MIT',
            'homepage' => 'https://pvidheop.io',
        ];
    }
}
