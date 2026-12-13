<?php
require_once __DIR__ . '/r88_bootstrap.php';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($siteName) ?> · Home</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="r88_home.css"><link rel="stylesheet" href="profile-menu.css">
</head>
<body>
<header class="site-header">
  <a class="brand" href="r88_home.php"><img src="logo.png" alt="<?= e($siteName) ?>"></a>
  <nav class="site-nav" aria-label="Main navigation">
    <a href="r88_home.php">Home</a><a href="r88_products.php">Products</a><a href="r88_order.php">Orders</a>
  </nav>
  <?php require __DIR__ . '/profile_menu.php'; ?>
  <form class="logout-form" method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf'] ?? '') ?>"><button class="logout-btn" type="submit">Logout</button></form>
</header>
<main class="home-page">
<section class="hero"><div class="hero-image"></div><div class="hero-copy"><span class="eyebrow">R88 Trading · Construction Materials</span><h1>Build better with materials you can rely on.</h1><p>Shop roofing, glass, and aluminum products in one simple place. Check available sizes and send your order in minutes.</p><div class="actions"><a class="btn primary" href="r88_order.php">Start an order</a><a class="btn ghost" href="r88_products.php">Browse products</a></div></div></section>
<section class="home-cards">
  <button class="home-card roof" type="button" onclick="openProductModal('Roof')"><span class="card-icon">⌂</span><h2>Roofing Materials</h2><p>Sheets, panels, accessories, and available sizes.</p></button>
  <button class="home-card glass" type="button" onclick="openProductModal('Glass')"><span class="card-icon">▣</span><h2>Glass Products</h2><p>Clear, tinted, tempered, laminated, and mirror glass.</p></button>
  <button class="home-card aluminum" type="button" onclick="openProductModal('Aluminum')"><span class="card-icon">△</span><h2>Aluminum Supplies</h2><p>Frames, panels, tubes, bars, sheets, and more.</p></button>
</section>
</main>
<div class="product-modal" id="productModal" hidden><div class="modal-backdrop" onclick="closeProductModal()"></div><section class="modal-panel" role="dialog" aria-modal="true" aria-label="Product details"><button class="modal-close" type="button" onclick="closeProductModal()">&times;</button><?php foreach (['Roof','Glass','Aluminum'] as $cat): ?><div class="modal-content" data-category="<?= e($cat) ?>" hidden><span class="eyebrow">Available products</span><h2><?= e($cat) ?> materials</h2><div class="modal-grid"><?php foreach (($catalog[$cat] ?? []) as $item): ?><article><span class="swatch" style="background:linear-gradient(135deg,<?= e($item[2]) ?>,<?= e($item[3]) ?>)"></span><div><h3><?= e($item[0]) ?></h3><p><?= e($item[1]) ?></p></div></article><?php endforeach; ?></div><a class="btn primary" href="r88_order.php">Order <?= e($cat) ?> products</a></div><?php endforeach; ?></section></div>
<script src="r88_home.js"></script>

<footer><?= e($siteName) ?> <span>·</span> Construction materials made easier to source.</footer>
</body></html>
