# JWT OAuth Authentication Setup Guide

> File: docs/JWT_SETUP_GUIDE.md — notes for JWT token and refresh token setup.

## Overview

This guide covers the implementation of JWT (JSON Web Token) authentication with OAuth-style functionality and automatic logout after 15 minutes of inactivity.

## Files Created

### JWT Core Files

1. **jwt_handler.php** - JWT token creation, verification, and refresh logic
2. **token_middleware.php** - Middleware to verify JWT tokens on protected endpoints
3. **login_jwt.php** - JWT-based login (replaces login_process.php)
4. **refresh_token.php** - Token refresh endpoint
5. **logout_jwt.php** - Logout endpoint with token revocation
6. **dashboard_jwt.html** - Dashboard with JWT and inactivity tracking

### Updated Files

- **login.html** - Updated to use JWT backend
- **database_setup.sql** - Updated with refresh_tokens table

## Database Setup

### New Table: refresh_tokens

```sql
CREATE TABLE IF NOT EXISTS refresh_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token LONGTEXT NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_expires_at (expires_at)
);
```

Run this in your MySQL database to create the refresh tokens table.

## JWT Token Structure

### Access Token (1 hour expiry)

```json
{
  "header": {
    "alg": "HS256",
    "typ": "JWT"
  },
  "payload": {
    "data": {
      "id": 1,
      "username": "john_doe",
      "email": "john@example.com",
      "last_activity": 1234567890
    },
    "iat": 1234567890,
    "exp": 1234571490,
    "last_activity": 1234567890
  },
  "signature": "HMACSHA256(header.payload, secret)"
}
```

### Refresh Token (7 days expiry)

```json
{
  "payload": {
    "data": {
      "id": 1,
      "username": "john_doe",
      "email": "john@example.com"
    },
    "type": "refresh",
    "iat": 1234567890,
    "exp": 1235172690
  }
}
```

## Configuration

### Secret Key

Update the secret key in `jwt_handler.php`:

```php
private $secret_key = 'your-super-secret-key-change-in-production-' . date('Y');
```

For production, use environment variables:

```php
$secret_key = $_ENV['JWT_SECRET_KEY'] ?? 'fallback-key';
```

### Timeouts (in jwt_handler.php)

```php
private $token_expiry = 3600;              // 1 hour in seconds
private $refresh_token_expiry = 604800;    // 7 days in seconds
private $inactivity_timeout = 900;         // 15 minutes in seconds
```

## Authentication Flow

### Login Flow

1. User submits email & password via login.html
2. `login_jwt.php` validates credentials
3. Password verified against bcrypt hash
4. JWT tokens created (access + refresh)
5. Access token stored in HTTP-only cookie
6. Refresh token stored in secure cookie (if "Remember Me" checked)
7. Tokens returned in JSON response
8. User redirected to `dashboard_jwt.html`

### Protected Endpoint Access

1. Frontend sends request with JWT token
2. Token in Authorization header or cookie
3. `token_middleware.php` verifies token signature
4. Checks token expiration
5. Validates inactivity timeout (15 min)
6. Grants access if all checks pass
7. Returns 401 Unauthorized if invalid

### Token Refresh Flow

1. Access token expires
2. Frontend calls `refresh_token.php` with refresh token
3. Refresh token validated
4. Checked against database (not revoked)
5. New access token generated
6. Old refresh token remains valid (reusable)
7. New access token returned

### Logout Flow

1. User clicks logout
2. `logout_jwt.php` called
3. Refresh token revoked in database
4. JWT cookies cleared
5. User redirected to login page

## Inactivity Timeout (15 Minutes)

### How It Works

- Tracked in `dashboard_jwt.html` using JavaScript
- Monitors: mouse movement, keyboard input, scroll, touch, click
- Displays warning when 1 minute remains
- Auto-logs out when timeout reached

### Events Tracked

- `mousedown`
- `keydown`
- `scroll`
- `touchstart`
- `click`

### Timer Display

```javascript
Time Until Auto-Logout: MM:SS (updates every second)
Last Activity: X minutes ago
```

## API Endpoints

### POST /login_jwt.php

**Request:**

```
email=user@example.com
password=password123
remember=1 (optional)
```

**Response (Success):**

