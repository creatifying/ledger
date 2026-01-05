<?php
/**
 * Cron Tasks - Ledger
 * Automated Telegram Notifications (Summaries & Reminders)
 * Recommended: 0 9 * * * php /path/to/cron_tasks.php
 */

// Define absolute path to app root
define('APP_ROOT', dirname(__DIR__));

// Minimal bootstrap
require_once APP_ROOT . '/config/database.php';
require_once APP_ROOT . '/config/constants.php';
require_once APP_ROOT . '/includes/helpers.php';
require_once APP_ROOT . '/includes/notifications.php';

echo "--- Ledger Cron Tasks Started: " . date('Y-m-d H:i:s') . " ---\n";

try {
    // 1. Fetch all users with Telegram notifications enabled
    $users = dbFetchAll("
        SELECT u.id, u.username, s.notify_daily_summary, s.notify_on_due_reminder, s.due_reminder_days
        FROM users u
        JOIN user_settings s ON u.id = s.user_id
        WHERE s.telegram_bot_token IS NOT NULL AND s.telegram_chat_id IS NOT NULL
    ");

    echo "Found " . count($users) . " users with Telegram configured.\n";

    foreach ($users as $user) {
        $userId = $user['id'];
        echo "Processing user: {$user['username']} ({$userId})...\n";

        // --- A. Daily Summary ---
        if ($user['notify_daily_summary']) {
            echo " - Sending daily summary...\n";
            sendDailySummary($userId);
        }

        // --- B. Due Reminders ---
        if ($user['notify_on_due_reminder']) {
            echo " - Checking due reminders (within {$user['due_reminder_days']} days)...\n";
            sendDueReminders($userId, (int)$user['due_reminder_days']);
        }
    }

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    error_log("Cron Tasks Error: " . $e->getMessage());
}

echo "--- Cron Tasks Finished: " . date('Y-m-d H:i:s') . " ---\n";

/**
 * Send daily summary of transactions and balance
 */
function sendDailySummary(int $userId) {
    $today = date('Y-m-d');
    
    // Get today's stats
    $stats = dbFetchOne("
        SELECT 
            COALESCE(SUM(CASE WHEN type = 'lent' THEN amount ELSE 0 END), 0) as total_lent,
            COALESCE(SUM(CASE WHEN type = 'received' THEN amount ELSE 0 END), 0) as total_received,
            COALESCE(SUM(CASE WHEN type = 'paid' THEN amount ELSE 0 END), 0) as total_paid,
            COALESCE(SUM(CASE WHEN type = 'got_paid' THEN amount ELSE 0 END), 0) as total_got_paid
        FROM transactions 
        WHERE user_id = ? AND date = ?
    ", [$userId, $today]);

    // Only send if there was activity today
    if ($stats['total_lent'] == 0 && $stats['total_received'] == 0 && $stats['total_paid'] == 0 && $stats['total_got_paid'] == 0) {
        echo "   (No activity today, skipping summary)\n";
        return;
    }

    $currency = APP_CURRENCY_SYMBOL;
    $message = "📊 <b>Daily Summary - " . date('d M Y') . "</b>\n\n";
    
    if ($stats['total_lent'] > 0) $message .= "📤 Lent: {$currency}" . number_format($stats['total_lent'], 2) . "\n";
    if ($stats['total_received'] > 0) $message .= "📥 Received: {$currency}" . number_format($stats['total_received'], 2) . "\n";
    if ($stats['total_paid'] > 0) $message .= "💸 Paid: {$currency}" . number_format($stats['total_paid'], 2) . "\n";
    if ($stats['total_got_paid'] > 0) $message .= "💰 Got Back: {$currency}" . number_format($stats['total_got_paid'], 2) . "\n";
    
    $message .= "\nView details: " . APP_URL . "/dashboard";
    
    sendTelegramNotification($userId, $message);
}

/**
 * Send reminders for upcoming or overdue dues
 */
function sendDueReminders(int $userId, int $days) {
    $targetDate = date('Y-m-d', strtotime("+$days days"));
    
    // Fetch upcoming/overdue transactions from 'lent' or 'paid' that are not settled
    $dues = dbFetchAll("
        SELECT t.*, p.name as person_name 
        FROM transactions t
        JOIN people p ON t.person_id = p.id
        WHERE t.user_id = ? 
        AND t.type IN ('lent', 'paid') 
        AND t.is_settled = 0
        AND t.date <= ?
        ORDER BY t.date ASC
        LIMIT 5
    ", [$userId, $targetDate]);

    if (empty($dues)) {
        echo "   (No pending dues found)\n";
        return;
    }

    $currency = APP_CURRENCY_SYMBOL;
    $message = "⏰ <b>Pending Due Reminders</b>\n\n";

    foreach ($dues as $tx) {
        $status = (strtotime($tx['date']) < strtotime(date('Y-m-d'))) ? "🔴 OVERDUE" : "🟡 UPCOMING";
        $message .= "{$status}\n";
        $message .= "👤 {$tx['person_name']}\n";
        $message .= "💰 {$currency}" . number_format($tx['amount'], 2) . " on " . date('d M', strtotime($tx['date'])) . "\n";
        $message .= "---\n";
    }

    $message .= "\nView all: " . APP_URL . "/transactions?is_settled=0";
    
    sendTelegramNotification($userId, $message);
}
