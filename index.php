<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Home';

$stmt = db()->prepare("SELECT * FROM products WHERE is_active = 1 ORDER BY in_stock DESC, id ASC LIMIT 8");
$stmt->execute();
$featured = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="build-notice">You're viewing our preview storefront — the full Nesovi experience launches soon on nesovi.in</div>

<?php
  $heroDesktop = setting('hero_desktop', '');
  $heroMobile  = setting('hero_mobile', '');
  $heroHead    = setting('hero_headline', 'Where Grace Meets Glam');
  $heroSub     = setting('hero_subtext', 'Everyday jewelry, designed to keep its shine — necklaces, bracelets and earrings that pair with anything you wear.');
  $heroCtaText = setting('hero_cta_text', 'Shop The Collection');
  $heroCtaLink = setting('hero_cta_link', '/shop.php');
?>
<?php if ($heroDesktop): ?>
  <section class="hero hero-banner">
    <picture>
      <?php if ($heroMobile): ?><source media="(max-width: 640px)" srcset="<?= e($heroMobile) ?>"><?php endif; ?>
      <img src="<?= e($heroDesktop) ?>" alt="<?= e($heroHead) ?>" class="hero-img">
    </picture>
    <div class="hero-overlay">
      <p class="eyebrow" style="color:#fff;">Anti-Tarnish · Handpicked · Made for You</p>
      <h1><?= e($heroHead) ?></h1>
      <?php if ($heroSub): ?><p class="sub"><?= e($heroSub) ?></p><?php endif; ?>
      <a href="<?= e($heroCtaLink) ?>" class="btn"><?= e($heroCtaText) ?></a>
    </div>
  </section>
<?php else: ?>
  <section class="hero">
    <p class="eyebrow" style="color: var(--copper);">Anti-Tarnish · Handpicked · Made for You</p>
    <h1><?= e($heroHead) ?></h1>
    <?php if ($heroSub): ?><p class="sub"><?= e($heroSub) ?></p><?php endif; ?>
    <a href="<?= e($heroCtaLink) ?>" class="btn"><?= e($heroCtaText) ?></a>
  </section>
<?php endif; ?>

<div class="trust-strip">
  <div><strong>Anti-Tarnish</strong>Skin-friendly &amp; long-lasting finish</div>
  <div><strong>COD Available</strong>Pay when it arrives</div>
  <div><strong>Pan-India Shipping</strong>Delivered to your doorstep</div>
  <div><strong>Easy Exchange</strong>Hassle-free support</div>
</div>

<section>
  <div class="section-head">
    <p class="eyebrow">The Edit</p>
    <h2>Featured Pieces</h2>
  </div>
  <div class="chain-divider"><span></span><span></span><span></span><span></span><span></span></div>

  <div class="product-grid">
    <?php foreach ($featured as $p): ?>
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

  <div style="text-align:center; padding-bottom: 70px;">
    <a href="/shop.php" class="btn btn-dark">View All Jewelry</a>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
