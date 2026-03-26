<?php
// ============================================================
// MyFinance — Dashboard
// ============================================================
require_once 'auth.php';

$page_title  = 'Dashboard';
$active_page = 'dashboard';
include 'header.php';
?>

<div class="row mb-3">
  <div class="col">
    <h5 class="fw-bold mb-0">
      <i class="bi bi-speedometer2 me-2 text-primary"></i>Dashboard
    </h5>
    <p class="text-muted small mb-0" id="dashboard-period">Loading…</p>
  </div>
</div>

<!-- ========== Expenses row ========== -->
<div class="row g-3 mb-4">
  <div class="col-12">
    <h6 class="text-uppercase text-muted fw-bold small mb-2 ps-1">
      <i class="bi bi-receipt me-1"></i>This Month's Expenses
    </h6>
  </div>
  <div class="col-6 col-md-3">
    <div class="card h-100 border-start border-success border-4">
      <div class="card-body">
        <div class="stat-label">Paid</div>
        <div class="stat-value text-success" id="exp-paid">—</div>
        <small class="text-muted" id="exp-paid-count"></small>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card h-100 border-start border-warning border-4">
      <div class="card-body">
        <div class="stat-label">Pending</div>
        <div class="stat-value text-warning" id="exp-pending">—</div>
        <small class="text-muted" id="exp-pending-count"></small>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card h-100 border-start border-primary border-4">
      <div class="card-body">
        <div class="stat-label">Total</div>
        <div class="stat-value text-primary" id="exp-total">—</div>
        <small class="text-muted" id="exp-total-count"></small>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3 d-flex align-items-stretch">
    <div class="card h-100 w-100 bg-light border-0">
      <div class="card-body d-flex flex-column justify-content-center">
        <a href="expenses.php" class="btn btn-outline-primary btn-sm">
          <i class="bi bi-arrow-right me-1"></i>View Expenses
        </a>
      </div>
    </div>
  </div>
</div>

<!-- ========== Loans row ========== -->
<div class="row g-3 mb-4">
  <div class="col-12">
    <h6 class="text-uppercase text-muted fw-bold small mb-2 ps-1">
      <i class="bi bi-cash-coin me-1"></i>Outstanding Loans
    </h6>
  </div>
  <div class="col-6 col-md-3">
    <div class="card h-100 border-start border-success border-4">
      <div class="card-body">
        <div class="stat-label">Remaining <span class="badge bg-success ms-1">USD</span></div>
        <div class="stat-value text-success" id="loan-usd-remaining">—</div>
        <small class="text-muted" id="loan-usd-meta"></small>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card h-100 border-start border-primary border-4">
      <div class="card-body">
        <div class="stat-label">Remaining <span class="badge bg-primary ms-1">Bs</span></div>
        <div class="stat-value text-primary" id="loan-bs-remaining">—</div>
        <small class="text-muted" id="loan-bs-meta"></small>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card h-100 border-start border-secondary border-4">
      <div class="card-body">
        <div class="stat-label">Total Loaned</div>
        <div class="stat-value text-secondary" id="loan-total-loaned">—</div>
        <small class="text-muted">All currencies</small>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3 d-flex align-items-stretch">
    <div class="card h-100 w-100 bg-light border-0">
      <div class="card-body d-flex flex-column justify-content-center">
        <a href="loans.php" class="btn btn-outline-success btn-sm">
          <i class="bi bi-arrow-right me-1"></i>View Loans
        </a>
      </div>
    </div>
  </div>
</div>

<!-- ========== Investments row ========== -->
<div class="row g-3 mb-4">
  <div class="col-12">
    <h6 class="text-uppercase text-muted fw-bold small mb-2 ps-1">
      <i class="bi bi-graph-up-arrow me-1"></i>Investments
    </h6>
  </div>
  <div id="investments-dash" class="col-12">
    <div class="text-muted small"><?= spinnerHtml() ?? '' ?></div>
  </div>
</div>

<?php include 'footer.php'; ?>

<script>
function spinnerHtml() {
  return `<div class="text-center py-3 text-muted small">
    <div class="spinner-border spinner-border-sm me-1"></div> Loading…
  </div>`;
}

document.addEventListener('DOMContentLoaded', () => {
  loadDashboard();
});

