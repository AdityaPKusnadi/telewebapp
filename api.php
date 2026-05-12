<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/rugrader_db.php';

$PACKAGES = loadPackages();

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {

    // ---------- BOT INTEGRATION (Axiom RugTrader bot calls this) ----------
    // Validate a license key. Auth via X-Bot-Secret header.
    // Body: code (required), tg_id, tg_username, bind (=1 to mark redeemed).
    case 'validate': {
        $secret = $_SERVER['HTTP_X_BOT_SECRET'] ?? ($_POST['secret'] ?? '');
        if (!hash_equals(BOT_SECRET, (string)$secret)) {
            jsonOut(['ok' => false, 'error' => 'Unauthorized'], 401);
        }

        $code = strtoupper(trim($_POST['code'] ?? $_GET['code'] ?? ''));
        if ($code === '') {
            jsonOut(['ok' => false, 'error' => 'Missing code'], 400);
        }

        $st = db()->prepare("SELECT * FROM codes WHERE UPPER(code) = ? LIMIT 1");
        $st->execute([$code]);
        $row = $st->fetch();

        if (!$row) {
            jsonOut(['ok' => false, 'valid' => false, 'error' => 'Invalid license key'], 404);
        }

        if ($row['status'] === 'revoked' || $row['status'] === 'banned') {
            jsonOut(['ok' => false, 'valid' => false, 'error' => 'License revoked'], 403);
        }

        // If already redeemed by a different telegram user, reject.
        $tgId   = trim((string)($_POST['tg_id'] ?? ''));
        $tgUser = trim((string)($_POST['tg_username'] ?? ''));
        if ($row['status'] === 'redeemed' && $tgId !== '' && (string)$row['tg_user_id'] !== '' && (string)$row['tg_user_id'] !== $tgId) {
            jsonOut(['ok' => false, 'valid' => false, 'error' => 'License already used by another account'], 409);
        }

        // Optionally bind to this telegram user.
        if (!empty($_POST['bind'])) {
            $newStatus = ($row['status'] === 'active') ? 'redeemed' : $row['status'];
            $up = db()->prepare("UPDATE codes SET tg_user_id = COALESCE(NULLIF(?, ''), tg_user_id),
                                                  tg_username = COALESCE(NULLIF(?, ''), tg_username),
                                                  status = ?
                                  WHERE id = ?");
            $up->execute([$tgId, $tgUser, $newStatus, $row['id']]);
        }

        jsonOut([
            'ok'      => true,
            'valid'   => true,
            'code'    => $row['code'],
            'package' => $row['package'],
            'status'  => $row['status'],
        ]);
    }

    // ---------- PUBLIC ----------
    case 'packages': {
        $out = [];
        foreach ($PACKAGES as $key => $p) {
            $p['key'] = $key;
            $out[] = $p;
        }
        // Live stats for psychology
        $today = strtotime('today');
        $todayCount = (int)db()->query("SELECT COUNT(*) c FROM codes WHERE created_at >= $today")->fetch()['c'];
        $totalCount = (int)db()->query("SELECT COUNT(*) c FROM codes")->fetch()['c'];

        // Daily quota for scarcity (admin can change)
        $dailyQuota = (int)setting('daily_quota', 100);
        $remaining  = max(0, $dailyQuota - $todayCount);

        jsonOut([
            'ok' => true,
            'packages' => $out,
            'stats' => [
                'today'     => max($todayCount, (int)setting('stat_today', 87)),
                'uptime'    => setting('stat_uptime', '99.9%'),
                'success'   => setting('stat_success', '95%'),
                'total'     => $totalCount,
                'remaining' => $remaining,
                'quota'     => $dailyQuota,
            ],
        ]);
    }

    case 'recent': {
        $rows = db()->query("SELECT code, package, created_at FROM codes
                             WHERE status = 'active'
                             ORDER BY id DESC LIMIT 8")->fetchAll();
        $codes = array_map(fn($r) => $r['code'], $rows);
        $activated = rugraderActivatedSet($codes);
        foreach ($rows as &$r) {
            $r['activated'] = !empty($activated[$r['code']]);
        }
        unset($r);
        jsonOut(['ok' => true, 'recent' => $rows]);
    }

    case 'generate': {
        $pkg = strtolower(trim($_POST['package'] ?? ''));
        if (!isset($PACKAGES[$pkg])) {
            jsonOut(['ok' => false, 'error' => 'Invalid package'], 400);
        }
        if (empty($PACKAGES[$pkg]['unlocked'])) {
            jsonOut([
                'ok' => false,
                'locked' => true,
                'title' => 'Server Overloaded',
                'error' => 'Server capacity exceeded for this tier. Please try again.',
                'hint'  => 'Upgrade to Premium for instant priority access!',
            ], 423);
        }

        // Telegram user (optional)
        $tgId   = $_POST['tg_id']   ?? null;
        $tgUser = $_POST['tg_user'] ?? null;

        // Soft anti-spam: 1 generate per 3s per session
        $now = time();
        if (!empty($_SESSION['last_gen']) && ($now - $_SESSION['last_gen']) < 3) {
            jsonOut(['ok' => false, 'error' => 'Slow down a moment...'], 429);
        }
        $_SESSION['last_gen'] = $now;

        // Success-rate gating per package (psychology / upsell)
        $rate = (int)($PACKAGES[$pkg]['success'] ?? 100);
        $roll = random_int(1, 100);
        if ($roll > $rate) {
            jsonOut([
                'ok'      => false,
                'failed'  => true,
                'rate'    => $rate,
                'package' => $pkg,
                'title'   => 'Server Overloaded',
                'error'   => 'Server capacity exceeded. Please try again.',
                'hint'    => 'Upgrade to Pro or Premium for better server access!',
            ], 200);
        }

        $code = generateCodeString($pkg);
        $st = db()->prepare("INSERT INTO codes(code,package,tg_user_id,tg_username,created_at)
                             VALUES(?,?,?,?,?)");
        $st->execute([$code, $pkg, $tgId, $tgUser, $now]);

        // Sync to demo.rugrader.com so the code can be redeemed there
        rugraderRegisterCode($code, $pkg);

        jsonOut([
            'ok'      => true,
            'code'    => $code,
            'package' => $pkg,
        ]);
    }

    // ---------- ADMIN ----------
    case 'admin_login': {
        $u = $_POST['user'] ?? '';
        $p = $_POST['pass'] ?? '';
        if ($u === ADMIN_USER && $p === ADMIN_PASS) {
            $_SESSION['admin'] = true;
            jsonOut(['ok' => true]);
        }
        jsonOut(['ok' => false, 'error' => 'Invalid credentials'], 401);
    }

    case 'admin_logout': {
        $_SESSION = [];
        session_destroy();
        jsonOut(['ok' => true]);
    }

    case 'admin_list': {
        if (!adminLoggedIn()) jsonOut(['ok'=>false,'error'=>'Unauthorized'], 401);
        $rows = db()->query("SELECT * FROM codes ORDER BY id DESC LIMIT 500")->fetchAll();
        jsonOut(['ok' => true, 'rows' => $rows]);
    }

    case 'admin_update': {
        if (!adminLoggedIn()) jsonOut(['ok'=>false,'error'=>'Unauthorized'], 401);
        $id     = (int)($_POST['id'] ?? 0);
        $code   = trim($_POST['code'] ?? '');
        $pkg    = trim($_POST['package'] ?? '');
        $status = trim($_POST['status'] ?? 'active');
        $note   = trim($_POST['note'] ?? '');
        if (!$id || !$code) jsonOut(['ok'=>false,'error'=>'Missing fields'], 400);
        $st = db()->prepare("UPDATE codes SET code=?, package=?, status=?, note=? WHERE id=?");
        $st->execute([$code, $pkg, $status, $note, $id]);
        jsonOut(['ok' => true]);
    }

    case 'admin_delete': {
        if (!adminLoggedIn()) jsonOut(['ok'=>false,'error'=>'Unauthorized'], 401);
        $id = (int)($_POST['id'] ?? 0);
        db()->prepare("DELETE FROM codes WHERE id=?")->execute([$id]);
        jsonOut(['ok' => true]);
    }

    case 'admin_create': {
        if (!adminLoggedIn()) jsonOut(['ok'=>false,'error'=>'Unauthorized'], 401);
        $code = trim($_POST['code'] ?? '');
        $pkg  = trim($_POST['package'] ?? 'premium');
        $note = trim($_POST['note'] ?? '');
        if (!$code) jsonOut(['ok'=>false,'error'=>'Code required'], 400);
        $st = db()->prepare("INSERT INTO codes(code,package,note,created_at,status)
                             VALUES(?,?,?,?, 'active')");
        $st->execute([$code, $pkg, $note, time()]);
        rugraderRegisterCode($code, $pkg);
        jsonOut(['ok' => true, 'id' => db()->lastInsertId()]);
    }

    case 'admin_settings_get': {
        if (!adminLoggedIn()) jsonOut(['ok'=>false,'error'=>'Unauthorized'], 401);
        jsonOut([
            'ok' => true,
            'daily_quota'  => (int)setting('daily_quota', 100),
            'stat_today'   => (int)setting('stat_today', 87),
            'stat_uptime'  => setting('stat_uptime', '99.9%'),
            'stat_success' => setting('stat_success', '95%'),
        ]);
    }

    case 'admin_settings_save': {
        if (!adminLoggedIn()) jsonOut(['ok'=>false,'error'=>'Unauthorized'], 401);
        if (isset($_POST['daily_quota'])) {
            setSetting('daily_quota', max(1, (int)$_POST['daily_quota']));
        }
        if (isset($_POST['stat_today'])) {
            setSetting('stat_today', max(0, (int)$_POST['stat_today']));
        }
        if (isset($_POST['stat_uptime'])) {
            setSetting('stat_uptime', trim((string)$_POST['stat_uptime']));
        }
        if (isset($_POST['stat_success'])) {
            setSetting('stat_success', trim((string)$_POST['stat_success']));
        }
        jsonOut(['ok' => true]);
    }

    case 'admin_packages_get': {
        if (!adminLoggedIn()) jsonOut(['ok'=>false,'error'=>'Unauthorized'], 401);
        jsonOut(['ok' => true, 'packages' => loadPackages()]);
    }

    case 'admin_packages_save': {
        if (!adminLoggedIn()) jsonOut(['ok'=>false,'error'=>'Unauthorized'], 401);
        $raw = $_POST['packages'] ?? '';
        $arr = json_decode($raw, true);
        if (!is_array($arr)) jsonOut(['ok'=>false,'error'=>'Invalid packages payload'], 400);
        savePackages($arr);
        jsonOut(['ok' => true, 'packages' => loadPackages()]);
    }

    default:
        jsonOut(['ok' => false, 'error' => 'Unknown action'], 404);
}
