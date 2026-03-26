<?php
// ============================================================
// MyFinance — Shared HTML footer + common JS utilities
// ============================================================
?>
</div><!-- /.container-fluid -->

<!-- Bootstrap 5 JS bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>

<script>
/* ============================================================
   Toast notifications
   ============================================================ */
function showToast(message, type = 'success') {
  const container = document.getElementById('toast-container');
  const id  = 'toast-' + Date.now();
  const bg  = type === 'success' ? 'text-bg-success' : 'text-bg-danger';
  const ico = type === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill';
  container.insertAdjacentHTML('beforeend', `
    <div id="${id}" class="toast ${bg} border-0 shadow-sm" role="alert" aria-live="assertive">
      <div class="d-flex align-items-center gap-2 p-3">
        <i class="bi ${ico} fs-5"></i>
        <span class="flex-grow-1 small fw-semibold">${message}</span>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Close"></button>
      </div>
    </div>`);
  const el = document.getElementById(id);
  const t  = new bootstrap.Toast(el, { delay: 4000 });
  t.show();
  el.addEventListener('hidden.bs.toast', () => el.remove());
}

/* ============================================================
   AJAX helpers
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
   Formatting helpers
   ============================================================ */
function fmtMoney(amount, decimals = 2) {
  return parseFloat(amount || 0).toLocaleString('en-US', {
    minimumFractionDigits : decimals,
    maximumFractionDigits : decimals
  });
}

function fmtDate(d) {
  if (!d) return '—';
  // treat date strings as local to avoid UTC-offset shifts
  const [y, m, day] = d.split('-');
  return new Date(+y, +m - 1, +day).toLocaleDateString('en-US', {
    year: 'numeric', month: 'short', day: 'numeric'
  });
}

const MONTHS = ['','January','February','March','April','May','June',
                'July','August','September','October','November','December'];

/* ============================================================
   Category display helpers
   ============================================================ */
const CAT_LABELS = {
  rent              : 'Rent',
  electricity       : 'Electricity',
  water             : 'Water',
  internet          : 'Internet',
  gas               : 'Gas',
  food              : 'Food',
  medical_insurance : 'Medical Ins.',
  extra             : 'Extra'
};

const CAT_COLORS = {
  rent              : 'bg-primary',
  electricity       : 'bg-warning text-dark',
  water             : 'bg-info text-dark',
  internet          : 'bg-secondary',
  gas               : 'bg-danger',
  food              : 'bg-success',
  medical_insurance : 'bg-dark',
  extra             : 'bg-light text-dark border'
};

function catBadge(cat) {
  const cls = CAT_COLORS[cat] || 'bg-secondary';
  const lbl = CAT_LABELS[cat] || cat;
  return `<span class="badge ${cls}">${lbl}</span>`;
}

function currBadge(cur) {
  return cur === 'USD'
    ? `<span class="badge bg-success">USD</span>`
    : `<span class="badge bg-primary">Bs</span>`;
}

/* ============================================================
   Loan progress bar color
   ============================================================ */
function progressColor(pct) {
  if (pct >= 75) return 'bg-success';
  if (pct >= 50) return 'bg-primary';
  if (pct >= 25) return 'bg-warning';
  return 'bg-danger';
}

/* ============================================================
   Generic loading spinner helper
   ============================================================ */
function spinnerHtml() {
  return `<div class="text-center py-4 text-secondary">
    <div class="spinner-border spinner-border-sm me-2" role="status"></div>Loading…
  </div>`;
}
</script>
</body>
</html>
