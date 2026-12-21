<?php
// ============================================================
// MyFinance — Login
// ============================================================
if (session_status() === PHP_SESSION_NONE) session_start();

require_once 'config.php';
require_once __DIR__ . '/helpers.php';

// Already logged in → redirect
if (!empty($_SESSION['loggedin'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === ADMIN_USER && $password === ADMIN_PASS) {
        session_regenerate_id(true);
        $_SESSION['loggedin']  = true;
        $_SESSION['username']  = $username;
        header('Location: index.php');
        exit;
    }

    $error = 'Invalid username or password.';
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#09090B">
  <link rel="manifest" href="<?= asset_url('manifest.json') ?>" crossorigin="use-credentials">
  <title>Sign in — MyFinance</title>
  <!-- Google Fonts: Manrope -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <!-- Bootstrap 5 -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <!-- App styles + login layout -->
  <link rel="stylesheet" href="<?= asset_url('assets/css/app.css') ?>">
  <link rel="stylesheet" href="<?= asset_url('assets/css/login.css') ?>">
</head>
<body>
  <main class="login-wrap">
    <div class="login-glow" aria-hidden="true"></div>
    <form method="post" autocomplete="off" class="login-card" data-testid="login-form">
      <div class="login-head">
        <span class="brand-mark login-logo" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M5 19V11M12 19V5M19 19v-5"/></svg>
        </span>
        <div>
          <h1 class="login-title">Sign in to MyFinance</h1>
          <p class="login-sub">Your expenses, loans and investments in one place</p>
        </div>
      </div>

      <?php if ($error): ?>
        <div class="alert alert-danger login-error" role="alert" data-testid="login-error">
          <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 7.5v5.5M12 16.5v.01"/></svg>
          <span><?= htmlspecialchars($error) ?></span>
        </div>
      <?php endif; ?>

      <div class="login-fields">
        <div>
          <label for="username" class="form-label">Username</label>
          <input type="text" id="username" name="username"
                 class="form-control<?= $error ? ' is-invalid' : '' ?>"
                 value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                 autocomplete="username" required autofocus>
        </div>
        <div>
          <label for="password" class="form-label">Password</label>
          <input type="password" id="password" name="password"
                 class="form-control<?= $error ? ' is-invalid' : '' ?>"
                 autocomplete="current-password" required>
        </div>
      </div>

      <button type="submit" class="btn btn-primary login-btn">Sign in</button>
    </form>
  </main>
</body>
</html>
