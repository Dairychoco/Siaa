<?php
require_once __DIR__ . '/r88_bootstrap.php';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($siteName) ?> · Products</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="products.css"><link rel="stylesheet" href="profile-menu.css">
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
<main class="page-shell"><div class="page-heading"><div><span class="eyebrow">R88 Trading catalogue</span><h1>Products</h1><p>Browse available construction materials by category.</p></div><input id="productSearch" type="search" placeholder="Search products or SKUs" aria-label="Search products or SKUs"></div><div class="category-tabs" role="tablist"><?php foreach ($catalog as $cat => $types): ?><button type="button" data-category="<?= e($cat) ?>" onclick="showCategory('<?= e($cat) ?>')"><?= e($cat) ?></button><?php endforeach; ?></div><p id="empty" class="empty" hidden>No matching products found.</p><?php foreach ($catalog as $cat => $types): ?><section class="category" data-category="<?= e($cat) ?>" hidden><div class="product-grid"><?php foreach ($types as $t): ?><article class="product-card" data-search="<?= e(strtolower($t[0].' '.$t[1].' '.($t[4] ?? ''))) ?>"><span class="swatch" style="background:linear-gradient(135deg,<?= e($t[2]) ?>,<?= e($t[3]) ?>)"></span><h2><?= e($t[0]) ?></h2><p><?= e($t[1]) ?></p></article><?php endforeach; ?></div></section><?php endforeach; ?></main><script src="products.js"></script>

<footer><?= e($siteName) ?> <span>·</span> Construction materials made easier to source.</footer>
</body></html>
