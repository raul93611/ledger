<?php
// ============================================================
// MyFinance — Investments
// ============================================================
require_once 'auth.php';

$page_title  = 'Investments';
$active_page = 'investments';
include 'header.php';

$investments = [
    'stocks'        => ['label' => 'Stocks',       'icon' => 'bi-graph-up-arrow', 'color' => 'info',    'symbol' => '$'],
    'delfi_stellar' => ['label' => 'Delfi Stellar', 'icon' => 'bi-stars',          'color' => 'warning', 'symbol' => '$'],
];
?>

<div class="page-hdr">
  <h5><i class="bi bi-graph-up-arrow text-primary"></i>Investments</h5>
</div>

<?php foreach ($investments as $key => $meta): ?>
<!-- ========== <?= $meta['label'] ?> ========== -->
<div class="card mb-4" id="section-<?= $key ?>">

  <!-- Card header -->
  <div class="card-header bg-dark text-white d-flex align-items-center justify-content-between py-2 flex-wrap gap-2">
    <span class="fw-bold">
      <i class="<?= $meta['icon'] ?> me-2 text-<?= $meta['color'] ?>"></i><?= $meta['label'] ?>
    </span>
    <div class="d-flex gap-2">
      <button class="btn btn-sm btn-outline-light"
              onclick="openModal('<?= $key ?>', '<?= $meta['label'] ?>', '<?= $meta['symbol'] ?>', 'entry')">
        <i class="bi bi-plus-circle me-1"></i>Add Capital
      </button>
      <button class="btn btn-sm btn-<?= $meta['color'] ?>"
              onclick="openModal('<?= $key ?>', '<?= $meta['label'] ?>', '<?= $meta['symbol'] ?>', 'valuation')">
        <i class="bi bi-currency-dollar me-1"></i>Record Value
      </button>
    </div>
  </div>

  <!-- Stats -->
  <div class="card-body border-bottom">
    <div class="row g-3" id="stats-<?= $key ?>">
      <div class="col-12 text-center text-muted py-2">
        <div class="spinner-border spinner-border-sm me-1"></div> Loading…
      </div>
    </div>
  </div>

  <!-- Chart -->
  <div class="card-body border-bottom">
    <h6 class="fw-semibold small text-muted mb-3">
      <i class="bi bi-bar-chart-line me-1"></i>Portfolio Value vs Capital Invested
    </h6>
    <div style="position:relative; height:240px">
      <canvas id="chart-<?= $key ?>"></canvas>
    </div>
    <p class="text-center text-muted small mt-2 mb-0" id="chart-empty-<?= $key ?>" style="display:none">
      Record at least one valuation to see the chart.
    </p>
  </div>

  <!-- History table -->
  <div class="card-body p-0">
    <div class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom">
      <span class="fw-semibold small"><i class="bi bi-list-ul me-1"></i>History</span>
      <div class="d-flex align-items-center gap-2">
        <span class="badge bg-secondary" id="tx-count-<?= $key ?>">—</span>
        <button class="btn btn-outline-secondary btn-sm py-0 px-2" id="tx-toggle-<?= $key ?>"
                style="display:none;font-size:.72rem" onclick="toggleHistory('<?= $key ?>')">
          Show all
        </button>
      </div>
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

</div><!-- /.card -->
<?php endforeach; ?>

<!-- ========== Modal ========== -->
<div class="modal fade" id="txModal" tabindex="-1" aria-labelledby="txModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header" id="tx-modal-header">
        <h6 class="modal-title fw-bold" id="txModalLabel"></h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p class="text-muted small mb-3" id="tx-modal-hint"></p>
        <form id="tx-form" novalidate>
          <input type="hidden" name="name" id="tx-name">
          <input type="hidden" name="type" id="tx-type">
          <div class="mb-3">
            <label class="form-label fw-semibold small">Amount <span class="text-danger">*</span></label>
            <div class="input-group">
              <span class="input-group-text" id="tx-symbol">$</span>
              <input type="number" name="amount" id="tx-amount" class="form-control"
                     step="0.01" placeholder="0.00" required>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold small">Date <span class="text-danger">*</span></label>
            <input type="date" name="investment_date" class="form-control" required
                   value="<?= date('Y-m-d') ?>">
          </div>
          <div class="mb-0">
            <label class="form-label fw-semibold small">Notes</label>
            <textarea name="notes" class="form-control" rows="2" placeholder="Optional…"></textarea>
          </div>
        </form>
      </div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" id="tx-save-btn">
          <i class="bi bi-check-lg me-1"></i>Save
        </button>
      </div>
    </div>
  </div>
</div>

<?php include 'footer.php'; ?>

<script>
const charts = {};

document.addEventListener('DOMContentLoaded', () => {
  loadSection('stocks');
  loadSection('delfi_stellar');
});