async function loadDashboard() {
  try {
    const [expData, loanData, invData] = await Promise.all([
      apiGet('api/expenses.php?action=dashboard'),
      apiGet('api/loans.php?action=dashboard'),
      apiGet('api/investments.php?action=dashboard')
    ]);

    renderExpenses(expData);
    renderLoans(loanData);
    renderInvestments(invData);
  } catch (err) {
    showToast('Failed to load dashboard data', 'danger');
  }
}

function renderExpenses(d) {
  const month = (new Date()).getMonth() + 1;
  const year  = (new Date()).getFullYear();
  document.getElementById('dashboard-period').textContent =
    MONTHS[month] + ' ' + year;

  const paid    = parseFloat(d.total_paid    || 0);
  const pending = parseFloat(d.total_pending || 0);

  document.getElementById('exp-paid').textContent         = 'Bs ' + fmtMoney(paid);
  document.getElementById('exp-paid-count').textContent   = d.count_paid + ' items';
  document.getElementById('exp-pending').textContent      = 'Bs ' + fmtMoney(pending);
  document.getElementById('exp-pending-count').textContent= d.count_pending + ' items';
  document.getElementById('exp-total').textContent        = 'Bs ' + fmtMoney(paid + pending);
  document.getElementById('exp-total-count').textContent  = d.total_count + ' total items';
}

function renderLoans(d) {
  const usd = d['USD'] || {};
  const bs  = d['Bs']  || {};

  document.getElementById('loan-usd-remaining').textContent =
    usd.remaining != null ? '$ ' + fmtMoney(usd.remaining) : '$ 0.00';
  document.getElementById('loan-usd-meta').textContent =
    usd.loan_count ? usd.loan_count + ' loan(s)' : 'No loans';

  document.getElementById('loan-bs-remaining').textContent =
    bs.remaining != null ? 'Bs ' + fmtMoney(bs.remaining) : 'Bs 0.00';
  document.getElementById('loan-bs-meta').textContent =
    bs.loan_count ? bs.loan_count + ' loan(s)' : 'No loans';

  // Total loaned across both currencies (just count row totals for summary)
  const totalLoans = (parseInt(usd.loan_count || 0)) + (parseInt(bs.loan_count || 0));
  document.getElementById('loan-total-loaned').textContent = totalLoans + ' loan(s)';
}

function renderInvestments(rows) {
  const container = document.getElementById('investments-dash');
  if (!rows || rows.length === 0) {
    container.innerHTML = '<p class="text-muted small">No investment data yet.</p>';
    return;
  }

  const labels = { stocks: 'Stocks', delfi_stellar: 'Delfi Stellar' };
  const colors = { stocks: 'border-info', delfi_stellar: 'border-warning' };
  const textColors = { stocks: 'text-info', delfi_stellar: 'text-warning' };

  let html = '<div class="row g-3">';
  rows.forEach(r => {
    const balance  = parseFloat(r.balance || 0);
    const dep      = parseFloat(r.total_deposited || 0);
    const wdraw    = parseFloat(r.total_withdrawn  || 0);
    const pl       = balance - dep;
    const plClass  = pl >= 0 ? 'text-success' : 'text-danger';
    const plPrefix = pl >= 0 ? '+' : '';
    const col      = colors[r.name] || 'border-secondary';
    const txt      = textColors[r.name] || 'text-secondary';
    const lbl      = labels[r.name] || r.name;

    html += `
      <div class="col-12 col-md-6 col-lg-4">
        <div class="card h-100 border-start ${col} border-4">
          <div class="card-body">
            <div class="stat-label">${lbl}</div>
            <div class="stat-value ${txt}">$ ${fmtMoney(balance)}</div>
            <div class="d-flex gap-3 mt-2 small text-muted">
              <span><i class="bi bi-arrow-down-circle text-success me-1"></i>${fmtMoney(dep)}</span>
              <span><i class="bi bi-arrow-up-circle text-danger me-1"></i>${fmtMoney(wdraw)}</span>
              <span class="${plClass} fw-semibold">${plPrefix}${fmtMoney(pl)}</span>
            </div>
          </div>
        </div>
      </div>`;
  });
  html += `
    <div class="col-12 col-md-6 col-lg-4 d-flex align-items-stretch">
      <div class="card h-100 w-100 bg-light border-0">
        <div class="card-body d-flex flex-column justify-content-center">
          <a href="investments.php" class="btn btn-outline-warning btn-sm">
            <i class="bi bi-arrow-right me-1"></i>View Investments
          </a>
        </div>
      </div>
    </div>
  </div>`;

  container.innerHTML = html;
}
</script>
