/* ============================================================
   MyFinance — Shared JS Utilities
============================================================ */

/* ============================================================
   Toast Notifications
============================================================ */
function showToast(message, type = 'success') {
  const container = document.getElementById('toast-container');
  const id   = 'toast-' + Date.now() + '-' + Math.floor(Math.random() * 1000);
  const ok   = type === 'success';
  const role = ok ? 'status' : 'alert';

  container.insertAdjacentHTML('beforeend', `
    <div id="${id}" class="toast ${ok ? 'toast-success' : 'toast-danger'}" role="${role}" aria-atomic="true">
      <div class="toast-body-row">
        <i class="bi ${ok ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill'} toast-ico" aria-hidden="true"></i>
        <span class="toast-msg">${message}</span>
        <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
      </div>
    </div>`);

  const el = document.getElementById(id);
  new bootstrap.Toast(el, { delay: 4000 }).show();
  el.addEventListener('hidden.bs.toast', () => el.remove());
}

/* ============================================================
   AJAX Helpers
============================================================ */
async function apiGet(url) {
  const r = await fetch(url);
  if (!r.ok) throw new Error('HTTP ' + r.status);
  return r.json();
}

async function apiPost(url, data) {
  const r = await fetch(url, {
    method : 'POST',
    headers: { 'Content-Type': 'application/json' },
    body   : JSON.stringify(data)
  });
  if (!r.ok) throw new Error('HTTP ' + r.status);
  return r.json();
}

/* ============================================================
   Formatting Helpers
============================================================ */
function fmtMoney(v, dec = 2) {
  return parseFloat(v || 0).toLocaleString('en-US', {
    minimumFractionDigits: dec,
    maximumFractionDigits: dec
  });
}

function fmtDate(d) {
  if (!d) return '—';
  const [y, m, day] = d.split('-');
  return new Date(+y, +m - 1, +day).toLocaleDateString('en-US', {
    year: 'numeric', month: 'short', day: 'numeric'
  });
}

function escHtml(str) {
  const d = document.createElement('div');
  d.textContent = str;
  return d.innerHTML;
}

const MONTHS = ['','January','February','March','April','May','June',
                'July','August','September','October','November','December'];

/* ============================================================
   Category / Currency Helpers
============================================================ */
const CAT_LABELS = {
  rent             : 'Rent',
  electricity      : 'Electricity',
  water            : 'Water',
  internet         : 'Internet',
  gas              : 'Gas',
  food             : 'Food',
  medical_insurance: 'Medical Ins.',
  extra            : 'Extra'
};

/* category → CSS class carrying its dot colour (see .cat-* in app.css) */
const CAT_COLORS = Object.fromEntries(Object.keys(CAT_LABELS).map(k => [k, `cat-${k}`]));

function catBadge(cat) {
  const cls = CAT_COLORS[cat] ? `cat-badge ${CAT_COLORS[cat]}` : 'cat-badge';
  return `<span class="${cls}">${CAT_LABELS[cat] || escHtml(String(cat))}</span>`;
}

function currBadge(cur) {
  return cur === 'USD'
    ? `<span class="curr-badge curr-usd">USD</span>`
    : `<span class="curr-badge curr-bs">Bs</span>`;
}

function progressColor(pct) {
  if (pct >= 75) return 'bg-success';
  if (pct >= 50) return 'bg-primary';
  if (pct >= 25) return 'bg-warning';
  return 'bg-danger';
}

/* ============================================================
   Loading + Empty States
============================================================ */
/* Shimmer placeholder rows for a table body (mirrors skeleton_rows() in header.php) */
function skeletonRows(cols, rows = 5) {
  const tr = `<tr class="sk-row" aria-hidden="true">${'<td><span class="sk"></span></td>'.repeat(cols)}</tr>`;
  return tr.repeat(rows);
}

/* One empty-state block everywhere: icon, one line, optional action markup */
function emptyState(icon, text, actionHtml = '') {
  return `<div class="empty-state">
      <span class="empty-state-icon"><i class="bi ${icon}" aria-hidden="true"></i></span>
      <p class="empty-state-text">${escHtml(text)}</p>
      ${actionHtml ? `<div class="empty-state-action">${actionHtml}</div>` : ''}
    </div>`;
}

