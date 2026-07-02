<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Shop All';

// Get valid categories from DB (avoids trusting raw GET input in the query)
$catStmt = db()->query("SELECT DISTINCT category FROM products WHERE is_active = 1 AND category != '' ORDER BY category");
$categories = array_column($catStmt->fetchAll(), 'category');

$selectedCategory = $_GET['category'] ?? '';
$selectedCategory = in_array($selectedCategory, $categories, true) ? $selectedCategory : '';

if ($selectedCategory !== '') {
    $stmt = db()->prepare("SELECT * FROM products WHERE is_active = 1 AND category = ? ORDER BY in_stock DESC, id ASC");
    $stmt->execute([$selectedCategory]);
} else {
    $stmt = db()->prepare("SELECT * FROM products WHERE is_active = 1 ORDER BY in_stock DESC, id ASC");
    $stmt->execute();
}
$products = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<section style="padding: 50px 24px 10px; text-align:center;">
  <p class="eyebrow">Full Collection</p>
  <h1 style="font-size: 40px;">Shop All Jewelry</h1>
  <div class="chain-divider"><span></span><span></span><span></span><span></span><span></span></div>
</section>

<div class="container" style="display:flex; gap:10px; flex-wrap:wrap; justify-content:center; margin-bottom: 20px;">
  <a href="/shop.php" class="btn <?= $selectedCategory === '' ? 'btn-solid' : '' ?>" style="padding:8px 20px; font-size:11px;">All</a>
  <?php foreach ($categories as $cat): ?>
    <a href="/shop.php?category=<?= urlencode($cat) ?>" class="btn <?= $selectedCategory === $cat ? 'btn-solid' : '' ?>" style="padding:8px 20px; font-size:11px;"><?= e($cat) ?></a>
  <?php endforeach; ?>
</div>

<?php if (empty($products)): ?>
  <div class="empty-state"><p>No products found in this category yet.</p></div>
<?php else: ?>
  <div class="product-grid">
    <?php foreach ($products as $p): ?>
      <div class="product-card">
        <a href="/product.php?slug=<?= e($p['slug']) ?>">
          <div class="product-media">
            <?php if (!$p['in_stock']): ?><span class="badge-sold-out">Sold Out</span><?php endif; ?>
            <img src="<?= e($p['image_url']) ?>" alt="<?= e($p['title']) ?>" loading="lazy">
          </div>
          <div class="product-info">
            <div class="cat"><?= e($p['category']) ?></div>
            <h3><?= e($p['title']) ?></h3>
            <div class="price-row">
              <span class="price"><?= money($p['price']) ?></span>
              <?php if ($p['compare_at_price']): ?><span class="price-compare"><?= money($p['compare_at_price']) ?></span><?php endif; ?>
            </div>
          </div>
        </a>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
