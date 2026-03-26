<?php
// ============================================================
// MyFinance — Investments
// ============================================================
require_once 'auth.php';

$page_title  = 'Investments';
$active_page = 'investments';
include 'header.php';

$investments = [
    'stocks'       => ['label' => 'Stocks',       'icon' => 'bi-graph-up-arrow', 'color' => 'info',    'symbol' => '$'],
    'delfi_stellar'=> ['label' => 'Delfi Stellar', 'icon' => 'bi-stars',          'color' => 'warning', 'symbol' => '$'],
];
?>

<div class="row align-items-center mb-3">
  <div class="col">
    <h5 class="fw-bold mb-0">
      <i class="bi bi-graph-up-arrow me-2 text-primary"></i>Investments
    </h5>
  </div>
</div>

<?php foreach ($investments as $key => $meta): ?>
<!-- ========== <?= $meta['label'] ?> Section ========== -->
<div class="card mb-4" id="section-<?= $key ?>">
  <div class="card-header bg-dark text-white d-flex align-items-center justify-content-between py-2">
    <span class="fw-bold">
      <i class="<?= $meta['icon'] ?> me-2 text-<?= $meta['color'] ?>"></i><?= $meta['label'] ?>
    </span>
    <button class="btn btn-sm btn-outline-light"
            data-bs-toggle="modal" data-bs-target="#addTxModal"
            onclick="setModalInvestment('<?= $key ?>', '<?= $meta['label'] ?>', '<?= $meta['symbol'] ?>')">
      <i class="bi bi-plus-lg me-1"></i>Add Transaction
    </button>
  </div>
  <div class="card-body border-bottom">
    <!-- Stats -->
    <div class="row g-3" id="stats-<?= $key ?>">
      <div class="col-12 text-center text-muted py-2">
        <div class="spinner-border spinner-border-sm me-1"></div> Loading…
      </div>
    </div>
  </div>
  <!-- Chart -->
  <div class="card-body border-bottom">
    <h6 class="fw-semibold small text-muted mb-3">
      <i class="bi bi-bar-chart-line me-1"></i>Cumulative Balance Over Time
    </h6>
    <div style="position:relative; height:220px">
      <canvas id="chart-<?= $key ?>"></canvas>
    </div>
    <p class="text-center text-muted small mt-2 mb-0" id="chart-empty-<?= $key ?>" style="display:none">
      No transactions to display yet.
    </p>
  </div>
  <!-- Transactions table -->
  <div class="card-body p-0">
    <div class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom">
      <span class="fw-semibold small"><i class="bi bi-list-ul me-1"></i>Transactions</span>
      <span class="badge bg-secondary" id="tx-count-<?= $key ?>">—</span>
    </div>
    <div class="table-responsive">
      <table class="table table-hover table-sm mb-0 small align-middle">
        <thead class="table-light">
          <tr>
            <th>Date</th>
            <th>Type</th>
            <th class="text-end">Amount</th>
            <th>Notes</th>
            <th class="text-center">Del</th>
          </tr>
        </thead>
        <tbody id="tx-tbody-<?= $key ?>">
          <tr><td colspan="5" class="text-center py-3 text-muted">
            <div class="spinner-border spinner-border-sm me-1"></div> Loading…
          </td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php endforeach; ?>

<!-- ========== Add Transaction Modal ========== -->
<div class="modal fade" id="addTxModal" tabindex="-1" aria-labelledby="addTxLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-primary text-white">
        <h6 class="modal-title fw-bold" id="addTxLabel">
          <i class="bi bi-plus-circle me-2"></i>Add Transaction
        </h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="add-tx-form" novalidate>
          <input type="hidden" name="name" id="tx-name-input">
          <div class="mb-3">
            <label class="form-label fw-semibold small">Investment</label>
            <input type="text" class="form-control" id="tx-label-display" disabled>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold small">Type <span class="text-danger">*</span></label>
            <div class="d-flex gap-3">
              <div class="form-check">
                <input class="form-check-input" type="radio" name="type" value="deposit"
                       id="type-deposit" required checked>
                <label class="form-check-label text-success fw-semibold" for="type-deposit">
                  <i class="bi bi-arrow-down-circle me-1"></i>Deposit
                </label>
              </div>
              <div class="form-check">
                <input class="form-check-input" type="radio" name="type" value="withdrawal"
                       id="type-withdrawal">
                <label class="form-check-label text-danger fw-semibold" for="type-withdrawal">
                  <i class="bi bi-arrow-up-circle me-1"></i>Withdrawal
                </label>
              </div>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold small">Amount <span class="text-danger">*</span></label>
            <div class="input-group">
              <span class="input-group-text" id="tx-symbol-display">$</span>
              <input type="number" name="amount" class="form-control"
                     step="0.01" min="0.01" placeholder="0.00" required>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold small">Date <span class="text-danger">*</span></label>
            <input type="date" name="investment_date" class="form-control" required
                   value="<?= date('Y-m-d') ?>">
          </div>
          <div class="mb-0">
            <label class="form-label fw-semibold small">Notes</label>
            <textarea name="notes" class="form-control" rows="2"
                      placeholder="Optional notes…"></textarea>
          </div>
        </form>
      </div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" id="save-tx-btn">
          <i class="bi bi-check-lg me-1"></i>Save Transaction
        </button>
      </div>
    </div>
  </div>
