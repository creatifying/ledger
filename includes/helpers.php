<?php
/**
 * Helper Functions
 * Daybook Application
 */

/**
 * Format currency amount
 * @param float $amount
 * @param bool $showSymbol
 * @return string
 */
function formatCurrency(float $amount, bool $showSymbol = true): string {
    $formatted = number_format(abs($amount), CURRENCY_DECIMALS);
    
    if ($showSymbol) {
        $formatted = APP_CURRENCY_SYMBOL . $formatted;
    }
    
    if ($amount < 0) {
        $formatted = '-' . $formatted;
    }
    
    return $formatted;
}

/**
 * Format date for display
 * @param string $date
 * @param string $format
 * @return string
 */
function formatDate(string $date, string $format = DISPLAY_DATE_FORMAT): string {
    try {
        $dt = new DateTime($date);
        return $dt->format($format);
    } catch (Exception $e) {
        return $date;
    }
}

/**
 * Format datetime for display
 * @param string $datetime
 * @return string
 */
function formatDateTime(string $datetime): string {
    return formatDate($datetime, DISPLAY_DATETIME_FORMAT);
}

/**
 * Get relative time (e.g., "2 hours ago")
 * @param string $datetime
 * @return string
 */
function timeAgo(string $datetime): string {
    try {
        $time = new DateTime($datetime);
        $now = new DateTime();
        $diff = $now->diff($time);
        
        if ($diff->y > 0) {
            return $diff->y . ' year' . ($diff->y > 1 ? 's' : '') . ' ago';
        }
        if ($diff->m > 0) {
            return $diff->m . ' month' . ($diff->m > 1 ? 's' : '') . ' ago';
        }
        if ($diff->d > 0) {
            if ($diff->d == 1) return 'Yesterday';
            return $diff->d . ' days ago';
        }
        if ($diff->h > 0) {
            return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
        }
        if ($diff->i > 0) {
            return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' ago';
        }
        
        return 'Just now';
    } catch (Exception $e) {
        return $datetime;
    }
}

/**
 * Get transaction type info
 * @param string $type
 * @return array
 */
function getTransactionType(string $type): array {
    return TRANSACTION_TYPES[$type] ?? ['label' => ucfirst($type), 'color' => 'gray', 'direction' => 'out'];
}

/**
 * Get payment mode info
 * @param string $mode
 * @return array
 */
function getPaymentMode(string $mode): array {
    return PAYMENT_MODES[$mode] ?? ['label' => ucfirst($mode), 'icon' => 'question-mark-circle'];
}

/**
 * Generate pagination data
 * @param int $totalItems
 * @param int $currentPage
 * @param int $perPage
 * @return array
 */
function paginate(int $totalItems, int $currentPage = 1, int $perPage = ITEMS_PER_PAGE): array {
    $totalPages = max(1, ceil($totalItems / $perPage));
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset = ($currentPage - 1) * $perPage;
    
    return [
        'total_items' => $totalItems,
        'per_page' => $perPage,
        'current_page' => $currentPage,
        'total_pages' => $totalPages,
        'offset' => $offset,
        'has_prev' => $currentPage > 1,
        'has_next' => $currentPage < $totalPages,
        'prev_page' => $currentPage > 1 ? $currentPage - 1 : null,
        'next_page' => $currentPage < $totalPages ? $currentPage + 1 : null
    ];
}

/**
 * Build query string from array
 * @param array $params
 * @param array $merge
 * @return string
 */
function buildQueryString(array $params, array $merge = []): string {
    $params = array_merge($params, $merge);
    $params = array_filter($params, fn($v) => $v !== null && $v !== '');
    return http_build_query($params);
}

/**
 * Get balance status
 * @param float $balance
 * @return array
 */
function getBalanceStatus(float $balance): array {
    if ($balance > 0) {
        return [
            'status' => 'due',
            'label' => 'Due',
            'color' => 'red',
            'description' => 'They owe you'
        ];
    } elseif ($balance < 0) {
        return [
            'status' => 'advance',
            'label' => 'Advance',
            'color' => 'green',
            'description' => 'You owe them'
        ];
    } else {
        return [
            'status' => 'settled',
            'label' => 'Settled',
            'color' => 'gray',
            'description' => 'No balance'
        ];
    }
}

/**
 * Redirect to URL
 * @param string $url
 * @return never
 */
function redirect(string $url): never {
    header('Location: ' . $url);
    exit;
}

/**
 * Send JSON response
 * @param mixed $data
 * @param int $statusCode
 * @return never
 */
function jsonResponse($data, int $statusCode = 200): never {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Send error response
 * @param string $message
 * @param int $statusCode
 * @param array $errors
 * @return never
 */
function errorResponse(string $message, int $statusCode = 400, array $errors = []): never {
    jsonResponse([
        'success' => false,
        'message' => $message,
        'errors' => $errors
    ], $statusCode);
}

/**
 * Send success response
 * @param mixed $data
 * @param string $message
 * @return never
 */
function successResponse($data = null, string $message = 'Success'): never {
    jsonResponse([
        'success' => true,
        'message' => $message,
        'data' => $data
    ]);
}

/**
 * Get input from request (GET or POST)
 * @param string $key
 * @param mixed $default
 * @return mixed
 */
function input(string $key, $default = null) {
    return $_POST[$key] ?? $_GET[$key] ?? $default;
}

/**
 * Get JSON input from request body
 * @return array
 */
function getJsonInput(): array {
    $input = file_get_contents('php://input');
    if (empty($input)) {
        return [];
    }
    
    $data = json_decode($input, true);
    return is_array($data) ? $data : [];
}

/**
 * Check if request is AJAX
 * @return bool
 */
function isAjaxRequest(): bool {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Get request method
 * @return string
 */
function getRequestMethod(): string {
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
}

/**
 * Log activity
 * @param int $userId
 * @param string $action
 * @param string|null $entityType
 * @param int|null $entityId
 * @param array $details
 * @return void
 */
function logActivity(int $userId, string $action, ?string $entityType = null, ?int $entityId = null, array $details = []): void {
    try {
        dbInsert(
            "INSERT INTO activity_log (user_id, action, entity_type, entity_id, details, ip_address) 
             VALUES (?, ?, ?, ?, ?, ?)",
            [$userId, $action, $entityType, $entityId, json_encode($details), getClientIP()]
        );
    } catch (Exception $e) {
        error_log("Failed to log activity: " . $e->getMessage());
    }
}

/**
 * Flash message to session
 * @param string $type
 * @param string $message
 * @return void
 */
function flash(string $type, string $message): void {
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * Get and clear flash messages
 * @return array
 */
function getFlashMessages(): array {
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}
