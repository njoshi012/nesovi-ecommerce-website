<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Order Confirmed';

$orderNumber = $_GET['order'] ?? '';
$stmt = db()->prepare("SELECT * FROM orders WHERE order_number = ? LIMIT 1");
$stmt->execute([$orderNumber]);
$order = $stmt->fetch();

include __DIR__ . '/includes/header.php';
?>

<div class="success-page">
  <?php if ($order): ?>
    <div class="icon">✓</div>
    <h1>Thank you, <?= e(explode(' ', $order['customer_name'])[0]) ?>!</h1>
    <p style="color: var(--grey); margin-bottom: 24px;">Your order has been placed successfully.</p>
    <div style="background: var(--warm-white); padding: 24px; text-align:left; margin-bottom: 24px;">
      <div class="summary-line"><span>Order Number</span><span><strong><?= e($order['order_number']) ?></strong></span></div>
      <div class="summary-line"><span>Total</span><span><?= money($order['total']) ?></span></div>
      <div class="summary-line"><span>Payment</span><span><?= $order['payment_method'] === 'cod' ? 'Cash on Delivery' : 'Prepaid' ?></span></div>
    </div>
    <p style="font-size: 13px; color: var(--grey);">A confirmation has been noted against your email <?= e($order['customer_email']) ?>. Our team will reach out to confirm delivery details.</p>
    <a href="/shop.php" class="btn btn-dark" style="margin-top: 26px; display:inline-block;">Continue Shopping</a>
  <?php else: ?>
    <h1>Order not found</h1>
    <p style="color: var(--grey);">We couldn't find that order. If you just placed it, please check your email, or contact us.</p>
    <a href="/shop.php" class="btn btn-dark" style="margin-top: 26px; display:inline-block;">Back to Shop</a>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
