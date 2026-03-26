<?php
// ============================================================
// MyFinance — Login
// ============================================================
if (session_status() === PHP_SESSION_NONE) session_start();

require_once 'config.php';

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
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — MyFinance</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <style>
    body {
      background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
      min-height: 100vh;
      display: flex; align-items: center; justify-content: center;
    }
    .login-card {
      width: 100%; max-width: 400px;
      border: none; border-radius: 18px;
      box-shadow: 0 20px 60px rgba(0,0,0,.4);
    }
    .login-logo {
      width: 64px; height: 64px;
      background: #0d6efd;
      border-radius: 16px;
      display: flex; align-items: center; justify-content: center;
      margin: 0 auto 1rem;
      font-size: 2rem; color: #fff;
    }
    .form-control:focus { border-color: #0d6efd; box-shadow: 0 0 0 .2rem rgba(13,110,253,.2); }
    .btn-login {
      background: #0d6efd; border: none;
      font-weight: 700; letter-spacing: .5px;
      padding: .7rem;
      transition: transform .15s;
    }
    .btn-login:hover { transform: translateY(-1px); background: #0b5ed7; }
  </style>
</head>
<body>
  <div class="px-3 w-100" style="max-width:420px">
    <div class="login-card card p-4 p-md-5">
      <div class="login-logo">
        <i class="bi bi-wallet2"></i>
      </div>
      <h4 class="text-center fw-bold mb-1">MyFinance</h4>
      <p class="text-center text-muted small mb-4">Personal Finance Manager</p>

      <?php if ($error): ?>
        <div class="alert alert-danger d-flex align-items-center gap-2 py-2" role="alert">
          <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
          <span><?= htmlspecialchars($error) ?></span>
        </div>
      <?php endif; ?>

      <form method="post" autocomplete="off">
        <div class="mb-3">
          <label for="username" class="form-label fw-semibold">Username</label>
          <div class="input-group">
            <span class="input-group-text bg-light border-end-0">
              <i class="bi bi-person text-muted"></i>
            </span>
            <input type="text" id="username" name="username"
                   class="form-control border-start-0 ps-0"
                   placeholder="admin"
                   value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                   required autofocus>
          </div>
        </div>
        <div class="mb-4">
          <label for="password" class="form-label fw-semibold">Password</label>
          <div class="input-group">
            <span class="input-group-text bg-light border-end-0">
              <i class="bi bi-lock text-muted"></i>
            </span>
            <input type="password" id="password" name="password"
                   class="form-control border-start-0 ps-0"
                   placeholder="••••••••"
                   required>
          </div>
        </div>
        <button type="submit" class="btn btn-login btn-primary w-100 text-white">
          <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
        </button>
      </form>
    </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
