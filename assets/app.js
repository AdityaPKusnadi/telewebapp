(() => {
  // Telegram WebApp init
  const tg = window.Telegram?.WebApp;
  let tgUser = null;
  if (tg) {
    try {
      tg.ready();
      tg.expand();
      tg.setHeaderColor?.('#0a0f1a');
      tg.setBackgroundColor?.('#0a0f1a');
      tgUser = tg.initDataUnsafe?.user || null;
    } catch (e) {}
  }

  const $  = (s, r=document) => r.querySelector(s);
  const $$ = (s, r=document) => [...r.querySelectorAll(s)];

  const state = { selected: null, packages: [], generating: false, justGenerated: null, activatedPolling: null };

  const ICONS = {
    box:    '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>',
    star:   '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>',
    shield: '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>',
    lock:   '<svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>',
  };

  // ---- API
  async function api(action, data = null, method = 'GET') {
    const url = `api.php?action=${encodeURIComponent(action)}`;
    const opts = { method };
    if (data) {
      const fd = new FormData();
      Object.entries(data).forEach(([k, v]) => fd.append(k, v ?? ''));
      opts.method = 'POST';
      opts.body = fd;
    }
    const r = await fetch(url, opts);
    return r.json();
  }

  // ---- TOAST
  let toastT;
  function toast(msg) {
    const el = $('#toast');
    el.textContent = msg;
    el.classList.remove('hidden');
    clearTimeout(toastT);
    toastT = setTimeout(() => el.classList.add('hidden'), 2200);
  }

  // ---- HAPTICS
  function haptic(type = 'light') {
    try { tg?.HapticFeedback?.impactOccurred?.(type); } catch (e) {}
  }
  function hapticNotify(type = 'success') {
    try { tg?.HapticFeedback?.notificationOccurred?.(type); } catch (e) {}
  }

  // ---- RENDER PACKAGES
  function renderPackages(pkgs) {
    const wrap = $('#packages');
    wrap.innerHTML = '';
    pkgs.forEach((p, i) => {
      const el = document.createElement('div');
      el.className = 'pkg ' + (p.unlocked ? 'unlocked' : 'locked');
      el.dataset.key = p.key;
      el.innerHTML = `
        ${p.popular ? '<span class="badge-popular">⭐ POPULAR</span>' : ''}
        ${p.recommended ? '<span class="badge-best">✦ BEST VALUE</span>' : ''}
        <div class="pkg-icon">${ICONS[p.icon] || ICONS.box}</div>
        <div class="pkg-info">
          <div class="pkg-name">${p.name}</div>
          <div class="pkg-price-row">
            <span class="pkg-price">$${formatPrice(p.price)}</span>
            <span class="pkg-bonus">+$${p.bonus} back</span>
          </div>
          <span class="pkg-meta">${p.key === 'starter' ? 'Unavailable now • Slow generation' : (p.unlocked ? 'Available now • Instant generate' : 'High demand • limited slots')}</span>
        </div>
        <div class="pkg-lock">${ICONS.lock}</div>
      `;
      el.addEventListener('click', () => selectPackage(p.key));
      wrap.appendChild(el);

      // auto-select recommended on first load
      if (p.recommended && state.selected == null) {
        setTimeout(() => selectPackage(p.key), 50);
      }
    });
  }

  function selectPackage(key) {
    state.selected = key;
    haptic('light');
    $$('.pkg').forEach(el => el.classList.toggle('selected', el.dataset.key === key));
    const p = state.packages.find(x => x.key === key);
    const cta = $('#cta');
    const ctaText = $('#ctaText');
    cta.disabled = false;
    ctaText.textContent = p.unlocked
      ? `Generate ${p.name} VIP Code`
      : `Try ${p.name} (high demand)`;
    // Hide previous alert if any
    $('#alert').classList.add('hidden');
  }

  // ---- STATS / SCARCITY
  function renderStats(stats) {
    $('#stat-today').textContent = stats.today;
    const up = $('#stat-uptime'); if (up && stats.uptime) up.textContent = stats.uptime;
    const sc = $('#stat-success'); if (sc && stats.success) sc.textContent = stats.success;
    const pct = Math.min(100, Math.round(((stats.quota - stats.remaining) / stats.quota) * 100));
    $('#scarcity-fill').style.width = pct + '%';
    $('#scarcity-text').textContent = `${stats.remaining} of ${stats.quota} left`;
  }

  // ---- RECENT
  function renderRecent(rows) {
    const wrap = $('#recent');
    if (!rows.length) {
      wrap.innerHTML = `<div class="muted-sm" style="text-align:center;padding:14px">No codes yet — be the first!</div>`;
      return;
    }
    const sendIcon = '<svg viewBox="0 0 24 24" width="11" height="11" fill="currentColor" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>';
    const checkIcon = '<svg viewBox="0 0 24 24" width="11" height="11" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>';
    const copyIcon = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>';
    wrap.innerHTML = rows.map(r => {
      const isJust = r.code === state.justGenerated;
      const isActivated = !!r.activated;
      const highlightClass = isActivated ? ' activated-item' : (isJust ? ' result-item' : '');
      let actionBtn = '';
      if (isActivated) {
        actionBtn = `<button class="status-btn status-activated" type="button" disabled>${checkIcon}<span>ACTIVATED</span></button>`;
      } else if (isJust) {
        actionBtn = `<a class="status-btn status-pending send-invest" href="https://demo.rugrader.com" target="_blank" rel="noopener" data-code="${escapeAttr(r.code)}">${sendIcon}<span>SEND INVESTMENT</span></a>`;
      }
      return `
      <div class="recent-item${highlightClass}">
        <div class="meta">
          <code>${escapeHtml(r.code)}</code>
          <span class="pkg-tag">${escapeHtml(r.package)}</span>
        </div>
        <div class="result-actions">
          ${actionBtn}
          <button class="copy-btn" data-copy="${escapeAttr(r.code)}" title="Copy" type="button">${copyIcon}</button>
        </div>
      </div>`;
    }).join('');
    $$('#recent .copy-btn').forEach(b => {
      b.addEventListener('click', () => {
        copy(b.dataset.copy);
        toast('Code copied');
        haptic('light');
      });
    });
    $$('#recent .send-invest').forEach(b => {
      b.addEventListener('click', () => {
        haptic('medium');
        // Start polling demo redemption for this code
        startActivationPolling();
      });
    });
  }

  function startActivationPolling() {
    if (state.activatedPolling) return;
    let ticks = 0;
    state.activatedPolling = setInterval(async () => {
      ticks++;
      await loadRecent();
      const items = document.querySelectorAll('#recent .activated-item');
      if (items.length || ticks > 60) { // stop after ~5 min
        clearInterval(state.activatedPolling);
        state.activatedPolling = null;
      }
    }, 5000);
  }

  // ---- TICKER (disabled)
  function startTicker() {}

  // ---- FAIL ALERT (success-rate miss)
  function showFailAlert(title, body, hint, currentPkg) {
    let fa = document.getElementById('failAlert');
    if (!fa) {
      fa = document.createElement('div');
      fa.id = 'failAlert';
      fa.className = 'fail-alert';
      $('#cta').insertAdjacentElement('afterend', fa);
    }
    // suggest next tier up
    const order = ['starter','pro','premium'];
    const next = order[Math.min(order.indexOf(currentPkg) + 1, order.length - 1)];
    const showUpgrade = next && next !== currentPkg;
    const tipText = hint || 'Upgrade to Pro or Premium for better server access!';
    fa.innerHTML = `
      <div class="fa-title">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="#fca5a5" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
        <span>${escapeHtml(title || 'Server Overloaded')}</span>
      </div>
      <div class="fa-body">${escapeHtml(body || 'Server capacity exceeded. Please try again.')}</div>
      <button class="fa-tip" ${showUpgrade ? `data-upgrade="${next}"` : ''}>
        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="#86efac" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18h6M10 22h4M12 2a7 7 0 0 0-4 12.74V17h8v-2.26A7 7 0 0 0 12 2z"/></svg>
        <span>${escapeHtml(tipText)}</span>
      </button>
    `;
    fa.scrollIntoView({ behavior:'smooth', block:'center' });
    hapticNotify('error');
    fa.querySelector('[data-upgrade]')?.addEventListener('click', e => {
      selectPackage(e.currentTarget.dataset.upgrade);
      fa.remove();
    });
  }


  // ---- GENERATE
  async function generate() {
    if (!state.selected || state.generating) return;
    state.generating = true;
    const cta = $('#cta'); const ctaText = $('#ctaText');
    cta.classList.add('loading');
    ctaText.textContent = 'Generating...';

    try {
      const res = await api('generate', {
        package: state.selected,
        tg_id: tgUser?.id || '',
        tg_user: tgUser?.username || '',
      }, 'POST');

      if (res.ok) {
        state.justGenerated = res.code;
        const fa = document.getElementById('failAlert'); if (fa) fa.remove();
        confetti();
        hapticNotify('success');
        toast('VIP code generated!');
        // refresh recent (newest item gets SEND INVESTMENT button) + stats
        await loadRecent();
        await loadPackages();
        // scroll the just-generated item into view
        const items = document.querySelectorAll('#recent .recent-item');
        if (items.length) items[0].scrollIntoView({ behavior:'smooth', block:'center' });
      } else if (res.failed) {
        showFailAlert(res.title, res.error, res.hint, res.package);
      } else if (res.locked) {
        showLockedAlert(res.title || 'Server Overloaded', res.error || 'Try again', res.hint || 'Upgrade to Premium');
        // suggest premium
        const premium = state.packages.find(p => p.key === 'premium');
        if (premium) {
          $('#alert').addEventListener('click', e => {
            if (e.target.closest('.alert-tip')) selectPackage('premium');
          }, { once: true });
        }
      } else {
        toast(res.error || 'Failed to generate');
        hapticNotify('error');
      }
    } catch (e) {
      toast('Network error');
      hapticNotify('error');
    } finally {
      state.generating = false;
      cta.classList.remove('loading');
      const p = state.packages.find(x => x.key === state.selected);
      ctaText.textContent = p ? (p.unlocked ? `Generate ${p.name} VIP Code` : `Try ${p.name} (high demand)`) : 'Generate VIP Code';
    }
  }

  // ---- HELPERS
  function copy(text) {
    if (navigator.clipboard?.writeText) {
      navigator.clipboard.writeText(text);
    } else {
      const ta = document.createElement('textarea');
      ta.value = text; document.body.appendChild(ta); ta.select();
      document.execCommand('copy'); ta.remove();
    }
  }
  function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  }
  function escapeAttr(s) { return escapeHtml(s); }
  function formatPrice(n) {
    const num = Number(n);
    if (!isFinite(num)) return n;
    return num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function confetti() {
    const cn = document.createElement('div');
    cn.className = 'confetti';
    const colors = ['#22d3ee','#3b82f6','#22c55e','#f59e0b','#f87171','#a78bfa'];
    for (let i = 0; i < 80; i++) {
      const s = document.createElement('span');
      s.style.left = (Math.random() * 100) + 'vw';
      s.style.background = colors[i % colors.length];
      s.style.animationDuration = (1.4 + Math.random() * 1.4) + 's';
      s.style.animationDelay = (Math.random() * .2) + 's';
      s.style.transform = `rotate(${Math.random()*360}deg)`;
      cn.appendChild(s);
    }
    document.body.appendChild(cn);
    setTimeout(() => cn.remove(), 3000);
  }

  // ---- LOADERS
  async function loadPackages() {
    const r = await api('packages');
    if (r.ok) {
      state.packages = r.packages;
      renderPackages(r.packages);
      renderStats(r.stats);
    }
  }
  async function loadRecent() {
    const r = await api('recent');
    if (r.ok) renderRecent(r.recent);
  }

  // ---- BIND
  $('#cta').addEventListener('click', generate);
  // Copy buttons inside result panel (delegated)
  document.addEventListener('click', (e) => {
    const copyBtn = e.target.closest('[data-target="resultCode"]');
    if (copyBtn) {
      const el = $('#resultCode');
      if (el) { copy(el.textContent); toast('Code copied'); haptic('light'); }
    }
  });

  // INIT
  loadPackages();
  loadRecent();
})();
