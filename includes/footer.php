<footer class="site-footer">
  <div class="footer-grid">
    <div>
      <h4>Nesovi Accessories</h4>
      <p style="color: var(--warm-white); font-family: 'Cormorant Garamond', serif; font-size: 22px; margin-bottom:14px;">Where Grace Meets Glam</p>
      <p>Premium anti-tarnish jewelry, designed for everyday grace and made to last.</p>
      <form class="newsletter-form" id="subscribeForm">
        <?= csrf_field() ?>
        <input type="email" name="email" placeholder="Your email" required aria-label="Email for updates">
        <button type="submit">Notify Me</button>
      </form>
      <p id="subscribeMsg" style="margin-top:8px; font-size:11px;"></p>
    </div>
    <div>
      <h4>Shop</h4>
      <a href="/shop.php">All Jewelry</a>
      <a href="/shop.php?category=Necklaces">Necklaces</a>
      <a href="/shop.php?category=Bracelet">Bracelets</a>
      <a href="/shop.php?category=Earrings">Earrings</a>
    </div>
    <div>
      <h4>Support</h4>
      <a href="/cart.php">Your Cart</a>
      <a href="mailto:<?= e(SITE_EMAIL) ?>">Contact Us</a>
      <a href="/shop.php">Shipping &amp; Returns</a>
    </div>
    <div>
      <h4>Note</h4>
      <p style="font-size:12px; line-height:1.6;">This is a temporary preview storefront while our full Shopify experience is being finalized. Orders placed here are confirmed manually by our team.</p>
    </div>
  </div>
  <div class="footer-bottom">
    <span>&copy; <?= date('Y') ?> Nesovi Accessories. All rights reserved.</span>
    <span>Made with care in India</span>
  </div>
</footer>

<script src="/assets/js/main.js"></script>
</body>
</html>
