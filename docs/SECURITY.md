# Pvidheop - Security Best Practices

Comprehensive security guide for implementing Pvidheop in production environments.

## Table of Contents

1. [Authentication & Authorization](#authentication--authorization)
2. [Token Management](#token-management)
3. [URL Signing](#url-signing)
4. [Anti-Hotlink Protection](#anti-hotlink-protection)
5. [HTTPS & TLS](#https--tls)
6. [Rate Limiting](#rate-limiting)
7. [Access Control](#access-control)
8. [Data Protection](#data-protection)
9. [Audit Logging](#audit-logging)
10. [Deployment Security](#deployment-security)

## Authentication & Authorization

### Token-Based Authentication

Pvidheop uses JWT (JSON Web Tokens) for secure authentication. Tokens are cryptographically signed and include expiration times.

```php
<?php
use Pvidheop\Security\TokenManager;

$tokenManager = new TokenManager('your-secret-key');

// Generate token with 1 hour expiry
$token = $tokenManager->generateToken('video-001', 3600);

// Validate token
try {
    $decoded = $tokenManager->validateToken($token);
    echo "Token is valid for media: " . $decoded['media_id'];
} catch (\Exception $e) {
    echo "Invalid token: " . $e->getMessage();
}
?>
```

### Secret Key Management

**Important**: Never hardcode secret keys in your code.

```bash
# Set environment variable
export JWT_SECRET="your-very-long-random-secret-key-minimum-32-characters"
```

Generate a strong secret key:

```bash
# Using OpenSSL
openssl rand -base64 32

# Using PHP
echo bin2hex(random_bytes(32));
```

### Token Expiration

Always set appropriate token expiration times:

```php
<?php
// Short-lived tokens for sensitive content (15 minutes)
$shortToken = $tokenManager->generateToken('sensitive-video', 900);

// Medium-lived tokens for regular content (1 hour)
$mediumToken = $tokenManager->generateToken('regular-video', 3600);

// Long-lived tokens for public content (24 hours)
$longToken = $tokenManager->generateToken('public-video', 86400);
?>
```

## Token Management

### Token Validation

Always validate tokens before serving media:

```php
<?php
use Pvidheop\Security\TokenManager;
use Symfony\Component\HttpFoundation\Request;

$request = Request::createFromGlobals();
$token = $request->query->get('token');

if ($token) {
    try {
        $tokenManager->validateToken($token);
        // Token is valid, proceed with streaming
    } catch (\Exception $e) {
        http_response_code(403);
        exit("Access denied: Invalid token");
    }
} else {
    http_response_code(403);
    exit("Access denied: Token required");
}
?>
```

### Token Refresh

Implement token refresh mechanism for long sessions:

```php
<?php
// Check if token is about to expire (within 5 minutes)
if ($tokenManager->getTokenExpiry($token) < time() + 300) {
    // Refresh token with new expiry
    $newToken = $tokenManager->refreshToken($token, 3600);
    
    // Return new token to client
    header('X-New-Token: ' . $newToken);
}
?>
```

## URL Signing

### Signed URLs

Generate cryptographically signed URLs for secure media access:

```php
<?php
use Pvidheop\Security\SignedUrl;

$signedUrl = new SignedUrl('your-secret-key');

// Generate signed URL with 1 hour expiry
$url = $signedUrl->generateSignedUrl(
    'https://example.com/stream/video-001',
    'video-001',
    3600,
    ['quality' => 'hd']
);

// URL includes signature and expiration
// https://example.com/stream/video-001?media_id=video-001&expires=1705315800&signature=abc123...
?>
```

### URL Validation

Validate signed URLs before serving content:

```php
<?php
use Pvidheop\Security\SignedUrl;

$signedUrl = new SignedUrl('your-secret-key');

// Extract parameters from URL
$params = $_GET;

try {
    $signedUrl->validateSignedUrl($params);
    echo "URL is valid";
} catch (\Exception $e) {
    http_response_code(403);
    exit("Access denied: Invalid signature");
}
?>
```

## Anti-Hotlink Protection

### Domain Validation

Prevent unauthorized access from external domains:

```php
<?php
use Pvidheop\Security\AntiHotlink;
use Symfony\Component\HttpFoundation\Request;

$antiHotlink = new AntiHotlink([
    'example.com',
    'app.example.com',
    '*.example.com', // Wildcard support
]);

$request = Request::createFromGlobals();

try {
    $antiHotlink->validateRequest($request);
    // Request is from allowed domain
} catch (\Exception $e) {
    http_response_code(403);
    exit("Access denied: Unauthorized domain");
}
?>
```

### Referer Header Validation

Check HTTP Referer header to prevent hotlinking:

```php
<?php
$referer = $_SERVER['HTTP_REFERER'] ?? '';
$allowedDomains = ['example.com', 'app.example.com'];

if (!empty($referer)) {
    $domain = parse_url($referer, PHP_URL_HOST);
    
    if (!in_array($domain, $allowedDomains)) {
        http_response_code(403);
        exit("Hotlinking not allowed");
    }
}
?>
```

## HTTPS & TLS

### Enforce HTTPS

Always use HTTPS in production:

```php
<?php
// Redirect HTTP to HTTPS
if (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS'] === 'off') {
    $url = 'https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
    header("Location: $url", true, 301);
    exit;
}

// Add HSTS header
header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
?>
```

### Certificate Management

Use valid SSL/TLS certificates:

```bash
# Using Let's Encrypt (free)
sudo certbot certonly --webroot -w /var/www/html -d example.com

# Configure in Nginx
ssl_certificate /etc/letsencrypt/live/example.com/fullchain.pem;
ssl_certificate_key /etc/letsencrypt/live/example.com/privkey.pem;
```

## Rate Limiting

### API Rate Limiting

Implement rate limiting to prevent abuse:

```php
<?php
use Pvidheop\Config\Config;

// Configure rate limiting
Config::set('api.rate_limit', 1000);
Config::set('api.rate_limit_window', 3600); // 1 hour

// Check rate limit
$clientIp = $_SERVER['REMOTE_ADDR'];
$key = "rate_limit:{$clientIp}";

// Using Redis for distributed rate limiting
$redis = new Redis();
$redis->connect('localhost', 6379);

$requestCount = $redis->incr($key);
if ($requestCount === 1) {
    $redis->expire($key, 3600);
}

if ($requestCount > 1000) {
    http_response_code(429);
    exit("Too many requests");
}
?>
```

### Per-User Rate Limiting

Implement per-user rate limits:

```php
<?php
$userId = $request->getAttribute('user_id');
$key = "rate_limit:user:{$userId}";

$requestCount = $redis->incr($key);
if ($requestCount > 100) { // 100 requests per hour per user
    http_response_code(429);
    exit("User rate limit exceeded");
}
?>
```

## Access Control

### Privacy Levels

Implement proper privacy controls:

```php
<?php
use Pvidheop\Media\MediaManager;

// Public media - accessible to everyone
$pvidheop->registerMedia(
    'public-video',
    '/path/to/video.mp4',
    'video',
    ['title' => 'Public Video'],
    MediaManager::PRIVACY_PUBLIC
);

// Private media - accessible only to owner
$pvidheop->registerMedia(
    'private-video',
    '/path/to/video.mp4',
    'video',
    ['title' => 'Private Video'],
    MediaManager::PRIVACY_PRIVATE,
    'user-123'
);

// Protected media - accessible with token
$pvidheop->registerMedia(
    'protected-video',
    '/path/to/video.mp4',
    'video',
    ['title' => 'Protected Video'],
    MediaManager::PRIVACY_PROTECTED,
    'user-123'
);
?>
```

### User-Based Access Control

Implement role-based access control:

```php
<?php
function canAccessMedia($userId, $media) {
    // Public media is accessible to everyone
    if ($media->getPrivacy() === 'public') {
        return true;
    }
    
    // Private media is accessible only to owner
    if ($media->getPrivacy() === 'private') {
        return $userId === $media->getOwner();
    }
    
    // Protected media requires valid token
    if ($media->getPrivacy() === 'protected') {
        return $userId !== null;
    }
    
    return false;
}

// Check access before serving
if (!canAccessMedia($userId, $media)) {
    http_response_code(403);
    exit("Access denied");
}
?>
```

## Data Protection

### File Permissions

Set proper file permissions:

```bash
# Media files should not be directly accessible
chmod 750 /var/media
chmod 640 /var/media/videos/*
chmod 640 /var/media/audio/*

# Set ownership
chown -R www-data:www-data /var/media
```

### Encryption at Rest

Encrypt sensitive media files:

```php
<?php
// Using OpenSSL for encryption
function encryptFile($inputFile, $outputFile, $key) {
    $plaintext = file_get_contents($inputFile);
    $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length('aes-256-cbc'));
    $encrypted = openssl_encrypt($plaintext, 'aes-256-cbc', $key, 0, $iv);
    
    file_put_contents($outputFile, $iv . $encrypted);
}

function decryptFile($inputFile, $outputFile, $key) {
    $data = file_get_contents($inputFile);
    $iv = substr($data, 0, 16);
    $encrypted = substr($data, 16);
    $decrypted = openssl_decrypt($encrypted, 'aes-256-cbc', $key, 0, $iv);
    
    file_put_contents($outputFile, $decrypted);
}
?>
```

## Audit Logging

### Access Logging

Log all media access attempts:

```php
<?php
$logger = $pvidheop->getLogger();

$logger->info("Media accessed", [
    'media_id' => $mediaId,
    'user_id' => $userId,
    'ip' => $_SERVER['REMOTE_ADDR'],
    'timestamp' => date('Y-m-d H:i:s'),
]);

// Log failed access attempts
$logger->warning("Unauthorized access attempt", [
    'media_id' => $mediaId,
    'ip' => $_SERVER['REMOTE_ADDR'],
    'reason' => 'Invalid token',
]);
?>
```

### Security Event Logging

Log security-related events:

```php
<?php
// Log token generation
$logger->info("Token generated", [
    'media_id' => $mediaId,
    'expiry' => $expiryTime,
    'user_id' => $userId,
]);

// Log anti-hotlink violations
$logger->warning("Hotlink attempt blocked", [
    'referer' => $_SERVER['HTTP_REFERER'],
    'ip' => $_SERVER['REMOTE_ADDR'],
]);

// Log rate limit violations
$logger->warning("Rate limit exceeded", [
    'user_id' => $userId,
    'ip' => $_SERVER['REMOTE_ADDR'],
]);
?>
```

## Deployment Security

### Environment Configuration

Secure environment setup:

```bash
# .env file (never commit to version control)
JWT_SECRET="your-secret-key"
FFMPEG_PATH="/usr/bin/ffmpeg"
STORAGE_PATH="/var/media"
LOG_PATH="/var/log/pvidheop"

# Add to .gitignore
echo ".env" >> .gitignore
echo ".env.local" >> .gitignore
```

### Web Server Configuration

#### Nginx

```nginx
# Nginx configuration
server {
    listen 443 ssl http2;
    server_name example.com;

    # SSL configuration
    ssl_certificate /etc/letsencrypt/live/example.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/example.com/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers HIGH:!aNULL:!MD5;

    # Security headers
    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-XSS-Protection "1; mode=block" always;

    # Disable directory listing
    autoindex off;

    # Protect sensitive files
    location ~ /\. {
        deny all;
    }

    location ~ /\.env {
        deny all;
    }

    # PHP configuration
    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.0-fpm.sock;
        fastcgi_index index.php;
        include fastcgi_params;
    }
}
```

#### Apache

```apache
# Apache configuration
<VirtualHost *:443>
    ServerName example.com

    # SSL configuration
    SSLEngine on
    SSLCertificateFile /etc/letsencrypt/live/example.com/fullchain.pem
    SSLCertificateKeyFile /etc/letsencrypt/live/example.com/privkey.pem

    # Security headers
    Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains"
    Header always set X-Content-Type-Options "nosniff"
    Header always set X-Frame-Options "SAMEORIGIN"
    Header always set X-XSS-Protection "1; mode=block"

    # Disable directory listing
    <Directory /var/www/html>
        Options -Indexes
    </Directory>

    # Protect sensitive files
    <FilesMatch "^\.">
        Deny from all
    </FilesMatch>

    <FilesMatch "\.env$">
        Deny from all
    </FilesMatch>
</VirtualHost>
```

### Firewall Rules

```bash
# Allow only necessary ports
sudo ufw allow 22/tcp    # SSH
sudo ufw allow 80/tcp    # HTTP (redirect to HTTPS)
sudo ufw allow 443/tcp   # HTTPS
sudo ufw enable
```

## Security Checklist

- [ ] Use HTTPS/TLS in production
- [ ] Store JWT secret in environment variables
- [ ] Implement token expiration
- [ ] Enable anti-hotlink protection
- [ ] Set proper file permissions
- [ ] Implement rate limiting
- [ ] Enable audit logging
- [ ] Use strong passwords for database
- [ ] Keep dependencies updated
- [ ] Implement CORS properly
- [ ] Validate all user input
- [ ] Use prepared statements for database queries
- [ ] Implement proper error handling
- [ ] Monitor security logs
- [ ] Regular security audits
- [ ] Backup critical data
- [ ] Test disaster recovery

## Security Headers

Implement important security headers:

```php
<?php
// Prevent clickjacking
header('X-Frame-Options: SAMEORIGIN');

// Prevent MIME type sniffing
header('X-Content-Type-Options: nosniff');

// Enable XSS protection
header('X-XSS-Protection: 1; mode=block');

// CORS headers
header('Access-Control-Allow-Origin: https://trusted-domain.com');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Content Security Policy
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'");
?>
```

## Incident Response

### Security Incident Procedures

1. **Detect**: Monitor logs for suspicious activity
2. **Respond**: Isolate affected systems
3. **Investigate**: Analyze logs and determine scope
4. **Remediate**: Fix vulnerabilities
5. **Recover**: Restore systems to normal operation
6. **Review**: Conduct post-incident review

### Emergency Token Revocation

```php
<?php
// Revoke all tokens for a user
function revokeUserTokens($userId) {
    $redis = new Redis();
    $redis->connect('localhost', 6379);
    
    $key = "revoked_tokens:user:{$userId}";
    $redis->set($key, time());
    $redis->expire($key, 86400); // 24 hours
}

// Check if token is revoked
function isTokenRevoked($userId, $token) {
    $redis = new Redis();
    $redis->connect('localhost', 6379);
    
    $key = "revoked_tokens:user:{$userId}";
    return $redis->exists($key);
}
?>
```

## Additional Resources

- [OWASP Top 10](https://owasp.org/www-project-top-ten/)
- [PHP Security Guide](https://www.php.net/manual/en/security.php)
- [JWT Best Practices](https://tools.ietf.org/html/rfc8725)
- [NIST Cybersecurity Framework](https://www.nist.gov/cyberframework/)
