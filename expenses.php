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

<div class="page-hdr">
  <h5><i class="bi bi-receipt text-primary"></i>Expenses</h5>
  <button class="btn btn-primary btn-sm px-3" data-bs-toggle="modal" data-bs-target="#addExpenseModal">
    <i class="bi bi-plus-lg me-1"></i>Add Expense
  </button>
</div>

<!-- ========== Monthly trend chart ========== -->
<div class="card mb-4">
  <div class="card-header bg-white d-flex align-items-center justify-content-between py-2 flex-wrap gap-2">
    <span class="fw-semibold small"><i class="bi bi-bar-chart-line me-1"></i>Monthly Trend</span>
    <div class="btn-group btn-group-sm" id="chart-range-btns">
      <button class="btn btn-outline-secondary" onclick="loadChart('last3')" data-range="last3">Last 3M</button>
      <button class="btn btn-outline-secondary" onclick="loadChart('last6')" data-range="last6">Last 6M</button>
      <button class="btn btn-outline-secondary" onclick="loadChart('last12')" data-range="last12">Last 12M</button>
      <button class="btn btn-outline-secondary active" onclick="loadChart('year')" data-range="year">This Year</button>
    </div>
  </div>
  <div class="card-body">
    <div style="position:relative;height:260px">
      <canvas id="monthly-chart"></canvas>
    </div>
    <p class="text-center text-muted small mt-2 mb-0" id="chart-empty" style="display:none">
      No expense data for this period.
    </p>
  </div>
</div>

<!-- ========== Expense list ========== -->
<div class="card mb-4">
  <div class="card-header bg-white py-2">
    <div class="d-flex flex-column flex-md-row align-items-md-center gap-2">
    <!-- Title -->
    <div class="d-flex align-items-center gap-2 me-auto">
      <span class="fw-semibold small"><i class="bi bi-list-ul me-1"></i>Expense List</span>
      <span class="badge bg-secondary" id="expense-count">—</span>
    </div>
    <!-- Filter controls -->
    <div class="row g-2">
      <div class="col-8 col-md-auto">
        <select id="f-month" class="form-select form-select-sm">
          <?php for ($m = 1; $m <= 12; $m++): ?>
            <option value="<?= $m ?>" <?= $m == $now_month ? 'selected' : '' ?>>
              <?= date('F', mktime(0,0,0,$m,1)) ?>
            </option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="col-4 col-md-auto">
        <select id="f-year" class="form-select form-select-sm">
          <?php for ($y = $now_year + 1; $y >= $now_year - 4; $y--): ?>
            <option value="<?= $y ?>" <?= $y == $now_year ? 'selected' : '' ?>><?= $y ?></option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="col col-md-auto">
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
      <div class="col-auto">
        <button class="btn btn-outline-primary btn-sm w-100" onclick="loadExpenses()">
          <i class="bi bi-funnel me-1"></i>Filter
        </button>
      </div>
    </div>
    </div><!-- /.d-flex flex-column -->
  </div>
  <div class="table-responsive">
    <table class="table table-hover mb-0 small" id="expense-table">
      <thead class="table-light">
        <tr>
          <th>Category</th>
          <th>Description</th>
          <th class="text-end">Amount</th>
          <th class="d-none d-md-table-cell">Period</th>
          <th>Status</th>
          <th class="d-none d-md-table-cell">Paid On</th>
          <th class="text-center">Actions</th>
        </tr>
      </thead>
      <tbody id="expense-tbody">
        <tr><td colspan="7" class="text-center py-4 text-muted">
          <div class="spinner-border spinner-border-sm me-1"></div> Loading…
        </td></tr>
      </tbody>
      <tfoot id="expense-tfoot" class="table-light fw-bold small"></tfoot>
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
  loadChart('year');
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
  } catch (err) {
    tbody.innerHTML = '<tr><td colspan="7" class="text-center text-danger py-3">Failed to load</td></tr>';
  }
}

