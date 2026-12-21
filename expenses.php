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
  <div class="page-hdr-text">
    <h1 class="page-title">Expenses</h1>
    <p class="page-sub">Track what you spend and what is still due</p>
  </div>
  <div class="page-actions">
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addExpenseModal">
      <i class="bi bi-plus-lg" aria-hidden="true"></i>Add Expense
    </button>
  </div>
</div>

<!-- ========== Monthly trend chart ========== -->
<section class="card" aria-labelledby="chart-title">
  <div class="card-header">
    <h2 class="card-title-sm" id="chart-title">Monthly Trend</h2>
    <div class="seg-group ms-auto" id="chart-range-btns" role="group" aria-label="Chart range">
      <button class="btn" onclick="loadChart('last3')" data-range="last3">Last 3M</button>
      <button class="btn" onclick="loadChart('last6')" data-range="last6">Last 6M</button>
      <button class="btn" onclick="loadChart('last12')" data-range="last12">Last 12M</button>
      <button class="btn active" onclick="loadChart('year')" data-range="year">This Year</button>
    </div>
  </div>
  <div class="card-body">
    <div class="chart-box">
      <canvas id="monthly-chart" role="img" aria-label="Monthly expenses, paid and pending"></canvas>
    </div>
    <div id="chart-empty" hidden>
      <div class="empty-state">
        <span class="empty-state-icon"><i class="bi bi-bar-chart" aria-hidden="true"></i></span>
        <p class="empty-state-text">No expense data for this period</p>
      </div>
    </div>
  </div>
</section>

<!-- ========== Expense list ========== -->
<section class="card table-card" aria-labelledby="list-title">
  <div class="card-header">
    <h2 class="card-title-sm" id="list-title">Expense List</h2>
    <span class="count-pill" id="expense-count" data-testid="expense-count">–</span>
    <form class="filter-bar ms-md-auto" onsubmit="event.preventDefault(); loadExpenses();">
      <label class="visually-hidden" for="f-month">Month</label>
      <select id="f-month" class="form-select form-select-sm">
        <?php for ($m = 1; $m <= 12; $m++): ?>
          <option value="<?= $m ?>" <?= $m == $now_month ? 'selected' : '' ?>>
            <?= date('F', mktime(0,0,0,$m,1)) ?>
          </option>
        <?php endfor; ?>
      </select>
      <label class="visually-hidden" for="f-year">Year</label>
      <select id="f-year" class="form-select form-select-sm">
        <?php for ($y = $now_year + 1; $y >= $now_year - 4; $y--): ?>
          <option value="<?= $y ?>" <?= $y == $now_year ? 'selected' : '' ?>><?= $y ?></option>
        <?php endfor; ?>
      </select>
      <label class="visually-hidden" for="f-category">Category</label>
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
      <button type="submit" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-funnel" aria-hidden="true"></i>Filter
      </button>
    </form>
  </div>
  <div class="table-wrap">
    <table class="table table-hover table-stack expense-table" id="expense-table">
      <thead>
        <tr>
          <th scope="col">Category</th>
          <th scope="col">Description</th>
          <th scope="col" class="text-end">Amount</th>
          <th scope="col" class="d-none d-md-table-cell">Period</th>
          <th scope="col">Status</th>
          <th scope="col" class="d-none d-md-table-cell">Paid On</th>
          <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
        </tr>
      </thead>
      <tbody id="expense-tbody">
        <?= skeleton_rows(7) ?>
      </tbody>
      <tfoot id="expense-tfoot"></tfoot>
    </table>
  </div>
</section>

