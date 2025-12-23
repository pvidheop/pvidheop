<?php

namespace Pvidheop\Security;

use Pvidheop\Config\Config;
use Pvidheop\Exceptions\SecurityException;
use Pvidheop\Utils\Logger;
use Symfony\Component\HttpFoundation\Request;

/**
 * Anti-Hotlink Protection
 * 
 * Prevents unauthorized access to media resources from external domains
 * and enforces domain-based access control.
 */
class AntiHotlink
{
    private Logger $logger;
    private array $allowedDomains;

    /**
     * Constructor
     */
    public function __construct(array $allowedDomains = [])
    {
        $this->logger = new Logger();
        $this->allowedDomains = $allowedDomains ?: Config::get('security.allowed_domains', []);
    }

    /**
     * Validate request origin
     */
    public function validateRequest(Request $request): bool
    {
        if (!Config::get('security.enable_anti_hotlink', true)) {
            return true;
        }

        $referer = $request->headers->get('Referer', '');
        $origin = $request->headers->get('Origin', '');

        // If no referer or origin, check if direct access is allowed
        if (empty($referer) && empty($origin)) {
            return $this->isDirectAccessAllowed();
        }

        $requestDomain = $this->extractDomain($referer ?: $origin);
        $currentDomain = $request->getHost();

        // Check if request domain is in allowed list
        if (!$this->isDomainAllowed($requestDomain, $currentDomain)) {
            $this->logger->warning("Hotlink attempt blocked", [
                'referer' => $referer,
                'origin' => $origin,
                'requested_domain' => $requestDomain,
                'current_domain' => $currentDomain,
                'ip' => $request->getClientIp(),
            ]);

            throw new SecurityException(
                "Access denied: Unauthorized domain",
                SecurityException::PERMISSION_DENIED
            );
        }

        return true;
    }

    /**
     * Check if domain is allowed
     */
    private function isDomainAllowed(string $requestDomain, string $currentDomain): bool
    {
        // Allow same domain
        if ($this->normalizeDomain($requestDomain) === $this->normalizeDomain($currentDomain)) {
            return true;
        }

        // Check allowed domains list
        foreach ($this->allowedDomains as $allowed) {
            if ($this->matchesDomain($requestDomain, $allowed)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Extract domain from URL
     */
    private function extractDomain(string $url): string
    {
        $parsed = parse_url($url);
        return $parsed['host'] ?? '';
    }

    /**
     * Normalize domain
     */
    private function normalizeDomain(string $domain): string
    {
        return strtolower(preg_replace('/^www\./', '', $domain));
    }

    /**
     * Check if domain matches pattern (supports wildcards)
     */
    private function matchesDomain(string $domain, string $pattern): bool
    {
        $domain = $this->normalizeDomain($domain);
        $pattern = $this->normalizeDomain($pattern);

        if ($pattern === '*') {
            return true;
        }

        if (strpos($pattern, '*') !== false) {
            $regex = str_replace('*', '.*', preg_quote($pattern, '/'));
            return preg_match('/^' . $regex . '$/', $domain) === 1;
        }

        return $domain === $pattern;
    }

    /**
     * Check if direct access is allowed
     */
    private function isDirectAccessAllowed(): bool
    {
        return Config::get('security.allow_direct_access', false);
    }

    /**
     * Add allowed domain
     */
    public function addAllowedDomain(string $domain): self
    {
        if (!in_array($domain, $this->allowedDomains)) {
            $this->allowedDomains[] = $domain;
        }
        return $this;
    }

    /**
     * Get allowed domains
     */
    public function getAllowedDomains(): array
    {
        return $this->allowedDomains;
    }
}
