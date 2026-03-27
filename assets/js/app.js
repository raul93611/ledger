/* ============================================================
   MyFinance — Shared JS Utilities
============================================================ */

/* ============================================================
   Sidebar Toggle (mobile)
============================================================ */
(function () {
  const sidebar  = document.getElementById('app-sidebar');
  const backdrop = document.getElementById('sb-backdrop');
  const toggle   = document.getElementById('sb-toggle');
  if (!toggle) return;

  function open()  {
    sidebar.classList.add('open');
    backdrop.classList.add('show');
    document.body.style.overflow = 'hidden';
  }
  function close() {
    sidebar.classList.remove('open');
    backdrop.classList.remove('show');
    document.body.style.overflow = '';
  }

  toggle.addEventListener('click', () => sidebar.classList.contains('open') ? close() : open());
  backdrop.addEventListener('click', close);
})();

/* ============================================================
   Toast Notifications
============================================================ */
function showToast(message, type = 'success') {
  const container = document.getElementById('toast-container');
  const id  = 'toast-' + Date.now();
  const cfg = type === 'success'
    ? { bg: 'text-bg-success', ico: 'bi-check-circle-fill' }
    : { bg: 'text-bg-danger',  ico: 'bi-exclamation-triangle-fill' };

  container.insertAdjacentHTML('beforeend', `
    <div id="${id}" class="toast ${cfg.bg} border-0" role="alert" aria-live="assertive">
      <div class="d-flex align-items-center gap-2 p-3">
        <i class="bi ${cfg.ico} fs-6 flex-shrink-0"></i>
        <span class="flex-grow-1 fw-semibold">${message}</span>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Close"></button>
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

const CAT_COLORS = {
  rent             : 'bg-primary',
  electricity      : 'bg-warning text-dark',
  water            : 'bg-info text-dark',
  internet         : 'bg-secondary',
  gas              : 'bg-danger',
  food             : 'bg-success',
  medical_insurance: 'bg-dark',
  extra            : 'bg-light text-dark border'
};

function catBadge(cat) {
  return `<span class="badge ${CAT_COLORS[cat] || 'bg-secondary'}">${CAT_LABELS[cat] || cat}</span>`;
}

function currBadge(cur) {
  return cur === 'USD'
    ? `<span class="badge bg-success">USD</span>`
    : `<span class="badge bg-primary">Bs</span>`;
}

function progressColor(pct) {
  if (pct >= 75) return 'bg-success';
  if (pct >= 50) return 'bg-primary';
  if (pct >= 25) return 'bg-warning';
  return 'bg-danger';
}
