<?php
require_once __DIR__ . '/db.php';
$logged = adminLoggedIn();
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin · <?= APP_NAME ?></title>
<link rel="stylesheet" href="assets/style.css">
<style>
  body { background: #0a0f1a; }
  .admin-wrap { max-width: 1100px; margin: 0 auto; padding: 22px 18px 60px; }
  .admin-head { display:flex; justify-content:space-between; align-items:center; margin-bottom: 18px; }
  .admin-head h1 { margin:0; font-size: 22px; }
  .btn { background:#1f2a44; color:#e6ecff; border:1px solid #243352; padding:8px 12px; border-radius:10px; cursor:pointer; font-size:13px; }
  .btn:hover { background:#243352; }
  .btn-pri { background: linear-gradient(90deg,#22d3ee,#3b82f6); border:0; color:#fff; font-weight:700; }
  .btn-danger { background: rgba(248,113,113,.15); border-color: rgba(248,113,113,.4); color:#fca5a5; }
  .panel { background:#0f1626; border:1px solid #1f2a44; border-radius:14px; padding:14px; margin-bottom:14px; }
  table { width:100%; border-collapse: collapse; font-size:13px; }
  th, td { padding: 9px 8px; text-align:left; border-bottom:1px solid #1f2a44; vertical-align: middle; }
  th { color:#8a93ab; font-weight:600; font-size:12px; text-transform:uppercase; letter-spacing:.4px; }
  tr:hover td { background: rgba(255,255,255,.02); }
  td input, td select { background:#0a0f1a; color:#e6ecff; border:1px solid #243352; border-radius:8px; padding:6px 8px; font-size:13px; width:100%; box-sizing:border-box; }
  td.code-cell input { font-family: ui-monospace, monospace; color:#86efac; font-weight:700; }
  label.f { display:flex; flex-direction:column; gap:4px; font-size:12px; }
  label.f input { background:#0a0f1a; color:#e6ecff; border:1px solid #243352; border-radius:8px; padding:8px 10px; font-size:13px; }
  td.center { text-align:center; }
  .row-actions { display:flex; gap:6px; justify-content:flex-end; }
  .form-grid { display: grid; grid-template-columns: 2fr 1fr 2fr auto; gap:8px; }
  .form-grid input, .form-grid select { background:#0a0f1a; color:#e6ecff; border:1px solid #243352; border-radius:8px; padding:9px 10px; font-size:13px; }
  .login-card { max-width: 360px; margin: 80px auto; }
  .login-card .field { margin-bottom: 10px; }
  .login-card label { display:block; font-size:12px; color:#8a93ab; margin-bottom:4px; }
  .login-card input { width:100%; padding:10px 12px; background:#0a0f1a; color:#e6ecff; border:1px solid #243352; border-radius:10px; font-size:14px; box-sizing:border-box; }
  .pill { display:inline-block; padding:2px 8px; border-radius:999px; font-size:11px; font-weight:700; text-transform:uppercase; }
  .pill-active { background: rgba(34,197,94,.15); color:#86efac; }
  .pill-revoked { background: rgba(248,113,113,.15); color:#fca5a5; }
  .toolbar { display:flex; justify-content:space-between; gap:8px; margin-bottom:10px; align-items:center; flex-wrap:wrap; }
  .toolbar input { background:#0a0f1a; color:#e6ecff; border:1px solid #243352; border-radius:8px; padding:8px 10px; font-size:13px; min-width:220px; }
  .muted { color:#8a93ab; font-size:12px; }
  @media (max-width: 700px) {
    .form-grid { grid-template-columns: 1fr; }
    th.hide-sm, td.hide-sm { display:none; }
  }
</style>
</head>
<body>

<?php if (!$logged): ?>
<div class="admin-wrap">
  <div class="panel login-card">
    <h1 style="margin-top:0;font-size:18px">Admin Login</h1>
    <p class="muted">Default: <code>admin / admin123</code> (change in <code>config.php</code>)</p>
    <form id="loginForm">
      <div class="field"><label>Username</label><input name="user" autocomplete="username" required></div>
      <div class="field"><label>Password</label><input name="pass" type="password" autocomplete="current-password" required></div>
      <button class="btn btn-pri" style="width:100%;padding:10px;margin-top:6px">Login</button>
      <div id="loginErr" style="color:#fca5a5;font-size:12px;margin-top:8px"></div>
    </form>
  </div>
</div>
<script>
document.getElementById('loginForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const fd = new FormData(e.target);
  fd.append('action', 'admin_login');
  const r = await fetch('api.php', { method:'POST', body: fd }).then(r=>r.json());
  if (r.ok) location.reload();
  else document.getElementById('loginErr').textContent = r.error || 'Login failed';
});
</script>

<?php else: ?>
<div class="admin-wrap">
  <div class="admin-head">
    <h1><?= APP_NAME ?> · Admin</h1>
    <div style="display:flex;gap:8px">
      <a href="index.php" class="btn" target="_blank">View App ↗</a>
      <button class="btn btn-danger" id="logoutBtn">Logout</button>
    </div>
  </div>

  <!-- SETTINGS -->
  <div class="panel">
    <h3 style="margin:0 0 10px;font-size:14px">⚙️ Hero Stats &amp; Scarcity</h3>
    <form id="settingsForm" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px;align-items:end">
      <label class="f">
        <span class="muted">Daily Premium Slots</span>
        <input name="daily_quota" type="number" min="1" value="100">
      </label>
      <label class="f">
        <span class="muted">Today (min displayed)</span>
        <input name="stat_today" type="number" min="0" placeholder="87">
      </label>
      <label class="f">
        <span class="muted">Uptime label</span>
        <input name="stat_uptime" type="text" placeholder="99.9%">
      </label>
      <label class="f">
        <span class="muted">Success label</span>
        <input name="stat_success" type="text" placeholder="95%">
      </label>
      <div style="display:flex;gap:8px;align-items:center">
        <button class="btn btn-pri">Save Stats</button>
        <span id="settingsMsg" class="muted"></span>
      </div>
    </form>
  </div>

  <!-- PACKAGES EDITOR -->
  <div class="panel">
    <div class="toolbar">
      <h3 style="margin:0;font-size:14px">📦 Packages (name, price, bonus, success rate, flags)</h3>
      <span id="pkgMsg" class="muted"></span>
    </div>
    <form id="pkgForm">
      <div style="overflow-x:auto">
        <table id="pkgTbl">
          <thead>
            <tr>
              <th style="width:90px">Key</th>
              <th>Name</th>
              <th style="width:110px">Price ($)</th>
              <th style="width:110px">Bonus ($)</th>
              <th style="width:110px">Success %</th>
              <th style="width:90px">Icon</th>
              <th style="width:80px">Unlocked</th>
              <th style="width:80px">Popular</th>
              <th style="width:90px">Recommended</th>
            </tr>
          </thead>
          <tbody id="pkgBody"></tbody>
        </table>
      </div>
      <div style="margin-top:10px;display:flex;gap:8px;align-items:center">
        <button class="btn btn-pri" type="submit">Save Packages</button>
        <button class="btn" type="button" id="pkgReset">Reset to defaults</button>
        <span class="muted">Icon options: <code>box</code>, <code>star</code>, <code>shield</code></span>
      </div>
    </form>
  </div>

  <!-- ADD CODE -->
  <div class="panel">
    <h3 style="margin:0 0 10px;font-size:14px">➕ Add Manual Code</h3>
    <form id="createForm" class="form-grid">
      <input name="code" placeholder="RUG-PREMIUM-1234" required>
      <select name="package">
        <option value="starter">Starter</option>
        <option value="pro">Pro</option>
        <option value="premium" selected>Premium</option>
      </select>
      <input name="note" placeholder="Note (optional)">
      <button class="btn btn-pri">Add</button>
    </form>
  </div>

  <!-- CODES TABLE -->
  <div class="panel">
    <div class="toolbar">
      <h3 style="margin:0;font-size:14px">🎟️ Generated Codes</h3>
      <input id="search" placeholder="Search code, package, user..." />
    </div>
    <div style="overflow-x:auto">
      <table id="tbl">
        <thead>
          <tr>
            <th style="width:60px">ID</th>
            <th>Code</th>
            <th style="width:120px">Package</th>
            <th style="width:110px">Status</th>
            <th class="hide-sm">Note</th>
            <th class="hide-sm" style="width:140px">User</th>
            <th class="hide-sm" style="width:140px">Created</th>
            <th style="width:140px;text-align:right">Actions</th>
          </tr>
        </thead>
        <tbody id="tbody"></tbody>
      </table>
    </div>
    <div id="empty" class="muted" style="padding:14px;text-align:center;display:none">No codes yet.</div>
  </div>
</div>

<script>
const $ = s => document.querySelector(s);
async function api(action, data, method='POST') {
  const fd = new FormData();
  fd.append('action', action);
  if (data) Object.entries(data).forEach(([k,v]) => fd.append(k, v ?? ''));
  return fetch('api.php', { method, body: fd }).then(r=>r.json());
}
function fmtTime(ts) {
  const d = new Date(ts*1000);
  return d.toLocaleString();
}
function esc(s){return String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]))}

let allRows = [];
function render(rows) {
  const tb = $('#tbody');
  tb.innerHTML = '';
  if (!rows.length) { $('#empty').style.display='block'; return; }
  $('#empty').style.display='none';
  rows.forEach(r => {
    const tr = document.createElement('tr');
    tr.dataset.id = r.id;
    tr.innerHTML = `
      <td>${r.id}</td>
      <td class="code-cell"><input value="${esc(r.code)}" data-f="code"></td>
      <td>
        <select data-f="package">
          <option ${r.package==='starter'?'selected':''}>starter</option>
          <option ${r.package==='pro'?'selected':''}>pro</option>
          <option ${r.package==='premium'?'selected':''}>premium</option>
        </select>
      </td>
      <td>
        <select data-f="status">
          <option value="active" ${r.status==='active'?'selected':''}>active</option>
          <option value="revoked" ${r.status==='revoked'?'selected':''}>revoked</option>
          <option value="used" ${r.status==='used'?'selected':''}>used</option>
        </select>
      </td>
      <td class="hide-sm"><input value="${esc(r.note||'')}" data-f="note" placeholder="—"></td>
      <td class="hide-sm">${esc(r.tg_username || r.tg_user_id || '—')}</td>
      <td class="hide-sm">${fmtTime(r.created_at)}</td>
      <td>
        <div class="row-actions">
          <button class="btn btn-pri" data-act="save">Save</button>
          <button class="btn btn-danger" data-act="del">Del</button>
        </div>
      </td>
    `;
    tb.appendChild(tr);
  });
}

async function load() {
  const r = await api('admin_list', null, 'POST');
  if (!r.ok) { alert(r.error || 'Failed'); return; }
  allRows = r.rows;
  render(allRows);
}

$('#search').addEventListener('input', e => {
  const q = e.target.value.toLowerCase();
  if (!q) return render(allRows);
  render(allRows.filter(r =>
    (r.code||'').toLowerCase().includes(q) ||
    (r.package||'').toLowerCase().includes(q) ||
    (r.note||'').toLowerCase().includes(q) ||
    (r.tg_username||'').toLowerCase().includes(q) ||
    (r.tg_user_id||'').toLowerCase().includes(q)
  ));
});

document.getElementById('tbody').addEventListener('click', async (e) => {
  const btn = e.target.closest('button[data-act]');
  if (!btn) return;
  const tr = btn.closest('tr');
  const id = tr.dataset.id;
  if (btn.dataset.act === 'save') {
    const data = { id };
    tr.querySelectorAll('[data-f]').forEach(el => data[el.dataset.f] = el.value);
    btn.textContent = '...';
    const r = await api('admin_update', data);
    btn.textContent = r.ok ? '✓ Saved' : 'Error';
    setTimeout(()=>btn.textContent='Save', 1200);
  }
  if (btn.dataset.act === 'del') {
    if (!confirm('Delete this code?')) return;
    const r = await api('admin_delete', { id });
    if (r.ok) tr.remove();
  }
});

document.getElementById('createForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const fd = new FormData(e.target);
  const data = Object.fromEntries(fd);
  const r = await api('admin_create', data);
  if (r.ok) { e.target.reset(); load(); }
  else alert(r.error || 'Failed');
});

document.getElementById('settingsForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const fd = new FormData(e.target);
  const r = await api('admin_settings_save', Object.fromEntries(fd));
  $('#settingsMsg').textContent = r.ok ? 'Saved ✓' : (r.error || 'Failed');
  setTimeout(()=>$('#settingsMsg').textContent='', 1500);
});

document.getElementById('logoutBtn').addEventListener('click', async () => {
  await api('admin_logout');
  location.reload();
});

// init
api('admin_settings_get').then(r => {
  if (!r.ok) return;
  const f = document.getElementById('settingsForm');
  f.querySelector('[name=daily_quota]').value  = r.daily_quota;
  f.querySelector('[name=stat_today]').value   = r.stat_today  ?? '';
  f.querySelector('[name=stat_uptime]').value  = r.stat_uptime  ?? '';
  f.querySelector('[name=stat_success]').value = r.stat_success ?? '';
});

// ---- PACKAGES editor
const PKG_KEYS = ['starter','pro','premium'];
function renderPackages(pkgs) {
  const tb = document.getElementById('pkgBody');
  tb.innerHTML = '';
  PKG_KEYS.forEach(k => {
    const p = pkgs[k] || {};
    const tr = document.createElement('tr');
    tr.dataset.key = k;
    tr.innerHTML = `
      <td><strong>${k}</strong></td>
      <td><input data-f="name" value="${esc(p.name||'')}"></td>
      <td><input data-f="price" type="number" step="0.01" min="0" value="${esc(p.price ?? '')}"></td>
      <td><input data-f="bonus" type="number" min="0" value="${esc(p.bonus ?? '')}"></td>
      <td><input data-f="success" type="number" min="0" max="100" value="${esc(p.success ?? '')}"></td>
      <td>
        <select data-f="icon">
          <option ${p.icon==='box'?'selected':''}>box</option>
          <option ${p.icon==='star'?'selected':''}>star</option>
          <option ${p.icon==='shield'?'selected':''}>shield</option>
        </select>
      </td>
      <td class="center"><input data-f="unlocked" type="checkbox" ${p.unlocked?'checked':''}></td>
      <td class="center"><input data-f="popular" type="checkbox" ${p.popular?'checked':''}></td>
      <td class="center"><input data-f="recommended" type="checkbox" ${p.recommended?'checked':''}></td>
    `;
    tb.appendChild(tr);
  });
}
function collectPackages() {
  const out = {};
  document.querySelectorAll('#pkgBody tr').forEach(tr => {
    const key = tr.dataset.key;
    const o = {};
    tr.querySelectorAll('[data-f]').forEach(el => {
      const f = el.dataset.f;
      if (el.type === 'checkbox') o[f] = el.checked;
      else if (el.type === 'number') o[f] = el.value === '' ? 0 : Number(el.value);
      else o[f] = el.value;
    });
    out[key] = o;
  });
  return out;
}
async function loadPackages() {
  const r = await api('admin_packages_get');
  if (r.ok) renderPackages(r.packages);
}
document.getElementById('pkgForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const data = collectPackages();
  const r = await api('admin_packages_save', { packages: JSON.stringify(data) });
  const msg = document.getElementById('pkgMsg');
  msg.textContent = r.ok ? 'Saved ✓' : (r.error || 'Failed');
  if (r.ok && r.packages) renderPackages(r.packages);
  setTimeout(()=>msg.textContent='', 1800);
});
document.getElementById('pkgReset').addEventListener('click', async () => {
  if (!confirm('Reset all packages to default values?')) return;
  const r = await api('admin_packages_save', { packages: JSON.stringify({}) });
  if (r.ok && r.packages) renderPackages(r.packages);
});
loadPackages();
load();
</script>

<?php endif; ?>
</body>
</html>
