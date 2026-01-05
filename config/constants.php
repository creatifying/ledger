<?php
/**
 * Application Constants
 * Daybook Application
 */

// Application Info
define('APP_NAME', 'Ledger');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/daybook');

// Paths
define('ROOT_PATH', dirname(__DIR__));
define('CONFIG_PATH', ROOT_PATH . '/config');
define('VIEWS_PATH', ROOT_PATH . '/views');
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('ASSETS_PATH', ROOT_PATH . '/assets');

// Session Configuration
define('SESSION_NAME', 'daybook_session');
define('SESSION_LIFETIME', 86400); // 24 hours
define('REMEMBER_ME_LIFETIME', 2592000); // 30 days

// Pagination
define('ITEMS_PER_PAGE', 15);
define('MAX_ITEMS_PER_PAGE', 100);

// Transaction Types
define('TRANSACTION_TYPES', [
    'lent' => [
        'label' => 'Lent',
        'description' => 'Money you gave to someone',
        'icon' => 'arrow-up-right',
        'color' => 'red',
        'direction' => 'out'
    ],
    'received' => [
        'label' => 'Received',
        'description' => 'Money you got back',
        'icon' => 'arrow-down-left',
        'color' => 'green',
        'direction' => 'in'
    ],
    'paid' => [
        'label' => 'Paid',
        'description' => 'Money you paid to someone',
        'icon' => 'arrow-up',
        'color' => 'orange',
        'direction' => 'out'
    ],
    'got_paid' => [
        'label' => 'Got Paid',
        'description' => 'Money someone paid you',
        'icon' => 'arrow-down',
        'color' => 'blue',
        'direction' => 'in'
    ]
]);

// Payment Modes
define('PAYMENT_MODES', [
    'cash' => ['label' => 'Cash', 'icon' => 'banknotes'],
    'upi' => ['label' => 'UPI', 'icon' => 'device-phone-mobile'],
    'bank' => ['label' => 'Bank Transfer', 'icon' => 'building-library'],
    'card' => ['label' => 'Card', 'icon' => 'credit-card'],
    'other' => ['label' => 'Other', 'icon' => 'ellipsis-horizontal']
]);

// Date Formats
define('DATE_FORMAT', 'Y-m-d');
define('DATETIME_FORMAT', 'Y-m-d H:i:s');
define('DISPLAY_DATE_FORMAT', 'd M Y');
define('DISPLAY_DATETIME_FORMAT', 'd M Y, h:i A');

// Currency
define('APP_CURRENCY_SYMBOL', '₹');
define('CURRENCY_CODE', 'INR');
define('CURRENCY_DECIMALS', 2);

// User Roles
define('ROLE_ADMIN', 'admin');
define('ROLE_USER', 'user');
