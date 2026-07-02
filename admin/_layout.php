<?php
/**
 * Shared admin chrome. Usage:
 *   admin_head('Products', 'products');   // active nav key
 *   ... page body ...
 *   admin_foot();
 */
require_once __DIR__ . '/../includes/admin-auth.php';

function admin_head(string $title, string $active = ''): void {
    $nav = [
        'dashboard'   => ['Dashboard',   '/admin/index.php'],
        'products'    => ['Products',    '/admin/products.php'],
        'orders'      => ['Orders',      '/admin/orders.php'],
        'collections' => ['Collections', '/admin/collections.php'],
        'import'      => ['Import CSV',  '/admin/import.php'],
        'banner'      => ['Hero Banner', '/admin/banner.php'],
    ];
    ?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title) ?> · Nesovi Admin</title>
<link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body>
<header class="adm-top">
  <div class="adm-brand">NESOVI <span>Admin</span></div>
  <div class="adm-top-right">
    <a href="/" target="_blank" class="adm-viewsite">View store ↗</a>
    <a href="/admin/logout.php" class="adm-logout">Log out</a>
  </div>
</header>
<div class="adm-shell">
  <nav class="adm-side">
    <?php foreach ($nav as $key => [$label, $href]): ?>
      <a href="<?= e($href) ?>" class="<?= $active === $key ? 'active' : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <main class="adm-main">
<?php
}

function admin_foot(): void {
    ?>
  </main>
</div>
</body>
</html>
<?php
}

/** Small flash-message helper via session. */
function admin_flash(?string $msg = null): ?string {
    if ($msg !== null) { $_SESSION['admin_flash'] = $msg; return null; }
    $m = $_SESSION['admin_flash'] ?? null;
    unset($_SESSION['admin_flash']);
    return $m;
}
