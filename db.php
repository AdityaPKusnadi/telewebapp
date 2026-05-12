<?php
require_once __DIR__ . '/config.php';

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $pdo = new PDO('sqlite:' . DB_PATH);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec("CREATE TABLE IF NOT EXISTS codes (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        code TEXT NOT NULL,
        package TEXT NOT NULL,
        tg_user_id TEXT,
        tg_username TEXT,
        status TEXT NOT NULL DEFAULT 'active',
        note TEXT,
        created_at INTEGER NOT NULL
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
        key TEXT PRIMARY KEY,
        value TEXT
    )");
    return $pdo;
}

function setting(string $key, $default = null) {
    $row = db()->prepare("SELECT value FROM settings WHERE key = ?");
    $row->execute([$key]);
    $r = $row->fetch();
    return $r ? $r['value'] : $default;
}

function setSetting(string $key, $value): void {
    $st = db()->prepare("INSERT INTO settings(key,value) VALUES(?,?)
                         ON CONFLICT(key) DO UPDATE SET value=excluded.value");
    $st->execute([$key, (string)$value]);
}

// Default packages — match the current production design.
function defaultPackages(): array {
    return [
        'starter' => [
            'name' => 'Starter', 'price' => 299.99, 'bonus' => 200,
            'icon' => 'box',    'color' => '#9aa3b2',
            'unlocked' => true, 'success' => 10,
            'popular' => false, 'recommended' => false,
        ],
        'pro' => [
            'name' => 'Pro', 'price' => 499.99, 'bonus' => 400,
            'icon' => 'star',   'color' => '#9aa3b2',
            'unlocked' => true, 'success' => 50,
            'popular' => true,  'recommended' => false,
        ],
        'premium' => [
            'name' => 'Premium', 'price' => 1999.99, 'bonus' => 1000,
            'icon' => 'shield', 'color' => '#22d3ee',
            'unlocked' => true, 'success' => 90,
            'popular' => false, 'recommended' => true,
        ],
    ];
}

// Load packages: DB override falls back to defaults per key/field.
function loadPackages(): array {
    $defaults = defaultPackages();
    $raw = setting('packages_json', '');
    $override = $raw ? json_decode($raw, true) : null;
    if (!is_array($override)) return $defaults;
    $out = [];
    foreach ($defaults as $key => $def) {
        $o = is_array($override[$key] ?? null) ? $override[$key] : [];
        $out[$key] = array_replace($def, $o);
    }
    return $out;
}

function savePackages(array $pkgs): void {
    $defaults = defaultPackages();
    $clean = [];
    foreach ($defaults as $key => $def) {
        if (!isset($pkgs[$key]) || !is_array($pkgs[$key])) continue;
        $p = $pkgs[$key];
        $clean[$key] = [
            'name'        => trim((string)($p['name'] ?? $def['name'])),
            'price'       => max(0, (float)($p['price'] ?? $def['price'])),
            'bonus'       => max(0, (int)($p['bonus']   ?? $def['bonus'])),
            'icon'        => trim((string)($p['icon']   ?? $def['icon'])),
            'color'       => trim((string)($p['color']  ?? $def['color'])),
            'unlocked'    => !empty($p['unlocked']),
            'success'     => max(0, min(100, (int)($p['success'] ?? $def['success']))),
            'popular'     => !empty($p['popular']),
            'recommended' => !empty($p['recommended']),
        ];
    }
    setSetting('packages_json', json_encode($clean));
}

function generateCodeString(string $package): string {
    $pkgUp = strtoupper($package);
    $num   = random_int(1000, 9999);
    return CODE_PREFIX . '-' . $pkgUp . '-' . $num;
}

function adminLoggedIn(): bool {
    return !empty($_SESSION['admin']);
}

function jsonOut($data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}
