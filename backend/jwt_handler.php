<?php

/**
 * JWT Token Handler
 * Handles creation, verification, and refresh of JWT tokens
 */

class JWTHandler
{
    private $secret_key;
    private $algorithm = 'HS256';
    private $token_expiry = 3600; // 1 hour
    private $refresh_token_expiry = 604800; // 7 days
    private $inactivity_timeout = 900; // 15 minutes in seconds

    public function __construct($secret_key = null)
    {
        // In production, use environment variable for secret key
        $this->secret_key = $secret_key ?? 'your-super-secret-key-change-in-production-' . date('Y');
    }

    /**
     * Create a new JWT token
     */
    public function createToken($data)
    {
        $header = $this->base64UrlEncode(json_encode([
            'alg' => $this->algorithm,
            'typ' => 'JWT'
        ]));

        $payload = $this->base64UrlEncode(json_encode([
            'data' => $data,
            'iat' => time(), // issued at
            'exp' => time() + $this->token_expiry, // expiration time
            'last_activity' => time() // track inactivity
        ]));

        $signature = $this->base64UrlEncode(
            hash_hmac('sha256', "$header.$payload", $this->secret_key, true)
        );

        return "$header.$payload.$signature";
    }

    /**
     * Create a refresh token for extended sessions
     */
    public function createRefreshToken($data)
    {
        $header = $this->base64UrlEncode(json_encode([
            'alg' => $this->algorithm,
            'typ' => 'JWT'
        ]));

        $payload = $this->base64UrlEncode(json_encode([
            'data' => $data,
            'iat' => time(),
            'exp' => time() + $this->refresh_token_expiry,
            'type' => 'refresh'
        ]));

        $signature = $this->base64UrlEncode(
            hash_hmac('sha256', "$header.$payload", $this->secret_key, true)
        );

        return "$header.$payload.$signature";
    }

    /**
     * Verify and decode JWT token
     */
    public function verifyToken($token)
    {
        $parts = explode('.', $token);

        if (count($parts) !== 3) {
            return false;
        }

        list($header, $payload, $signature) = $parts;

        // Verify signature
        $expected_signature = $this->base64UrlEncode(
            hash_hmac('sha256', "$header.$payload", $this->secret_key, true)
        );

        if (!$this->constantTimeComparison($signature, $expected_signature)) {
            return false;
        }

        // Decode payload
        $decoded = json_decode($this->base64UrlDecode($payload), true);

        if (!$decoded) {
            return false;
        }

        // Check expiration
        if ($decoded['exp'] < time()) {
            return false;
        }

        // Check for inactivity timeout
        $last_activity = $decoded['last_activity'] ?? 0;
        if (time() - $last_activity > $this->inactivity_timeout) {
            return false; // Token expired due to inactivity
        }

        return $decoded;
    }

    /**
     * Update last activity time in token
     */
    public function updateActivity($token)
    {
        $decoded = $this->verifyToken($token);

        if (!$decoded) {
            return false;
        }

        // Update last activity and create new token
        $decoded['data']['last_activity'] = time();
        return $this->createToken($decoded['data']);
    }

    /**
     * Base64 URL encode
     */
    private function base64UrlEncode($data)
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Base64 URL decode
     */
    private function base64UrlDecode($data)
    {
        return base64_decode(strtr($data, '-_', '+/') . str_repeat('=', strlen($data) % 4));
    }

    /**
     * Constant time string comparison to prevent timing attacks
     */
    private function constantTimeComparison($known, $user)
    {
        return hash_equals($known, $user);
    }

    /**
     * Get token expiry time in seconds
     */
    public function getTokenExpiry()
    {
        return $this->token_expiry;
    }

    /**
     * Get inactivity timeout in seconds
     */
    public function getInactivityTimeout()
    {
        return $this->inactivity_timeout;
    }
}