</div>

<?php include 'footer.php'; ?>

<script>
// ---- Track Chart.js instances ----
const charts = {};

document.addEventListener('DOMContentLoaded', () => {
  loadSection('stocks');
  loadSection('delfi_stellar');
});

// ---- Load all data for one investment section ----
async function loadSection(name) {
  try {
    const [txRows, chartData, summaryRows] = await Promise.all([
      apiGet(`api/investments.php?action=transactions&name=${name}`),
      apiGet(`api/investments.php?action=chart_data&name=${name}`),
      apiGet(`api/investments.php?action=list`)
    ]);

    // Find this investment's summary
    const summary = summaryRows.find(r => r.name === name) || {};
    renderStats(name, summary);
    renderChart(name, chartData);
    renderTransactions(name, txRows);
  } catch (err) {
    console.error('loadSection error', name, err);
  }
}

// ---- Render stat cards ----
function renderStats(name, s) {
  const bal    = parseFloat(s.balance         || 0);
  const dep    = parseFloat(s.total_deposited || 0);
  const wdraw  = parseFloat(s.total_withdrawn || 0);
  const pl     = bal - dep;
  const plCls  = pl >= 0 ? 'text-success' : 'text-danger';
  const plPfx  = pl >= 0 ? '+' : '';

  document.getElementById(`stats-${name}`).innerHTML = `
    <div class="col-6 col-md-3">
      <div class="stat-label">Current Balance</div>
      <div class="stat-value">$ ${fmtMoney(bal)}</div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-label">Total Deposited</div>
      <div class="stat-value text-success">$ ${fmtMoney(dep)}</div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-label">Total Withdrawn</div>
      <div class="stat-value text-danger">$ ${fmtMoney(wdraw)}</div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-label">Profit / Loss</div>
      <div class="stat-value ${plCls}">${plPfx}$ ${fmtMoney(Math.abs(pl))}</div>
      <small class="${plCls} fw-semibold">${plPfx}${dep > 0 ? fmtMoney(Math.abs((pl/dep)*100)) : '0.00'}%</small>
    </div>`;
}

// ---- Render Chart.js line chart ----
function renderChart(name, data) {
  const canvas    = document.getElementById(`chart-${name}`);
  const emptyNote = document.getElementById(`chart-empty-${name}`);

  if (!data.labels || !data.labels.length) {
    canvas.style.display    = 'none';
    emptyNote.style.display = 'block';
    return;
  }

  canvas.style.display    = 'block';
  emptyNote.style.display = 'none';

  // Destroy previous instance if it exists
  if (charts[name]) {
    charts[name].destroy();
  }

  const colorMap = {
    stocks       : { border: '#0dcaf0', bg: 'rgba(13,202,240,.12)' },
    delfi_stellar: { border: '#ffc107', bg: 'rgba(255,193,7,.12)'  }
  };
  const clr = colorMap[name] || { border: '#0d6efd', bg: 'rgba(13,110,253,.1)' };

  charts[name] = new Chart(canvas, {
    type: 'line',
    data: {
      labels  : data.labels,
      datasets: [{
        label          : 'Balance',
        data           : data.balances,
        borderColor    : clr.border,
        backgroundColor: clr.bg,
        fill           : true,
        tension        : 0.3,
        pointRadius    : data.labels.length <= 30 ? 4 : 2,
        pointHoverRadius: 6,
        borderWidth    : 2
      }]
    },
    options: {
      responsive         : true,
      maintainAspectRatio: false,
      interaction        : { mode: 'index', intersect: false },
      plugins: {
        legend : { display: false },
        tooltip: {
          callbacks: {
            label: ctx => ` Balance: $ ${fmtMoney(ctx.parsed.y)}`
          }
        }
      },
      scales: {
        x: {
          grid : { display: false },
          ticks: {
            maxTicksLimit: 10,
            maxRotation  : 45,
            font         : { size: 10 }
          }
        },
        y: {
          grid : { color: 'rgba(0,0,0,.05)' },
          ticks: {
            callback: v => '$ ' + fmtMoney(v),
            font    : { size: 10 }
          }
        }
      }
    }
  });
}

