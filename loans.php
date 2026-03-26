<?php
// ============================================================
// MyFinance — Loans Overview
// ============================================================
require_once 'auth.php';

$page_title  = 'Loans';
$active_page = 'loans';
include 'header.php';
?>

<div class="row align-items-center mb-3">
  <div class="col">
    <h5 class="fw-bold mb-0">
      <i class="bi bi-cash-coin me-2 text-primary"></i>Loans
    </h5>
  </div>
  <div class="col-auto">
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addLoanModal">
      <i class="bi bi-plus-lg me-1"></i>Add Loan
    </button>
  </div>
</div>

<!-- ========== Summary cards ========== -->
<div class="row g-3 mb-4" id="loan-summary-cards">
  <div class="col-6 col-md-3">
    <div class="card h-100 border-start border-success border-4">
      <div class="card-body">
        <div class="stat-label">Outstanding <span class="badge bg-success ms-1">USD</span></div>
        <div class="stat-value text-success" id="sum-usd">—</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card h-100 border-start border-primary border-4">
      <div class="card-body">
        <div class="stat-label">Outstanding <span class="badge bg-primary ms-1">Bs</span></div>
        <div class="stat-value text-primary" id="sum-bs">—</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card h-100 border-start border-secondary border-4">
      <div class="card-body">
        <div class="stat-label">Total Loans</div>
        <div class="stat-value" id="sum-count">—</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card h-100 border-start border-info border-4">
      <div class="card-body">
        <div class="stat-label">Fully Repaid</div>
        <div class="stat-value text-info" id="sum-repaid">—</div>
      </div>
    </div>
  </div>
</div>

<!-- ========== Loans table ========== -->
<div class="card">
  <div class="card-header bg-white py-2">
    <span class="fw-semibold small"><i class="bi bi-list-ul me-1"></i>All Loans</span>
  </div>
  <div class="table-responsive">
    <table class="table table-hover mb-0 small align-middle">
      <thead class="table-light">
        <tr>
          <th>Borrower</th>
          <th>Currency</th>
          <th class="text-end">Total</th>
          <th class="text-end">Paid</th>
          <th class="text-end">Remaining</th>
          <th style="min-width:120px">Progress</th>
          <th>Since</th>
          <th class="text-center">Actions</th>
        </tr>
      </thead>
      <tbody id="loans-tbody">
        <tr><td colspan="8" class="text-center py-4 text-muted">
          <div class="spinner-border spinner-border-sm me-1"></div> Loading…
        </td></tr>
      </tbody>
    </table>
  </div>
</div>

<!-- ========== Add Loan Modal ========== -->
<div class="modal fade" id="addLoanModal" tabindex="-1" aria-labelledby="addLoanLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-primary text-white">
        <h6 class="modal-title fw-bold" id="addLoanLabel">
          <i class="bi bi-plus-circle me-2"></i>Add New Loan
        </h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="add-loan-form" novalidate>
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label fw-semibold small">Borrower Name <span class="text-danger">*</span></label>
              <input type="text" name="borrower_name" class="form-control"
                     placeholder="Full name" required>
            </div>
            <div class="col-8">
              <label class="form-label fw-semibold small">Total Amount <span class="text-danger">*</span></label>
              <input type="number" name="total_amount" class="form-control"
                     step="0.01" min="0.01" placeholder="0.00" required>
            </div>
            <div class="col-4">
              <label class="form-label fw-semibold small">Currency <span class="text-danger">*</span></label>
              <select name="currency" class="form-select" required>
                <option value="USD">USD</option>
                <option value="Bs">Bs</option>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold small">Start Date <span class="text-danger">*</span></label>
              <input type="date" name="start_date" class="form-control" required
                     value="<?= date('Y-m-d') ?>">
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold small">Notes</label>
              <textarea name="notes" class="form-control" rows="2"
                        placeholder="Optional notes…"></textarea>
            </div>
          </div>
        </form>
      </div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" id="save-loan-btn">
          <i class="bi bi-check-lg me-1"></i>Save Loan
        </button>
      </div>
    </div>
  </div>
</div>

<?php include 'footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', loadLoans);

async function loadLoans() {
  const tbody = document.getElementById('loans-tbody');
  tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted">' +
    '<div class="spinner-border spinner-border-sm me-1"></div> Loading…</td></tr>';

  try {
    const loans = await apiGet('api/loans.php?action=list');
    const dash  = await apiGet('api/loans.php?action=dashboard');
    renderSummaryCards(dash);
    renderLoans(loans);
  } catch (err) {
    tbody.innerHTML = '<tr><td colspan="8" class="text-center text-danger py-3">Failed to load</td></tr>';
  }
}

