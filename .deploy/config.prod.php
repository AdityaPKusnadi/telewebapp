<?php
// =====================================================
// PRODUCTION CONFIG - tele.rugrader.com (Docker)
// =====================================================
define('APP_NAME', 'RugRader VIP');
define('APP_HANDLE', '@Rugrader_bot');

define('ADMIN_USER', 'admin');
define('ADMIN_PASS', 'InbAx93z8BKyMPoO'); // CHANGE if leaked

define('CODE_PREFIX', 'RUG');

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
        'unlocked'  => true,
        'recommended' => true,
        'success'   => 90,
    ],
];

// Persistent DB (volume mount inside container)
define('DB_PATH', '/var/lib/telewebapp/app.sqlite');
if (!is_dir('/var/lib/telewebapp')) { @mkdir('/var/lib/telewebapp', 0775, true); }

// Trust nginx proxy headers (X-Forwarded-Proto)
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.cookie_secure', $isHttps ? '1' : '0');
if (session_status() === PHP_SESSION_NONE) { session_start(); }
