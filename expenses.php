<?php
// ============================================================
// MyFinance — Expenses
// ============================================================
require_once 'auth.php';

$page_title  = 'Expenses';
$active_page = 'expenses';
include 'header.php';

$now_month = (int) date('n');
$now_year  = (int) date('Y');
?>

<div class="row align-items-center mb-3">
  <div class="col">
    <h5 class="fw-bold mb-0">
      <i class="bi bi-receipt me-2 text-primary"></i>Expenses
    </h5>
  </div>
  <div class="col-auto">
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addExpenseModal">
      <i class="bi bi-plus-lg me-1"></i>Add Expense
    </button>
  </div>
</div>

<!-- ========== Filters ========== -->
<div class="card mb-4">
  <div class="card-body pb-2">
    <div class="row g-2 align-items-end">
      <div class="col-6 col-sm-3 col-md-2">
        <label class="form-label small fw-semibold mb-1">Month</label>
        <select id="f-month" class="form-select form-select-sm">
          <?php for ($m = 1; $m <= 12; $m++): ?>
            <option value="<?= $m ?>" <?= $m == $now_month ? 'selected' : '' ?>>
              <?= date('F', mktime(0,0,0,$m,1)) ?>
            </option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="col-6 col-sm-3 col-md-2">
        <label class="form-label small fw-semibold mb-1">Year</label>
        <select id="f-year" class="form-select form-select-sm">
          <?php for ($y = $now_year + 1; $y >= $now_year - 4; $y--): ?>
            <option value="<?= $y ?>" <?= $y == $now_year ? 'selected' : '' ?>><?= $y ?></option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="col-8 col-sm-4 col-md-3">
        <label class="form-label small fw-semibold mb-1">Category</label>
        <select id="f-category" class="form-select form-select-sm">
          <option value="all">All categories</option>
          <option value="rent">Rent</option>
          <option value="electricity">Electricity</option>
          <option value="water">Water</option>
          <option value="internet">Internet</option>
          <option value="gas">Gas</option>
          <option value="food">Food</option>
          <option value="medical_insurance">Medical Insurance</option>
          <option value="extra">Extra</option>
        </select>
      </div>
      <div class="col-4 col-sm-2 col-md-2">
        <button class="btn btn-outline-primary btn-sm w-100" onclick="loadExpenses()">
          <i class="bi bi-funnel me-1"></i>Filter
        </button>
      </div>
    </div>
  </div>
</div>

<!-- ========== Expense list ========== -->
<div class="card mb-4">
  <div class="card-header bg-white d-flex justify-content-between align-items-center py-2">
    <span class="fw-semibold small"><i class="bi bi-list-ul me-1"></i>Expense List</span>
    <span class="badge bg-secondary" id="expense-count">—</span>
  </div>
  <div class="table-responsive">
    <table class="table table-hover mb-0 small" id="expense-table">
      <thead class="table-light">
        <tr>
          <th>Category</th>
          <th>Description</th>
          <th class="text-end">Amount</th>
          <th>Period</th>
          <th>Status</th>
          <th>Paid On</th>
          <th class="text-center">Actions</th>
        </tr>
      </thead>
      <tbody id="expense-tbody">
        <tr><td colspan="7" class="text-center py-4 text-muted">
          <div class="spinner-border spinner-border-sm me-1"></div> Loading…
        </td></tr>
      </tbody>
    </table>
  </div>
</div>

<!-- ========== Monthly summary by category ========== -->
<div class="card mb-4">
  <div class="card-header bg-white py-2">
    <span class="fw-semibold small"><i class="bi bi-bar-chart me-1"></i>Monthly Summary by Category</span>
  </div>
  <div class="table-responsive">
    <table class="table table-sm mb-0 small">
      <thead class="table-light">
        <tr>
          <th>Category</th>
          <th class="text-end">Total</th>
          <th class="text-end">Paid</th>
          <th class="text-end">Pending</th>
          <th>Items</th>
        </tr>
      </thead>
      <tbody id="summary-tbody">
        <tr><td colspan="5" class="text-center py-3 text-muted">Apply a filter above</td></tr>
      </tbody>
      <tfoot id="summary-tfoot" class="table-light fw-bold"></tfoot>
    </table>
  </div>
</div>

