<?php
/**
 * Authentication API
 * Daybook Application
 */

$api = $GLOBALS['api'];
$method = $api['method'];
$action = $api['action'] ?? $api['segments'][1] ?? null;

switch ($method) {
    case 'POST':
        if ($action === 'login') {
            handleLogin();
        } elseif ($action === 'register') {
            errorResponse('Registration is disabled', 403);
            // handleRegister(); 
        } elseif ($action === 'logout') {
            handleLogout();
        } else {
            errorResponse('Invalid action', 400);
        }
        break;
        
    case 'GET':
        if ($action === 'me' || $action === 'user') {
            handleGetCurrentUser();
        } elseif ($action === 'csrf') {
            handleGetCSRF();
        } else {
            errorResponse('Invalid action', 400);
        }
        break;
        
    default:
        errorResponse('Method not allowed', 405);
}

/**
 * Handle login
 */
function handleLogin(): void {
    $data = getJsonInput();
    
    $validator = validate($data)
        ->required('username', 'Username or Email')
        ->required('password');
    
    if ($validator->fails()) {
        errorResponse($validator->firstError(), 400, $validator->errors());
    }
    
    $user = loginUser(
        sanitizeString($data['username']),
        $data['password'],
        !empty($data['remember'])
    );
    
    if (!$user) {
        errorResponse('Invalid credentials', 401);
    }
    
    successResponse([
        'user' => $user,
        'csrf_token' => generateCSRFToken()
    ], 'Login successful');
}

/**
 * Handle registration
 */
function handleRegister(): void {
    $data = getJsonInput();
    
    $validator = validate($data)
        ->required('username')
        ->minLength('username', 3)
        ->maxLength('username', 50)
        ->required('email')
        ->email('email')
        ->required('password')
        ->minLength('password', 6)
        ->required('password_confirm', 'Password confirmation')
        ->matches('password_confirm', 'password');
    
    if ($validator->fails()) {
        errorResponse($validator->firstError(), 400, $validator->errors());
    }
    
    // Check if username exists
    $existing = dbFetchOne(
        "SELECT id FROM users WHERE username = ?",
        [sanitizeString($data['username'])]
    );
    
    if ($existing) {
        errorResponse('Username already taken', 400, ['username' => 'Username already taken']);
    }
    
    // Check if email exists
    $existing = dbFetchOne(
        "SELECT id FROM users WHERE email = ?",
        [sanitizeString($data['email'])]
    );
    
    if ($existing) {
        errorResponse('Email already registered', 400, ['email' => 'Email already registered']);
    }
    
    $userId = registerUser([
        'username' => sanitizeString($data['username']),
        'email' => sanitizeString($data['email']),
        'password' => $data['password'],
        'full_name' => sanitizeString($data['full_name'] ?? '')
    ]);
    
    if (!$userId) {
        errorResponse('Registration failed', 500);
    }
    
    // Auto login
    $user = loginUser(sanitizeString($data['username']), $data['password']);
    
    successResponse([
        'user' => $user,
        'csrf_token' => generateCSRFToken()
    ], 'Registration successful');
}

/**
 * Handle logout
 */
function handleLogout(): void {
    logoutUser();
    successResponse(null, 'Logged out successfully');
}

/**
 * Get current user
 */
function handleGetCurrentUser(): void {
    $user = getCurrentUser();
    
    if (!$user) {
        errorResponse('Not authenticated', 401);
    }
    
    successResponse([
        'user' => $user,
        'csrf_token' => generateCSRFToken()
    ]);
}

/**
 * Get CSRF token
 */
function handleGetCSRF(): void {
    successResponse([
        'csrf_token' => generateCSRFToken()
    ]);
}
