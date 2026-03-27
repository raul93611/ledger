<?php
// ============================================================
// MyFinance — Dashboard
// ============================================================
require_once 'auth.php';

$page_title  = 'Dashboard';
$active_page = 'dashboard';
include 'header.php';
?>

<!-- ======================================================
     Expenses row
====================================================== -->
<p class="section-label"><i class="bi bi-receipt"></i>This Month's Expenses &nbsp;<span id="dashboard-period" class="text-muted fw-normal" style="text-transform:none;letter-spacing:0"></span></p>

<div class="row g-3 mb-4">
  <!-- Paid -->
  <div class="col-6 col-xl-3 d-flex">
    <div class="info-box flex-grow-1">
      <span class="info-box-icon" style="background:#1cb35b">
        <i class="bi bi-check2-circle"></i>
      </span>
      <div class="info-box-content">
        <span class="info-box-text">Paid</span>
        <span class="info-box-number" id="exp-paid">—</span>
        <span class="info-box-sub"  id="exp-paid-count"></span>
      </div>
    </div>
  </div>
  <!-- Pending -->
  <div class="col-6 col-xl-3 d-flex">
    <div class="info-box flex-grow-1">
      <span class="info-box-icon" style="background:#f59e0b">
        <i class="bi bi-clock"></i>
      </span>
      <div class="info-box-content">
        <span class="info-box-text">Pending</span>
        <span class="info-box-number" id="exp-pending">—</span>
        <span class="info-box-sub"  id="exp-pending-count"></span>
      </div>
    </div>
  </div>
  <!-- Total -->
  <div class="col-6 col-xl-3 d-flex">
    <div class="info-box flex-grow-1">
      <span class="info-box-icon" style="background:#0d6efd">
        <i class="bi bi-receipt"></i>
      </span>
      <div class="info-box-content">
        <span class="info-box-text">Total</span>
        <span class="info-box-number" id="exp-total">—</span>
        <span class="info-box-sub"  id="exp-total-count"></span>
      </div>
    </div>
  </div>
  <!-- Link -->
  <div class="col-6 col-xl-3 d-flex">
    <a href="expenses.php" class="small-box flex-grow-1" style="background:linear-gradient(135deg,#0d6efd,#0a58ca)">
      <div class="inner">
        <h3 style="font-size:1.1rem">View All</h3>
        <p>Expenses</p>
      </div>
      <i class="bi bi-arrow-right-circle box-icon"></i>
      <span class="small-box-footer">Go to Expenses <i class="bi bi-chevron-right"></i></span>
    </a>
  </div>
</div>

<!-- ======================================================
     Loans row
====================================================== -->
<p class="section-label"><i class="bi bi-cash-coin"></i>Outstanding Loans</p>

<div class="row g-3 mb-4">
  <!-- USD -->
  <div class="col-6 col-xl-3 d-flex">
    <div class="info-box flex-grow-1">
      <span class="info-box-icon" style="background:#059669">
        <i class="bi bi-currency-dollar"></i>
      </span>
      <div class="info-box-content">
        <span class="info-box-text">Remaining <span class="badge bg-success ms-1">USD</span></span>
        <span class="info-box-number" id="loan-usd-remaining">—</span>
        <span class="info-box-sub"   id="loan-usd-meta"></span>
      </div>
    </div>
  </div>
  <!-- Bs -->
  <div class="col-6 col-xl-3 d-flex">
    <div class="info-box flex-grow-1">
      <span class="info-box-icon" style="background:#2563eb">
        <i class="bi bi-cash"></i>
      </span>
      <div class="info-box-content">
        <span class="info-box-text">Remaining <span class="badge bg-primary ms-1">Bs</span></span>
        <span class="info-box-number" id="loan-bs-remaining">—</span>
        <span class="info-box-sub"   id="loan-bs-meta"></span>
      </div>
    </div>
  </div>
  <!-- Count -->
  <div class="col-6 col-xl-3 d-flex">
    <div class="info-box flex-grow-1">
      <span class="info-box-icon" style="background:#7c3aed">
        <i class="bi bi-people"></i>
      </span>
      <div class="info-box-content">
        <span class="info-box-text">Total Loans</span>
        <span class="info-box-number" id="loan-count">—</span>
        <span class="info-box-sub">All currencies</span>
      </div>
    </div>
  </div>
  <!-- Link -->
  <div class="col-6 col-xl-3 d-flex">
    <a href="loans.php" class="small-box flex-grow-1" style="background:linear-gradient(135deg,#059669,#047857)">
      <div class="inner">
        <h3 style="font-size:1.1rem">View All</h3>
        <p>Loans</p>
      </div>
      <i class="bi bi-arrow-right-circle box-icon"></i>
      <span class="small-box-footer">Go to Loans <i class="bi bi-chevron-right"></i></span>
    </a>
  </div>
</div>

<!-- ======================================================
     Investments row
====================================================== -->
<p class="section-label"><i class="bi bi-graph-up-arrow"></i>Investments</p>