<!-- ========== Add Expense Modal ========== -->
<div class="modal fade" id="addExpenseModal" tabindex="-1" aria-labelledby="addExpenseLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-primary text-white">
        <h6 class="modal-title fw-bold" id="addExpenseLabel">
          <i class="bi bi-plus-circle me-2"></i>Add Expense
        </h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="add-expense-form" novalidate>
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label fw-semibold small">Category <span class="text-danger">*</span></label>
              <select name="category" class="form-select" required>
                <option value="">— Select category —</option>
                <option value="rent">Rent</option>
                <option value="electricity">Electricity</option>
                <option value="water">Water</option>
                <option value="internet">Internet</option>
                <option value="gas">Gas</option>
                <option value="food">Food</option>
                <option value="medical_insurance">Medical Insurance</option>
                <option value="extra">Extra</option>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold small">Description</label>
              <input type="text" name="description" class="form-control"
                     placeholder="e.g. Electricity – April">
            </div>
            <div class="col-8">
              <label class="form-label fw-semibold small">Amount <span class="text-danger">*</span></label>
              <input type="number" name="amount" class="form-control"
                     step="0.01" min="0.01" placeholder="0.00" required>
            </div>
            <div class="col-4">
              <label class="form-label fw-semibold small">Currency</label>
              <select name="currency" class="form-select">
                <option value="Bs" selected>Bs</option>
                <option value="USD">USD</option>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label fw-semibold small">Month <span class="text-danger">*</span></label>
              <select name="month" class="form-select" required>
                <?php for ($m = 1; $m <= 12; $m++): ?>
                  <option value="<?= $m ?>" <?= $m == $now_month ? 'selected' : '' ?>>
                    <?= date('F', mktime(0,0,0,$m,1)) ?>
                  </option>
                <?php endfor; ?>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label fw-semibold small">Year <span class="text-danger">*</span></label>
              <select name="year" class="form-select" required>
                <?php for ($y = $now_year + 1; $y >= $now_year - 3; $y--): ?>
                  <option value="<?= $y ?>" <?= $y == $now_year ? 'selected' : '' ?>><?= $y ?></option>
                <?php endfor; ?>
              </select>
            </div>
          </div>
        </form>
      </div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" id="save-expense-btn">
          <i class="bi bi-check-lg me-1"></i>Save Expense
        </button>
      </div>
    </div>
  </div>
</div>

<?php include 'footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', () => {
  loadExpenses();
  loadSummary();
});

// ---- Load expense list ----
async function loadExpenses() {
  const month    = document.getElementById('f-month').value;
  const year     = document.getElementById('f-year').value;
  const category = document.getElementById('f-category').value;

  const tbody = document.getElementById('expense-tbody');
  tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">' +
    '<div class="spinner-border spinner-border-sm me-1"></div> Loading…</td></tr>';

  try {
    const rows = await apiGet(
      `api/expenses.php?action=list&month=${month}&year=${year}&category=${category}`
    );
    document.getElementById('expense-count').textContent = rows.length;
    renderExpenses(rows);
    loadSummary();
  } catch (err) {
    tbody.innerHTML = '<tr><td colspan="7" class="text-center text-danger py-3">Failed to load</td></tr>';
  }
}

function renderExpenses(rows) {
  const tbody = document.getElementById('expense-tbody');
  if (!rows.length) {
    tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">No expenses found.</td></tr>';
    return;
  }

  tbody.innerHTML = rows.map(r => {
    const paid     = !!r.paid_at;
    const rowClass = paid ? 'table-success' : 'table-warning';
    const statusBadge = paid
      ? `<span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Paid</span>`
      : `<span class="badge bg-warning text-dark"><i class="bi bi-clock me-1"></i>Pending</span>`;

    const paidBtn = paid
      ? `<button class="btn btn-outline-secondary btn-sm py-0" onclick="unmarkPaid(${r.id})" title="Unmark as paid">
           <i class="bi bi-x-circle"></i>
         </button>`
      : `<button class="btn btn-outline-success btn-sm py-0" onclick="markPaid(${r.id})" title="Mark as paid">
           <i class="bi bi-check-circle"></i>
         </button>`;

    return `<tr class="${rowClass}">
      <td>${catBadge(r.category)}</td>
      <td>${r.description ? escHtml(r.description) : '<span class="text-muted">—</span>'}</td>
      <td class="text-end fw-semibold">${fmtMoney(r.amount)} ${currBadge(r.currency)}</td>
      <td class="text-nowrap">${MONTHS[parseInt(r.month)]} ${r.year}</td>
      <td>${statusBadge}</td>
      <td class="text-nowrap">${fmtDate(r.paid_at)}</td>
      <td class="text-center text-nowrap">
        ${paidBtn}
        <button class="btn btn-outline-danger btn-sm py-0 ms-1"
                onclick="deleteExpense(${r.id})" title="Delete">
          <i class="bi bi-trash3"></i>
        </button>
      </td>
    </tr>`;
  }).join('');
}

