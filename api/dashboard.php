<?php
/**
 * Dashboard API
 * Daybook Application
 */

$api = $GLOBALS['api'];
$method = $api['method'];
$action = $api['action'] ?? $api['segments'][1] ?? null;

// Require authentication
$user = requireAuth();
$userId = $user['id'];

if ($method !== 'GET') {
    errorResponse('Method not allowed', 405);
}

switch ($action) {
    case 'recent':
        getRecentTransactions($userId);
        break;
    case 'chart':
        getChartData($userId);
        break;
    default:
        getDashboardStats($userId);
}

/**
 * Get dashboard statistics
 */
function getDashboardStats(int $userId): void {
    // Overall totals
    $totals = dbFetchOne("
        SELECT 
            COALESCE(SUM(CASE WHEN type = 'lent' THEN amount ELSE 0 END), 0) as total_lent,
            COALESCE(SUM(CASE WHEN type = 'received' THEN amount ELSE 0 END), 0) as total_received,
            COALESCE(SUM(CASE WHEN type = 'paid' THEN amount ELSE 0 END), 0) as total_paid,
            COALESCE(SUM(CASE WHEN type = 'got_paid' THEN amount ELSE 0 END), 0) as total_got_paid,
            COALESCE(SUM(CASE 
                WHEN type IN ('lent', 'paid') THEN amount 
                WHEN type IN ('received', 'got_paid') THEN -amount 
                ELSE 0 
            END), 0) as net_due
        FROM transactions
        WHERE user_id = ? AND is_settled = 0
    ", [$userId]);
    
    // People counts
    $peopleCounts = dbFetchOne("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN balance > 0 THEN 1 ELSE 0 END) as with_due,
            SUM(CASE WHEN balance < 0 THEN 1 ELSE 0 END) as with_advance,
            SUM(CASE WHEN balance = 0 THEN 1 ELSE 0 END) as settled
        FROM (
            SELECT 
                p.id,
                COALESCE(SUM(CASE 
                    WHEN t.type IN ('lent', 'paid') THEN t.amount 
                    WHEN t.type IN ('received', 'got_paid') THEN -t.amount 
                    ELSE 0 
                END), 0) as balance
            FROM people p
            LEFT JOIN transactions t ON p.id = t.person_id AND t.is_settled = 0
            WHERE p.user_id = ? AND p.is_active = 1
            GROUP BY p.id
        ) as balances
    ", [$userId]);
    
    // Transaction counts
    $txCounts = dbFetchOne("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN is_settled = 1 THEN 1 ELSE 0 END) as settled,
            SUM(CASE WHEN is_settled = 0 THEN 1 ELSE 0 END) as pending
        FROM transactions
        WHERE user_id = ?
    ", [$userId]);
    
    // This month stats
    $thisMonthStart = date('Y-m-01');
    $thisMonthEnd = date('Y-m-t');
    
    $thisMonth = dbFetchOne("
        SELECT 
            COALESCE(SUM(CASE WHEN type IN ('lent', 'paid') THEN amount ELSE 0 END), 0) as out_amount,
            COALESCE(SUM(CASE WHEN type IN ('received', 'got_paid') THEN amount ELSE 0 END), 0) as in_amount,
            COUNT(*) as count
        FROM transactions
        WHERE user_id = ? AND date BETWEEN ? AND ?
    ", [$userId, $thisMonthStart, $thisMonthEnd]);
    
    // Top debtors (people who owe you most)
    $topDebtors = dbFetchAll("
        SELECT 
            p.id,
            p.name,
            p.phone,
            COALESCE(SUM(CASE 
                WHEN t.type IN ('lent', 'paid') THEN t.amount 
                WHEN t.type IN ('received', 'got_paid') THEN -t.amount 
                ELSE 0 
            END), 0) as balance
        FROM people p
        LEFT JOIN transactions t ON p.id = t.person_id AND t.is_settled = 0
        WHERE p.user_id = ? AND p.is_active = 1
        GROUP BY p.id
        HAVING balance > 0
        ORDER BY balance DESC
        LIMIT 5
    ", [$userId]);
    
    if ($topDebtors) {
        foreach ($topDebtors as &$debtor) {
            $debtor['balance'] = (float)$debtor['balance'];
            $debtor['balance_formatted'] = formatCurrency($debtor['balance']);
        }
    } else {
        $topDebtors = [];
    }
    
    successResponse([
        'totals' => [
            'lent' => (float)($totals['total_lent'] ?? 0),
            'lent_formatted' => formatCurrency((float)($totals['total_lent'] ?? 0)),
            'received' => (float)($totals['total_received'] ?? 0),
            'received_formatted' => formatCurrency((float)($totals['total_received'] ?? 0)),
            'paid' => (float)($totals['total_paid'] ?? 0),
            'paid_formatted' => formatCurrency((float)($totals['total_paid'] ?? 0)),
            'got_paid' => (float)($totals['total_got_paid'] ?? 0),
            'got_paid_formatted' => formatCurrency((float)($totals['total_got_paid'] ?? 0)),
            'net_due' => (float)($totals['net_due'] ?? 0),
            'net_due_formatted' => formatCurrency((float)($totals['net_due'] ?? 0))
        ],
        'people' => [
            'total' => (int)($peopleCounts['total'] ?? 0),
            'with_due' => (int)($peopleCounts['with_due'] ?? 0),
            'with_advance' => (int)($peopleCounts['with_advance'] ?? 0),
            'settled' => (int)($peopleCounts['settled'] ?? 0)
        ],
        'transactions' => [
            'total' => (int)($txCounts['total'] ?? 0),
            'settled' => (int)($txCounts['settled'] ?? 0),
            'pending' => (int)($txCounts['pending'] ?? 0)
        ],
        'this_month' => [
            'out' => (float)($thisMonth['out_amount'] ?? 0),
            'out_formatted' => formatCurrency((float)($thisMonth['out_amount'] ?? 0)),
            'in' => (float)($thisMonth['in_amount'] ?? 0),
            'in_formatted' => formatCurrency((float)($thisMonth['in_amount'] ?? 0)),
            'count' => (int)($thisMonth['count'] ?? 0)
        ],
        'top_debtors' => $topDebtors
    ]);
}

/**
 * Get recent transactions
 */
function getRecentTransactions(int $userId): void {
    $limit = min(20, max(5, (int)input('limit', 10)));
    
    $transactions = dbFetchAll("
        SELECT 
            t.*,
            p.name as person_name,
            c.name as category_name,
            c.color as category_color
        FROM transactions t
        JOIN people p ON t.person_id = p.id
        LEFT JOIN categories c ON t.category_id = c.id
        WHERE t.user_id = ?
        ORDER BY t.created_at DESC
        LIMIT ?
    ", [$userId, $limit]);
    
    foreach ($transactions as &$tx) {
        $tx['amount'] = (float)$tx['amount'];
        $tx['amount_formatted'] = formatCurrency($tx['amount']);
        $tx['date_formatted'] = formatDate($tx['date']);
        $tx['created_at_formatted'] = timeAgo($tx['created_at']);
        $tx['type_info'] = getTransactionType($tx['type']);
        $tx['payment_mode_info'] = getPaymentMode($tx['payment_mode']);
    }
    
    successResponse(['transactions' => $transactions]);
}

/**
 * Get chart data for trends
 */
function getChartData(int $userId): void {
    $period = sanitizeString(input('period', 'month')); // week, month, year
    
    switch ($period) {
        case 'week':
            $days = 7;
            $format = '%Y-%m-%d';
            $displayFormat = 'D';
            break;
        case 'year':
            $days = 365;
            $format = '%Y-%m';
            $displayFormat = 'M Y';
            break;
        default: // month
            $days = 30;
            $format = '%Y-%m-%d';
            $displayFormat = 'd M';
    }
    
    $startDate = date('Y-m-d', strtotime("-{$days} days"));
    
    $data = dbFetchAll("
        SELECT 
            DATE_FORMAT(date, ?) as period,
            SUM(CASE WHEN type IN ('lent', 'paid') THEN amount ELSE 0 END) as out_amount,
            SUM(CASE WHEN type IN ('received', 'got_paid') THEN amount ELSE 0 END) as in_amount,
            COUNT(*) as count
        FROM transactions
        WHERE user_id = ? AND date >= ?
        GROUP BY DATE_FORMAT(date, ?)
        ORDER BY period ASC
    ", [$format, $userId, $startDate, $format]);
    
    foreach ($data as &$row) {
        $row['out_amount'] = (float)$row['out_amount'];
        $row['in_amount'] = (float)$row['in_amount'];
        $row['count'] = (int)$row['count'];
    }
    
    successResponse([
        'chart_data' => $data,
        'period' => $period
    ]);
}