```json
{
  "success": true,
  "message": "Login successful!",
  "access_token": "eyJ0eXAiOiJKV1QiLC...",
  "refresh_token": "eyJ0eXAiOiJKV1QiLC...",
  "expires_in": 3600,
  "inactivity_timeout": 900,
  "redirect": "dashboard_jwt.html"
}
```

**Response (Error):**

```json
{
  "success": false,
  "message": "Invalid password"
}
```

### POST /refresh_token.php

**Request:**

```
refresh_token=eyJ0eXAiOiJKV1QiLC...
```

**Response (Success):**

```json
{
  "success": true,
  "message": "Token refreshed successfully",
  "access_token": "eyJ0eXAiOiJKV1QiLC...",
  "expires_in": 3600
}
```

### POST /logout_jwt.php

**Request:**

```
refresh_token=eyJ0eXAiOiJKV1QiLC... (optional)
```

**Response:**

```json
{
  "success": true,
  "message": "Logged out successfully"
}
```

## Using JWT in Protected Pages

### PHP Backend Protection

```php
<?php
include 'token_middleware.php';

// This will verify JWT token or return 401
$decoded = requireJWTAuth();

// Access user data
$user_id = $decoded['data']['id'];
$username = $decoded['data']['username'];
$email = $decoded['data']['email'];
?>
```

### Frontend Token Access

Access tokens are in HTTP-only cookies, so not directly accessible to JavaScript. However, you can:

1. Store user data in `sessionStorage` after login
2. Use refresh endpoint to validate token is still valid
3. Check inactivity timer

## Security Best Practices

### ✅ Implemented

- HMAC SHA-256 signature verification
- HTTP-only cookies for access tokens
- Constant-time string comparison (prevent timing attacks)
- Prepared statements (prevent SQL injection)
- Bcrypt password hashing
- Refresh token database revocation

### ⚠️ For Production

1. **Use HTTPS Only**
   - Set `secure=true` in setcookie()
   - Tokens exposed in transit if not encrypted

2. **Environment Variables**
   - Store JWT secret key in environment
   - Never commit secrets to version control

3. **Rate Limiting**
   - Limit login attempts per IP
   - Limit token refresh requests

4. **CORS Headers**
   - Configure allowed origins if API is accessed from different domain
   - Header validation in `login_jwt.php`

5. **Token Blacklist**
   - For immediate logout enforcement
   - Check token in blacklist before accepting

6. **Logging & Monitoring**
   - Log failed login attempts
   - Monitor suspicious token usage
   - Alert on multiple refresh requests

## Troubleshooting

### "Unauthorized" Error

- Check if token is in cookie or header
- Verify secret key matches in jwt_handler
- Check token hasn't expired

### Token Not Refreshing

- Verify refresh token in database
- Check expires_at timestamp
- Ensure refresh token endpoint is accessible

### Auto-logout Not Working

- Check browser console for errors
- Verify JavaScript is enabled
- Check if activity events are being tracked

### Inactivity Timer Showing Wrong Time

- Clear browser cache
- Check system time is correct
- Verify token_middleware calculations

## Testing

### Test Login with JWT

```bash
curl -X POST http://localhost/website/login_jwt.php \
  -d "email=test@example.com&password=password123"
```

### Test Token Refresh

```bash
curl -X POST http://localhost/website/refresh_token.php \
  -d "refresh_token=TOKEN_HERE"
```

### Test Protected Endpoint

```bash
curl -X POST http://localhost/website/logout_jwt.php \
  -H "Authorization: Bearer TOKEN_HERE"
```

## URLs

- **Login:** http://localhost/website/login.html
- **Dashboard:** http://localhost/website/dashboard_jwt.html
- **JWT Login API:** http://localhost/website/login_jwt.php
- **Token Refresh API:** http://localhost/website/refresh_token.php
- **Logout API:** http://localhost/website/logout_jwt.php

## Next Steps

1. **Email Verification** - Add email confirmation before account activation
2. **OAuth Providers** - Integrate Google/GitHub OAuth
3. **Token Rotation** - Implement automatic token rotation
4. **Audit Logging** - Log all authentication events
5. **Device Management** - Allow users to manage active sessions

---

**Last Updated:** May 16, 2026
**Version:** 2.0 (JWT Implementation)
