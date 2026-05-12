# RugRader VIP — Telegram Web App

Telegram Mini App with package selection, locked tiers, and admin panel.

## Run (Laragon)
1. Folder: `c:\laragon\www\telewebapp` (already here)
2. Open: `http://telewebapp.test/` (or `http://localhost/telewebapp/`)
3. Admin: `http://telewebapp.test/admin.php`  
   Login: **admin / admin123** (change in `config.php`)

## Features
- **Starter / Pro = locked** → shows "Server Overloaded" alert + nudge to Premium.
- **Premium = unlocked** → generates code like `RUG-PREMIUM-9119`.
- Admin can **edit / delete / add** any code, change package, status, notes.
- Live stats, scarcity bar (daily quota — set in admin Settings), social-proof ticker, confetti, haptics.

## Telegram Setup
1. Create bot with [@BotFather](https://t.me/BotFather).
2. `/newapp` or `/setmenubutton` → set Web App URL to your public HTTPS URL of `index.php`.
3. For local testing, expose with `ngrok http 80` and use the HTTPS URL.

## Files
- `index.php` — mini app UI
- `admin.php` — admin panel (edit generated codes)
- `api.php` — JSON endpoints
- `db.php` / `config.php` — SQLite + settings
- `assets/style.css`, `assets/app.js`
- `data/app.sqlite` — auto-created on first request

## Psychology / UX choices
- **Anchoring**: bonus `+$200/+$500/+$1000` framed as gain.
- **Scarcity**: "X of 100 left today" with progress bar.
- **Social proof**: rotating live ticker of recent generations.
- **Loss aversion**: red alert + amber upgrade tip on locked tiers.
- **Default bias**: Premium auto-selected on load (BEST VALUE badge).
- **Reward**: confetti + haptic success on generate.
- **Trust**: uptime/success stats card up top.
