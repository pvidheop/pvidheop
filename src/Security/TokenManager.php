<?php

namespace Pvidheop\Security;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Pvidheop\Config\Config;
use Pvidheop\Exceptions\SecurityException;
use Pvidheop\Utils\Logger;

/**
 * Token Manager for secure media access
 * 
 * Handles JWT token generation, validation, and expiration
 * for temporary access to protected media resources.
 */
class TokenManager
{
    private string $secretKey;
    private Logger $logger;

    /**
     * Constructor
     */
    public function __construct(string $secretKey = '')
    {
        $this->secretKey = $secretKey ?: (getenv('JWT_SECRET') ?: 'pvidheop-default-secret-key');
        $this->logger = new Logger();
    }

    /**
     * Generate access token
     */
    public function generateToken(
        string $mediaId,
        ?int $expiryTime = null,
        array $claims = []
    ): string {
        $expiryTime = $expiryTime ?? Config::get('security.token_expiry', 3600);

        $payload = array_merge([
            'iss' => 'pvidheop',
            'media_id' => $mediaId,
            'iat' => time(),
            'exp' => time() + $expiryTime,
        ], $claims);

        try {
            $token = JWT::encode($payload, $this->secretKey, 'HS256');
            
            $this->logger->info("Token generated", [
                'media_id' => $mediaId,
                'expiry' => $expiryTime,
            ]);

            return $token;
        } catch (\Exception $e) {
            throw new SecurityException(
                "Failed to generate token: " . $e->getMessage(),
                SecurityException::SECURITY_ERROR
            );
        }
    }

    /**
     * Validate token
     */
    public function validateToken(string $token): array
    {
        try {
            $decoded = JWT::decode($token, new Key($this->secretKey, 'HS256'));
            
            $this->logger->info("Token validated", [
                'media_id' => $decoded->media_id ?? 'unknown',
            ]);

            return (array)$decoded;
        } catch (\Exception $e) {
            $this->logger->warning("Token validation failed", [
                'error' => $e->getMessage(),
            ]);

            throw new SecurityException(
                "Invalid or expired token: " . $e->getMessage(),
                SecurityException::SECURITY_ERROR
            );
        }
    }

    /**
     * Check if token is expired
     */
    public function isTokenExpired(string $token): bool
    {
        try {
            $decoded = JWT::decode($token, new Key($this->secretKey, 'HS256'));
            return $decoded->exp < time();
        } catch (\Exception $e) {
            return true;
        }
    }

    /**
     * Get token expiry time
     */
    public function getTokenExpiry(string $token): ?int
    {
        try {
            $decoded = JWT::decode($token, new Key($this->secretKey, 'HS256'));
            return $decoded->exp ?? null;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Refresh token
     */
    public function refreshToken(string $token, ?int $newExpiryTime = null): string
    {
        $decoded = $this->validateToken($token);
        
        $mediaId = $decoded['media_id'] ?? null;
        if (!$mediaId) {
            throw new SecurityException("Invalid token structure");
        }

        // Remove JWT-specific claims for regeneration
        unset($decoded['iat'], $decoded['exp'], $decoded['iss']);

        return $this->generateToken($mediaId, $newExpiryTime, $decoded);
    }
}
