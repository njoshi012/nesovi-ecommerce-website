<?php
require_once __DIR__ . '/includes/functions.php';

$slug = $_GET['slug'] ?? '';
$stmt = db()->prepare("SELECT * FROM products WHERE slug = ? AND is_active = 1 LIMIT 1");
$stmt->execute([$slug]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    $pageTitle = 'Product Not Found';
    include __DIR__ . '/includes/header.php';
    echo '<div class="empty-state"><p>This product could not be found.</p><a href="/shop.php" class="btn btn-dark" style="margin-top:16px; display:inline-block;">Back to Shop</a></div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

$addedMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_to_cart') {
    if (!csrf_verify()) {
        http_response_code(403);
        die('Security check failed. Please refresh the page and try again.');
    }
    if (!rate_limit('add_to_cart', 30, 60)) {
        http_response_code(429);
        die('Too many requests. Please slow down.');
    }
    $qty = (int)($_POST['qty'] ?? 1);
    if ($product['in_stock']) {
        cart_add((int)$product['id'], $qty);
        header('Location: /cart.php');
        exit;
    }
}

$pageTitle = $product['title'];
include __DIR__ . '/includes/header.php';
?>

<div class="pdp">
  <div class="pdp-media">
    <img src="<?= e($product['image_url']) ?>" alt="<?= e($product['title']) ?>">
  </div>
  <div class="pdp-info">
    <div class="cat"><?= e($product['category']) ?></div>
    <h1><?= e($product['title']) ?></h1>
    <div class="price-row">
      <span class="price"><?= money($product['price']) ?></span>
      <?php if ($product['compare_at_price']): ?><span class="price-compare"><?= money($product['compare_at_price']) ?></span><?php endif; ?>
    </div>
    <p class="desc"><?= e($product['description']) ?></p>

    <?php if ($product['in_stock']): ?>
      <form method="POST" action="/product.php?slug=<?= e($product['slug']) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_to_cart">
        <div class="qty-row">
          <div class="qty-box">
            <button type="button" onclick="stepQty(-1)" aria-label="Decrease quantity">–</button>
            <input type="number" name="qty" id="qtyInput" value="1" min="1" max="10" readonly>
            <button type="button" onclick="stepQty(1)" aria-label="Increase quantity">+</button>
          </div>
        </div>
        <button type="submit" class="btn btn-solid">Add to Cart</button>
      </form>
      <p class="stock-note<?= $product['inventory'] <= 3 ? ' low' : '' ?>">
        <?= $product['inventory'] <= 3 ? 'Only ' . (int)$product['inventory'] . ' left in stock' : 'In stock and ready to ship' ?>
      </p>
    <?php else: ?>
      <button class="btn" disabled>Sold Out</button>
      <p class="stock-note">This piece is currently unavailable.</p>
    <?php endif; ?>
  </div>
</div>

<script>
function stepQty(delta) {
  const input = document.getElementById('qtyInput');
  let val = parseInt(input.value || '1', 10) + delta;
  val = Math.max(1, Math.min(10, val));
  input.value = val;
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
