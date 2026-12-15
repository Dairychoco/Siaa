<?php
require_once __DIR__ . '/r88_bootstrap.php';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#171b1e">
<title><?= e($siteName) ?> · Privacy Policy</title>
<link rel="icon" type="image/svg+xml" href="favicon.svg">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="r88_about.css?v=<?= filemtime(__DIR__ . '/r88_about.css') ?>">
<link rel="stylesheet" href="profile-menu.css?v=<?= filemtime(__DIR__ . '/profile-menu.css') ?>">
<link rel="stylesheet" href="auth_modal.css?v=<?= filemtime(__DIR__ . '/auth_modal.css') ?>">
<link rel="stylesheet" href="site_footer.css?v=<?= filemtime(__DIR__ . '/site_footer.css') ?>">
</head>
<body>

<header class="site-header">
  <a class="brand" href="r88_home.php" aria-label="<?= e($siteName) ?> home">
    <img src="logo.png" alt="<?= e($siteName) ?>">
  </a>
  <nav class="site-nav" aria-label="Main navigation">
    <a href="r88_home.php">Home</a>
    <a href="r88_products.php">Products</a>
    <a href="r88_projects.php">Projects</a>
    <a href="r88_about.php">About</a>
    <a href="r88_contact.php">Contact</a>
    <?php if ($loggedIn): ?>
      <a href="r88_order.php">Order</a>
    <?php else: ?>
      <a href="r88_order.php" data-auth-open="login" data-auth-next="r88_order.php" data-auth-reason="Sign in or create an account to place an order.">Order</a>
    <?php endif; ?>
  </nav>
  <?php require __DIR__ . '/r88_header_actions.php'; ?>
</header>

<main class="about-page">
  <section class="about-hero">
    <div class="hero-grid" aria-hidden="true"></div>
    <div class="about-hero-inner">
      <div>
        <span class="eyebrow"><span class="eyebrow-line"></span> R88 Trading <span class="eyebrow-dot">/</span> Legal</span>
        <h1>Privacy<br><span>Policy.</span></h1>
        <p>How R88 Trading collects, uses, and safeguards your account, order, and contact information.</p>
      </div>
      <div class="hero-quote">
        <strong>EFFECTIVE DATE</strong>
        <p>Updated <?= date('F Y') ?></p>
      </div>
    </div>
  </section>

  <section class="about-section" style="padding-bottom:84px;">
    <article class="philosophy-lead">
      <span class="pillar-tag">01 / INFORMATION WE COLLECT</span>
      <h3>Account, Order &amp; Inquiry Data</h3>
      <p>
        When you create an account, place an order, or send an inquiry through R88 Trading, we collect only the details necessary to serve your request: your email address, full name, mobile number (for SMS replies or delivery coordination), delivery address, and ordered material specifications.
      </p>
    </article>

    <div class="pillar-grid">
      <article class="pillar-card">
        <span class="pillar-tag">02 / HOW WE USE YOUR DATA</span>
        <h3>Order Fulfillment &amp; Support</h3>
        <ul class="mission-list">
          <li><span class="mission-num">01</span><span>Reserve warehouse stock and process your roofing, glass, aluminum, and stainless steel orders.</span></li>
          <li><span class="mission-num">02</span><span>Send order confirmations, quotations, and delivery updates via your chosen Email or SMS channel.</span></li>
          <li><span class="mission-num">03</span><span>Prevent spam, duplicate floods, and unauthorized account access using session and rate-limit safeguards.</span></li>
        </ul>
      </article>

      <article class="pillar-card">
        <span class="pillar-tag">03 / SECURITY &amp; RETENTION</span>
        <h3>Protecting Your Account</h3>
        <p>
          Account passwords are stored using strong one-way cryptographic hashing (`password_hash`), forms are protected with CSRF tokens, and we never sell or rent customer contact details to third parties.
        </p>
        <div class="vision-policy">
          <span>Questions? Email R88Trading@gmail.com or use our Contact Us page.</span>
        </div>
      </article>
    </div>
  </section>
</main>

<?php require __DIR__ . '/site_footer.php'; ?>
<?php require __DIR__ . '/auth_modal.php'; ?>
</body>
</html>
