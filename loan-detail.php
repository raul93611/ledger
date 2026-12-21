<?php
// ============================================================
// MyFinance — Loan Detail
// ============================================================
require_once 'auth.php';

$loan_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$loan_id) {
    header('Location: loans.php');
    exit;
}

$page_title  = 'Loan Detail';
$active_page = 'loans';
$page_parent = ['Loans', 'loans.php'];
include 'header.php';
?>

<a href="loans.php" class="back-link"><i class="bi bi-arrow-left" aria-hidden="true"></i>All loans</a>

<!-- ========== Loan info ========== -->
<div class="d-flex flex-column gap-3" id="loan-info-area" aria-busy="true">
  <div class="loan-hdr"><span class="sk sk-num-sm w-25"></span></div>
  <div class="stat-grid cols-4">
    <?php foreach (['Total Loaned', 'Total Paid', 'Remaining', 'Since'] as $lbl): ?>
    <div class="stat-card">
      <span class="stat-label"><?= $lbl ?></span>
      <span class="sk sk-num-sm"></span>
    </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- ========== Add Payment + Payment history ========== -->
<div class="detail-grid">
  <!-- Add payment form -->
  <section class="card" aria-labelledby="pay-form-title">
    <div class="card-header">
      <h2 class="card-title-sm" id="pay-form-title">Register Payment</h2>
    </div>
    <div class="card-body">
      <form id="add-payment-form" novalidate>
        <div class="mb-3">
          <label class="form-label" for="pay-amount">Amount <span class="req">*</span></label>
          <input type="number" name="amount" id="pay-amount" class="form-control"
                 step="0.01" min="0.01" placeholder="0.00" required>
        </div>
        <div class="mb-3">
          <label class="form-label" for="pay-date">Payment Date <span class="req">*</span></label>
          <input type="date" name="payment_date" id="pay-date" class="form-control" required
                 value="<?= date('Y-m-d') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label" for="pay-notes">Notes</label>
          <textarea name="notes" id="pay-notes" class="form-control" rows="2"
                    placeholder="Optional notes…"></textarea>
        </div>
        <button type="submit" class="btn btn-primary w-100" id="save-payment-btn">Save Payment</button>
      </form>
    </div>
  </section>

  <!-- Payment history -->
  <section class="card table-card" aria-labelledby="pay-history-title">
    <div class="card-header">
      <h2 class="card-title-sm" id="pay-history-title">Payment History</h2>
      <span class="count-pill" id="payment-count">–</span>
      <span class="card-meta ms-auto">Newest first</span>
    </div>
    <div class="table-wrap">
      <table class="table table-hover">
        <thead>
          <tr>
            <th scope="col">#</th>
            <th scope="col">Date</th>
            <th scope="col" class="text-end">Amount</th>
            <th scope="col">Notes</th>
            <th scope="col" class="text-end"><span class="visually-hidden-label">Actions</span></th>
          </tr>
        </thead>
        <tbody id="payments-tbody">
          <?= skeleton_rows(5, 4) ?>
        </tbody>
        <tfoot id="payments-tfoot"></tfoot>
      </table>
    </div>
  </section>
</div>

<?php include 'footer.php'; ?>

<script>
const LOAN_ID = <?= (int) $loan_id ?>;

document.addEventListener('DOMContentLoaded', loadLoanDetail);

async function loadLoanDetail() {
  try {
    const loan = await apiGet(`api/loans.php?action=detail&id=${LOAN_ID}`);
    renderLoanInfo(loan);
    renderPayments(loan);
  } catch (err) {
    document.getElementById('loan-info-area').innerHTML = `<div class="card">${emptyState('bi-exclamation-triangle',
      "Couldn't load this loan", '<a href="loans.php" class="btn btn-outline-secondary btn-sm">Back to Loans</a>')}</div>`;
    document.getElementById('payments-tbody').innerHTML = '';
  }
}

