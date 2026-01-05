<?php
/**
 * Notification Service
 * Daybook Application
 */

/**
 * Send Telegram notification
 * @param int $userId
 * @param string $message
 * @return bool
 */
function sendTelegramNotification(int $userId, string $message): bool {
    // Get user settings
    $settings = dbFetchOne(
        "SELECT telegram_bot_token, telegram_chat_id, notify_on_transaction 
         FROM user_settings WHERE user_id = ?",
        [$userId]
    );
    
    if (!$settings || !$settings['telegram_bot_token'] || !$settings['telegram_chat_id']) {
        return false;
    }
    
    $url = "https://api.telegram.org/bot{$settings['telegram_bot_token']}/sendMessage";
    
    $data = [
        'chat_id' => $settings['telegram_chat_id'],
        'text' => $message,
        'parse_mode' => 'HTML'
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Fix for local XAMPP
    
    $result = curl_exec($ch);
    curl_close($ch);
    
    if ($result === false) {
        error_log("Telegram notification failed (Curl error)");
        return false;
    }
    
    return true;
}

/**
 * Notify about new transaction
 * @param int $userId
 * @param array $transaction
 * @return void
 */
function notifyNewTransaction(int $userId, array $transaction): void {
    $settings = dbFetchOne(
        "SELECT notify_on_transaction FROM user_settings WHERE user_id = ?",
        [$userId]
    );
    
    if (!$settings || !$settings['notify_on_transaction']) {
        return;
    }
    
    $typeInfo = TRANSACTION_TYPES[$transaction['type']] ?? ['label' => $transaction['type']];
    $amount = APP_CURRENCY_SYMBOL . number_format($transaction['amount'], 2);
    
    $message = "<b>New Transaction</b>\n\n";
    $message .= "🗣 <b>Person:</b> " . htmlspecialchars($transaction['person_name']) . "\n";
    $message .= "💰 <b>Amount:</b> " . $amount . "\n";
    $message .= "📝 <b>Type:</b> " . $typeInfo['label'] . "\n";
    $message .= "📅 <b>Date:</b> " . $transaction['date'] . "\n";
    
    if (!empty($transaction['notes'])) {
        $message .= "📓 <b>Notes:</b> " . htmlspecialchars($transaction['notes']) . "\n";
    }
    
    sendTelegramNotification($userId, $message);
}
