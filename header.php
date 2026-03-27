<?php
// ============================================================
// MyFinance — Shared header / sidebar layout
// Set before including:
//   $page_title  (string) — shown in breadcrumb + <title>
//   $active_page (string) — 'dashboard'|'expenses'|'loans'|'investments'
// ============================================================
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
  <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>

<div class="app-wrapper">

  <!-- ======================================================
       Sidebar
  ====================================================== -->
  <aside class="app-sidebar" id="app-sidebar">

    <a href="index.php" class="sb-brand">
      <div class="sb-brand-icon"><i class="bi bi-wallet2"></i></div>
      <div>
        <div class="sb-brand-name">MyFinance</div>
        <div class="sb-brand-sub">Personal Finance</div>
      </div>
    </a>

    <nav class="sb-nav">
      <p class="sb-section">Menu</p>
      <ul class="sb-menu">
        <li>
          <a class="sb-link <?= ($active_page ?? '') === 'dashboard'   ? 'active' : '' ?>"
             href="index.php">
            <i class="bi bi-speedometer2"></i><span>Dashboard</span>
          </a>
        </li>
        <li>
          <a class="sb-link <?= ($active_page ?? '') === 'expenses'    ? 'active' : '' ?>"
             href="expenses.php">
            <i class="bi bi-receipt"></i><span>Expenses</span>
          </a>
        </li>
        <li>
          <a class="sb-link <?= ($active_page ?? '') === 'loans'       ? 'active' : '' ?>"
             href="loans.php">
            <i class="bi bi-cash-coin"></i><span>Loans</span>
          </a>
        </li>
        <li>
          <a class="sb-link <?= ($active_page ?? '') === 'investments' ? 'active' : '' ?>"
             href="investments.php">
            <i class="bi bi-graph-up-arrow"></i><span>Investments</span>
          </a>
        </li>
      </ul>
    </nav>

    <div class="sb-footer">
      <a href="logout.php" class="sb-logout">
        <i class="bi bi-box-arrow-left"></i><span>Logout</span>
      </a>
    </div>

  </aside>

  <!-- Mobile backdrop -->
  <div class="sb-backdrop" id="sb-backdrop"></div>

  <!-- ======================================================
       Main area
  ====================================================== -->
  <div class="app-main">

    <!-- Top bar -->
    <header class="app-topbar">
      <button class="topbar-toggle" id="sb-toggle" aria-label="Toggle navigation">
        <i class="bi bi-list"></i>
      </button>
      <div class="topbar-crumb">
        <i class="bi bi-house" style="font-size:.8rem;opacity:.45"></i>
        <span class="crumb-sep">/</span>
        <span class="crumb-cur"><?= htmlspecialchars($page_title ?? 'MyFinance') ?></span>
      </div>
      <div class="topbar-spacer"></div>
      <div class="topbar-avatar" title="Admin">A</div>
    </header>

    <!-- Toast container -->
    <div id="toast-container" class="toast-container position-fixed top-0 end-0 p-3"></div>

    <!-- Page content -->
    <main class="app-content">
