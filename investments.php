<?php
// ============================================================
// MyFinance — Investments
// ============================================================
require_once 'auth.php';

$page_title  = 'Investments';
$active_page = 'investments';
include 'header.php';

$investments = [
    'stocks'        => ['label' => 'Stocks',        'icon' => 'bi-graph-up-arrow', 'tone' => 'tone-accent',  'symbol' => '$'],
    'delfi_stellar' => ['label' => 'Delfi Stellar', 'icon' => 'bi-stars',          'tone' => 'tone-warning', 'symbol' => '$'],
];
?>

<div class="page-hdr">
  <div class="page-hdr-text">
    <h1 class="page-title">Investments</h1>
    <p class="page-sub">Capital in, latest valuation and the gap between them</p>
  </div>
</div>

<?php foreach ($investments as $key => $meta): ?>
<!-- ========== <?= $meta['label'] ?> ========== -->
<section class="card inv-card" id="section-<?= $key ?>" aria-labelledby="title-<?= $key ?>" data-testid="inv-<?= $key ?>">

  <!-- Card header -->
  <div class="card-header">
    <span class="stat-icon inv-icon <?= $meta['tone'] ?>" aria-hidden="true"><i class="bi <?= $meta['icon'] ?>"></i></span>
    <h2 class="card-title-sm" id="title-<?= $key ?>"><?= $meta['label'] ?></h2>
    <div class="page-actions">
      <button class="btn btn-sm btn-outline-secondary"
              onclick="openModal('<?= $key ?>', '<?= $meta['label'] ?>', '<?= $meta['symbol'] ?>', 'entry')">
        <i class="bi bi-plus-lg" aria-hidden="true"></i>Add Capital
      </button>
      <button class="btn btn-sm btn-primary"
              onclick="openModal('<?= $key ?>', '<?= $meta['label'] ?>', '<?= $meta['symbol'] ?>', 'valuation')">
        <i class="bi bi-currency-dollar" aria-hidden="true"></i>Record Value
      </button>
    </div>
  </div>

  <!-- Stats -->
  <div class="card-body">
    <div class="stat-strip" id="stats-<?= $key ?>">
      <?php foreach (['Total Capital In', 'Current Value', 'Revenue', 'Revenue %'] as $lbl): ?>
      <div class="stat-item">
        <span class="stat-label"><?= $lbl ?></span>
        <span class="sk sk-num-sm"></span>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Chart -->
  <div class="card-body">
    <h3 class="inv-section-title">Portfolio Value vs Capital Invested</h3>
    <div class="chart-box chart-sm">
      <canvas id="chart-<?= $key ?>" role="img" aria-label="<?= $meta['label'] ?> portfolio value and capital invested over time"></canvas>
    </div>
    <div id="chart-empty-<?= $key ?>" hidden>
      <div class="empty-state">
        <span class="empty-state-icon"><i class="bi bi-graph-up" aria-hidden="true"></i></span>
        <p class="empty-state-text">Record at least one valuation to see the chart</p>
      </div>
    </div>
  </div>

  <!-- History table -->
  <div class="inv-history-hdr">
    <h3 class="card-title-sm">History</h3>
    <span class="count-pill" id="tx-count-<?= $key ?>">–</span>
    <button class="btn btn-outline-secondary btn-sm ms-auto" id="tx-toggle-<?= $key ?>" hidden
            onclick="toggleHistory('<?= $key ?>')">
      Show all
    </button>
  </div>
  <div class="table-wrap">
    <table class="table table-hover">
      <thead>
        <tr>
          <th scope="col">Date</th>
          <th scope="col">Type</th>
          <th scope="col" class="text-end">Amount</th>
          <th scope="col">Notes</th>
          <th scope="col" class="text-end"><span class="visually-hidden-label">Actions</span></th>
        </tr>
      </thead>
      <tbody id="tx-tbody-<?= $key ?>">
        <?= skeleton_rows(5, 3) ?>
      </tbody>
    </table>
  </div>

</section>
<?php endforeach; ?>

<!-- ========== Modal ========== -->
<div class="modal fade" id="txModal" tabindex="-1" aria-labelledby="txModalLabel" aria-hidden="true" data-testid="tx-modal">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header" id="tx-modal-header">
        <h2 class="modal-title" id="txModalLabel"></h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p class="modal-hint" id="tx-modal-hint"></p>
        <form id="tx-form" novalidate>
          <input type="hidden" name="name" id="tx-name">
          <input type="hidden" name="type" id="tx-type">
          <div class="mb-3">
            <label class="form-label" for="tx-amount">Amount <span class="req">*</span></label>
            <div class="input-group">
              <span class="input-group-text" id="tx-symbol">$</span>
              <input type="number" name="amount" id="tx-amount" class="form-control"
                     step="0.01" placeholder="0.00" required>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label" for="tx-date">Date <span class="req">*</span></label>
            <input type="date" name="investment_date" id="tx-date" class="form-control" required
                   value="<?= date('Y-m-d') ?>">
          </div>
          <div class="mb-0">
            <label class="form-label" for="tx-notes">Notes</label>
            <textarea name="notes" id="tx-notes" class="form-control" rows="2" placeholder="Optional…"></textarea>
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" id="tx-save-btn">Save</button>
      </div>
    </div>
  </div>