/* The empty-state block as a full-width table row */
function emptyRow(cols, icon, text, actionHtml = '') {
  return `<tr class="empty-row"><td colspan="${cols}">${emptyState(icon, text, actionHtml)}</td></tr>`;
}

/* ============================================================
   Charts — shared dark defaults, colours from the CSS tokens
============================================================ */
const rootStyle = getComputedStyle(document.documentElement);   /* read once */
function cssToken(name, fallback) {
  return rootStyle.getPropertyValue(name).trim() || fallback;
}

const CHART_COLORS = {
  success    : cssToken('--success',     '#6CCB9C'),
  warning    : cssToken('--warning',     '#E3B866'),
  danger     : cssToken('--danger',      '#F2858B'),
  neutral    : cssToken('--neutral',     '#5A5A63'),
  /* translucent fill under a line series */
  fill       : hex => hex + '1F'
};

if (window.Chart) {
  const muted   = cssToken('--text-muted', '#8E8E98');
  const grid    = cssToken('--divider',    '#1C1C21');

  Chart.defaults.color       = muted;
  Chart.defaults.borderColor = grid;
  Chart.defaults.font.family = cssToken('--font', 'Manrope, system-ui, sans-serif');
  Chart.defaults.font.size   = 11.5;

  Chart.defaults.scale.grid.color         = grid;
  Chart.defaults.scale.border.color       = cssToken('--border-hover', '#2A2A30');
  Chart.defaults.scale.ticks.color        = muted;
  /* keep axis labels horizontal; Chart.js skips labels instead of rotating them */
  Chart.defaults.scales.category.ticks.maxRotation = 0;

  Chart.defaults.plugins.legend.labels.boxWidth      = 10;
  Chart.defaults.plugins.legend.labels.boxHeight     = 10;
  Chart.defaults.plugins.legend.labels.usePointStyle = true;
  Chart.defaults.plugins.legend.labels.color         = muted;

  Object.assign(Chart.defaults.plugins.tooltip, {
    backgroundColor: cssToken('--toast-bg', '#151518'),
    borderColor    : '#2A2A30',
    borderWidth    : 1,
    titleColor     : cssToken('--text',   '#EDEDEF'),
    bodyColor      : cssToken('--text-2', '#C4C4CC'),
    footerColor    : cssToken('--text',   '#EDEDEF'),
    padding        : 10,
    cornerRadius   : 8,
    boxPadding     : 4,
    usePointStyle  : true
  });
}

/* ============================================================
   Install app (Android home screen)
   Chrome fires beforeinstallprompt when the site is installable. On a
   phone, outside the installed app, we keep the event and reveal the
   top-bar #install-btn (header.php); a tap opens Chrome's own dialog.
   Elsewhere (desktop, login page, other browsers) nothing happens.
============================================================ */
const INSTALL_PHONE_QUERY      = '(max-width: 767.98px) and (pointer: coarse)';
const INSTALL_STANDALONE_QUERY = '(display-mode: standalone)';

function installButtonVisible(hasPrompt, isPhone, isStandalone) {
  return !!hasPrompt && !!isPhone && !isStandalone;
}

(function setupInstallButton() {
  if (typeof window.addEventListener !== 'function' || typeof window.matchMedia !== 'function') return;
  const btn = document.getElementById('install-btn');
  if (!btn) return;   // login page: no button, leave Chrome's install UI alone

  const phone      = window.matchMedia(INSTALL_PHONE_QUERY);
  const standalone = window.matchMedia(INSTALL_STANDALONE_QUERY);
  const visible    = (hasPrompt) => installButtonVisible(hasPrompt, phone.matches, standalone.matches);
  let   deferred   = null;   // the stored beforeinstallprompt event; usable once

  window.addEventListener('beforeinstallprompt', (e) => {
    if (!visible(true)) return;   // desktop / standalone: Chrome keeps its own install UI
    e.preventDefault();           // no mini-infobar; our icon replaces it
    deferred = e;
    btn.hidden = false;
  });

  window.addEventListener('appinstalled', () => { deferred = null; btn.hidden = true; });

  btn.addEventListener('click', async () => {
    const e = deferred;
    if (!e) return;
    // The event can't be replayed: hide until Chrome offers install again
    deferred = null;
    btn.hidden = true;
    try {
      await e.prompt();
      await e.userChoice;
    } catch (_) { /* dialog failed or was blocked: the page stays usable */ }
  });
})();
