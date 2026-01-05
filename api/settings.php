<?php
/**
 * Settings API
 * Daybook Application
 */

$api = $GLOBALS['api'];
$method = $api['method'];

$user = requireAuth();
$userId = $user['id'];

switch ($method) {
    case 'GET':
        getSettings($userId);
        break;
    case 'POST':
    case 'PUT':
    case 'PATCH':
        if (($api['action'] ?? null) === 'change-password') {
            handlePasswordChange($userId);
        } else {
            updateSettings($userId);
        }
        break;
    default:
        errorResponse('Method not allowed', 405);
}

function handlePasswordChange(int $userId): void {
    $data = getJsonInput();
    
    $validator = validate($data)
        ->required('current_password', 'Current password')
        ->required('new_password', 'New password')
        ->minLength('new_password', 6)
        ->required('confirm_password', 'Confirm password')
        ->matches('confirm_password', 'new_password');
        
    if ($validator->fails()) {
        errorResponse($validator->firstError(), 400, $validator->errors());
    }
    
    $result = changeUserPassword($userId, $data['current_password'], $data['new_password']);
    
    if ($result['success']) {
        successResponse(null, $result['message']);
    } else {
        errorResponse($result['message'], 400);
    }
}

function getSettings(int $userId): void {
    $settings = dbFetchOne("SELECT * FROM user_settings WHERE user_id = ?", [$userId]);
    
    if (!$settings) {
        // Create default settings
        dbInsert("INSERT INTO user_settings (user_id) VALUES (?)", [$userId]);
        $settings = dbFetchOne("SELECT * FROM user_settings WHERE user_id = ?", [$userId]);
    }
    
    // Don't expose sensitive data
    unset($settings['id']);
    unset($settings['user_id']);
    
    // Mask token
    if ($settings['telegram_bot_token']) {
        $settings['telegram_bot_token_masked'] = substr($settings['telegram_bot_token'], 0, 10) . '...';
        $settings['telegram_configured'] = true;
    } else {
        $settings['telegram_configured'] = false;
    }
    
    successResponse(['settings' => $settings]);
}

function updateSettings(int $userId): void {
    $data = getJsonInput();
    
    // Validate
    $allowedFields = [
        'telegram_bot_token', 'telegram_chat_id',
        'notify_on_transaction', 'notify_on_due_reminder', 
        'notify_daily_summary', 'due_reminder_days',
        'theme', 'currency_symbol'
    ];
    
    $updates = [];
    $params = [];
    
    foreach ($allowedFields as $field) {
        if (array_key_exists($field, $data)) {
            $value = $data[$field];
            
            // Validate specific fields
            if ($field === 'due_reminder_days') {
                $value = max(1, min(30, (int)$value));
            } elseif (in_array($field, ['notify_on_transaction', 'notify_on_due_reminder', 'notify_daily_summary'])) {
                $value = $value ? 1 : 0;
            } elseif ($field === 'theme') {
                $value = in_array($value, ['light', 'dark', 'system']) ? $value : 'system';
            } elseif ($field === 'telegram_bot_token' && $value === '') {
                $value = null;
            } elseif ($field === 'telegram_chat_id' && $value === '') {
                $value = null;
            } else {
                $value = sanitizeString($value);
            }
            
            $updates[] = "$field = ?";
            $params[] = $value;
        }
    }
    
    if (empty($updates)) {
        errorResponse('No valid fields to update', 400);
    }
    
    $params[] = $userId;
    
    // Check if settings exist
    $exists = dbFetchOne("SELECT id FROM user_settings WHERE user_id = ?", [$userId]);
    
    error_log("Settings update for User $userId. Exists: " . ($exists ? 'Yes' : 'No'));
    error_log("Updates: " . print_r($updates, true));
    error_log("Params: " . print_r($params, true));

    try {
        if ($exists) {
            dbUpdate("UPDATE user_settings SET " . implode(', ', $updates) . " WHERE user_id = ?", $params);
        } else {
            array_pop($params); // Remove userId from end
            $fields = array_map(fn($u) => explode(' = ', $u)[0], $updates);
            array_unshift($params, $userId);
            array_unshift($fields, 'user_id');
            $placeholders = str_repeat('?,', count($fields) - 1) . '?';
            dbInsert("INSERT INTO user_settings (" . implode(', ', $fields) . ") VALUES ($placeholders)", $params);
        }
    } catch (Exception $e) {
        error_log("DB Error in updateSettings: " . $e->getMessage());
        errorResponse('Database error while saving settings', 500);
    }
    
    // Test Telegram if credentials provided
    if (isset($data['telegram_bot_token']) && isset($data['telegram_chat_id'])) {
        error_log("Testing Telegram connection...");
        if ($data['telegram_bot_token'] && $data['telegram_chat_id']) {
            $testResult = testTelegramConnection($data['telegram_bot_token'], $data['telegram_chat_id']);
            error_log("Telegram Test Result: " . print_r($testResult, true));
            
            if (!$testResult['success']) {
                successResponse([
                    'settings_saved' => true,
                    'telegram_test' => false,
                    'telegram_error' => $testResult['error']
                ], 'Settings updated, but Telegram connection failed: ' . $testResult['error']);
            }
        }
    }
    
    logActivity($userId, 'update_settings', 'settings', null);
    
    getSettings($userId);
}

function testTelegramConnection(string $token, string $chatId): array {
    $url = "https://api.telegram.org/bot{$token}/sendMessage";
    $message = "✅ <b>Ledger</b> connected successfully!\n\nYou will now receive notifications here.";
    
    $data = [
        'chat_id' => $chatId,
        'text' => $message,
        'parse_mode' => 'HTML'
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    // Disable SSL verification for XAMPP/Localhost environments
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $result = curl_exec($ch);
    $error = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($result === false) {
        return ['success' => false, 'error' => "Network Error: " . ($error ?: 'Connection timed out')];
    }
    
    $response = json_decode($result, true);
    
    if ($httpCode === 404) {
        return ['success' => false, 'error' => 'Invalid Bot Token (404 Not Found)'];
    }
    
    if ($response['ok'] ?? false) {
        return ['success' => true];
    } else {
        $msg = $response['description'] ?? 'Unknown Telegram error';
        if (strpos($msg, 'chat not found') !== false) {
            $msg = 'Chat not found. Please start a conversation with the bot first.';
        }
        return ['success' => false, 'error' => $msg];
    }
}

