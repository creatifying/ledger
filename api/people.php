<?php
/**
 * People API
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
            if ($action === 'transactions') {
                getPersonTransactions($userId, $resourceId);
            } else {
                getPerson($userId, $resourceId);
            }
        } else {
            getPeople($userId);
        }
        break;
        
    case 'POST':
        createPerson($userId);
        break;
        
    case 'PUT':
    case 'PATCH':
        if (!$resourceId) {
            errorResponse('Person ID required', 400);
        }
        updatePerson($userId, $resourceId);
        break;
        
    case 'DELETE':
        if (!$resourceId) {
            errorResponse('Person ID required', 400);
        }
        deletePerson($userId, $resourceId);
        break;
        
    default:
        errorResponse('Method not allowed', 405);
}

/**
 * Get all people with balances
 */
function getPeople(int $userId): void {
    $search = sanitizeString(input('search', ''));
    $sortBy = sanitizeString(input('sort', 'name'));
    $sortDir = strtoupper(input('order', 'ASC')) === 'DESC' ? 'DESC' : 'ASC';
    $page = max(1, (int)input('page', 1));
    $perPage = min(MAX_ITEMS_PER_PAGE, max(1, (int)input('per_page', ITEMS_PER_PAGE)));
    $showInactive = input('show_inactive', '0') === '1';
    
    // Build query
    $where = ["p.user_id = ?"];
    $params = [$userId];
    
    if (!$showInactive) {
        $where[] = "p.is_active = 1";
    }
    
    if ($search) {
        $where[] = "(p.name LIKE ? OR p.phone LIKE ? OR p.notes LIKE ?)";
        $searchTerm = "%{$search}%";
        $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
    }
    
    $whereClause = implode(' AND ', $where);
    
    // Count total
    $total = dbFetchOne("SELECT COUNT(*) as count FROM people p WHERE {$whereClause}", $params)['count'];
    
    // Get pagination
    $pagination = paginate($total, $page, $perPage);
    
    // Validate sort column
    $allowedSorts = ['name', 'balance', 'created_at', 'updated_at'];
    if (!in_array($sortBy, $allowedSorts)) {
        $sortBy = 'name';
    }
    
    // Get people with balances
    $sql = "
        SELECT 
            p.id,
            p.name,
            p.phone,
            p.email,
            p.notes,
            p.is_active,
            p.created_at,
            COALESCE(SUM(CASE WHEN t.type = 'lent' THEN t.amount ELSE 0 END), 0) as total_lent,
            COALESCE(SUM(CASE WHEN t.type = 'received' THEN t.amount ELSE 0 END), 0) as total_received,
            COALESCE(SUM(CASE WHEN t.type = 'paid' THEN t.amount ELSE 0 END), 0) as total_paid,
            COALESCE(SUM(CASE WHEN t.type = 'got_paid' THEN t.amount ELSE 0 END), 0) as total_got_paid,
            COALESCE(SUM(CASE 
                WHEN t.type IN ('lent', 'paid') THEN t.amount 
                WHEN t.type IN ('received', 'got_paid') THEN -t.amount 
                ELSE 0 
            END), 0) as balance,
            COUNT(t.id) as transaction_count
        FROM people p
        LEFT JOIN transactions t ON p.id = t.person_id
        WHERE {$whereClause}
        GROUP BY p.id
        ORDER BY {$sortBy} {$sortDir}
        LIMIT {$perPage} OFFSET {$pagination['offset']}
    ";
    
    $people = dbFetchAll($sql, $params);
    
    // Add formatted values
    foreach ($people as &$person) {
        $person['balance'] = (float)$person['balance'];
        $person['balance_formatted'] = formatCurrency($person['balance']);
        $person['balance_status'] = getBalanceStatus($person['balance']);
        $person['total_lent'] = (float)$person['total_lent'];
        $person['total_received'] = (float)$person['total_received'];
        $person['total_paid'] = (float)$person['total_paid'];
        $person['total_got_paid'] = (float)$person['total_got_paid'];
    }
    
    successResponse([
        'people' => $people,
        'pagination' => $pagination
    ]);
}