// ---- Render transaction table ----
function renderTransactions(name, rows) {
  document.getElementById(`tx-count-${name}`).textContent = rows.length;
  const tbody = document.getElementById(`tx-tbody-${name}`);

  if (!rows.length) {
    tbody.innerHTML = '<tr><td colspan="5" class="text-center py-3 text-muted">No transactions yet.</td></tr>';
    return;
  }

  tbody.innerHTML = rows.map(r => {
    const isDeposit = r.type === 'deposit';
    const typeHtml  = isDeposit
      ? `<span class="badge bg-success"><i class="bi bi-arrow-down-circle me-1"></i>Deposit</span>`
      : `<span class="badge bg-danger"><i class="bi bi-arrow-up-circle me-1"></i>Withdrawal</span>`;
    const amtCls = isDeposit ? 'text-success' : 'text-danger';
    const amtPfx = isDeposit ? '+' : '-';

    return `<tr>
      <td class="text-nowrap">${fmtDate(r.investment_date)}</td>
      <td>${typeHtml}</td>
      <td class="text-end fw-semibold ${amtCls}">${amtPfx} $ ${fmtMoney(r.amount)}</td>
      <td class="text-muted">${r.notes ? escHtml(r.notes) : '—'}</td>
      <td class="text-center">
        <button class="btn btn-outline-danger btn-sm py-0"
                onclick="deleteTransaction(${r.id}, '${name}')" title="Delete">
          <i class="bi bi-trash3"></i>
        </button>
      </td>
    </tr>`;
  }).join('');
}

// ---- Modal setup ----
function setModalInvestment(name, label, symbol) {
  document.getElementById('tx-name-input').value    = name;
  document.getElementById('tx-label-display').value  = label;
  document.getElementById('tx-symbol-display').textContent = symbol;
  // Reset form
  document.getElementById('add-tx-form').reset();
  document.getElementById('tx-name-input').value    = name;
  document.getElementById('tx-label-display').value  = label;
  document.getElementById('tx-symbol-display').textContent = symbol;
  document.getElementById('add-tx-form').querySelector('[name="investment_date"]').value =
    new Date().toISOString().split('T')[0];
}

// ---- Save transaction ----
document.getElementById('save-tx-btn').addEventListener('click', async () => {
  const form = document.getElementById('add-tx-form');
  if (!form.checkValidity()) { form.reportValidity(); return; }

  const fd   = new FormData(form);
  const data = { action: 'add' };
  fd.forEach((v, k) => { data[k] = v; });

  const btn = document.getElementById('save-tx-btn');
  btn.disabled = true;
  try {
    const res = await apiPost('api/investments.php', data);
    if (res.success) {
      showToast('Transaction saved!');
      bootstrap.Modal.getInstance(document.getElementById('addTxModal')).hide();
      loadSection(data.name);
    } else {
      showToast(res.error || 'Error', 'danger');
    }
  } catch { showToast('Network error', 'danger'); }
  finally  { btn.disabled = false; }
});

// ---- Delete transaction ----
async function deleteTransaction(id, name) {
  if (!confirm('Delete this transaction?')) return;
  try {
    const res = await apiPost('api/investments.php', { action: 'delete', id });
    if (res.success) { showToast('Deleted'); loadSection(name); }
    else showToast(res.error || 'Error', 'danger');
  } catch { showToast('Network error', 'danger'); }
}

function escHtml(str) {
  const d = document.createElement('div');
  d.textContent = str;
  return d.innerHTML;
}
</script>
