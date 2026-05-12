<?php
// Connection to demo.rugrader.com MySQL (purchase_codes table)
// Used to (a) register newly generated codes so demo accepts them,
// (b) check if a code has been redeemed (is_used = 1) -> "ACTIVATED"

function rugraderDb(): ?PDO {
    static $pdo = null;
    static $tried = false;
    if ($tried) return $pdo;
    $tried = true;
    $host = getenv('RUGRADER_DB_HOST') ?: 'rugrader-db';
    $port = getenv('RUGRADER_DB_PORT') ?: '3306';
    $name = getenv('RUGRADER_DB_NAME') ?: 'rugrader_pro';
    $user = getenv('RUGRADER_DB_USER') ?: 'root';
    $pass = getenv('RUGRADER_DB_PASS') ?: '';
    try {
        $pdo = new PDO(
            "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
            $user,
            $pass,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 2,
            ]
        );
    } catch (Throwable $e) {
        $pdo = null;
        @error_log('rugraderDb connect failed: ' . $e->getMessage());
    }
    return $pdo;
}

// Map tele package -> demo plan_type ENUM('basic','pro','premium')
function rugraderPlanType(string $pkg): string {
    $pkg = strtolower($pkg);
    if ($pkg === 'starter') return 'basic';
    if ($pkg === 'pro')     return 'pro';
    return 'premium';
}

// Register a freshly generated code in demo's purchase_codes table.
// Safe to call repeatedly (INSERT IGNORE on UNIQUE code).
function rugraderRegisterCode(string $code, string $pkg): bool {
    $db = rugraderDb();
    if (!$db) return false;
    try {
        $st = $db->prepare(
            "INSERT IGNORE INTO purchase_codes (code, plan_type, duration_days, is_used)
             VALUES (?, ?, 30, 0)"
        );
        $st->execute([$code, rugraderPlanType($pkg)]);
        return true;
    } catch (Throwable $e) {
        @error_log('rugraderRegisterCode failed: ' . $e->getMessage());
        return false;
    }
}

// Return [code => true] for codes that have been redeemed at demo.rugrader.com.
function rugraderActivatedSet(array $codes): array {
    $codes = array_values(array_filter($codes, 'is_string'));
    if (!$codes) return [];
    $db = rugraderDb();
    if (!$db) return [];
    try {
        $place = implode(',', array_fill(0, count($codes), '?'));
        $st = $db->prepare("SELECT code FROM purchase_codes
                            WHERE is_used = 1 AND code IN ($place)");
        $st->execute($codes);
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $c) {
            $out[$c] = true;
        }
        return $out;
    } catch (Throwable $e) {
        @error_log('rugraderActivatedSet failed: ' . $e->getMessage());
        return [];
    }
}
