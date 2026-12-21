<?php
// ============================================================
// MyFinance — Loans Overview
// ============================================================
require_once 'auth.php';

$page_title  = 'Loans';
$active_page = 'loans';
include 'header.php';
?>

<div class="page-hdr">
  <div class="page-hdr-text">
    <h1 class="page-title">Loans</h1>
    <p class="page-sub">Money lent out and what is still owed</p>
  </div>
  <div class="page-actions">
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addLoanModal">
      <i class="bi bi-plus-lg" aria-hidden="true"></i>Add Loan
    </button>
  </div>
</div>

<!-- ========== Summary cards ========== -->
<div class="stat-grid cols-4" id="loan-summary-cards">
  <div class="stat-card" data-testid="stat-sum-usd">
    <div class="stat-top">
      <span class="stat-label">Outstanding <span class="curr-badge curr-usd">USD</span></span>
    </div>
    <div class="stat-value stat-value-md" id="sum-usd"><span class="sk sk-num-sm"></span></div>
  </div>
  <div class="stat-card" data-testid="stat-sum-bs">
    <div class="stat-top">
      <span class="stat-label">Outstanding <span class="curr-badge curr-bs">Bs</span></span>
    </div>
    <div class="stat-value stat-value-md" id="sum-bs"><span class="sk sk-num-sm"></span></div>
  </div>
  <div class="stat-card" data-testid="stat-sum-count">
    <div class="stat-top"><span class="stat-label">Total Loans</span></div>
    <div class="stat-value stat-value-md" id="sum-count"><span class="sk sk-num-sm"></span></div>
  </div>
  <div class="stat-card" data-testid="stat-sum-repaid">
    <div class="stat-top"><span class="stat-label">Fully Repaid</span></div>
    <div class="stat-value stat-value-md text-success" id="sum-repaid"><span class="sk sk-num-sm"></span></div>
  </div>
</div>

<!-- ========== Loans table ========== -->
<section class="card table-card" aria-labelledby="loans-title">
  <div class="card-header">
    <h2 class="card-title-sm" id="loans-title">All Loans</h2>
    <span class="card-meta d-none d-md-inline">Select a loan to see its payments</span>
  </div>
  <div class="table-wrap">
    <table class="table table-hover table-stack loans-table">
      <thead>
        <tr>
          <th scope="col">Borrower</th>
          <th scope="col">Currency</th>
          <th scope="col" class="text-end">Total</th>
          <th scope="col" class="text-end">Paid</th>
          <th scope="col" class="text-end">Remaining</th>
          <th scope="col" class="col-progress">Progress</th>
          <th scope="col">Since</th>
          <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
        </tr>
      </thead>
      <tbody id="loans-tbody">
        <?= skeleton_rows(8, 4) ?>
      </tbody>
    </table>
  </div>
</section>

<!-- ========== Add Loan Modal ========== -->
<div class="modal fade" id="addLoanModal" tabindex="-1" aria-labelledby="addLoanLabel" aria-hidden="true" data-testid="add-loan-modal">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title" id="addLoanLabel">Add New Loan</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="add-loan-form" novalidate>
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label" for="loan-borrower">Borrower Name <span class="req">*</span></label>
              <input type="text" name="borrower_name" id="loan-borrower" class="form-control"
                     placeholder="Full name" required>
            </div>
            <div class="col-8">
              <label class="form-label" for="loan-total">Total Amount <span class="req">*</span></label>
              <input type="number" name="total_amount" id="loan-total" class="form-control"
                     step="0.01" min="0.01" placeholder="0.00" required>
            </div>
            <div class="col-4">
              <label class="form-label" for="loan-currency">Currency <span class="req">*</span></label>
              <select name="currency" id="loan-currency" class="form-select" required>
                <option value="USD">USD</option>
                <option value="Bs">Bs</option>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label" for="loan-start">Start Date <span class="req">*</span></label>
              <input type="date" name="start_date" id="loan-start" class="form-control" required
                     value="<?= date('Y-m-d') ?>">
            </div>
            <div class="col-12">
              <label class="form-label" for="loan-notes">Notes</label>
              <textarea name="notes" id="loan-notes" class="form-control" rows="2"
                        placeholder="Optional notes…"></textarea>
            </div>
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" id="save-loan-btn">Save Loan</button>
      </div>
    </div>
  </div>
</div>

<?php include 'footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', loadLoans);

async function loadLoans() {
  const tbody = document.getElementById('loans-tbody');
  tbody.innerHTML = skeletonRows(8, 4);

  try {
    const loans = await apiGet('api/loans.php?action=list');
    const dash  = await apiGet('api/loans.php?action=dashboard');
    renderSummaryCards(dash);
    renderLoans(loans);
  } catch (err) {
    document.querySelectorAll('#loan-summary-cards .sk').forEach(el => el.replaceWith('—'));
    tbody.innerHTML = emptyRow(8, 'bi-exclamation-triangle', "Couldn't load loans",
      '<button class="btn btn-outline-secondary btn-sm" onclick="loadLoans()">Retry</button>');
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
    tbody.innerHTML = emptyRow(8, 'bi-bank', 'No loans yet',
      '<button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addLoanModal">Add Loan</button>');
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

    return `<tr class="${isRepaid ? 'is-repaid' : ''} cursor-pointer" data-testid="loan-row-${l.id}"
                onclick="window.location='loan-detail.php?id=${l.id}'">
      <td data-col="name">
        <a href="loan-detail.php?id=${l.id}" class="fw-semibold link-body-emphasis" onclick="event.stopPropagation()">${escHtml(l.borrower_name)}</a>
        ${l.notes ? `<span class="cell-sub">${escHtml(l.notes.substring(0,40))}${l.notes.length > 40 ? '…' : ''}</span>` : ''}
      </td>
      <td data-col="currency">${currBadge(l.currency)}</td>
      <td data-col="total" class="money">${fmtMoney(total)}</td>
      <td data-col="paid" class="money text-success">${fmtMoney(paid)}</td>
      <td data-col="remaining" class="money">
        ${isRepaid
          ? '<span class="status-badge status-paid">Repaid</span>'
          : fmtMoney(remaining)}
        <span class="d-md-none">${currBadge(l.currency)}</span>
      </td>
      <td data-col="progress">
        <div class="progress" role="progressbar" aria-label="Repaid" aria-valuenow="${pct}" aria-valuemin="0" aria-valuemax="100">
          <div class="progress-bar ${barClass}" style="width:${pct}%"></div>
        </div>
        <div class="progress-meta"><span>${pct}%</span></div>
      </td>
      <td data-col="since" class="cell-muted num text-nowrap">${fmtDate(l.start_date)}</td>
      <td data-col="actions" class="text-end text-nowrap" onclick="event.stopPropagation()">
        <span class="row-actions">
          <a href="loan-detail.php?id=${l.id}" class="btn-icon" title="View" aria-label="View loan">
            <i class="bi bi-eye" aria-hidden="true"></i>
          </a>
          <button class="btn-icon is-danger" onclick="deleteLoan(${l.id})" title="Delete loan" aria-label="Delete loan">
            <i class="bi bi-trash3" aria-hidden="true"></i>
          </button>
        </span>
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

</script>