// ============================================================
// Load one investment section
// ============================================================
async function loadSection(name) {
  try {
    const [summaryRows, txRows, chartData] = await Promise.all([
      apiGet('api/investments.php?action=list'),
      apiGet(`api/investments.php?action=transactions&name=${name}`),
      apiGet(`api/investments.php?action=chart_data&name=${name}`)
    ]);
    const summary = summaryRows.find(r => r.name === name) || {};
    renderStats(name, summary);
    renderChart(name, chartData);
    renderHistory(name, txRows);
  } catch (err) {
    console.error('loadSection', name, err);
  }
}

// ============================================================
// Stats row
// ============================================================
function renderStats(name, s) {
  const capital   = parseFloat(s.total_capital  || 0);
  const valuation = s.current_value != null ? parseFloat(s.current_value) : null;
  const revenue   = s.revenue       != null ? parseFloat(s.revenue)       : null;
  const revPct    = s.revenue_pct   != null ? parseFloat(s.revenue_pct)   : null;

  const noVal = valuation === null;
  const revCls = revenue === null ? '' : (revenue >= 0 ? 'text-success' : 'text-danger');
  const revPfx = revenue != null && revenue >= 0 ? '+' : '';

  document.getElementById(`stats-${name}`).innerHTML = `
    <div class="col-6 col-md-3">
      <div class="stat-label">Total Capital In</div>
      <div class="stat-value">$ ${fmtMoney(capital)}</div>
      <small class="text-muted">${s.entry_count ?? 0} entr${(s.entry_count ?? 0) === 1 ? 'y' : 'ies'}</small>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-label">Current Value</div>
      <div class="stat-value ${noVal ? 'text-muted' : ''}">
        ${noVal ? '—' : '$ ' + fmtMoney(valuation)}
      </div>
      <small class="text-muted">${noVal ? 'No valuation yet' : 'latest snapshot'}</small>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-label">Revenue</div>
      <div class="stat-value ${revCls}">
        ${revenue === null ? '—' : revPfx + '$ ' + fmtMoney(Math.abs(revenue))}
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-label">Revenue %</div>
      <div class="stat-value ${revCls}">
        ${revPct === null ? '—' : revPfx + fmtMoney(Math.abs(revPct)) + '%'}
      </div>
    </div>`;
}

// ============================================================
// Chart — two lines: portfolio value & capital invested
// ============================================================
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

  if (charts[name]) charts[name].destroy();

  const colorMap = {
    stocks        : { value: '#0dcaf0', valueBg: 'rgba(13,202,240,.12)', capital: '#6c757d' },
    delfi_stellar : { value: '#ffc107', valueBg: 'rgba(255,193,7,.12)',  capital: '#6c757d' }
  };
  const clr = colorMap[name] || { value: '#0d6efd', valueBg: 'rgba(13,110,253,.1)', capital: '#6c757d' };
  const pts  = data.labels.length <= 30 ? 4 : 2;

  charts[name] = new Chart(canvas, {
    type: 'line',
    data: {
      labels  : data.labels,
      datasets: [
        {
          label          : 'Portfolio Value',
          data           : data.values,
          borderColor    : clr.value,
          backgroundColor: clr.valueBg,
          fill           : true,
          tension        : 0.3,
          pointRadius    : pts,
          pointHoverRadius: 6,
          borderWidth    : 2
        },
        {
          label          : 'Capital Invested',
          data           : data.capitals,
          borderColor    : clr.capital,
          backgroundColor: 'transparent',
          fill           : false,
          tension        : 0.1,
          pointRadius    : pts,
          pointHoverRadius: 5,
          borderWidth    : 1.5,
          borderDash     : [5, 4]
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
            label: ctx => ` ${ctx.dataset.label}: $ ${fmtMoney(ctx.parsed.y)}`
          }
        }
      },
      scales: {
        x: {
          grid : { display: false },
          ticks: { maxTicksLimit: 10, maxRotation: 45, font: { size: 10 } }
        },
        y: {
          grid : { color: 'rgba(0,0,0,.05)' },
          ticks: { callback: v => '$ ' + fmtMoney(v), font: { size: 10 } }
        }
      }
    }
  });
}

// ============================================================
// History table
// ============================================================
const TX_PREVIEW = 5;
const txAllRows  = {};   // store full row data per investment name
const txExpanded = {};   // track expanded state per investment name

function renderHistory(name, rows) {
  document.getElementById(`tx-count-${name}`).textContent = rows.length;
  txAllRows[name]  = rows;
  txExpanded[name] = false;

  const toggleBtn = document.getElementById(`tx-toggle-${name}`);
  toggleBtn.style.display = rows.length > TX_PREVIEW ? '' : 'none';

  renderHistoryRows(name);
}

