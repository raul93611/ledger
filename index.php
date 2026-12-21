<?php
// ============================================================
// MyFinance — Dashboard
// ============================================================
require_once 'auth.php';

$page_title  = 'Dashboard';
$active_page = 'dashboard';
include 'header.php';
?>

<div class="page-hdr">
  <div class="page-hdr-text">
    <h1 class="page-title">Dashboard</h1>
    <p class="page-sub" id="dashboard-period">Overview for <?= date('F Y') ?></p>
  </div>
</div>

<!-- ======================================================
     Expenses row
====================================================== -->
<section class="section" aria-labelledby="sec-expenses">
  <div class="section-hdr">
    <h2 class="section-title" id="sec-expenses">This Month's Expenses</h2>
    <a href="expenses.php" class="section-link">View all →</a>
  </div>
  <div class="stat-grid">
    <div class="stat-card" data-testid="stat-exp-total">
      <div class="stat-top">
        <span class="stat-label">Total</span>
        <span class="stat-icon tone-accent" aria-hidden="true"><i class="bi bi-receipt"></i></span>
      </div>
      <div class="stat-value" id="exp-total"><span class="sk sk-num"></span></div>
      <div class="stat-sub" id="exp-total-count"><span class="sk sk-line"></span></div>
    </div>
    <div class="stat-card" data-testid="stat-exp-paid">
      <div class="stat-top">
        <span class="stat-label">Paid</span>
        <span class="stat-icon tone-success" aria-hidden="true"><i class="bi bi-check2"></i></span>
      </div>
      <div class="stat-value" id="exp-paid"><span class="sk sk-num"></span></div>
      <div class="stat-sub" id="exp-paid-count"><span class="sk sk-line"></span></div>
    </div>
    <div class="stat-card" data-testid="stat-exp-pending">
      <div class="stat-top">
        <span class="stat-label">Pending</span>
        <span class="stat-icon tone-warning" aria-hidden="true"><i class="bi bi-clock"></i></span>
      </div>
      <div class="stat-value" id="exp-pending"><span class="sk sk-num"></span></div>
      <div class="stat-sub" id="exp-pending-count"><span class="sk sk-line"></span></div>
    </div>
  </div>
</section>

<!-- ======================================================
     Loans row
====================================================== -->
<section class="section" aria-labelledby="sec-loans">
  <div class="section-hdr">
    <h2 class="section-title" id="sec-loans">Outstanding Loans</h2>
    <a href="loans.php" class="section-link">View all →</a>
  </div>
  <div class="stat-grid">
    <div class="stat-card" data-testid="stat-loan-usd">
      <div class="stat-top">
        <span class="stat-label">Remaining <span class="curr-badge curr-usd">USD</span></span>
        <span class="stat-icon tone-success" aria-hidden="true"><i class="bi bi-currency-dollar"></i></span>
      </div>
      <div class="stat-value" id="loan-usd-remaining"><span class="sk sk-num"></span></div>
      <div class="stat-sub" id="loan-usd-meta"><span class="sk sk-line"></span></div>
    </div>
    <div class="stat-card" data-testid="stat-loan-bs">
      <div class="stat-top">
        <span class="stat-label">Remaining <span class="curr-badge curr-bs">Bs</span></span>
        <span class="stat-icon tone-accent" aria-hidden="true"><i class="bi bi-cash"></i></span>
      </div>
      <div class="stat-value" id="loan-bs-remaining"><span class="sk sk-num"></span></div>
      <div class="stat-sub" id="loan-bs-meta"><span class="sk sk-line"></span></div>
    </div>
    <div class="stat-card" data-testid="stat-loan-count">
      <div class="stat-top">
        <span class="stat-label">Total Loans</span>
        <span class="stat-icon tone-info" aria-hidden="true"><i class="bi bi-people"></i></span>
      </div>
      <div class="stat-value" id="loan-count"><span class="sk sk-num"></span></div>
      <div class="stat-sub">All currencies</div>
    </div>
  </div>
</section>

<!-- ======================================================
     Investments row
====================================================== -->
<section class="section" aria-labelledby="sec-investments">
  <div class="section-hdr">
    <h2 class="section-title" id="sec-investments">Investments</h2>
    <a href="investments.php" class="section-link">View all →</a>
  </div>
  <div class="stat-grid" id="investments-dash" aria-busy="true">
    <?php for ($i = 0; $i < 2; $i++): ?>
    <div class="stat-card">
      <div class="stat-top"><span class="sk sk-line"></span></div>
      <span class="sk sk-num"></span>
      <span class="sk sk-line"></span>
    </div>
    <?php endfor; ?>
  </div>
</section>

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
    clearSkeletons();
    showToast('Failed to load dashboard data', 'danger');
  }
}

/* ---- Expenses ---- */
function renderExpenses(d) {
  const m = new Date().getMonth() + 1;
  const y = new Date().getFullYear();
  document.getElementById('dashboard-period').textContent = `Overview for ${MONTHS[m]} ${y}`;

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
  container.removeAttribute('aria-busy');

  if (!rows || !rows.length) {
    container.outerHTML = `<div class="card" id="investments-dash">${emptyState('bi-graph-up-arrow',
      'No investment data yet', '<a href="investments.php" class="btn btn-primary btn-sm">Go to Investments</a>')}</div>`;
    return;
  }

  const meta = {
    stocks        : { label: 'Stocks',        icon: 'bi-graph-up-arrow' },
    delfi_stellar : { label: 'Delfi Stellar', icon: 'bi-stars'          }
  };

  container.innerHTML = rows.map(r => {
    const m         = meta[r.name] || { label: r.name, icon: 'bi-bar-chart' };
    const capital   = parseFloat(r.total_capital  || 0);
    const valuation = r.current_value != null ? parseFloat(r.current_value) : null;
    const revenue   = r.revenue       != null ? parseFloat(r.revenue)       : null;
    const revPct    = r.revenue_pct   != null ? parseFloat(r.revenue_pct)   : null;

    const up     = revenue !== null && revenue >= 0;
    const tone   = revenue === null ? 'tone-accent' : (up ? 'tone-success' : 'tone-danger');
    const sign   = up ? '+' : '−';
    const revTxt = revenue === null ? ''
      : ` · <span class="${up ? 'text-success' : 'text-danger'}">${sign}$ ${fmtMoney(Math.abs(revenue))} (${sign}${fmtMoney(Math.abs(revPct || 0))}%)</span>`;

    return `
      <a href="investments.php" class="stat-card" data-testid="stat-inv-${escHtml(r.name)}">
        <div class="stat-top">
          <span class="stat-label">${escHtml(m.label)}</span>
          <span class="stat-icon ${tone}" aria-hidden="true"><i class="bi ${m.icon}"></i></span>
        </div>
        <div class="stat-value ${valuation === null ? 'text-muted' : ''}">${valuation === null ? 'No valuation' : '$ ' + fmtMoney(valuation)}</div>
        <div class="stat-sub">$ ${fmtMoney(capital)} in${revTxt}</div>
      </a>`;
  }).join('');
}

/* Replace any skeleton left after a failed load with a dash */
function clearSkeletons() {
  document.querySelectorAll('.app-content .sk').forEach(s => s.replaceWith('—'));
}
</script>
