<?php
/**
 * API Router
 * Daybook Application
 */

header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('X-XSS-Protection: 1; mode=block');
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.tailwindcss.com https://code.jquery.com https://fonts.googleapis.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data:; connect-src 'self';");
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token, X-Requested-With');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/auth_middleware.php';
require_once __DIR__ . '/../includes/notifications.php';

// Initialize session
initSecureSession();

// Get request info
$method = getRequestMethod();
$uri = $_SERVER['REQUEST_URI'] ?? '';
$path = parse_url($uri, PHP_URL_PATH);

// Handle different path formats
$path = preg_replace('#^/daybook/api/?#', '', $path);
$path = preg_replace('#^api/?#', '', $path);
$path = preg_replace('#/index\.php$#', '', $path);
$path = trim($path, '/');

// Route mapping
$routes = [
    'auth' => __DIR__ . '/auth.php',
    'people' => __DIR__ . '/people.php',
    'transactions' => __DIR__ . '/transactions.php',
    'dashboard' => __DIR__ . '/dashboard.php',
    'categories' => __DIR__ . '/categories.php',
    'export' => __DIR__ . '/export.php',
    'settings' => __DIR__ . '/settings.php'
];

// Extract endpoint
$segments = explode('/', $path);
$endpoint = $segments[0] ?? '';
$resourceId = isset($segments[1]) && is_numeric($segments[1]) ? (int)$segments[1] : null;
$action = isset($segments[1]) && !is_numeric($segments[1]) ? $segments[1] : ($segments[2] ?? null);

// CSRF validation for non-GET requests (except auth login)
if ($method !== 'GET' && !($endpoint === 'auth' && $action === 'login')) {
    $token = getCSRFFromRequest();
    if (!validateCSRFToken($token)) {
        // For login, always allow
        if ($endpoint !== 'auth') {
            errorResponse('Invalid CSRF token', 403);
        }
    }
}

// Route request
if (isset($routes[$endpoint])) {
    // Pass data to endpoint handler
    $GLOBALS['api'] = [
        'method' => $method,
        'endpoint' => $endpoint,
        'resource_id' => $resourceId,
        'action' => $action,
        'segments' => $segments
    ];
    
    require $routes[$endpoint];
} else {
    // Debug info
    errorResponse('Endpoint not found: ' . $endpoint, 404);
}
