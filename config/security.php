<?php
/**
 * Security Configuration
 * Daybook Application
 */

// Start secure session
function initSecureSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        // Set secure session parameters
        ini_set('session.use_strict_mode', 1);
        ini_set('session.use_only_cookies', 1);
        ini_set('session.cookie_httponly', 1);
        
        // Set SameSite cookie (PHP 7.3+)
        if (PHP_VERSION_ID >= 70300) {
            ini_set('session.cookie_samesite', 'Lax');
        }
        
        session_name(SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path' => '/',
            'secure' => isset($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        
        session_start();
        
        // Regenerate session ID periodically
        if (!isset($_SESSION['_created'])) {
            $_SESSION['_created'] = time();
        } elseif (time() - $_SESSION['_created'] > 1800) {
            session_regenerate_id(true);
            $_SESSION['_created'] = time();
        }
    }
}

/**
 * Generate CSRF Token
 * @return string
 */
function generateCSRFToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate CSRF Token
 * @param string|null $token
 * @return bool
 */
function validateCSRFToken(?string $token): bool {
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Get CSRF Token from Request
 * @return string|null
 */
function getCSRFFromRequest(): ?string {
    // Check header first
    $headers = getallheaders();
    if (isset($headers['X-CSRF-Token'])) {
        return $headers['X-CSRF-Token'];
    }
    
    // Check POST data
    if (isset($_POST['_token'])) {
        return $_POST['_token'];
    }
    
    return null;
}

/**
 * Sanitize output for HTML
 * @param mixed $value
 * @return string
 */
function e($value): string {
    if ($value === null) {
        return '';
    }
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Sanitize input string
 * @param mixed $value
 * @return string
 */
function sanitizeString($value): string {
    if ($value === null) {
        return '';
    }
    return trim(strip_tags((string) $value));
}

/**
 * Validate email
 * @param string $email
 * @return bool
 */
function isValidEmail(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate phone number (basic)
 * @param string $phone
 * @return bool
 */
function isValidPhone(string $phone): bool {
    return preg_match('/^[0-9+\-\s()]{7,20}$/', $phone) === 1;
}

/**
 * Hash password
 * @param string $password
 * @return string
 */
function hashPassword(string $password): string {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

/**
 * Verify password
 * @param string $password
 * @param string $hash
 * @return bool
 */
function verifyPassword(string $password, string $hash): bool {
    return password_verify($password, $hash);
}

/**
 * Generate secure random token
 * @param int $length
 * @return string
 */
function generateToken(int $length = 32): string {
    return bin2hex(random_bytes($length));
}

/**
 * Get client IP address
 * @return string
 */
function getClientIP(): string {
    $headers = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'];
    
    foreach ($headers as $header) {
        if (!empty($_SERVER[$header])) {
            $ips = explode(',', $_SERVER[$header]);
            $ip = trim($ips[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }
    }
    
    return '0.0.0.0';
}

/**
 * Rate limiting check (simple implementation)
 * @param string $key
 * @param int $maxAttempts
 * @param int $decaySeconds
 * @return bool
 */
function checkRateLimit(string $key, int $maxAttempts = 5, int $decaySeconds = 60): bool {
    $cacheKey = 'rate_limit_' . md5($key);
    
    if (!isset($_SESSION[$cacheKey])) {
        $_SESSION[$cacheKey] = ['count' => 0, 'expires' => time() + $decaySeconds];
    }
    
    if ($_SESSION[$cacheKey]['expires'] < time()) {
        $_SESSION[$cacheKey] = ['count' => 0, 'expires' => time() + $decaySeconds];
    }
    
    $_SESSION[$cacheKey]['count']++;
    
    return $_SESSION[$cacheKey]['count'] <= $maxAttempts;
}
