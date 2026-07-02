<?php
require_once __DIR__ . '/functions.php';
$cartCount = cart_count();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($pageTitle) ? e($pageTitle) . ' | ' : '' ?>Nesovi Accessories — Where Grace Meets Glam</title>
<meta name="description" content="Nesovi Accessories — premium anti-tarnish jewelry for the everyday and the extraordinary. Shop necklaces, bracelets, and earrings.">
<meta name="robots" content="index, follow">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://cdn.shopify.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=Jost:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<div class="announce">Cash on Delivery available &nbsp;•&nbsp; Anti-tarnish jewelry &nbsp;•&nbsp; Ships across India</div>

<header class="site-header">
  <div class="header-inner">
    <a href="/" class="logo">NESOVI<small>Where Grace Meets Glam</small></a>
    <nav class="main-nav" id="mainNav">
      <a href="/">Home</a>
      <a href="/shop.php">Shop All</a>
      <a href="/shop.php?category=Necklaces">Necklaces</a>
      <a href="/shop.php?category=Bracelet">Bracelets</a>
      <a href="/shop.php?category=Earrings">Earrings</a>
    </nav>
    <div class="header-actions">
      <a href="/cart.php" class="cart-link">Cart<span class="cart-count" id="cartCount"><?= (int)$cartCount ?></span></a>
      <button class="mobile-toggle" id="mobileToggle" aria-label="Menu">☰</button>
    </div>
  </div>
</header>
