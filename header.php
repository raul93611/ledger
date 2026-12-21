<?php
require_once __DIR__ . '/helpers.php';
// ============================================================
// MyFinance — Shared header / sidebar layout
// Set before including:
//   $page_title  (string) — shown in breadcrumb + <title>
//   $active_page (string) — 'dashboard'|'expenses'|'loans'|'investments'
//   $page_parent (array, optional) — [label, href] crumb between Home and the page
// ============================================================

$nav_items = [
    'dashboard'   => ['Dashboard',   'index.php',       'bi-grid-1x2'],
    'expenses'    => ['Expenses',    'expenses.php',    'bi-receipt'],
    'loans'       => ['Loans',       'loans.php',       'bi-bank'],
    'investments' => ['Investments', 'investments.php', 'bi-graph-up-arrow'],
];

// Skeleton placeholder rows for a table body, shown until AJAX fills it.
// Mirrors skeletonRows() in assets/js/app.js.
function skeleton_rows(int $cols, int $rows = 5): string
{
    $tr = '<tr class="sk-row" aria-hidden="true">'
        . str_repeat('<td><span class="sk"></span></td>', $cols) . '</tr>';
    return str_repeat($tr, $rows);
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="theme-color" content="#09090B">
  <link rel="manifest" href="<?= asset_url('manifest.json') ?>" crossorigin="use-credentials">
  <title><?= htmlspecialchars($page_title ?? 'MyFinance') ?> — MyFinance</title>

  <!-- Google Fonts: Manrope -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <!-- Bootstrap 5 -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <!-- App styles -->
  <link rel="stylesheet" href="<?= asset_url('assets/css/app.css') ?>">
</head>
<body>

<div class="app-wrapper">

  <!-- ======================================================
       Sidebar (desktop) / bottom tab bar (mobile)
  ====================================================== -->
  <aside class="app-sidebar" id="app-sidebar">

    <a href="index.php" class="sb-brand">
      <span class="brand-mark" aria-hidden="true">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M5 19V11M12 19V5M19 19v-5"/></svg>
      </span>
      MyFinance
    </a>

    <nav class="sb-nav" aria-label="Main">
      <ul class="sb-menu">
        <?php foreach ($nav_items as $key => [$label, $href, $icon]): $on = ($active_page ?? '') === $key; ?>
        <li>
          <a class="sb-link <?= $on ? 'active' : '' ?>" href="<?= $href ?>"<?= $on ? ' aria-current="page"' : '' ?>>
            <i class="bi <?= $icon ?>" aria-hidden="true"></i><span><?= $label ?></span>
          </a>
        </li>
        <?php endforeach; ?>
      </ul>
    </nav>

    <div class="sb-footer">
      <a href="logout.php" class="sb-logout">
        <i class="bi bi-box-arrow-left" aria-hidden="true"></i><span>Logout</span>
      </a>
    </div>

  </aside>

  <!-- ======================================================
       Main area
  ====================================================== -->
  <div class="app-main">

    <!-- Top bar -->
    <header class="app-topbar">
      <nav class="topbar-crumb" aria-label="Breadcrumb">
        <?php if (($active_page ?? '') === 'dashboard'): ?>
          <span>Home</span>
        <?php else: ?>
          <a href="index.php">Home</a>
        <?php endif; ?>
        <?php if (!empty($page_parent)): ?>
          <span class="crumb-sep" aria-hidden="true">/</span>
          <a href="<?= htmlspecialchars($page_parent[1]) ?>"><?= htmlspecialchars($page_parent[0]) ?></a>
        <?php endif; ?>
        <span class="crumb-sep" aria-hidden="true">/</span>
        <span class="crumb-cur" aria-current="page"><?= htmlspecialchars($page_title ?? 'MyFinance') ?></span>
      </nav>
      <div class="topbar-actions">
        <!-- Install app: revealed by assets/js/app.js on phones when Chrome offers install -->
        <button type="button" id="install-btn" class="btn-icon topbar-install" aria-label="Install app" title="Install app" hidden>
          <svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="2.5" width="12" height="19" rx="2.5"/><path d="M12 7v7M9 11.5l3 3 3-3M10.5 18.5h3"/></svg>
        </button>
        <div class="topbar-avatar" title="Admin" role="img" aria-label="Signed in as admin">
          <i class="bi bi-person" aria-hidden="true"></i>
        </div>
      </div>
    </header>

    <!-- Toast container -->
    <div id="toast-container" class="toast-container position-fixed top-0 end-0" aria-live="polite"></div>

    <!-- Page content -->
    <main class="app-content">
