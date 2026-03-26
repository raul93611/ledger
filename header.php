<?php
// ============================================================
// MyFinance — Shared HTML header / navbar
// Set before including:
//   $page_title  (string)  — shown in <title>
//   $active_page (string)  — 'dashboard'|'expenses'|'loans'|'investments'
// ============================================================
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($page_title ?? 'MyFinance') ?> — MyFinance</title>

  <!-- Bootstrap 5 -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

  <style>
    body          { background: #f0f2f5; min-height: 100vh; }
    .navbar-brand { font-weight: 800; letter-spacing: .5px; font-size: 1.25rem; }

    /* Cards */
    .card         { border: none; border-radius: 14px; box-shadow: 0 2px 12px rgba(0,0,0,.06); }
    .card-header  { border-radius: 14px 14px 0 0 !important; }

    /* Tables */
    .table th     { font-size: .78rem; text-transform: uppercase; letter-spacing: .6px;
                    font-weight: 700; color: #6c757d; }
    .table td     { vertical-align: middle; }

    /* Progress */
    .progress     { height: 7px; border-radius: 6px; }

    /* Badges */
    .badge        { font-size: .72rem; font-weight: 600; }

    /* Stat cards */
    .stat-value   { font-size: 1.6rem; font-weight: 700; line-height: 1.2; }
    .stat-label   { font-size: .78rem; text-transform: uppercase; letter-spacing: .5px;
                    font-weight: 600; color: #6c757d; }

    /* Toasts */
    #toast-container { z-index: 1100; }

    /* Utility */
    .cursor-pointer { cursor: pointer; }
    .table-responsive { border-radius: 0 0 14px 14px; }

    @media (max-width: 576px) {
      .stat-value { font-size: 1.3rem; }
    }
  </style>
</head>
<body>

<!-- ========== Navbar ========== -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm sticky-top">
  <div class="container-fluid px-3">
    <a class="navbar-brand" href="index.php">
      <i class="bi bi-wallet2 me-2 text-primary"></i>MyFinance
    </a>
    <button class="navbar-toggler border-0" type="button"
            data-bs-toggle="collapse" data-bs-target="#navMain" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navMain">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item">
          <a class="nav-link <?= ($active_page ?? '') === 'dashboard'   ? 'active fw-semibold' : '' ?>"
             href="index.php">
            <i class="bi bi-speedometer2 me-1"></i>Dashboard
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= ($active_page ?? '') === 'expenses'    ? 'active fw-semibold' : '' ?>"
             href="expenses.php">
            <i class="bi bi-receipt me-1"></i>Expenses
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= ($active_page ?? '') === 'loans'       ? 'active fw-semibold' : '' ?>"
             href="loans.php">
            <i class="bi bi-cash-coin me-1"></i>Loans
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= ($active_page ?? '') === 'investments' ? 'active fw-semibold' : '' ?>"
             href="investments.php">
            <i class="bi bi-graph-up-arrow me-1"></i>Investments
          </a>
        </li>
      </ul>
      <ul class="navbar-nav">
        <li class="nav-item">
          <a class="nav-link text-danger fw-semibold" href="logout.php">
            <i class="bi bi-box-arrow-right me-1"></i>Logout
          </a>
        </li>
      </ul>
    </div>
  </div>
</nav>

<!-- Toast container -->
<div id="toast-container" class="toast-container position-fixed top-0 end-0 p-3"></div>

<!-- Page content wrapper -->
<div class="container-fluid px-3 px-md-4 py-4">