<div class="row g-3 mb-2" id="investments-dash">
  <div class="col-12">
    <div class="text-center py-4 text-muted small">
      <div class="spinner-border spinner-border-sm me-1" role="status"></div> Loading…
    </div>
  </div>
</div>

<?php include 'footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', loadDashboard);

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

/* ---- Expenses ---- */
function renderExpenses(d) {
  const m = new Date().getMonth() + 1;
  const y = new Date().getFullYear();
  document.getElementById('dashboard-period').textContent = `— ${MONTHS[m]} ${y}`;

  const paid    = parseFloat(d.total_paid    || 0);
  const pending = parseFloat(d.total_pending || 0);

  document.getElementById('exp-paid').textContent         = 'Bs ' + fmtMoney(paid);
  document.getElementById('exp-paid-count').textContent   = (d.count_paid    || 0) + ' items';
  document.getElementById('exp-pending').textContent      = 'Bs ' + fmtMoney(pending);
  document.getElementById('exp-pending-count').textContent= (d.count_pending || 0) + ' items';
  document.getElementById('exp-total').textContent        = 'Bs ' + fmtMoney(paid + pending);
  document.getElementById('exp-total-count').textContent  = (d.total_count   || 0) + ' total';
}

/* ---- Loans ---- */
function renderLoans(d) {
  const usd = d['USD'] || {};
  const bs  = d['Bs']  || {};

  document.getElementById('loan-usd-remaining').textContent = '$ '  + fmtMoney(usd.remaining || 0);
  document.getElementById('loan-usd-meta').textContent      = (usd.loan_count || 0) + ' loan(s)';
  document.getElementById('loan-bs-remaining').textContent  = 'Bs ' + fmtMoney(bs.remaining  || 0);
  document.getElementById('loan-bs-meta').textContent       = (bs.loan_count  || 0) + ' loan(s)';
  document.getElementById('loan-count').textContent         =
    ((+usd.loan_count || 0) + (+bs.loan_count || 0)) + ' total';
}

/* ---- Investments ---- */
function renderInvestments(rows) {
  const container = document.getElementById('investments-dash');

  if (!rows || !rows.length) {
    container.innerHTML = '<div class="col-12"><p class="text-muted small">No investment data yet.</p></div>';
    return;
  }

  const meta = {
    stocks        : { label: 'Stocks',       gradient: 'linear-gradient(135deg,#0dcaf0,#0aa8c7)', icon: 'bi-graph-up-arrow' },
    delfi_stellar : { label: 'Delfi Stellar', gradient: 'linear-gradient(135deg,#f59e0b,#d97706)', icon: 'bi-stars'          }
  };

  let html = '';

  rows.forEach(r => {
    const m         = meta[r.name] || { label: r.name, gradient: 'linear-gradient(135deg,#6c757d,#495057)', icon: 'bi-bar-chart' };
    const capital   = parseFloat(r.total_capital  || 0);
    const valuation = r.current_value != null ? parseFloat(r.current_value) : null;
    const revenue   = r.revenue       != null ? parseFloat(r.revenue)       : null;
    const revPct    = r.revenue_pct   != null ? parseFloat(r.revenue_pct)   : null;

    const noVal  = valuation === null;
    const revCls = revenue === null ? '' : (revenue >= 0 ? 'text-success' : 'text-danger');
    const revPfx = revenue != null && revenue >= 0 ? '+' : '';

    html += `
      <div class="col-12 col-md-6 col-xl-4">
        <div class="small-box" style="background:${m.gradient}">
          <div class="inner">
            <h3>${noVal ? '—' : '$ ' + fmtMoney(valuation)}</h3>
            <p>${m.label}</p>
            <div class="mt-2 d-flex flex-wrap gap-3" style="font-size:.75rem;opacity:.9">
              <span><i class="bi bi-plus-circle me-1"></i>$ ${fmtMoney(capital)} in</span>
              ${revenue !== null
                ? `<span class="fw-bold">${revPfx}$ ${fmtMoney(Math.abs(revenue))} (${revPfx}${fmtMoney(Math.abs(revPct || 0))}%)</span>`
                : ''}
            </div>
          </div>
          <i class="bi ${m.icon} box-icon"></i>
          <a href="investments.php" class="small-box-footer">
            View details <i class="bi bi-chevron-right"></i>
          </a>
        </div>
      </div>`;
  });

  /* "View all" tile */
  html += `
    <div class="col-12 col-md-6 col-xl-4 d-flex">
      <a href="investments.php"
         class="small-box flex-grow-1" style="background:linear-gradient(135deg,#7c3aed,#5b21b6)">
        <div class="inner">
          <h3 style="font-size:1.1rem">View All</h3>
          <p>Investments</p>
        </div>
        <i class="bi bi-arrow-right-circle box-icon"></i>
        <span class="small-box-footer">Go to Investments <i class="bi bi-chevron-right"></i></span>
      </a>
    </div>`;

  container.innerHTML = html;
}
</script>