function renderLoanInfo(loan) {
  const total     = parseFloat(loan.total_amount);
  const paid      = parseFloat(loan.total_paid || 0);
  const remaining = parseFloat(loan.remaining  || 0);
  const pct       = total > 0 ? Math.min(100, Math.round((paid / total) * 100)) : 0;
  const isRepaid  = remaining <= 0;
  const barClass  = progressColor(pct);
  const cur       = loan.currency;
  const symbol    = cur === 'USD' ? '$ ' : 'Bs ';

  const area = document.getElementById('loan-info-area');
  area.removeAttribute('aria-busy');
  area.innerHTML = `
    <div class="loan-hdr">
      <h1 class="page-title">${escHtml(loan.borrower_name)}</h1>
      ${currBadge(cur)}
    </div>
    <div class="stat-grid cols-4">
      <div class="stat-card" data-testid="loan-total">
        <span class="stat-label">Total Loaned</span>
        <div class="stat-value stat-value-md">${symbol}${fmtMoney(total)}</div>
      </div>
      <div class="stat-card" data-testid="loan-paid">
        <span class="stat-label">Total Paid</span>
        <div class="stat-value stat-value-md is-success">${symbol}${fmtMoney(paid)}</div>
      </div>
      <div class="stat-card" data-testid="loan-remaining">
        <span class="stat-label">Remaining</span>
        <div class="stat-value stat-value-md ${isRepaid ? '' : 'is-danger'}">
          ${isRepaid ? '<span class="status-badge status-paid">Repaid</span>' : symbol + fmtMoney(remaining)}
        </div>
      </div>
      <div class="stat-card" data-testid="loan-since">
        <span class="stat-label">Since</span>
        <div class="stat-value stat-value-md">${fmtDate(loan.start_date)}</div>
      </div>
    </div>
    <div class="card">
      <div class="card-body d-flex flex-column gap-3">
        <div>
          <div class="d-flex justify-content-between mb-2">
            <span class="stat-label">Repayment progress</span>
            <span class="fw-semibold num">${pct}%</span>
          </div>
          <div class="progress progress-lg" role="progressbar" aria-label="Repayment progress"
               aria-valuenow="${pct}" aria-valuemin="0" aria-valuemax="100">
            <div class="progress-bar ${barClass}" style="width:${pct}%"></div>
          </div>
        </div>
        ${loan.notes ? `<p class="loan-notes"><i class="bi bi-sticky" aria-hidden="true"></i><span>${escHtml(loan.notes)}</span></p>` : ''}
      </div>
    </div>`;
}

function renderPayments(loan) {
  const payments = loan.payments || [];
  const cur      = loan.currency;
  const symbol   = cur === 'USD' ? '$ ' : 'Bs ';

  document.getElementById('payment-count').textContent = payments.length;

  const tbody = document.getElementById('payments-tbody');
  const tfoot = document.getElementById('payments-tfoot');

  if (!payments.length) {
    tbody.innerHTML = emptyRow(5, 'bi-clock-history', 'No payments yet');
    tfoot.innerHTML = '';
    return;
  }

  let total = 0;
  tbody.innerHTML = payments.map((p, i) => {
    total += parseFloat(p.amount);
    return `<tr data-testid="payment-row-${p.id}">
      <td class="cell-muted num">${payments.length - i}</td>
      <td class="num text-nowrap">${fmtDate(p.payment_date)}</td>
      <td class="money text-success">${symbol}${fmtMoney(p.amount)}</td>
      <td class="cell-muted">${p.notes ? escHtml(p.notes) : '—'}</td>
      <td class="text-end">
        <button class="btn-icon is-danger" onclick="deletePayment(${p.id})" title="Delete payment" aria-label="Delete payment">
          <i class="bi bi-trash3" aria-hidden="true"></i>
        </button>
      </td>
    </tr>`;
  }).join('');

  tfoot.innerHTML = `<tr>
    <td colspan="2" class="cell-muted">Total Paid</td>
    <td class="money text-success">${symbol}${fmtMoney(total)}</td>
    <td colspan="2"></td>
  </tr>`;
}

// ---- Add payment ----
document.getElementById('add-payment-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  if (!e.target.checkValidity()) { e.target.reportValidity(); return; }

  const fd   = new FormData(e.target);
  const data = { action: 'add_payment', loan_id: LOAN_ID };
  fd.forEach((v, k) => { data[k] = v; });

  const btn = document.getElementById('save-payment-btn');
  btn.disabled = true;
  try {
    const res = await apiPost('api/loans.php', data);
    if (res.success) {
      showToast('Payment registered!');
      e.target.reset();
      e.target.querySelector('[name="payment_date"]').value = new Date().toISOString().split('T')[0];
      loadLoanDetail();
    } else {
      showToast(res.error || 'Error', 'danger');
    }
  } catch { showToast('Network error', 'danger'); }
  finally { btn.disabled = false; }
});

// ---- Delete payment ----
async function deletePayment(id) {
  if (!confirm('Delete this payment?')) return;
  try {
    const res = await apiPost('api/loans.php', { action: 'delete_payment', id });
    if (res.success) { showToast('Payment deleted'); loadLoanDetail(); }
    else showToast(res.error || 'Error', 'danger');
  } catch { showToast('Network error', 'danger'); }
}

</script>
