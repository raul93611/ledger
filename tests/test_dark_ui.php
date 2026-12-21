<?php
// ============================================================
// Unit test — Dark UI refresh (features/dark-ui-refresh.md)
//
// Run inside the LAMP php container:
//   docker exec lamp-php83 php /var/www/html/ledger/tests/test_dark_ui.php
//
// Static checks over the page templates, app.css and app.js. Each block is
// named after the acceptance criterion it covers. Purely visual criteria
// (how the screens look, mobile overflow, console errors) are checked by hand.
// ============================================================

$root = realpath(__DIR__ . '/..');

$failures = 0;
function check(string $label, bool $cond): void
{
    global $failures;
    echo ($cond ? '  PASS: ' : '  FAIL: ') . $label . "\n";
    if (!$cond) $failures++;
}

function src(string $rel): string
{
    global $root;
    return (string) file_get_contents("$root/$rel");
}

$pages     = ['index.php', 'expenses.php', 'loans.php', 'loan-detail.php', 'investments.php'];
$all_pages = array_merge(['login.php'], $pages);
$css       = src('assets/css/app.css');
$js        = src('assets/js/app.js');
$header    = src('header.php');
$footer    = src('footer.php');

// ------------------------------------------------------------
echo "Every screen renders in the dark theme with no light Bootstrap surfaces left\n";
// ------------------------------------------------------------
check('header.php sets data-bs-theme="dark" on <html>',
    (bool) preg_match('/<html[^>]*data-bs-theme="dark"/', $header));
check('login.php sets data-bs-theme="dark" on <html>',
    (bool) preg_match('/<html[^>]*data-bs-theme="dark"/', src('login.php')));
check('app.css overrides Bootstrap body/surface variables from app tokens',
    (bool) preg_match('/\[data-bs-theme=["\']?dark["\']?\]\s*\{[^}]*--bs-body-bg\s*:\s*var\(--/s', $css));
foreach (['--bs-modal-bg', '--bs-dropdown-bg', '--bs-toast-bg', '--bs-table-bg'] as $var) {
    check("app.css sets $var", (bool) preg_match('/' . preg_quote($var, '/') . '\s*:/', $css));
}
$light = '/\b(bg-white|bg-light|table-light|btn-light|text-dark|bg-dark|table-success|table-warning|text-bg-success|text-bg-danger)\b/';
foreach (array_merge($all_pages, ['header.php']) as $p) {
    check("$p uses no light Bootstrap surface classes", !preg_match($light, src($p)));
}
check('app.js emits no light Bootstrap surface classes', !preg_match($light, $js));

// ------------------------------------------------------------
echo "No info-box / small-box markup remains, and no hardcoded inline colour styles\n";
// ------------------------------------------------------------
foreach ($all_pages as $p) {
    check("$p has no info-box / small-box markup", !preg_match('/\b(info-box|small-box)\b/', src($p)));
    preg_match_all('/style="([^"]*)"/', src($p), $m);
    $coloured = array_filter($m[1], fn ($s) => preg_match('/(#[0-9a-f]{3,8}\b|rgba?\(|gradient|\bcolor\s*:|\bbackground\s*:)/i', $s));
    check("$p has no inline colour styles", !$coloured);
}
check('app.css no longer styles info-box / small-box', !preg_match('/\.(info-box|small-box)\b/', $css));

// ------------------------------------------------------------
echo "Every element ID referenced by page JS or app.js still exists\n";
// ------------------------------------------------------------
$required_ids = [
    'index.php'       => ['dashboard-period', 'exp-paid', 'exp-paid-count', 'exp-pending', 'exp-pending-count',
                          'exp-total', 'exp-total-count', 'investments-dash', 'loan-bs-meta', 'loan-bs-remaining',
                          'loan-count', 'loan-usd-meta', 'loan-usd-remaining'],
    'expenses.php'    => ['add-expense-form', 'addExpenseModal', 'chart-empty', 'expense-count', 'expense-tbody',
                          'expense-tfoot', 'f-category', 'f-month', 'f-year', 'monthly-chart', 'save-expense-btn',
                          'chart-range-btns'],
    'loans.php'       => ['add-loan-form', 'addLoanModal', 'loans-tbody', 'save-loan-btn', 'sum-bs', 'sum-count',
                          'sum-repaid', 'sum-usd'],
    'loan-detail.php' => ['add-payment-form', 'loan-info-area', 'payment-count', 'payments-tbody', 'payments-tfoot',
                          'save-payment-btn'],
    'investments.php' => ['chart-<?= $key ?>', 'chart-empty-<?= $key ?>', 'stats-<?= $key ?>', 'tx-count-<?= $key ?>',
                          'tx-form', 'txModal', 'tx-modal-header', 'tx-modal-hint', 'txModalLabel', 'tx-name',
                          'tx-save-btn', 'tx-symbol', 'tx-tbody-<?= $key ?>', 'tx-toggle-<?= $key ?>', 'tx-type'],
];
foreach ($required_ids as $p => $ids) {
    $markup = $header . src($p) . $footer;
    $missing = array_filter($ids, fn ($id) => !str_contains($markup, 'id="' . $id . '"'));
    check("$p keeps every JS-targeted ID" . ($missing ? ' (missing: ' . implode(', ', $missing) . ')' : ''), !$missing);
}
check('header.php keeps #toast-container', str_contains($header, 'id="toast-container"'));
// any literal ID app.js looks up must exist in the shared shell
preg_match_all('/getElementById\([\'"]([^\'"]+)[\'"]\)/', $js, $m);
$missing = array_filter(array_unique($m[1]), fn ($id) => !str_contains($header . $footer, 'id="' . $id . '"'));
check('every ID app.js looks up exists in header/footer' . ($missing ? ' (missing: ' . implode(', ', $missing) . ')' : ''), !$missing);