<!-- ========== Add Expense Modal ========== -->
<div class="modal fade" id="addExpenseModal" tabindex="-1" aria-labelledby="addExpenseLabel" aria-hidden="true" data-testid="add-expense-modal">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title" id="addExpenseLabel">Add Expense</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="add-expense-form" novalidate>
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label" for="exp-category">Category <span class="req">*</span></label>
              <select name="category" id="exp-category" class="form-select" required>
                <option value="">Select a category</option>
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
              <label class="form-label" for="exp-description">Description</label>
              <input type="text" name="description" id="exp-description" class="form-control"
                     placeholder="e.g. Electricity – April">
            </div>
            <div class="col-8">
              <label class="form-label" for="exp-amount">Amount <span class="req">*</span></label>
              <input type="number" name="amount" id="exp-amount" class="form-control"
                     step="0.01" min="0.01" placeholder="0.00" required>
            </div>
            <div class="col-4">
              <label class="form-label" for="exp-currency">Currency</label>
              <select name="currency" id="exp-currency" class="form-select">
                <option value="Bs" selected>Bs</option>
                <option value="USD">USD</option>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label" for="exp-month">Month <span class="req">*</span></label>
              <select name="month" id="exp-month" class="form-select" required>
                <?php for ($m = 1; $m <= 12; $m++): ?>
                  <option value="<?= $m ?>" <?= $m == $now_month ? 'selected' : '' ?>>
                    <?= date('F', mktime(0,0,0,$m,1)) ?>
                  </option>
                <?php endfor; ?>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label" for="exp-year">Year <span class="req">*</span></label>
              <select name="year" id="exp-year" class="form-select" required>
                <?php for ($y = $now_year + 1; $y >= $now_year - 3; $y--): ?>
                  <option value="<?= $y ?>" <?= $y == $now_year ? 'selected' : '' ?>><?= $y ?></option>
                <?php endfor; ?>
              </select>
            </div>
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" id="save-expense-btn">Save Expense</button>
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
  tbody.innerHTML = skeletonRows(7);

  try {
    const rows = await apiGet(
      `api/expenses.php?action=list&month=${month}&year=${year}&category=${category}`
    );
    document.getElementById('expense-count').textContent = rows.length;
    renderExpenses(rows);
  } catch (err) {
    document.getElementById('expense-count').textContent = '–';
    document.getElementById('expense-tfoot').innerHTML = '';
    tbody.innerHTML = emptyRow(7, 'bi-exclamation-triangle', "Couldn't load expenses",
      '<button class="btn btn-outline-secondary btn-sm" onclick="loadExpenses()">Retry</button>');
  }
}

function renderExpenses(rows) {
  const tbody = document.getElementById('expense-tbody');
  const tfoot = document.getElementById('expense-tfoot');

  if (!rows.length) {
    tbody.innerHTML = emptyRow(7, 'bi-receipt', 'No expenses for this period',
      '<button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addExpenseModal">Add Expense</button>');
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
    const paid = !!r.paid_at;
    const statusBadge = paid
      ? '<span class="status-badge status-paid">Paid</span>'
      : '<span class="status-badge status-pending">Pending</span>';

    const paidBtn = paid
      ? `<button class="btn-icon" onclick="unmarkPaid(${r.id})" title="Unmark as paid" aria-label="Unmark as paid">
           <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
         </button>`
      : `<button class="btn-icon is-success" onclick="markPaid(${r.id})" title="Mark as paid" aria-label="Mark as paid">
           <i class="bi bi-check2-circle" aria-hidden="true"></i>
         </button>`;

    return `<tr data-testid="expense-row-${r.id}">
      <td data-col="category">${catBadge(r.category)}</td>
      <td data-col="description">${r.description ? escHtml(r.description) : '<span class="cell-muted">—</span>'}</td>
      <td data-col="amount" class="money">${fmtMoney(r.amount)} ${currBadge(r.currency)}</td>
      <td data-col="period" class="cell-muted text-nowrap d-none d-md-table-cell">${MONTHS[parseInt(r.month)]} ${r.year}</td>
      <td data-col="status">${statusBadge}</td>
      <td data-col="paidon" class="cell-muted num text-nowrap d-none d-md-table-cell">${fmtDate(r.paid_at)}</td>
      <td data-col="actions" class="text-end text-nowrap">
        <span class="row-actions">
          ${paidBtn}
          <button class="btn-icon is-danger" onclick="deleteExpense(${r.id})" title="Delete" aria-label="Delete expense">
            <i class="bi bi-trash3" aria-hidden="true"></i>
          </button>
        </span>
      </td>
    </tr>`;
  }).join('');

  tfoot.innerHTML = Object.entries(totals).map(([cur, t]) => `
    <tr>
      <td class="cell-muted">Total</td>
      <td></td>
      <td class="money">${fmtMoney(t.total)} ${currBadge(cur)}</td>
      <td class="d-none d-md-table-cell"></td>
      <td class="text-nowrap num"><span class="text-success">Paid ${fmtMoney(t.paid)}</span></td>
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
  canvas.parentElement.hidden = !hasData;
  empty.hidden                = hasData;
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
          backgroundColor: CHART_COLORS.success,
          borderRadius   : 4,
          maxBarThickness: 28,
          stack          : 'total'
        },
        {
          label          : 'Pending',
          data           : pending,
          backgroundColor: CHART_COLORS.warning,
          borderRadius   : 4,
          maxBarThickness: 28,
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
          align   : 'end'
        },
        tooltip: {
          callbacks: {
            label : ctx  => ` ${ctx.dataset.label}: Bs ${fmtMoney(ctx.parsed.y)}`,
            footer: items => ` Total: Bs ${fmtMoney(items.reduce((s, i) => s + i.parsed.y, 0))}`
          }
        }
      },
      scales: {
        x: { stacked: true, grid: { display: false } },
        y: {
          stacked: true,
          ticks  : { callback: v => 'Bs ' + fmtMoney(v, 0) }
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
