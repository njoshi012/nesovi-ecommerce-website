<?php
require_once __DIR__ . '/_layout.php';
require_once __DIR__ . '/../includes/shiprocket.php';
admin_guard();
$pdo = db();

$statuses = ['new','confirmed','shipped','delivered','cancelled'];

/* ---------------- Actions ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) { http_response_code(403); die('Security check failed.'); }
    $action  = $_POST['action'] ?? '';
    $orderId = (int)($_POST['order_id'] ?? 0);
    $backTo  = '/admin/orders.php?order=' . urlencode($_POST['order_number'] ?? '');

    if ($action === 'set_status' && $orderId) {
        $new = in_array($_POST['order_status'] ?? '', $statuses, true) ? $_POST['order_status'] : 'new';
        $pdo->prepare("UPDATE orders SET order_status=? WHERE id=?")->execute([$new, $orderId]);
        admin_flash('Order status updated to ' . ucfirst($new) . '.');
        header('Location: ' . $backTo); exit;
    }

    if ($action === 'push_shiprocket' && $orderId) {
        $order = $pdo->prepare("SELECT * FROM orders WHERE id=?"); $order->execute([$orderId]); $order = $order->fetch();
        $items = $pdo->prepare("SELECT * FROM order_items WHERE order_id=?"); $items->execute([$orderId]); $items = $items->fetchAll();
        if (!$order) { admin_flash('Order not found.'); header('Location: /admin/orders.php'); exit; }

        $res = shiprocket_create_order($order, $items);
        if (!empty($res['success'])) {
            $pdo->prepare("UPDATE orders SET shiprocket_order_id=?, shiprocket_status='synced', shiprocket_error=NULL WHERE id=?")
                ->execute([$res['shiprocket_order_id'], $orderId]);
            admin_flash('Pushed to Shiprocket (SR order #' . $res['shiprocket_order_id'] . ').');
        } else {
            $reason = $res['reason'] ?? 'unknown';
            $msg = $reason === 'not_configured'
                ? 'Shiprocket credentials are not set in config.php.'
                : 'Shiprocket push failed (' . $reason . (isset($res['http_code']) ? ' HTTP ' . $res['http_code'] : '') . ').';
            $pdo->prepare("UPDATE orders SET shiprocket_status='failed', shiprocket_error=? WHERE id=?")
                ->execute([substr($msg, 0, 255), $orderId]);
            admin_flash($msg);
        }
        header('Location: ' . $backTo); exit;
    }
}

/* ---------------- Detail view ---------------- */
$orderNumber = $_GET['order'] ?? '';
if ($orderNumber !== '') {
    $o = $pdo->prepare("SELECT * FROM orders WHERE order_number=?"); $o->execute([$orderNumber]); $order = $o->fetch();
    if (!$order) { admin_flash('Order not found.'); header('Location: /admin/orders.php'); exit; }
    $it = $pdo->prepare("SELECT * FROM order_items WHERE order_id=?"); $it->execute([$order['id']]); $items = $it->fetchAll();

    admin_head('Order ' . $order['order_number'], 'orders');
    $flash = admin_flash();
    ?>
    <h1>Order <?= e($order['order_number']) ?></h1>
    <p class="sub"><a href="/admin/orders.php">← All orders</a> · Placed <?= e(date('d M Y, g:i a', strtotime($order['created_at']))) ?></p>
    <?php if ($flash): ?><div class="alert ok"><?= e($flash) ?></div><?php endif; ?>

    <div style="display:flex;gap:20px;flex-wrap:wrap;align-items:flex-start">
      <div class="card" style="flex:2;min-width:340px;padding:0">
        <table>
          <thead><tr><th>Item</th><th>Price</th><th>Qty</th><th class="right">Line</th></tr></thead>
          <tbody>
            <?php foreach ($items as $li): ?>
              <tr><td><?= e($li['title']) ?></td><td><?= money($li['price']) ?></td><td><?= (int)$li['quantity'] ?></td><td class="right"><?= money($li['price']*$li['quantity']) ?></td></tr>
            <?php endforeach; ?>
            <tr><td colspan="3" class="right muted">Subtotal</td><td class="right"><?= money($order['subtotal']) ?></td></tr>
            <tr><td colspan="3" class="right muted">Shipping</td><td class="right"><?= $order['shipping_fee']>0?money($order['shipping_fee']):'Free' ?></td></tr>
            <tr><td colspan="3" class="right"><strong>Total</strong></td><td class="right"><strong><?= money($order['total']) ?></strong></td></tr>
          </tbody>
        </table>
      </div>

      <div style="flex:1;min-width:280px">
        <div class="card" style="padding:16px;margin-bottom:16px">
          <h2 style="margin-top:0">Customer</h2>
          <div><strong><?= e($order['customer_name']) ?></strong></div>
          <div class="muted"><?= e($order['customer_email']) ?></div>
          <div class="muted"><?= e($order['customer_phone']) ?></div>
          <div style="margin-top:10px">
            <?= e($order['address_line1']) ?><?= $order['address_line2'] ? ', ' . e($order['address_line2']) : '' ?><br>
            <?= e($order['city']) ?>, <?= e($order['state']) ?> — <?= e($order['pincode']) ?>
          </div>
          <div style="margin-top:10px">Payment: <span class="badge muted"><?= e(strtoupper($order['payment_method'])) ?></span></div>
        </div>

        <div class="card" style="padding:16px;margin-bottom:16px">
          <h2 style="margin-top:0">Order status</h2>
          <form method="POST" action="/admin/orders.php" style="display:flex;gap:8px">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="set_status">
            <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
            <input type="hidden" name="order_number" value="<?= e($order['order_number']) ?>">
            <select name="order_status">
              <?php foreach ($statuses as $s): ?><option value="<?= $s ?>" <?= $order['order_status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
            </select>
            <button class="btn sm" type="submit">Update</button>
          </form>
        </div>

        <div class="card" style="padding:16px">
          <h2 style="margin-top:0">Shiprocket</h2>
          <?php if ($order['shiprocket_order_id']): ?>
            <div><span class="badge ok">Synced</span> SR #<?= e($order['shiprocket_order_id']) ?></div>
            <?php if ($order['shiprocket_awb']): ?><div class="muted" style="margin-top:6px">AWB: <?= e($order['shiprocket_awb']) ?></div><?php endif; ?>
          <?php else: ?>
            <div><span class="badge warn">Not pushed</span></div>
            <?php if (!empty($order['shiprocket_error'])): ?><div class="hint" style="margin-top:6px;color:var(--err)"><?= e($order['shiprocket_error']) ?></div><?php endif; ?>
          <?php endif; ?>
          <form method="POST" action="/admin/orders.php" style="margin-top:12px">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="push_shiprocket">
            <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
            <input type="hidden" name="order_number" value="<?= e($order['order_number']) ?>">
            <button class="btn sm copper" type="submit"><?= $order['shiprocket_order_id'] ? 'Re-push' : 'Push to Shiprocket' ?></button>
          </form>
          <?php if (!shiprocket_is_configured()): ?><p class="hint" style="margin-top:8px">Add Shiprocket credentials in config.php to enable.</p><?php endif; ?>
        </div>
      </div>
    </div>
    <?php
    admin_foot();
    exit;
}

/* ---------------- List view ---------------- */
$filter = $_GET['status'] ?? '';
if (in_array($filter, $statuses, true)) {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_status=? ORDER BY id DESC"); $stmt->execute([$filter]);
} else {
    $stmt = $pdo->query("SELECT * FROM orders ORDER BY id DESC");
}
$orders = $stmt->fetchAll();

admin_head('Orders', 'orders');
$flash = admin_flash();
?>
<h1>Orders</h1>
<p class="sub"><?= count($orders) ?> order(s).</p>
<?php if ($flash): ?><div class="alert ok"><?= e($flash) ?></div><?php endif; ?>

<div class="toolbar">
  <div>
    <a class="btn ghost sm <?= $filter===''?'copper':'' ?>" href="/admin/orders.php">All</a>
    <?php foreach ($statuses as $s): ?>
      <a class="btn ghost sm <?= $filter===$s?'copper':'' ?>" href="/admin/orders.php?status=<?= $s ?>"><?= ucfirst($s) ?></a>
    <?php endforeach; ?>
  </div>
</div>

<div class="card">
  <table>
    <thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Payment</th><th>Status</th><th>Shiprocket</th><th>Date</th></tr></thead>
    <tbody>
    <?php if (empty($orders)): ?>
      <tr><td colspan="7" class="muted" style="text-align:center;padding:22px">No orders yet.</td></tr>
    <?php else: foreach ($orders as $o): ?>
      <tr>
        <td><a href="/admin/orders.php?order=<?= urlencode($o['order_number']) ?>"><?= e($o['order_number']) ?></a></td>
        <td><?= e($o['customer_name']) ?><br><small class="hint"><?= e($o['customer_phone']) ?></small></td>
        <td><?= money($o['total']) ?></td>
        <td><span class="badge muted"><?= e(strtoupper($o['payment_method'])) ?></span></td>
        <td><span class="badge muted"><?= e(ucfirst($o['order_status'])) ?></span></td>
        <td><?= $o['shiprocket_order_id'] ? '<span class="badge ok">Synced</span>' : '<span class="badge warn">Pending</span>' ?></td>
        <td class="muted"><?= e(date('d M Y', strtotime($o['created_at']))) ?></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php admin_foot(); ?>
