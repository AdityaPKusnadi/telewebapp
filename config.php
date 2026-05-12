<?php
// =====================================================
// CONFIG - Edit these values
// =====================================================
define('APP_NAME', 'RugRader VIP');
define('APP_HANDLE', '@Rugrader_bot');

// Admin credentials (CHANGE THESE!)
define('ADMIN_USER', 'admin');
define('ADMIN_PASS', 'admin123');

// Code prefix
define('CODE_PREFIX', 'RUG');

// Shared secret used by external bots (e.g. Axiom RugTrader bot) to validate
// license keys via api.php?action=validate. Sent in the X-Bot-Secret header.
// CHANGE THIS to a long random string in production!
define('BOT_SECRET', getenv('BOT_SECRET') ?: 'rugtrader-shared-secret-change-me-2026');

// Packages config (admin can override pricing in DB later, but base here)
$PACKAGES = [
    'starter' => [
        'name'      => 'Starter',
        'price'     => 299.99,
        'bonus'     => 200,
        'icon'      => 'box',
        'color'     => '#9aa3b2',
        'unlocked'  => true,
        'success'   => 10,
    ],
    'pro' => [
        'name'      => 'Pro',
        'price'     => 499.99,
        'bonus'     => 400,
        'icon'      => 'star',
        'color'     => '#9aa3b2',
        'unlocked'  => true,
        'popular'   => true,
        'success'   => 50,
    ],
    'premium' => [
        'name'      => 'Premium',
        'price'     => 1999.99,
        'bonus'     => 1000,
        'icon'      => 'shield',
        'color'     => '#22d3ee',
        'unlocked'  => true, // only premium can generate
        'recommended' => true,
        'success'   => 90,
    ],
];

// DB path
define('DB_PATH', __DIR__ . '/data/app.sqlite');

// Ensure data dir
if (!is_dir(__DIR__ . '/data')) {
    @mkdir(__DIR__ . '/data', 0775, true);
}

// Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
