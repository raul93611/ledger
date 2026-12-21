// ============================================================
// Unit test — shared JS helpers in assets/js/app.js (Dark UI refresh)
//
// Run on the host (Node 22):
//   node --test "tests/*.test.js"
//
// Loads app.js into a sandbox with a minimal DOM stub, so the markup the
// helpers emit can be checked without a browser.
// ============================================================
const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

function load() {
  const code = fs.readFileSync(path.join(__dirname, '../assets/js/app.js'), 'utf8');
  const el = () => ({ textContent: '', get innerHTML() { return this.textContent.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); } });
  const ctx = {
    console,
    document: { createElement: el, getElementById: () => null, documentElement: {} },
    getComputedStyle: () => ({ getPropertyValue: () => '' }),
  };
  ctx.window = ctx;
  vm.createContext(ctx);
  vm.runInContext(code + '\n;this.__h = { catBadge, currBadge, progressColor, CAT_COLORS, CAT_LABELS, emptyState, skeletonRows, emptyRow, fmtMoney };', ctx);
  return ctx.__h;
}

const h = load();

test('category badge: dark badge with the category label and a colour dot class', () => {
  const html = h.catBadge('rent');
  assert.match(html, /class="cat-badge cat-rent"/);
  assert.match(html, />Rent</);
  assert.doesNotMatch(html, /bg-light|text-dark|bg-dark/);
});

test('category badge: every category has a colour class', () => {
  for (const cat of ['rent', 'electricity', 'water', 'internet', 'gas', 'food', 'medical_insurance', 'extra']) {
    assert.equal(h.CAT_COLORS[cat], `cat-${cat}`);
  }
});

test('category badge: unknown category falls back to its raw name', () => {
  assert.match(h.catBadge('other'), /class="cat-badge"[^>]*>.*other</);
});

test('currency badge: USD and Bs render as tinted currency badges', () => {
  assert.match(h.currBadge('USD'), /class="curr-badge curr-usd">USD</);
  assert.match(h.currBadge('Bs'), /class="curr-badge curr-bs">Bs</);
});

test('progress colour: thresholds unchanged', () => {
  assert.equal(h.progressColor(80), 'bg-success');
  assert.equal(h.progressColor(50), 'bg-primary');
  assert.equal(h.progressColor(25), 'bg-warning');
  assert.equal(h.progressColor(10), 'bg-danger');
});

test('empty state: icon, one line, optional action', () => {
  const html = h.emptyState('bi-receipt', 'No expenses found', '<button>Add</button>');
  assert.match(html, /class="empty-state"/);
  assert.match(html, /bi-receipt/);
  assert.match(html, /No expenses found/);
  assert.match(html, /<button>Add<\/button>/);
  assert.doesNotMatch(h.emptyState('bi-receipt', 'Nothing'), /empty-state-action/);
});

test('empty state: message text is escaped', () => {
  assert.match(h.emptyState('bi-x', '<b>x</b>'), /&lt;b&gt;x&lt;\/b&gt;/);
});

test('empty row: spans every table column', () => {
  assert.match(h.emptyRow(7, 'bi-receipt', 'None'), /<tr class="empty-row"><td colspan="7">/);
});

test('skeleton rows: n rows of shimmer cells, one per column', () => {
  const html = h.skeletonRows(3, 2);
  assert.equal((html.match(/<tr/g) || []).length, 2);
  assert.equal((html.match(/<td/g) || []).length, 6);
  assert.match(html, /class="sk/);
});
