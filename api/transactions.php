<?php
/**
 * Transactions API
 * Daybook Application
 */

$api = $GLOBALS['api'];
$method = $api['method'];
$resourceId = $api['resource_id'];
$action = $api['action'];

// Require authentication
$user = requireAuth();
$userId = $user['id'];

switch ($method) {
    case 'GET':
        if ($resourceId) {
            getTransaction($userId, $resourceId);
        } else {
            getTransactions($userId);
        }
        break;
        
    case 'POST':
        createTransaction($userId);
        break;
        
    case 'PUT':
    case 'PATCH':
        if (!$resourceId) {
            errorResponse('Transaction ID required', 400);
        }
        if ($action === 'settle') {
            settleTransaction($userId, $resourceId);
        } else {
            updateTransaction($userId, $resourceId);
        }
        break;
        
    case 'DELETE':
        if (!$resourceId) {
            errorResponse('Transaction ID required', 400);
        }
        deleteTransaction($userId, $resourceId);
        break;
        
    default:
        errorResponse('Method not allowed', 405);
}

/**
 * Get all transactions with filters
 */
function getTransactions(int $userId): void {
    // Filters
    $personId = input('person_id') ? (int)input('person_id') : null;
    $type = sanitizeString(input('type', ''));
    $categoryId = input('category_id') ? (int)input('category_id') : null;
    $paymentMode = sanitizeString(input('payment_mode', ''));
    $dateFrom = sanitizeString(input('date_from', ''));
    $dateTo = sanitizeString(input('date_to', ''));
    $search = sanitizeString(input('search', ''));
    $isSettled = input('is_settled');
    
    // Sorting
    $sortBy = sanitizeString(input('sort', 'date'));
    $sortDir = strtoupper(input('order', 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
    
    // Pagination
    $page = max(1, (int)input('page', 1));
    $perPage = min(MAX_ITEMS_PER_PAGE, max(1, (int)input('per_page', ITEMS_PER_PAGE)));
    
    // Build query
    $where = ["t.user_id = ?"];
    $params = [$userId];
    
    if ($personId) {
        $where[] = "t.person_id = ?";
        $params[] = $personId;
    }
    
    if ($type && isset(TRANSACTION_TYPES[$type])) {
        $where[] = "t.type = ?";
        $params[] = $type;
    }
    
    if ($categoryId) {
        $where[] = "t.category_id = ?";
        $params[] = $categoryId;
    }
    
    if ($paymentMode && isset(PAYMENT_MODES[$paymentMode])) {
        $where[] = "t.payment_mode = ?";
        $params[] = $paymentMode;
    }
    
    if ($dateFrom) {
        $where[] = "t.date >= ?";
        $params[] = $dateFrom;
    }
    
    if ($dateTo) {
        $where[] = "t.date <= ?";
        $params[] = $dateTo;
    }
    
    if ($isSettled !== null && $isSettled !== '') {
        $where[] = "t.is_settled = ?";
        $params[] = $isSettled === '1' ? 1 : 0;
    }
    
    if ($search) {
        $where[] = "(p.name LIKE ? OR t.notes LIKE ? OR t.reference_no LIKE ?)";
        $searchTerm = "%{$search}%";
        $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
    }
    
    $whereClause = implode(' AND ', $where);
    
    // Count total
    $total = dbFetchOne("
        SELECT COUNT(*) as count 
        FROM transactions t
        JOIN people p ON t.person_id = p.id
        WHERE {$whereClause}
    ", $params)['count'];
    
    $pagination = paginate($total, $page, $perPage);
    
    // Validate sort column
    $allowedSorts = ['date', 'amount', 'type', 'created_at'];
    if (!in_array($sortBy, $allowedSorts)) {
        $sortBy = 'date';
    }
    
    // Get transactions
    $transactions = dbFetchAll("
        SELECT 
            t.*,
            p.name as person_name,
            p.phone as person_phone,
            c.name as category_name,
            c.color as category_color
        FROM transactions t
        JOIN people p ON t.person_id = p.id
        LEFT JOIN categories c ON t.category_id = c.id
        WHERE {$whereClause}
        ORDER BY t.{$sortBy} {$sortDir}, t.created_at DESC
        LIMIT {$perPage} OFFSET {$pagination['offset']}
    ", $params);
    
    // Format transactions
    foreach ($transactions as &$tx) {
        $tx['amount'] = (float)$tx['amount'];
        $tx['amount_formatted'] = formatCurrency($tx['amount']);
        $tx['date_formatted'] = formatDate($tx['date']);
        $tx['created_at_formatted'] = timeAgo($tx['created_at']);
        $tx['type_info'] = getTransactionType($tx['type']);
        $tx['payment_mode_info'] = getPaymentMode($tx['payment_mode']);
    }
    
    // Calculate totals for current filter
    $totals = dbFetchOne("
        SELECT 
            COALESCE(SUM(CASE WHEN t.type = 'lent' THEN t.amount ELSE 0 END), 0) as total_lent,
            COALESCE(SUM(CASE WHEN t.type = 'received' THEN t.amount ELSE 0 END), 0) as total_received,
            COALESCE(SUM(CASE WHEN t.type = 'paid' THEN t.amount ELSE 0 END), 0) as total_paid,
            COALESCE(SUM(CASE WHEN t.type = 'got_paid' THEN t.amount ELSE 0 END), 0) as total_got_paid
        FROM transactions t
        JOIN people p ON t.person_id = p.id
        WHERE {$whereClause}
    ", $params);
    
    successResponse([
        'transactions' => $transactions,
        'pagination' => $pagination,
        'totals' => [
            'lent' => (float)$totals['total_lent'],
            'received' => (float)$totals['total_received'],
            'paid' => (float)$totals['total_paid'],
            'got_paid' => (float)$totals['total_got_paid']
        ]
    ]);
}

/**
 * Get single transaction
 */
function getTransaction(int $userId, int $transactionId): void {
    $tx = dbFetchOne("
        SELECT 
            t.*,
            p.name as person_name,
            p.phone as person_phone,
            c.name as category_name,
            c.color as category_color
        FROM transactions t
        JOIN people p ON t.person_id = p.id
        LEFT JOIN categories c ON t.category_id = c.id
        WHERE t.id = ? AND t.user_id = ?
    ", [$transactionId, $userId]);
    
    if (!$tx) {
        errorResponse('Transaction not found', 404);
    }
    
    $tx['amount'] = (float)$tx['amount'];
    $tx['amount_formatted'] = formatCurrency($tx['amount']);
    $tx['date_formatted'] = formatDate($tx['date']);
    $tx['type_info'] = getTransactionType($tx['type']);
    $tx['payment_mode_info'] = getPaymentMode($tx['payment_mode']);
    
    successResponse(['transaction' => $tx]);
}

/**
 * Create transaction
 */
function createTransaction(int $userId): void {
    $data = getJsonInput();
    
    $validator = validate($data)
        ->required('person_id', 'Person')
        ->numeric('person_id')
        ->required('type')
        ->in('type', array_keys(TRANSACTION_TYPES))
        ->required('amount')
        ->numeric('amount')
        ->min('amount', 0.01)
        ->required('date')
        ->date('date');
    
    if (!empty($data['payment_mode'])) {
        $validator->in('payment_mode', array_keys(PAYMENT_MODES));
    }
    
    if ($validator->fails()) {
        errorResponse($validator->firstError(), 400, $validator->errors());
    }
    
    // Verify person belongs to user
    $person = dbFetchOne(
        "SELECT id FROM people WHERE id = ? AND user_id = ?",
        [(int)$data['person_id'], $userId]
    );
    
    if (!$person) {
        errorResponse('Person not found', 404);
    }
    
    // Verify category if provided
    $categoryId = null;
    if (!empty($data['category_id'])) {
        $category = dbFetchOne(
            "SELECT id FROM categories WHERE id = ? AND user_id = ?",
            [(int)$data['category_id'], $userId]
        );
        
        if ($category) {
            $categoryId = (int)$data['category_id'];
        }
    }
    
    $transactionId = dbInsert(
        "INSERT INTO transactions (user_id, person_id, type, amount, date, category_id, payment_mode, reference_no, notes) 
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
        [
            $userId,
            (int)$data['person_id'],
            $data['type'],
            (float)$data['amount'],
            $data['date'],
            $categoryId,
            $data['payment_mode'] ?? 'cash',
            sanitizeString($data['reference_no'] ?? ''),
            sanitizeString($data['notes'] ?? '')
        ]
    );
    
    logActivity($userId, 'create', 'transaction', $transactionId);
    
    // Send notification
    $txData = dbFetchOne("
        SELECT t.*, p.name as person_name 
        FROM transactions t 
        JOIN people p ON t.person_id = p.id 
        WHERE t.id = ?", [$transactionId]);
    if ($txData) {
        notifyNewTransaction($userId, $txData);
    }
    
    getTransaction($userId, $transactionId);
}

/**
 * Update transaction
 */
function updateTransaction(int $userId, int $transactionId): void {
    // Verify ownership
    $tx = dbFetchOne(
        "SELECT id FROM transactions WHERE id = ? AND user_id = ?",
        [$transactionId, $userId]
    );
    
    if (!$tx) {
        errorResponse('Transaction not found', 404);
    }
    
    $data = getJsonInput();
    
    $validator = validate($data)
        ->required('person_id', 'Person')
        ->numeric('person_id')
        ->required('type')
        ->in('type', array_keys(TRANSACTION_TYPES))
        ->required('amount')
        ->numeric('amount')
        ->min('amount', 0.01)
        ->required('date')
        ->date('date');
    
    if (!empty($data['payment_mode'])) {
        $validator->in('payment_mode', array_keys(PAYMENT_MODES));
    }
    
    if ($validator->fails()) {
        errorResponse($validator->firstError(), 400, $validator->errors());
    }
    
    // Verify person belongs to user
    $person = dbFetchOne(
        "SELECT id FROM people WHERE id = ? AND user_id = ?",
        [(int)$data['person_id'], $userId]
    );
    
    if (!$person) {
        errorResponse('Person not found', 404);
    }
    
    // Verify category if provided
    $categoryId = null;
    if (!empty($data['category_id'])) {
        $category = dbFetchOne(
            "SELECT id FROM categories WHERE id = ? AND user_id = ?",
            [(int)$data['category_id'], $userId]
        );
        
        if ($category) {
            $categoryId = (int)$data['category_id'];
        }
    }
    
    dbUpdate(
        "UPDATE transactions SET 
            person_id = ?, type = ?, amount = ?, date = ?, 
            category_id = ?, payment_mode = ?, reference_no = ?, notes = ?
         WHERE id = ?",
        [
            (int)$data['person_id'],
            $data['type'],
            (float)$data['amount'],
            $data['date'],
            $categoryId,
            $data['payment_mode'] ?? 'cash',
            sanitizeString($data['reference_no'] ?? ''),
            sanitizeString($data['notes'] ?? ''),
            $transactionId
        ]
    );
    
    logActivity($userId, 'update', 'transaction', $transactionId);
    
    getTransaction($userId, $transactionId);
}

/**
 * Settle/unsettle transaction
 */
function settleTransaction(int $userId, int $transactionId): void {
    // Verify ownership
    $tx = dbFetchOne(
        "SELECT id, is_settled FROM transactions WHERE id = ? AND user_id = ?",
        [$transactionId, $userId]
    );
    
    if (!$tx) {
        errorResponse('Transaction not found', 404);
    }
    
    $data = getJsonInput();
    $isSettled = isset($data['is_settled']) ? ($data['is_settled'] ? 1 : 0) : (!$tx['is_settled'] ? 1 : 0);
    
    dbUpdate(
        "UPDATE transactions SET is_settled = ?, settled_at = ? WHERE id = ?",
        [$isSettled, $isSettled ? date('Y-m-d H:i:s') : null, $transactionId]
    );
    
    logActivity($userId, $isSettled ? 'settle' : 'unsettle', 'transaction', $transactionId);
    
    getTransaction($userId, $transactionId);
}

/**
 * Delete transaction
 */
function deleteTransaction(int $userId, int $transactionId): void {
    // Verify ownership
    $tx = dbFetchOne(
        "SELECT id FROM transactions WHERE id = ? AND user_id = ?",
        [$transactionId, $userId]
    );
    
    if (!$tx) {
        errorResponse('Transaction not found', 404);
    }
    
    dbUpdate("DELETE FROM transactions WHERE id = ?", [$transactionId]);
    
    logActivity($userId, 'delete', 'transaction', $transactionId);
    
    successResponse(null, 'Transaction deleted');
}