function renderExpenses(rows) {
  const tbody = document.getElementById('expense-tbody');
  const tfoot = document.getElementById('expense-tfoot');

  if (!rows.length) {
    tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">No expenses found.</td></tr>';
    tfoot.innerHTML = '';
    return;
  }

  // Compute totals per currency
  const totals = {};
  rows.forEach(r => {
    const cur = r.currency || 'Bs';
    if (!totals[cur]) totals[cur] = { total: 0, paid: 0, pending: 0 };
    const amt = parseFloat(r.amount || 0);
    totals[cur].total += amt;
    if (r.paid_at) totals[cur].paid += amt;
    else           totals[cur].pending += amt;
  });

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
      <td data-col="category">${catBadge(r.category)}</td>
      <td data-col="description">${r.description ? escHtml(r.description) : '<span class="text-muted">—</span>'}</td>
      <td data-col="amount" class="text-end fw-semibold text-nowrap">${fmtMoney(r.amount)} ${currBadge(r.currency)}</td>
      <td data-col="period" class="text-nowrap d-none d-md-table-cell">${MONTHS[parseInt(r.month)]} ${r.year}</td>
      <td data-col="status">${statusBadge}</td>
      <td data-col="paidon" class="text-nowrap d-none d-md-table-cell">${fmtDate(r.paid_at)}</td>
      <td data-col="actions" class="text-center text-nowrap">
        ${paidBtn}
        <button class="btn btn-outline-danger btn-sm py-0 ms-1"
                onclick="deleteExpense(${r.id})" title="Delete">
          <i class="bi bi-trash3"></i>
        </button>
      </td>
    </tr>`;
  }).join('');

  tfoot.innerHTML = Object.entries(totals).map(([cur, t]) => `
    <tr>
      <td>Total</td>
      <td></td>
      <td class="text-end text-nowrap">${fmtMoney(t.total)} ${currBadge(cur)}</td>
      <td class="d-none d-md-table-cell"></td>
      <td class="text-nowrap"><span class="text-success me-2">Paid ${fmtMoney(t.paid)}</span></td>
      <td class="d-none d-md-table-cell"></td>
      <td></td>
    </tr>`).join('');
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

// ---- Monthly trend chart ----
let monthlyChart = null;

function chartDateRange(range) {
  const now   = new Date();
  const toY   = now.getFullYear();
  const toM   = now.getMonth() + 1;
  let fromY, fromM;

  if (range === 'year') {
    fromY = toY; fromM = 1;
  } else if (range === 'last3') {
    const d = new Date(now.getFullYear(), now.getMonth() - 2, 1);
    fromY = d.getFullYear(); fromM = d.getMonth() + 1;
  } else if (range === 'last6') {
    const d = new Date(now.getFullYear(), now.getMonth() - 5, 1);
    fromY = d.getFullYear(); fromM = d.getMonth() + 1;
  } else { // last12
    const d = new Date(now.getFullYear(), now.getMonth() - 11, 1);
    fromY = d.getFullYear(); fromM = d.getMonth() + 1;
  }
  return { fromY, fromM, toY, toM };
}

async function loadChart(range) {
  // Update active button
  document.querySelectorAll('#chart-range-btns button').forEach(btn => {
    btn.classList.toggle('active', btn.dataset.range === range);
  });

  const { fromY, fromM, toY, toM } = chartDateRange(range);

  try {
    const rows = await apiGet(
      `api/expenses.php?action=monthly_chart&from_year=${fromY}&from_month=${fromM}&to_year=${toY}&to_month=${toM}`
    );
    renderMonthlyChart(rows, fromY, fromM, toY, toM);
  } catch {}
}

function renderMonthlyChart(rows, fromY, fromM, toY, toM) {
  const canvas = document.getElementById('monthly-chart');
  const empty  = document.getElementById('chart-empty');

  // Build a map from "YYYY-M" → row for fast lookup
  const dataMap = {};
  rows.forEach(r => { dataMap[`${r.year}-${r.month}`] = r; });

  // Generate all months in range as labels
  const labels  = [];
  const totals  = [];
  const paids   = [];
  const pending = [];

  let y = fromY, m = fromM;
  while (y < toY || (y === toY && m <= toM)) {
    const key = `${y}-${m}`;
    const r   = dataMap[key];
    labels.push(MONTHS[m] + (y !== new Date().getFullYear() ? ` '${String(y).slice(2)}` : ''));
    totals.push(r ? parseFloat(r.total)   : 0);
    paids.push( r ? parseFloat(r.paid)    : 0);
    pending.push(r ? parseFloat(r.pending): 0);

    m++;
    if (m > 12) { m = 1; y++; }
  }

  const hasData = totals.some(v => v > 0);
  canvas.style.display = hasData ? 'block' : 'none';
  empty.style.display  = hasData ? 'none'  : 'block';
  if (!hasData) return;

  if (monthlyChart) monthlyChart.destroy();

  monthlyChart = new Chart(canvas, {
    type: 'bar',
    data: {
      labels,
      datasets: [
        {
          label          : 'Paid',
          data           : paids,
          backgroundColor: 'rgba(16,185,129,.75)',
          borderRadius   : 4,
          stack          : 'total'
        },
        {
          label          : 'Pending',
          data           : pending,
          backgroundColor: 'rgba(245,158,11,.65)',
          borderRadius   : 4,
          stack          : 'total'
        }
      ]
    },
    options: {
      responsive         : true,
      maintainAspectRatio: false,
      interaction        : { mode: 'index', intersect: false },
      plugins: {
        legend: {
          display : true,
          position: 'bottom',
          labels  : { boxWidth: 12, font: { size: 11 } }
        },
        tooltip: {
          callbacks: {
            label : ctx  => ` ${ctx.dataset.label}: Bs ${fmtMoney(ctx.parsed.y)}`,
            footer: items => ` Total: Bs ${fmtMoney(items.reduce((s, i) => s + i.parsed.y, 0))}`
          }
        }
      },
      scales: {
        x: { grid: { display: false }, ticks: { font: { size: 11 } } },
        y: {
          stacked: true,
          grid   : { color: 'rgba(0,0,0,.05)' },
          ticks  : { callback: v => 'Bs ' + fmtMoney(v), font: { size: 10 } }
        }
      }
    }
  });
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

</script>
