<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Your Cart';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        http_response_code(403);
        die('Security check failed. Please refresh and try again.');
    }
    $action = $_POST['action'] ?? '';
    $productId = (int)($_POST['product_id'] ?? 0);

    if ($action === 'update' && $productId) {
        cart_set($productId, (int)($_POST['qty'] ?? 1));
    } elseif ($action === 'remove' && $productId) {
        cart_remove($productId);
    }
    header('Location: /cart.php');
    exit;
}

$items = cart_products();
$subtotal = cart_subtotal();
$shipping = shipping_fee($subtotal);
$total = $subtotal + $shipping;

include __DIR__ . '/includes/header.php';
?>

<div class="cart-page">
  <div class="section-head" style="text-align:left; margin-bottom: 20px;">
    <p class="eyebrow">Step 1 of 2</p>
    <h1>Your Cart</h1>
  </div>

  <?php if (empty($items)): ?>
    <div class="empty-state">
      <p>Your cart is currently empty.</p>
      <a href="/shop.php" class="btn btn-dark" style="margin-top:18px; display:inline-block;">Continue Shopping</a>
    </div>
  <?php else: ?>

    <?php foreach ($items as $item): ?>
      <div class="cart-row">
        <img src="<?= e($item['image_url']) ?>" alt="<?= e($item['title']) ?>">
        <div>
          <div class="name"><?= e($item['title']) ?></div>
          <div style="font-size:12px; color:var(--grey);"><?= e($item['category']) ?></div>
        </div>
        <form method="POST" action="/cart.php" style="display:flex; align-items:center; gap:8px;">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="update">
          <input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>">
          <div class="qty-box">
            <input type="number" name="qty" value="<?= (int)$item['qty'] ?>" min="1" max="10" style="width:38px;" onchange="this.form.submit()">
          </div>
        </form>
        <div class="price"><?= money($item['line_total']) ?></div>
        <form method="POST" action="/cart.php">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="remove">
          <input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>">
          <button type="submit" class="remove">Remove</button>
        </form>
      </div>
    <?php endforeach; ?>

    <div class="cart-summary">
      <div class="summary-line"><span>Subtotal</span><span><?= money($subtotal) ?></span></div>
      <div class="summary-line"><span>Shipping</span><span><?= $shipping > 0 ? money($shipping) : 'Free' ?></span></div>
      <div class="summary-line total"><span>Total</span><span><?= money($total) ?></span></div>
      <a href="/checkout.php" class="btn btn-solid btn-block" style="margin-top:20px;">Proceed to Checkout</a>
      <a href="/shop.php" style="display:block; text-align:center; margin-top:14px; font-size:12px; color:var(--grey); text-decoration:underline;">Continue Shopping</a>
    </div>

  <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
