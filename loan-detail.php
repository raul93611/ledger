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
include 'header.php';
?>

<!-- Back button -->
<div class="mb-3">
  <a href="loans.php" class="btn btn-outline-secondary btn-sm">
    <i class="bi bi-arrow-left me-1"></i>Back to Loans
  </a>
</div>

<!-- ========== Loan info card ========== -->
<div class="row g-3 mb-4" id="loan-info-area">
  <div class="col-12">
    <div class="card">
      <div class="card-body text-center py-4 text-muted">
        <div class="spinner-border spinner-border-sm me-1"></div> Loading loan info…
      </div>
    </div>
  </div>
</div>

<!-- ========== Add Payment + Payment history ========== -->
<div class="row g-3">
  <!-- Add payment form -->
  <div class="col-12 col-md-4">
    <div class="card">
      <div class="card-header bg-white py-2">
        <span class="fw-semibold small"><i class="bi bi-plus-circle me-1 text-primary"></i>Register Payment</span>
      </div>
      <div class="card-body">
        <form id="add-payment-form" novalidate>
          <div class="mb-3">
            <label class="form-label fw-semibold small">Amount <span class="text-danger">*</span></label>
            <input type="number" name="amount" class="form-control"
                   step="0.01" min="0.01" placeholder="0.00" required>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold small">Payment Date <span class="text-danger">*</span></label>
            <input type="date" name="payment_date" class="form-control" required
                   value="<?= date('Y-m-d') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold small">Notes</label>
            <textarea name="notes" class="form-control" rows="2"
                      placeholder="Optional notes…"></textarea>
          </div>
          <button type="submit" class="btn btn-primary w-100" id="save-payment-btn">
            <i class="bi bi-check-lg me-1"></i>Save Payment
          </button>
        </form>
      </div>
    </div>
  </div>

  <!-- Payment history -->
  <div class="col-12 col-md-8">
    <div class="card">
      <div class="card-header bg-white d-flex justify-content-between align-items-center py-2">
        <span class="fw-semibold small"><i class="bi bi-clock-history me-1"></i>Payment History</span>
        <span class="badge bg-secondary" id="payment-count">—</span>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0 small align-middle">
          <thead class="table-light">
            <tr>
              <th>#</th>
              <th>Date</th>
              <th class="text-end">Amount</th>
              <th>Notes</th>
              <th class="text-center">Del</th>
            </tr>
          </thead>
          <tbody id="payments-tbody">
            <tr><td colspan="5" class="text-center py-4 text-muted">
              <div class="spinner-border spinner-border-sm me-1"></div> Loading…
            </td></tr>
          </tbody>
          <tfoot id="payments-tfoot" class="table-light fw-bold"></tfoot>
        </table>
      </div>
    </div>
  </div>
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
    document.getElementById('loan-info-area').innerHTML =
      '<div class="col-12"><div class="alert alert-danger">Failed to load loan data.</div></div>';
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

  document.getElementById('loan-info-area').innerHTML = `
    <div class="col-12">
      <div class="card">
        <div class="card-header bg-dark text-white d-flex align-items-center justify-content-between py-2">
          <span class="fw-bold">
            <i class="bi bi-person-circle me-2"></i>${escHtml(loan.borrower_name)}
          </span>
          ${currBadge(cur)}
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-6 col-sm-3">
              <div class="stat-label">Total Loaned</div>
              <div class="stat-value">${symbol}${fmtMoney(total)}</div>
            </div>
            <div class="col-6 col-sm-3">
              <div class="stat-label">Total Paid</div>
              <div class="stat-value text-success">${symbol}${fmtMoney(paid)}</div>
            </div>
            <div class="col-6 col-sm-3">
              <div class="stat-label">Remaining</div>
              <div class="stat-value ${isRepaid ? 'text-success' : 'text-danger'}">
                ${isRepaid
                  ? '<span class="badge bg-success fs-6"><i class="bi bi-check-circle me-1"></i>Repaid</span>'
                  : symbol + fmtMoney(remaining)}
              </div>
            </div>
            <div class="col-6 col-sm-3">
              <div class="stat-label">Since</div>
              <div class="fw-semibold">${fmtDate(loan.start_date)}</div>
            </div>
          </div>
          <div class="mt-3">
            <div class="d-flex justify-content-between mb-1 small">
              <span class="text-muted">Repayment progress</span>
              <span class="fw-semibold">${pct}%</span>
            </div>
            <div class="progress" style="height:10px">
              <div class="progress-bar ${barClass}" style="width:${pct}%"
                   role="progressbar" aria-valuenow="${pct}" aria-valuemin="0" aria-valuemax="100">
              </div>
            </div>
          </div>
          ${loan.notes ? `<p class="mt-3 mb-0 text-muted small"><i class="bi bi-sticky me-1"></i>${escHtml(loan.notes)}</p>` : ''}
        </div>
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
    tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-muted">No payments yet.</td></tr>';
    tfoot.innerHTML = '';
    return;
  }

  let total = 0;
  tbody.innerHTML = payments.map((p, i) => {
    total += parseFloat(p.amount);
    return `<tr>
      <td class="text-muted">${payments.length - i}</td>
      <td class="text-nowrap">${fmtDate(p.payment_date)}</td>
      <td class="text-end fw-semibold text-success">${symbol}${fmtMoney(p.amount)}</td>
      <td class="text-muted">${p.notes ? escHtml(p.notes) : '—'}</td>
      <td class="text-center">
        <button class="btn btn-outline-danger btn-sm py-0"
                onclick="deletePayment(${p.id})" title="Delete payment">
          <i class="bi bi-trash3"></i>
        </button>
      </td>
    </tr>`;
  }).join('');

  tfoot.innerHTML = `<tr>
    <td colspan="2">Total Paid</td>
    <td class="text-end text-success">${symbol}${fmtMoney(total)}</td>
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

function escHtml(str) {
  const d = document.createElement('div');
  d.textContent = str;
  return d.innerHTML;
}
</script>
