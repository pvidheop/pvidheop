<?php

namespace Pvidheop\Security;

use Pvidheop\Config\Config;
use Pvidheop\Exceptions\SecurityException;
use Pvidheop\Utils\Logger;

/**
 * Signed URL Generator and Validator
 * 
 * Creates and validates cryptographically signed URLs for secure
 * media access with expiration support.
 */
class SignedUrl
{
    private string $secretKey;
    private Logger $logger;
    private string $algorithm;

    /**
     * Constructor
     */
    public function __construct(string $secretKey = '')
    {
        $this->secretKey = $secretKey ?: (getenv('JWT_SECRET') ?: 'pvidheop-default-secret-key');
        $this->algorithm = Config::get('security.signature_algorithm', 'sha256');
        $this->logger = new Logger();
    }

    /**
     * Generate signed URL
     */
    public function generateSignedUrl(
        string $baseUrl,
        string $mediaId,
        ?int $expiryTime = null,
        array $parameters = []
    ): string {
        $expiryTime = $expiryTime ?? Config::get('security.token_expiry', 3600);
        $expiry = time() + $expiryTime;

        // Build URL with parameters
        $urlParams = array_merge($parameters, [
            'media_id' => $mediaId,
            'expires' => $expiry,
        ]);

        // Generate signature
        $signature = $this->generateSignature($mediaId, $expiry, $parameters);
        $urlParams['signature'] = $signature;

        // Build final URL
        $query = http_build_query($urlParams);
        $separator = strpos($baseUrl, '?') !== false ? '&' : '?';
        $signedUrl = $baseUrl . $separator . $query;

        $this->logger->info("Signed URL generated", [
            'media_id' => $mediaId,
            'expiry' => $expiry,
        ]);

        return $signedUrl;
    }

    /**
     * Validate signed URL
     */
    public function validateSignedUrl(array $parameters): bool
    {
        if (!isset($parameters['media_id'], $parameters['expires'], $parameters['signature'])) {
            throw new SecurityException(
                "Missing required URL parameters",
                SecurityException::SECURITY_ERROR
            );
        }

        $mediaId = $parameters['media_id'];
        $expiry = (int)$parameters['expires'];
        $signature = $parameters['signature'];

        // Check expiration
        if ($expiry < time()) {
            throw new SecurityException(
                "Signed URL has expired",
                SecurityException::SECURITY_ERROR
            );
        }

        // Remove signature from parameters for validation
        $paramsForValidation = $parameters;
        unset($paramsForValidation['signature']);

        // Extract custom parameters (excluding media_id and expires)
        $customParams = [];
        foreach ($paramsForValidation as $key => $value) {
            if ($key !== 'media_id' && $key !== 'expires') {
                $customParams[$key] = $value;
            }
        }

        // Validate signature
        $expectedSignature = $this->generateSignature($mediaId, $expiry, $customParams);

        if (!hash_equals($signature, $expectedSignature)) {
            $this->logger->warning("Signed URL validation failed", [
                'media_id' => $mediaId,
                'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            ]);

            throw new SecurityException(
                "Invalid signature",
                SecurityException::SECURITY_ERROR
            );
        }

        $this->logger->info("Signed URL validated", [
            'media_id' => $mediaId,
        ]);

        return true;
    }

    /**
     * Generate signature
     */
    private function generateSignature(string $mediaId, int $expiry, array $parameters = []): string
    {
        // Build signature input
        $signatureInput = $mediaId . '|' . $expiry;

        // Add custom parameters to signature
        if (!empty($parameters)) {
            ksort($parameters);
            $signatureInput .= '|' . json_encode($parameters);
        }

        // Generate HMAC signature
        return hash_hmac($this->algorithm, $signatureInput, $this->secretKey);
    }

    /**
     * Extract media ID from signed URL
     */
    public function extractMediaId(array $parameters): ?string
    {
        return $parameters['media_id'] ?? null;
    }

    /**
     * Get signature expiry time
     */
    public function getExpiryTime(array $parameters): ?int
    {
        return isset($parameters['expires']) ? (int)$parameters['expires'] : null;
    }

    /**
     * Check if signed URL is expired
     */
    public function isExpired(array $parameters): bool
    {
        $expiry = $this->getExpiryTime($parameters);
        return $expiry ? $expiry < time() : true;
    }
}