function renderHistoryRows(name) {
  const rows    = txAllRows[name] || [];
  const tbody   = document.getElementById(`tx-tbody-${name}`);
  const expanded = txExpanded[name];
  const visible  = expanded ? rows : rows.slice(0, TX_PREVIEW);

  if (!rows.length) {
    tbody.innerHTML = '<tr><td colspan="5" class="text-center py-3 text-muted">No records yet.</td></tr>';
    return;
  }

  tbody.innerHTML = visible.map(r => {
    const isEntry = r.type === 'entry';
    const badge   = isEntry
      ? `<span class="badge bg-primary"><i class="bi bi-plus-circle me-1"></i>Capital Entry</span>`
      : `<span class="badge bg-success"><i class="bi bi-currency-dollar me-1"></i>Valuation</span>`;
    const amtCls  = isEntry ? 'text-primary' : 'text-success';

    return `<tr>
      <td class="text-nowrap">${fmtDate(r.investment_date)}</td>
      <td>${badge}</td>
      <td class="text-end fw-semibold ${amtCls}">$ ${fmtMoney(r.amount)}</td>
      <td class="text-muted">${r.notes ? escHtml(r.notes) : '—'}</td>
      <td class="text-center">
        <button class="btn btn-outline-danger btn-sm py-0"
                onclick="deleteTx(${r.id}, '${name}')" title="Delete">
          <i class="bi bi-trash3"></i>
        </button>
      </td>
    </tr>`;
  }).join('');

  const toggleBtn = document.getElementById(`tx-toggle-${name}`);
  if (rows.length > TX_PREVIEW) {
    const hidden = rows.length - TX_PREVIEW;
    toggleBtn.textContent = expanded ? 'Show less' : `Show all (${hidden} more)`;
  }
}

function toggleHistory(name) {
  txExpanded[name] = !txExpanded[name];
  renderHistoryRows(name);
}

// ============================================================
// Modal
// ============================================================
const MODAL_CONFIG = {
  entry: {
    title : 'Add Capital Entry',
    hint  : 'Record money you put into this investment. Enter a negative amount to record a withdrawal.',
    header: 'bg-primary text-white',
    close : 'btn-close-white'
  },
  valuation: {
    title : 'Record Current Value',
    hint  : 'Enter the total current value of this investment (capital + gains).',
    header: 'bg-success text-white',
    close : 'btn-close-white'
  }
};

function openModal(name, label, symbol, type) {
  const cfg = MODAL_CONFIG[type];
  document.getElementById('tx-modal-header').className = `modal-header ${cfg.header}`;
  document.getElementById('txModalLabel').textContent  = `${cfg.title} — ${label}`;
  document.getElementById('tx-modal-hint').textContent = cfg.hint;
  document.getElementById('tx-name').value             = name;
  document.getElementById('tx-type').value             = type;
  document.getElementById('tx-symbol').textContent     = symbol;
  document.getElementById('tx-save-btn').className     =
    type === 'entry' ? 'btn btn-primary' : 'btn btn-success';

  // Reset form fields (keep hidden inputs)
  const form = document.getElementById('tx-form');
  const amountInput = form.querySelector('[name="amount"]');
  // valuation must be > 0; entry may be negative (a withdrawal of capital)
  if (type === 'valuation') amountInput.min = '0.01';
  else                      amountInput.removeAttribute('min');
  amountInput.value                                   = '';
  form.querySelector('[name="investment_date"]').value =
    new Date().toISOString().split('T')[0];
  form.querySelector('[name="notes"]').value          = '';

  new bootstrap.Modal(document.getElementById('txModal')).show();
}

document.getElementById('tx-save-btn').addEventListener('click', async () => {
  const form = document.getElementById('tx-form');
  if (!form.checkValidity()) { form.reportValidity(); return; }

  // entry allows negatives, so the browser's min can't block 0 — guard here
  if (parseFloat(form.querySelector('[name="amount"]').value) === 0) {
    showToast('Amount cannot be zero', 'danger');
    return;
  }

  const fd   = new FormData(form);
  const data = { action: 'add' };
  fd.forEach((v, k) => { data[k] = v; });

  const btn = document.getElementById('tx-save-btn');
  btn.disabled = true;
  try {
    const res = await apiPost('api/investments.php', data);
    if (res.success) {
      showToast('Saved!');
      bootstrap.Modal.getInstance(document.getElementById('txModal')).hide();
      loadSection(data.name);
    } else {
      showToast(res.error || 'Error', 'danger');
    }
  } catch { showToast('Network error', 'danger'); }
  finally  { btn.disabled = false; }
});

async function deleteTx(id, name) {
  if (!confirm('Delete this record?')) return;
  try {
    const res = await apiPost('api/investments.php', { action: 'delete', id });
    if (res.success) { showToast('Deleted'); loadSection(name); }
    else showToast(res.error || 'Error', 'danger');
  } catch { showToast('Network error', 'danger'); }
}

</script>