/**
 * Get single person with details
 */
function getPerson(int $userId, int $personId): void {
    $person = dbFetchOne("
        SELECT 
            p.id,
            p.name,
            p.phone,
            p.email,
            p.address,
            p.notes,
            p.is_active,
            p.created_at,
            p.updated_at,
            COALESCE(SUM(CASE WHEN t.type = 'lent' THEN t.amount ELSE 0 END), 0) as total_lent,
            COALESCE(SUM(CASE WHEN t.type = 'received' THEN t.amount ELSE 0 END), 0) as total_received,
            COALESCE(SUM(CASE WHEN t.type = 'paid' THEN t.amount ELSE 0 END), 0) as total_paid,
            COALESCE(SUM(CASE WHEN t.type = 'got_paid' THEN t.amount ELSE 0 END), 0) as total_got_paid,
            COALESCE(SUM(CASE 
                WHEN t.type IN ('lent', 'paid') THEN t.amount 
                WHEN t.type IN ('received', 'got_paid') THEN -t.amount 
                ELSE 0 
            END), 0) as balance,
            COUNT(t.id) as transaction_count
        FROM people p
        LEFT JOIN transactions t ON p.id = t.person_id
        WHERE p.id = ? AND p.user_id = ?
        GROUP BY p.id
    ", [$personId, $userId]);
    
    if (!$person) {
        errorResponse('Person not found', 404);
    }
    
    $person['balance'] = (float)$person['balance'];
    $person['balance_formatted'] = formatCurrency($person['balance']);
    $person['balance_status'] = getBalanceStatus($person['balance']);
    $person['total_lent'] = (float)$person['total_lent'];
    $person['total_received'] = (float)$person['total_received'];
    $person['total_paid'] = (float)$person['total_paid'];
    $person['total_got_paid'] = (float)$person['total_got_paid'];
    
    successResponse(['person' => $person]);
}

/**
 * Get transactions for a person
 */
function getPersonTransactions(int $userId, int $personId): void {
    // Verify person belongs to user
    $person = dbFetchOne(
        "SELECT id FROM people WHERE id = ? AND user_id = ?",
        [$personId, $userId]
    );
    
    if (!$person) {
        errorResponse('Person not found', 404);
    }
    
    $page = max(1, (int)input('page', 1));
    $perPage = min(MAX_ITEMS_PER_PAGE, max(1, (int)input('per_page', ITEMS_PER_PAGE)));
    
    // Count total
    $total = dbFetchOne(
        "SELECT COUNT(*) as count FROM transactions WHERE person_id = ?",
        [$personId]
    )['count'];
    
    $pagination = paginate($total, $page, $perPage);
    
    $transactions = dbFetchAll("
        SELECT 
            t.*,
            c.name as category_name,
            c.color as category_color
        FROM transactions t
        LEFT JOIN categories c ON t.category_id = c.id
        WHERE t.person_id = ?
        ORDER BY t.date DESC, t.created_at DESC
        LIMIT {$perPage} OFFSET {$pagination['offset']}
    ", [$personId]);
    
    foreach ($transactions as &$tx) {
        $tx['amount'] = (float)$tx['amount'];
        $tx['amount_formatted'] = formatCurrency($tx['amount']);
        $tx['date_formatted'] = formatDate($tx['date']);
        $tx['type_info'] = getTransactionType($tx['type']);
        $tx['payment_mode_info'] = getPaymentMode($tx['payment_mode']);
    }
    
    successResponse([
        'transactions' => $transactions,
        'pagination' => $pagination
    ]);
}

/**
 * Create new person
 */
function createPerson(int $userId): void {
    $data = getJsonInput();
    
    $validator = validate($data)
        ->required('name')
        ->minLength('name', 2)
        ->maxLength('name', 100);
    
    if (!empty($data['phone'])) {
        $validator->phone('phone');
    }
    
    if (!empty($data['email'])) {
        $validator->email('email');
    }
    
    if ($validator->fails()) {
        errorResponse($validator->firstError(), 400, $validator->errors());
    }
    
    // Check for duplicate name
    $existing = dbFetchOne(
        "SELECT id FROM people WHERE user_id = ? AND name = ? AND is_active = 1",
        [$userId, sanitizeString($data['name'])]
    );
    
    if ($existing) {
        errorResponse('A person with this name already exists', 400, ['name' => 'Name already exists']);
    }
    
    $personId = dbInsert(
        "INSERT INTO people (user_id, name, phone, email, address, notes) VALUES (?, ?, ?, ?, ?, ?)",
        [
            $userId,
            sanitizeString($data['name']),
            sanitizeString($data['phone'] ?? ''),
            sanitizeString($data['email'] ?? ''),
            sanitizeString($data['address'] ?? ''),
            sanitizeString($data['notes'] ?? '')
        ]
    );
    
    logActivity($userId, 'create', 'person', $personId);
    
    // Fetch created person
    getPerson($userId, $personId);
}

/**
 * Update person
 */
function updatePerson(int $userId, int $personId): void {
    // Verify ownership
    $person = dbFetchOne(
        "SELECT id FROM people WHERE id = ? AND user_id = ?",
        [$personId, $userId]
    );
    
    if (!$person) {
        errorResponse('Person not found', 404);
    }
    
    $data = getJsonInput();
    
    $validator = validate($data)
        ->required('name')
        ->minLength('name', 2)
        ->maxLength('name', 100);
    
    if (!empty($data['phone'])) {
        $validator->phone('phone');
    }
    
    if (!empty($data['email'])) {
        $validator->email('email');
    }
    
    if ($validator->fails()) {
        errorResponse($validator->firstError(), 400, $validator->errors());
    }
    
    // Check for duplicate name (excluding current)
    $existing = dbFetchOne(
        "SELECT id FROM people WHERE user_id = ? AND name = ? AND id != ? AND is_active = 1",
        [$userId, sanitizeString($data['name']), $personId]
    );
    
    if ($existing) {
        errorResponse('A person with this name already exists', 400, ['name' => 'Name already exists']);
    }
    
    dbUpdate(
        "UPDATE people SET name = ?, phone = ?, email = ?, address = ?, notes = ?, is_active = ? WHERE id = ?",
        [
            sanitizeString($data['name']),
            sanitizeString($data['phone'] ?? ''),
            sanitizeString($data['email'] ?? ''),
            sanitizeString($data['address'] ?? ''),
            sanitizeString($data['notes'] ?? ''),
            isset($data['is_active']) ? ($data['is_active'] ? 1 : 0) : 1,
            $personId
        ]
    );
    
    logActivity($userId, 'update', 'person', $personId);
    
    getPerson($userId, $personId);
}

/**
 * Delete person
 */
function deletePerson(int $userId, int $personId): void {
    // Verify ownership
    $person = dbFetchOne(
        "SELECT id, name FROM people WHERE id = ? AND user_id = ?",
        [$personId, $userId]
    );
    
    if (!$person) {
        errorResponse('Person not found', 404);
    }
    
    // Check for transactions
    $txCount = dbFetchOne(
        "SELECT COUNT(*) as count FROM transactions WHERE person_id = ?",
        [$personId]
    )['count'];
    
    if ($txCount > 0) {
        // Soft delete
        dbUpdate("UPDATE people SET is_active = 0 WHERE id = ?", [$personId]);
        logActivity($userId, 'soft_delete', 'person', $personId);
        successResponse(null, 'Person deactivated (has transactions)');
    } else {
        // Hard delete
        dbUpdate("DELETE FROM people WHERE id = ?", [$personId]);
        logActivity($userId, 'delete', 'person', $personId);
        successResponse(null, 'Person deleted');
    }
}