function renderSummaryCards(d) {
  const usd = d['USD'] || {};
  const bs  = d['Bs']  || {};

  document.getElementById('sum-usd').textContent =
    '$ ' + fmtMoney(usd.remaining || 0);
  document.getElementById('sum-bs').textContent  =
    'Bs ' + fmtMoney(bs.remaining || 0);
}

function renderLoans(loans) {
  const tbody = document.getElementById('loans-tbody');

  if (!loans.length) {
    tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted">No loans yet.</td></tr>';
    document.getElementById('sum-count').textContent  = '0';
    document.getElementById('sum-repaid').textContent = '0';
    return;
  }

  let repaid = 0;
  tbody.innerHTML = loans.map(l => {
    const total     = parseFloat(l.total_amount);
    const paid      = parseFloat(l.total_paid || 0);
    const remaining = parseFloat(l.remaining  || 0);
    const pct       = total > 0 ? Math.min(100, Math.round((paid / total) * 100)) : 0;
    const isRepaid  = remaining <= 0;
    if (isRepaid) repaid++;

    const barClass = progressColor(pct);
    const rowClass = isRepaid ? 'table-success' : '';

    return `<tr class="${rowClass} cursor-pointer" onclick="window.location='loan-detail.php?id=${l.id}'">
      <td>
        <div class="fw-semibold">${escHtml(l.borrower_name)}</div>
        ${l.notes ? `<small class="text-muted">${escHtml(l.notes.substring(0,40))}${l.notes.length > 40 ? '…' : ''}</small>` : ''}
      </td>
      <td>${currBadge(l.currency)}</td>
      <td class="text-end fw-semibold">${fmtMoney(total)}</td>
      <td class="text-end text-success">${fmtMoney(paid)}</td>
      <td class="text-end ${isRepaid ? 'text-success' : 'text-danger'} fw-semibold">
        ${isRepaid
          ? '<span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Repaid</span>'
          : fmtMoney(remaining)}
      </td>
      <td>
        <div class="progress">
          <div class="progress-bar ${barClass}" role="progressbar"
               style="width:${pct}%" aria-valuenow="${pct}" aria-valuemin="0" aria-valuemax="100">
          </div>
        </div>
        <small class="text-muted">${pct}%</small>
      </td>
      <td class="text-nowrap">${fmtDate(l.start_date)}</td>
      <td class="text-center text-nowrap" onclick="event.stopPropagation()">
        <a href="loan-detail.php?id=${l.id}" class="btn btn-outline-primary btn-sm py-0">
          <i class="bi bi-eye"></i>
        </a>
        <button class="btn btn-outline-danger btn-sm py-0 ms-1"
                onclick="deleteLoan(${l.id})" title="Delete loan">
          <i class="bi bi-trash3"></i>
        </button>
      </td>
    </tr>`;
  }).join('');

  document.getElementById('sum-count').textContent  = loans.length;
  document.getElementById('sum-repaid').textContent = repaid;
}

// ---- Add loan ----
document.getElementById('save-loan-btn').addEventListener('click', async () => {
  const form = document.getElementById('add-loan-form');
  if (!form.checkValidity()) { form.reportValidity(); return; }

  const fd   = new FormData(form);
  const data = { action: 'add' };
  fd.forEach((v, k) => { data[k] = v; });

  const btn = document.getElementById('save-loan-btn');
  btn.disabled = true;
  try {
    const res = await apiPost('api/loans.php', data);
    if (res.success) {
      showToast('Loan added!');
      form.reset();
      bootstrap.Modal.getInstance(document.getElementById('addLoanModal')).hide();
      loadLoans();
    } else {
      showToast(res.error || 'Error', 'danger');
    }
  } catch { showToast('Network error', 'danger'); }
  finally { btn.disabled = false; }
});

// ---- Delete loan ----
async function deleteLoan(id) {
  if (!confirm('Delete this loan and all its payments?')) return;
  try {
    const res = await apiPost('api/loans.php', { action: 'delete', id });
    if (res.success) { showToast('Loan deleted'); loadLoans(); }
    else showToast(res.error || 'Error', 'danger');
  } catch { showToast('Network error', 'danger'); }
}

function escHtml(str) {
  const d = document.createElement('div');
  d.textContent = str;
  return d.innerHTML;
}
</script>
