<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';

if (isLoggedIn()) {
    header('Location: /kitchenkart/pages/dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $email    = mysqli_real_escape_string($conn, $email);

    $result = mysqli_query($conn,
        "SELECT * FROM users WHERE email='$email' LIMIT 1"
    );
    $user = mysqli_fetch_assoc($result);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user['role'];
        header('Location: /kitchenkart/pages/dashboard.php');
        exit;
    } else {
        $error = 'Invalid email or password. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>KitchenKart — Login</title>
  <link rel="stylesheet" href="/kitchenkart/assets/css/style.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
<div class="login-page">
  <div class="login-wrap">

    <!-- Left Panel -->
    <div class="login-left">
      <div class="ll-logo">🍳 Kitchen<span>Kart</span></div>
      <div class="ll-sub">Smart Kitchen Inventory Management</div>
      <div class="ll-feature">
        <i class="bi bi-box-seam-fill"></i>
        Real-time stock tracking
      </div>
      <div class="ll-feature">
        <i class="bi bi-journal-richtext"></i>
        Recipe-based auto deduction
      </div>
      <div class="ll-feature">
        <i class="bi bi-exclamation-triangle-fill"></i>
        Instant low stock alerts
      </div>
      <div class="ll-feature">
        <i class="bi bi-graph-up-arrow"></i>
        Complete stock history
      </div>
    </div>

    <!-- Right Panel -->
    <div class="login-right">
      <h2>Welcome back 👋</h2>
      <div class="lr-sub">Login to manage your kitchen inventory</div>

      <?php if($error): ?>
        <div class="alert alert-danger">
          <i class="bi bi-x-circle-fill"></i>
          <div><?= htmlspecialchars($error) ?></div>
        </div>
      <?php endif; ?>

      <form method="POST">
        <div class="form-group">
          <label class="form-label">
            Email Address <span class="req">*</span>
          </label>
          <input type="email" name="email" class="form-control"
                 placeholder="admin@kitchenkart.com"
                 value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                 required autofocus>
        </div>
        <div class="form-group">
          <label class="form-label">
            Password <span class="req">*</span>
          </label>
          <input type="password" name="password" class="form-control"
                 placeholder="••••••••" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">
          Login &nbsp;<i class="bi bi-arrow-right"></i>
        </button>
      </form>

      <div class="login-hint">
        <i class="bi bi-info-circle"></i>
        Default: admin@kitchenkart.com &nbsp;/&nbsp; admin123
      </div>
    </div>

  </div>
</div>
</body>
</html>
