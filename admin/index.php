<?php
require_once __DIR__ . '/_layout.php';
admin_guard();

$pdo = db();
$productCount = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$activeCount  = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE is_active = 1")->fetchColumn();
$outOfStock   = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE in_stock = 0")->fetchColumn();
$orderCount   = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$revenue      = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE order_status != 'cancelled'")->fetchColumn();
$pendingSync  = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE shiprocket_order_id IS NULL")->fetchColumn();
$collections  = (int)$pdo->query("SELECT COUNT(DISTINCT category) FROM products WHERE category != ''")->fetchColumn();

$recent = $pdo->query("SELECT order_number, customer_name, total, order_status, shiprocket_order_id, created_at
                       FROM orders ORDER BY id DESC LIMIT 8")->fetchAll();

admin_head('Dashboard', 'dashboard');
?>
<h1>Dashboard</h1>
<p class="sub">Overview of your store — <?= e(SITE_NAME) ?></p>

<div class="kpi-row">
  <div class="kpi"><div class="n"><?= $productCount ?></div><div class="l">Products</div></div>
  <div class="kpi"><div class="n"><?= $activeCount ?></div><div class="l">Active</div></div>
  <div class="kpi"><div class="n"><?= $outOfStock ?></div><div class="l">Out of stock</div></div>
  <div class="kpi"><div class="n"><?= $collections ?></div><div class="l">Collections</div></div>
  <div class="kpi"><div class="n"><?= $orderCount ?></div><div class="l">Orders</div></div>
  <div class="kpi"><div class="n"><?= money($revenue) ?></div><div class="l">Revenue</div></div>
  <div class="kpi"><div class="n"><?= $pendingSync ?></div><div class="l">Pending Shiprocket</div></div>
</div>

<?php if (!shiprocket_is_configured()): ?>
  <div class="alert err">Shiprocket is <strong>not configured</strong> — orders are saved locally but not pushed. Add <code>SHIPROCKET_EMAIL</code> and <code>SHIPROCKET_PASSWORD</code> in <code>config/config.php</code>, then use “Push to Shiprocket” on each order.</div>
<?php endif; ?>

<h2>Recent Orders</h2>
<div class="card">
  <table>
    <thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th><th>Shiprocket</th><th>Date</th></tr></thead>
    <tbody>
      <?php if (empty($recent)): ?>
        <tr><td colspan="6" class="muted" style="padding:20px;text-align:center">No orders yet.</td></tr>
      <?php else: foreach ($recent as $o): ?>
        <tr>
          <td><a href="/admin/orders.php?order=<?= urlencode($o['order_number']) ?>"><?= e($o['order_number']) ?></a></td>
          <td><?= e($o['customer_name']) ?></td>
          <td><?= money($o['total']) ?></td>
          <td><span class="badge muted"><?= e(ucfirst($o['order_status'])) ?></span></td>
          <td><?= $o['shiprocket_order_id'] ? '<span class="badge ok">Synced</span>' : '<span class="badge warn">Pending</span>' ?></td>
          <td class="muted"><?= e(date('d M Y', strtotime($o['created_at']))) ?></td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php admin_foot(); ?>
