<?php
/**
 * Authentication Middleware
 * Daybook Application
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/security.php';

/**
 * Get current authenticated user
 * @return array|null
 */
function getCurrentUser(): ?array {
    initSecureSession();
    
    if (isset($_SESSION['user_id'])) {
        $user = dbFetchOne(
            "SELECT id, username, email, full_name, role, is_active FROM users WHERE id = ? AND is_active = 1",
            [$_SESSION['user_id']]
        );
        
        if ($user) {
            return $user;
        }
        
        // User not found or inactive, clear session
        unset($_SESSION['user_id']);
    }
    
    // Check for remember me cookie
    if (isset($_COOKIE['remember_token'])) {
        $user = getUserByRememberToken($_COOKIE['remember_token']);
        if ($user) {
            $_SESSION['user_id'] = $user['id'];
            return $user;
        }
        
        // Invalid token, clear cookie
        setcookie('remember_token', '', time() - 3600, '/');
    }
    
    return null;
}

/**
 * Get user by remember token
 * @param string $token
 * @return array|null
 */
function getUserByRememberToken(string $token): ?array {
    $session = dbFetchOne(
        "SELECT us.user_id, u.id, u.username, u.email, u.full_name, u.role, u.is_active 
         FROM user_sessions us 
         JOIN users u ON us.user_id = u.id 
         WHERE us.token = ? AND us.expires_at > NOW() AND u.is_active = 1",
        [$token]
    );
    
    return $session;
}

/**
 * Check if user is authenticated
 * @return bool
 */
function isAuthenticated(): bool {
    return getCurrentUser() !== null;
}

/**
 * Check if user is admin
 * @return bool
 */
function isAdmin(): bool {
    $user = getCurrentUser();
    return $user && $user['role'] === ROLE_ADMIN;
}

/**
 * Require authentication
 * @param bool $redirect
 * @return array
 */
function requireAuth(bool $redirect = true): array {
    $user = getCurrentUser();
    
    if (!$user) {
        // Check if this is an API request
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        $isApiRequest = strpos($uri, '/api/') !== false || isAjaxRequest();
        
        if ($isApiRequest) {
            errorResponse('Authentication required', 401);
        }
        
        if ($redirect) {
            $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
            redirect(APP_URL . '/login');
        }
        
        exit;
    }
    
    return $user;
}

/**
 * Require admin role
 * @return array
 */
function requireAdmin(): array {
    $user = requireAuth();
    
    if ($user['role'] !== ROLE_ADMIN) {
        if (isAjaxRequest()) {
            errorResponse('Admin access required', 403);
        }
        
        redirect(APP_URL . '/dashboard');
    }
    
    return $user;
}

/**
 * Login user
 * @param string $username
 * @param string $password
 * @param bool $remember
 * @return array|false
 */
function loginUser(string $username, string $password, bool $remember = false) {
    // Rate limiting
    $rateKey = 'login_' . getClientIP();
    if (!checkRateLimit($rateKey, 5, 300)) {
        return false;
    }
    
    // Find user
    $user = dbFetchOne(
        "SELECT id, username, email, full_name, password_hash, role, is_active 
         FROM users WHERE (username = ? OR email = ?) AND is_active = 1",
        [$username, $username]
    );
    
    if (!$user || !verifyPassword($password, $user['password_hash'])) {
        return false;
    }
    
    // Start session
    initSecureSession();
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    
    // Update last login
    dbUpdate("UPDATE users SET last_login = NOW() WHERE id = ?", [$user['id']]);
    
    // Set remember me cookie
    if ($remember) {
        $token = generateToken(32);
        $expires = date('Y-m-d H:i:s', time() + REMEMBER_ME_LIFETIME);
        
        dbInsert(
            "INSERT INTO user_sessions (user_id, token, expires_at) VALUES (?, ?, ?)",
            [$user['id'], $token, $expires]
        );
        
        setcookie('remember_token', $token, [
            'expires' => time() + REMEMBER_ME_LIFETIME,
            'path' => '/',
            'secure' => isset($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
    }
    
    // Log activity
    logActivity($user['id'], 'login', 'user', $user['id']);
    
    unset($user['password_hash']);
    return $user;
}

/**
 * Logout user
 * @return void
 */
function logoutUser(): void {
    initSecureSession();
    
    $userId = $_SESSION['user_id'] ?? null;
    
    // Clear remember me token
    if (isset($_COOKIE['remember_token'])) {
        dbUpdate("DELETE FROM user_sessions WHERE token = ?", [$_COOKIE['remember_token']]);
        setcookie('remember_token', '', time() - 3600, '/');
    }
    
    // Log activity
    if ($userId) {
        logActivity($userId, 'logout', 'user', $userId);
    }
    
    // Destroy session
    $_SESSION = [];
    
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    
    session_destroy();
}

/**
 * Register new user
 * @param array $data
 * @return int|false
 */
function registerUser(array $data) {
    // Check if username exists
    $existing = dbFetchOne(
        "SELECT id FROM users WHERE username = ? OR email = ?",
        [$data['username'], $data['email']]
    );
    
    if ($existing) {
        return false;
    }
    
    // Create user
    $userId = dbInsert(
        "INSERT INTO users (username, email, password_hash, full_name, role) VALUES (?, ?, ?, ?, ?)",
        [
            $data['username'],
            $data['email'],
            hashPassword($data['password']),
            $data['full_name'] ?? null,
            $data['role'] ?? ROLE_USER
        ]
    );
    
    // Copy default categories from admin
    $adminCategories = dbFetchAll(
        "SELECT name, color, icon, type FROM categories WHERE user_id = 1 AND is_default = 1"
    );
    
    foreach ($adminCategories as $cat) {
        dbInsert(
            "INSERT INTO categories (user_id, name, color, icon, type, is_default) VALUES (?, ?, ?, ?, ?, 1)",
            [$userId, $cat['name'], $cat['color'], $cat['icon'], $cat['type']]
        );
    }
    
    // Log activity
    logActivity($userId, 'register', 'user', $userId);
    
    return $userId;
}

/**
 * Change user password
 * @param int $userId
 * @param string $oldPassword
 * @param string $newPassword
 * @return array
 */
function changeUserPassword(int $userId, string $oldPassword, string $newPassword): array {
    $user = dbFetchOne("SELECT password_hash FROM users WHERE id = ?", [$userId]);
    
    if (!$user || !verifyPassword($oldPassword, $user['password_hash'])) {
        return ['success' => false, 'message' => 'Current password is incorrect'];
    }
    
    $newHash = hashPassword($newPassword);
    $updated = dbUpdate("UPDATE users SET password_hash = ? WHERE id = ?", [$newHash, $userId]);
    
    if ($updated) {
        logActivity($userId, 'change_password', 'user', $userId);
        return ['success' => true, 'message' => 'Password changed successfully'];
    }
    
    return ['success' => false, 'message' => 'Failed to update password'];
}