// ---- Load summary ----
async function loadSummary() {
  const month = document.getElementById('f-month').value;
  const year  = document.getElementById('f-year').value;

  try {
    const rows = await apiGet(
      `api/expenses.php?action=summary&month=${month}&year=${year}`
    );
    renderSummary(rows);
  } catch {}
}

function renderSummary(rows) {
  const tbody = document.getElementById('summary-tbody');
  const tfoot = document.getElementById('summary-tfoot');

  if (!rows.length) {
    tbody.innerHTML = '<tr><td colspan="5" class="text-center py-3 text-muted">No data</td></tr>';
    tfoot.innerHTML = '';
    return;
  }

  let totTotal = 0, totPaid = 0, totPending = 0, totCount = 0;
  tbody.innerHTML = rows.map(r => {
    const total   = parseFloat(r.total   || 0);
    const paid    = parseFloat(r.paid    || 0);
    const pending = parseFloat(r.pending || 0);
    totTotal   += total;
    totPaid    += paid;
    totPending += pending;
    totCount   += parseInt(r.count);

    const pct = total > 0 ? Math.round((paid / total) * 100) : 0;
    return `<tr>
      <td>${catBadge(r.category)}</td>
      <td class="text-end">${fmtMoney(total)}</td>
      <td class="text-end text-success">${fmtMoney(paid)}</td>
      <td class="text-end text-warning">${fmtMoney(pending)}</td>
      <td>
        <div class="d-flex align-items-center gap-2">
          <span class="text-muted">${r.count}</span>
          <div class="progress flex-grow-1" style="max-width:60px">
            <div class="progress-bar bg-success" style="width:${pct}%"></div>
          </div>
          <small class="text-muted">${pct}%</small>
        </div>
      </td>
    </tr>`;
  }).join('');

  tfoot.innerHTML = `<tr>
    <td>Total</td>
    <td class="text-end">${fmtMoney(totTotal)}</td>
    <td class="text-end text-success">${fmtMoney(totPaid)}</td>
    <td class="text-end text-warning">${fmtMoney(totPending)}</td>
    <td>${totCount} items</td>
  </tr>`;
}

// ---- Add expense ----
document.getElementById('save-expense-btn').addEventListener('click', async () => {
  const form = document.getElementById('add-expense-form');
  if (!form.checkValidity()) { form.reportValidity(); return; }

  const fd   = new FormData(form);
  const data = { action: 'add' };
  fd.forEach((v, k) => { data[k] = v; });

  const btn = document.getElementById('save-expense-btn');
  btn.disabled = true;
  try {
    const res = await apiPost('api/expenses.php', data);
    if (res.success) {
      showToast('Expense added!');
      form.reset();
      bootstrap.Modal.getInstance(document.getElementById('addExpenseModal')).hide();
      loadExpenses();
    } else {
      showToast(res.error || 'Error adding expense', 'danger');
    }
  } catch {
    showToast('Network error', 'danger');
  } finally {
    btn.disabled = false;
  }
});

// ---- Mark paid ----
async function markPaid(id) {
  try {
    const res = await apiPost('api/expenses.php', { action: 'mark_paid', id });
    if (res.success) { showToast('Marked as paid!'); loadExpenses(); }
    else showToast(res.error || 'Error', 'danger');
  } catch { showToast('Network error', 'danger'); }
}

// ---- Unmark paid ----
async function unmarkPaid(id) {
  try {
    const res = await apiPost('api/expenses.php', { action: 'unmark_paid', id });
    if (res.success) { showToast('Marked as unpaid'); loadExpenses(); }
    else showToast(res.error || 'Error', 'danger');
  } catch { showToast('Network error', 'danger'); }
}

// ---- Delete expense ----
async function deleteExpense(id) {
  if (!confirm('Delete this expense?')) return;
  try {
    const res = await apiPost('api/expenses.php', { action: 'delete', id });
    if (res.success) { showToast('Expense deleted'); loadExpenses(); }
    else showToast(res.error || 'Error', 'danger');
  } catch { showToast('Network error', 'danger'); }
}

// ---- Helpers ----
function escHtml(str) {
  const d = document.createElement('div');
  d.textContent = str;
  return d.innerHTML;
}
</script>
