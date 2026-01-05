<?php
/**
 * Export API - CSV and PDF Export
 * Daybook Application
 */

$api = $GLOBALS['api'];
$method = $api['method'];
$action = $api['action'] ?? $api['segments'][1] ?? null;

$user = requireAuth();
$userId = $user['id'];

if ($method !== 'GET') errorResponse('Method not allowed', 405);

switch ($action) {
    case 'csv': exportCSV($userId); break;
    case 'pdf': exportPDF($userId); break;
    default: errorResponse('Invalid export type', 400);
}

function exportCSV(int $userId): void {
    $personId = input('person_id') ? (int)input('person_id') : null;
    $dateFrom = sanitizeString(input('date_from', ''));
    $dateTo = sanitizeString(input('date_to', ''));
    
    $where = ["t.user_id = ?"];
    $params = [$userId];
    
    if ($personId) { $where[] = "t.person_id = ?"; $params[] = $personId; }
    if ($dateFrom) { $where[] = "t.date >= ?"; $params[] = $dateFrom; }
    if ($dateTo) { $where[] = "t.date <= ?"; $params[] = $dateTo; }
    
    $whereClause = implode(' AND ', $where);
    
    $transactions = dbFetchAll("
        SELECT t.date, p.name as person, t.type, t.amount, t.payment_mode, c.name as category, t.notes, t.is_settled
        FROM transactions t
        JOIN people p ON t.person_id = p.id
        LEFT JOIN categories c ON t.category_id = c.id
        WHERE {$whereClause}
        ORDER BY t.date DESC
    ", $params);
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="daybook_export_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Date', 'Person', 'Type', 'Amount', 'Payment Mode', 'Category', 'Notes', 'Settled']);
    
    foreach ($transactions as $tx) {
        fputcsv($output, [
            $tx['date'], $tx['person'], ucfirst($tx['type']),
            $tx['amount'], ucfirst($tx['payment_mode']),
            $tx['category'] ?? '', $tx['notes'] ?? '',
            $tx['is_settled'] ? 'Yes' : 'No'
        ]);
    }
    
    fclose($output);
    exit;
}

function exportPDF(int $userId): void {
    $personId = input('person_id') ? (int)input('person_id') : null;
    
    // For PDF, we'll generate an HTML view that can be printed
    $person = null;
    if ($personId) {
        $person = dbFetchOne("
            SELECT p.*, 
                COALESCE(SUM(CASE WHEN t.type IN ('lent','paid') THEN t.amount ELSE 0 END), 0) as total_out,
                COALESCE(SUM(CASE WHEN t.type IN ('received','got_paid') THEN -t.amount ELSE 0 END), 0) as total_in
            FROM people p LEFT JOIN transactions t ON p.id = t.person_id
            WHERE p.id = ? AND p.user_id = ? GROUP BY p.id
        ", [$personId, $userId]);
    }
    
    $where = ["t.user_id = ?"];
    $params = [$userId];
    if ($personId) { $where[] = "t.person_id = ?"; $params[] = $personId; }
    
    $transactions = dbFetchAll("
        SELECT t.*, p.name as person_name, c.name as category_name
        FROM transactions t
        JOIN people p ON t.person_id = p.id
        LEFT JOIN categories c ON t.category_id = c.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY t.date DESC
    ", $params);
    
    // Return data for client-side PDF generation
    successResponse([
        'person' => $person,
        'transactions' => $transactions,
        'generated_at' => date('Y-m-d H:i:s')
    ]);
}