// ------------------------------------------------------------
echo "Charts render with the shared dark defaults\n";
// ------------------------------------------------------------
check('app.js sets shared Chart.defaults (colour, grid, tooltip)',
    str_contains($js, 'Chart.defaults.color')
    && str_contains($js, 'Chart.defaults.scale.grid')
    && str_contains($js, 'Chart.defaults.plugins.tooltip'));
foreach (['expenses.php', 'investments.php'] as $p) {
    check("$p has no light-theme gridline colour", !str_contains(src($p), 'rgba(0,0,0'));
    check("$p takes series colours from the token palette (CHART_COLORS)", str_contains(src($p), 'CHART_COLORS.'));
}

// ------------------------------------------------------------
echo "Loading values show a skeleton, not \"—\"; empty lists show the empty-state block\n";
// ------------------------------------------------------------
check('app.css defines the .sk skeleton shimmer', (bool) preg_match('/\.sk\s*\{[^}]*animation/s', $css));
check('app.css disables the shimmer for reduced motion',
    (bool) preg_match('/prefers-reduced-motion[^{]*\{[^}]*\.sk/s', $css));
check('app.css defines the .empty-state block', str_contains($css, '.empty-state'));
check('app.js defines emptyState() and skeletonRows() helpers',
    str_contains($js, 'function emptyState(') && str_contains($js, 'function skeletonRows('));
foreach ($pages as $p) {
    $s = src($p);
    check("$p shows skeletons while loading (no spinner / \"Loading…\")",
        str_contains($s, 'sk') && !str_contains($s, 'spinner-border') && !str_contains($s, 'Loading…'));
}
check('index.php stat values start as skeletons, not "—"',
    !preg_match('/id="(exp|loan)-[a-z-]+">\s*—/', src('index.php')));
foreach (['expenses.php', 'loans.php', 'loan-detail.php', 'investments.php'] as $p) {
    check("$p renders empty lists with emptyState() / emptyRow()", (bool) preg_match('/\b(emptyState|emptyRow)\(/', src($p)));
}

// ------------------------------------------------------------
echo "Text and interactive elements meet WCAG AA contrast on the dark surfaces\n";
// ------------------------------------------------------------
preg_match('/:root\s*\{(.*?)\n\}/s', $css, $rootBlock);
preg_match_all('/(--[a-z0-9-]+)\s*:\s*(#[0-9a-fA-F]{6})\b/', $rootBlock[1] ?? '', $m, PREG_SET_ORDER);
$tok = [];
foreach ($m as $row) $tok[$row[1]] = $row[2];

function lum(string $hex): float
{
    $c = array_map(fn ($i) => hexdec(substr($hex, $i, 2)) / 255, [1, 3, 5]);
    $c = array_map(fn ($v) => $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4, $c);
    return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
}
function ratio(string $a, string $b): float
{
    [$hi, $lo] = [max(lum($a), lum($b)), min(lum($a), lum($b))];
    return ($hi + 0.05) / ($lo + 0.05);
}
$fg = ['--text', '--text-2', '--text-muted', '--accent-text', '--success', '--warning', '--danger', '--info'];
$bg = ['--bg', '--surface', '--surface-2', '--surface-3'];
foreach ($fg as $f) {
    foreach ($bg as $b) {
        if (!isset($tok[$f], $tok[$b])) { check("tokens $f and $b defined as hex in :root", false); continue; }
        $r = ratio($tok[$f], $tok[$b]);
        check(sprintf('%s on %s ≥ 4.5:1 (%.2f)', $f, $b, $r), $r >= 4.5);
    }
}
if (isset($tok['--accent'], $tok['--on-accent'])) {
    $r = ratio($tok['--on-accent'], $tok['--accent']);
    check(sprintf('--on-accent on --accent (primary buttons) ≥ 4.5:1 (%.2f)', $r), $r >= 4.5);
} else {
    check('tokens --accent and --on-accent defined', false);
}

// ------------------------------------------------------------
echo "Mobile (≤ 576px): bottom bar, scrolling tables, modals fit, no horizontal overflow\n";
// ------------------------------------------------------------
check('app.css turns the sidebar into a bottom tab bar below 768px',
    (bool) preg_match('/@media\s*\(max-width:\s*767\.98px\)\s*\{.*?\.app-sidebar\s*\{[^}]*bottom\s*:\s*0/s', $css));
check('app.css lets tables scroll horizontally (.table-wrap overflow-x)',
    (bool) preg_match('/\.table-wrap\s*\{[^}]*overflow-x\s*:\s*auto/s', $css));
check('app.css clips horizontal overflow on the page body', (bool) preg_match('/body\s*\{[^}]*overflow-x\s*:\s*(hidden|clip)/s', $css));

// ------------------------------------------------------------
echo "Money values use tabular figures\n";
// ------------------------------------------------------------
check('app.css defines .num with tabular-nums', (bool) preg_match('/\.num\s*\{[^}]*tabular-nums/s', $css));
check('stat values use tabular figures', (bool) preg_match('/\.stat-value[^{]*\{[^}]*tabular-nums/s', $css));

echo $failures ? "\n$failures check(s) failed\n" : "\nAll checks passed\n";
exit($failures ? 1 : 0);
