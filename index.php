<?php
require_once __DIR__ . '/config.php';
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?= APP_NAME ?></title>
<script src="https://telegram.org/js/telegram-web-app.js"></script>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>

<main class="wrap">

  <!-- HERO -->
  <section class="hero">
    <div class="logo-badge">
      <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
        <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>
      </svg>
    </div>
    <h1 class="title"><?= APP_NAME ?></h1>
    <p class="subtitle">Generate exclusive VIP codes for your next Rug</p>

    <!-- TRUST STATS -->
    <div class="stats">
      <div class="stat">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="#22d3ee" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
        <strong id="stat-today">100+</strong>
        <span>Today</span>
      </div>
      <div class="stat">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="#22c55e" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
        <strong id="stat-uptime">99.9%</strong>
        <span>Uptime</span>
      </div>
      <div class="stat">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="#f59e0b" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="6"/><path d="M15.5 13.5L17 22l-5-3-5 3 1.5-8.5"/></svg>
        <strong id="stat-success">95%</strong>
        <span>Success</span>
      </div>
    </div>

    <!-- SCARCITY BAR -->
    <div class="scarcity">
      <div class="scarcity-head">
        <span>🔥 Daily premium slots</span>
        <span id="scarcity-text">— / —</span>
      </div>
      <div class="scarcity-bar"><div id="scarcity-fill" class="scarcity-fill"></div></div>
    </div>
  </section>

  <!-- PACKAGES -->
  <section class="section">
    <div class="section-head">
      <h2>Choose Package</h2>
      <span class="muted-sm">Tap to select</span>
    </div>
    <div id="packages" class="packages"></div>
  </section>

  <!-- CTA -->
  <button id="cta" class="cta" disabled>
    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z"/><path d="M12 15l-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z"/><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0"/></svg>
    <span id="ctaText">Select a package</span>
  </button>

  <!-- ALERT (locked) -->
  <div id="alert" class="alert hidden">
    <div class="alert-title">
      <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="#f87171" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
      <span id="alert-title-text">Server Overloaded</span>
    </div>
    <div class="alert-body" id="alert-body">Server capacity exceeded. Please try again.</div>
    <div class="alert-tip">
      <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="#fbbf24" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18h6M10 22h4M12 2a7 7 0 0 0-4 12.74V17h8v-2.26A7 7 0 0 0 12 2z"/></svg>
      <span id="alert-tip-text">Upgrade to Premium for instant priority access!</span>
    </div>
  </div>

  <!-- RECENT (newest = just-generated, gets SEND INVESTMENT button) -->
  <section class="section">
    <div class="section-head"><h2>Recent Codes</h2></div>
    <div id="recent" class="recent"></div>
  </section>

  <footer class="foot">RugRader · Secure VIP Access</footer>
</main>

<!-- TOAST -->
<div id="toast" class="toast hidden"></div>

<script src="assets/app.js"></script>
</body>
</html>
