<?php
require_once __DIR__ . '/r88_bootstrap.php';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#171b1e">
<title><?= e($siteName) ?> · Home</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="r88_home.css">
<link rel="stylesheet" href="profile-menu.css">
</head>
<body>
<header class="site-header">
  <a class="brand" href="r88_home.php" aria-label="<?= e($siteName) ?> home">
    <img src="logo.png" alt="<?= e($siteName) ?>">
  </a>
  <nav class="site-nav" aria-label="Main navigation">
    <a class="active" href="r88_home.php">Home</a>
    <a href="r88_products.php">Products</a>
    <a href="r88_order.php">Orders</a>
  </nav>
  <?php require __DIR__ . '/profile_menu.php'; ?>
  <form class="logout-form" method="post" action="logout.php">
    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf'] ?? '') ?>">
    <button class="logout-btn" type="submit">Logout</button>
  </form>
</header>

<main class="home-page">
  <section class="hero">
    <div class="hero-image" aria-hidden="true"></div>
    <div class="hero-grid" aria-hidden="true"></div>
    <div class="hero-copy">
      <span class="eyebrow"><span class="eyebrow-line"></span> R88 Trading <span class="eyebrow-dot">/</span> Building Materials</span>
      <h1>Strong materials.<br><span>Better builds.</span></h1>
      <p>Your source for quality roofing, glass, and aluminum materials. Find the products you need and make ordering simpler with R88 Trading.</p>
      <div class="actions">
        <a class="btn primary" href="r88_products.php">Explore products <span aria-hidden="true">↗</span></a>
        <a class="btn ghost" href="r88_order.php">Place an order</a>
      </div>
      <div class="hero-note"><span class="note-mark">R88</span><span>Materials for every build.<br><strong>Made easier to source.</strong></span></div>
    </div>
    <div class="hero-side-label" aria-hidden="true">ROOFING&nbsp; / &nbsp;GLASS&nbsp; / &nbsp;ALUMINUM</div>
  </section>

  <section class="intro-strip" aria-label="R88 Trading overview">
    <div><span class="strip-number">01</span><span><strong>Roofing</strong><small>Protection from the top</small></span></div>
    <div><span class="strip-number">02</span><span><strong>Glass</strong><small>Clarity in every detail</small></span></div>
    <div><span class="strip-number">03</span><span><strong>Aluminum</strong><small>Strength with versatility</small></span></div>
    <p>Everything you need to build with confidence.</p>
  </section>

  <section class="categories-section">
    <div class="section-heading">
      <div>
        <span class="section-kicker">WHAT WE OFFER</span>
        <h2>Materials for<br><span>what's next.</span></h2>
      </div>
      <p>Explore our core product categories and find the materials that fit your project.</p>
    </div>

    <div class="home-cards">
      <button class="home-card roof" type="button" onclick="openProductModal('Roof')">
        <span class="card-number">01 / CATEGORY</span>
        <span class="card-icon" aria-hidden="true">⌂</span>
        <span class="card-content"><span class="card-title">Roofing Materials</span><span class="card-description">Roof sheets, panels, accessories, and available sizes.</span></span>
        <span class="card-link">Explore category <span aria-hidden="true">↗</span></span>
      </button>
      <button class="home-card glass" type="button" onclick="openProductModal('Glass')">
        <span class="card-number">02 / CATEGORY</span>
        <span class="card-icon" aria-hidden="true">▣</span>
        <span class="card-content"><span class="card-title">Glass Products</span><span class="card-description">Clear, tinted, tempered, laminated, and mirror glass.</span></span>
        <span class="card-link">Explore category <span aria-hidden="true">↗</span></span>
      </button>
      <button class="home-card aluminum" type="button" onclick="openProductModal('Aluminum')">
        <span class="card-number">03 / CATEGORY</span>
        <span class="card-icon" aria-hidden="true">△</span>
        <span class="card-content"><span class="card-title">Aluminum Supplies</span><span class="card-description">Frames, panels, tubes, bars, sheets, and more.</span></span>
        <span class="card-link">Explore category <span aria-hidden="true">↗</span></span>
      </button>
    </div>
  </section>

  <section class="order-banner">
    <div class="banner-mark" aria-hidden="true">R88<span>.</span></div>
    <div class="banner-copy">
      <span class="section-kicker">READY TO GET STARTED?</span>
      <h2>Find your materials.<br><span>Move your project forward.</span></h2>
      <p>Browse available products and submit your order through our simple ordering page.</p>
    </div>
    <a class="btn banner-btn" href="r88_order.php">Start an order <span aria-hidden="true">↗</span></a>