</div>

<?php include 'footer.php'; ?>

<script>
const charts = {};
const INV_LABELS = <?= json_encode(array_map(fn ($m) => $m['label'], $investments)) ?>;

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

  const noVal  = valuation === null;
  const up     = revenue !== null && revenue >= 0;
  const revCls = revenue === null ? 'is-muted' : (up ? 'is-success' : 'is-danger');
  const sign   = up ? '+' : '−';
  const count  = s.entry_count ?? 0;

  document.getElementById(`stats-${name}`).innerHTML = `
    <div class="stat-item">
      <span class="stat-label">Total Capital In</span>
      <span class="stat-value">$ ${fmtMoney(capital)}</span>
      <span class="stat-sub">${count} entr${count === 1 ? 'y' : 'ies'}</span>
    </div>
    <div class="stat-item">
      <span class="stat-label">Current Value</span>
      <span class="stat-value ${noVal ? 'is-muted' : ''}">${noVal ? '—' : '$ ' + fmtMoney(valuation)}</span>
      <span class="stat-sub">${noVal ? 'No valuation yet' : 'latest snapshot'}</span>
    </div>
    <div class="stat-item">
      <span class="stat-label">Revenue</span>
      <span class="stat-value ${revCls}">${revenue === null ? '—' : sign + '$ ' + fmtMoney(Math.abs(revenue))}</span>
    </div>
    <div class="stat-item">
      <span class="stat-label">Revenue %</span>
      <span class="stat-value ${revCls}">${revPct === null ? '—' : sign + fmtMoney(Math.abs(revPct)) + '%'}</span>
    </div>`;
}

// ============================================================
// Chart — two lines: portfolio value & capital invested
// ============================================================
function renderChart(name, data) {
  const canvas    = document.getElementById(`chart-${name}`);
  const emptyNote = document.getElementById(`chart-empty-${name}`);

  if (!data.labels || !data.labels.length) {
    canvas.parentElement.hidden = true;
    emptyNote.hidden            = false;
    return;
  }

  canvas.parentElement.hidden = false;
  emptyNote.hidden            = true;

  if (charts[name]) charts[name].destroy();

  /* value line is green above capital, red below — like the gain/loss figures */
  const lastVal = +data.values[data.values.length - 1];
  const lastCap = +data.capitals[data.capitals.length - 1];
  const clr = {
    value  : lastVal >= lastCap ? CHART_COLORS.success : CHART_COLORS.danger,
    capital: CHART_COLORS.neutral
  };
  clr.valueBg = CHART_COLORS.fill(clr.value);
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
          align   : 'end'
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
          ticks: { maxTicksLimit: 10, maxRotation: 45 }
        },
        y: {
          ticks: { callback: v => '$ ' + fmtMoney(v, 0) }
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
  toggleBtn.hidden = rows.length <= TX_PREVIEW;

  renderHistoryRows(name);
}

function renderHistoryRows(name) {
  const rows    = txAllRows[name] || [];
  const tbody   = document.getElementById(`tx-tbody-${name}`);
  const expanded = txExpanded[name];
  const visible  = expanded ? rows : rows.slice(0, TX_PREVIEW);

  if (!rows.length) {
    tbody.innerHTML = emptyRow(5, 'bi-journal-text', 'No records yet',
      `<button class="btn btn-primary btn-sm" onclick="openModal('${name}', '${INV_LABELS[name]}', '$', 'entry')">Add Capital</button>`);
    return;
  }

  tbody.innerHTML = visible.map(r => {
    const isEntry = r.type === 'entry';
    const amount  = parseFloat(r.amount);
    const badge   = isEntry
      ? `<span class="status-badge ${amount < 0 ? 'status-withdrawal' : 'status-entry'}">Capital Entry</span>`
      : '<span class="status-badge status-valuation">Valuation</span>';
    const amtCls  = isEntry ? (amount < 0 ? 'text-danger' : 'text-primary') : 'text-success';

    return `<tr data-testid="tx-row-${r.id}">
      <td class="num text-nowrap">${fmtDate(r.investment_date)}</td>
      <td>${badge}</td>
      <td class="money ${amtCls}">${amount < 0 ? '−' : ''}$ ${fmtMoney(Math.abs(amount))}</td>
      <td class="cell-muted">${r.notes ? escHtml(r.notes) : '—'}</td>
      <td class="text-end">
        <button class="btn-icon is-danger" onclick="deleteTx(${r.id}, '${name}')" title="Delete" aria-label="Delete record">
          <i class="bi bi-trash3" aria-hidden="true"></i>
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
    header: 'tx-entry'
  },
  valuation: {
    title : 'Record Current Value',
    hint  : 'Enter the total current value of this investment (capital + gains).',
    header: 'tx-valuation'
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
