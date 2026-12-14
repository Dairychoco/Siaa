<?php
$requireAuth = true;
require_once __DIR__ . '/r88_bootstrap.php';
$profileName = trim((string) ($_SESSION['user_name'] ?? $_SESSION['name'] ?? $_SESSION['username'] ?? 'Customer'));
$profileEmail = trim((string) ($_SESSION['email'] ?? $_SESSION['user_email'] ?? $_SESSION['userEmail'] ?? 'Not added yet'));
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($siteName) ?> · Profile</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="profile.css"><link rel="stylesheet" href="profile-menu.css">
</head>
<body>
<header class="site-header">
  <a class="brand" href="r88_home.php"><img src="logo.png" alt="<?= e($siteName) ?>"></a>
  <nav class="site-nav" aria-label="Main navigation"><a href="r88_home.php">Home</a><a href="r88_products.php">Products</a><a href="r88_order.php">Orders</a></nav>
  <?php require __DIR__ . '/profile_menu.php'; ?>
  <form class="logout-form" method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf'] ?? '') ?>"><button class="logout-btn" type="submit">Logout</button></form>
</header>
<main class="profile-shell"><span class="eyebrow">Your R88 Trading account</span><h1>Profile</h1><p class="intro">Your account email is used automatically when you place an order.</p><section class="profile-card"><div class="profile-avatar"><?= e(strtoupper(substr($profileName, 0, 1))) ?></div><div class="profile-details"><div><span class="field-label">Name</span><strong><?= e($profileName) ?></strong></div><div><span class="field-label">Email</span><strong><?= e($profileEmail) ?></strong></div><div><span class="field-label">Account</span><strong>Customer</strong></div></div></section><a class="profile-order" href="r88_order.php">Go to order page</a></main><footer><?= e($siteName) ?> <span>·</span> Construction materials made easier to source.</footer>
</body></html>
