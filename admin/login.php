<?php
require_once __DIR__ . '/../includes/admin-auth.php';

if (admin_is_logged_in()) {
    header('Location: /admin/index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Session expired. Please try again.';
    } elseif (!rate_limit('admin_login', 6, 300)) {
        $error = 'Too many attempts. Please wait a few minutes.';
    } elseif (admin_attempt_login(trim($_POST['user'] ?? ''), $_POST['password'] ?? '')) {
        header('Location: /admin/index.php');
        exit;
    } else {
        $error = 'Invalid username or password.';
    }
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login · Nesovi</title>
<link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body>
<div class="login-wrap">
  <div class="brand">NESOVI<small>Admin Panel</small></div>
  <h1>Sign in to manage your store</h1>
  <?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
  <form method="POST" action="/admin/login.php">
    <?= csrf_field() ?>
    <div class="field">
      <label for="user">Username</label>
      <input type="text" id="user" name="user" autocomplete="username" required autofocus>
    </div>
    <div class="field">
      <label for="password">Password</label>
      <input type="password" id="password" name="password" autocomplete="current-password" required>
    </div>
    <button type="submit" class="btn copper" style="width:100%">Sign In</button>
  </form>
</div>
</body>
</html>
