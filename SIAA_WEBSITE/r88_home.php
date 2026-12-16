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
<link rel="icon" type="image/png" href="favicon.png?v=2">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="r88_home.css?v=<?= filemtime(__DIR__ . '/r88_home.css') ?>">
<link rel="stylesheet" href="profile-menu.css?v=<?= filemtime(__DIR__ . '/profile-menu.css') ?>">
<link rel="stylesheet" href="auth_modal.css?v=<?= filemtime(__DIR__ . '/auth_modal.css') ?>">
<link rel="stylesheet" href="site_footer.css?v=<?= filemtime(__DIR__ . '/site_footer.css') ?>">
</head>
<body>

<header class="site-header">
  <a class="brand" href="landingpage.php" aria-label="<?= e($siteName) ?> landing page">
    <img src="logo.png" alt="<?= e($siteName) ?>">
  </a>
  <nav class="site-nav" aria-label="Main navigation">
    <a class="active" href="r88_home.php">Home</a>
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

<main class="home-page">
  <section class="hero">
    <div class="hero-image" aria-hidden="true">
      <div class="hero-track">
        <div class="hero-slide slide-roof"></div>
        <div class="hero-slide slide-glass"></div>
        <div class="hero-slide slide-aluminum"></div>
        <div class="hero-slide slide-roof" aria-hidden="true"></div>
      </div>
    </div>
    <div class="hero-grid" aria-hidden="true"></div>
    <div class="hero-copy">
      <span class="eyebrow">
        <span class="eyebrow-line"></span> R88 Trading
      </span>
      <h1>Materials made<br><span>easier to source.</span></h1>
      <p>Direct supply of durable roofing sheets, tempered glass, and structural aluminum frames built for residential and commercial projects.</p>
      <div class="actions">
        <a class="btn primary" href="r88_products.php">Explore Products <span aria-hidden="true">↗</span></a>
        <a class="btn ghost" href="r88_projects.php">View Projects <span aria-hidden="true">↗</span></a>
      </div>
      <div class="hero-note">
        <span class="note-mark">R88</span>
        <div>
          <strong>ROOFING · GLASS · ALUMINUM</strong><br>
          Real-time warehouse stock &amp; direct online ordering
        </div>
      </div>
    </div>
    <div class="hero-dots" aria-label="Hero background slides">
      <button type="button" class="hero-dot is-active" data-slide="0" aria-label="Roofing Systems"></button>
      <button type="button" class="hero-dot" data-slide="1" aria-label="Architectural Glass"></button>
      <button type="button" class="hero-dot" data-slide="2" aria-label="Aluminum Profiles"></button>
    </div>
    <span class="hero-side-label" aria-hidden="true">ARCHITECTURAL SUPPLY · EST. R88</span>
  </section>
  <script>
    (function () {
      const track = document.querySelector('.hero .hero-track');
      const dots = document.querySelectorAll('.hero .hero-dot');
      const total = dots.length;
      if (!track || total < 2) return;
      let idx = 0;
      let timer = null;
      let sliding = false;

      function updateDots(n) {
        const active = ((n % total) + total) % total;
        dots.forEach((d, i) => d.classList.toggle('is-active', i === active));
      }

      function goTo(n, instant) {
        idx = n;
        track.style.transition = instant ? 'none' : 'transform 1.15s cubic-bezier(0.22, 1, 0.36, 1)';
        track.style.transform = 'translateX(-' + (idx * 100) + '%)';
        updateDots(idx);
      }

      track.addEventListener('transitionend', () => {
        sliding = false;
        if (idx >= total) {
          goTo(0, true);
        }
      });

      function next() {
        if (sliding) return;
        sliding = true;
        goTo(idx + 1, false);
      }

      function start() {
        clearInterval(timer);
        timer = setInterval(next, 5500);
      }

      dots.forEach((d, n) => d.addEventListener('click', () => {
        sliding = false;
        goTo(n, false);
        start();
      }));

      start();
    })();
  </script>

  <section class="intro-strip" aria-label="Service highlights">
    <div>
      <span class="strip-number">01</span>
      <div>
        <strong>Direct Warehouse Stock</strong>
        <small>Updated inventory quantities</small>
      </div>
    </div>
    <div>
      <span class="strip-number">02</span>
      <div>
        <strong>Custom Cut &amp; Sizes</strong>
        <small>Built to project dimensions</small>
      </div>
    </div>
    <div>
      <span class="strip-number">03</span>
      <div>
        <strong>Fast Order Processing</strong>
        <small>Streamlined online requests</small>
      </div>
    </div>
    <p>Everything you need from structural framing to exterior finishing in one catalogue.</p>
  </section>

  <section class="categories-section">
    <div class="section-heading">
      <div>
        <span class="section-kicker"><span class="eyebrow-line"></span> CORE MATERIALS</span>
        <h2>Browse by <span>Trade Category.</span></h2>
      </div>
    </div>

    <div class="home-cards">
      <a class="home-card roof" href="r88_products.php?category=Roof">
        <span class="card-number">01 / ROOFING</span>
        <div class="card-icon" aria-hidden="true">⌂</div>
        <span class="card-content">
          <span class="card-title">Roofing Systems</span>
          <span class="card-description">Long-span rib-type sheets, corrugated panels, ridge rolls, and weather-resistant flashings.</span>
        </span>
        <span class="card-link">BROWSE ROOFING <span>↗</span></span>
      </a>

      <a class="home-card glass" href="r88_products.php?category=Glass">
        <span class="card-number">02 / GLASS</span>
        <div class="card-icon" aria-hidden="true">◫</div>
        <span class="card-content">
          <span class="card-title">Architectural Glass</span>
          <span class="card-description">Clear, tinted, reflective, and tempered safety glass panels cut for windows and storefronts.</span>
        </span>
        <span class="card-link">BROWSE GLASS <span>↗</span></span>
      </a>

      <a class="home-card aluminum" href="r88_products.php?category=Aluminum">
        <span class="card-number">03 / ALUMINUM</span>
        <div class="card-icon" aria-hidden="true">⊞</div>
        <span class="card-content">
          <span class="card-title">Aluminum Profiles</span>
          <span class="card-description">Powder-coated and anodized window sections, tubular bars, angles, and sliding tracks.</span>
        </span>
        <span class="card-link">BROWSE ALUMINUM <span>↗</span></span>
      </a>
    </div>
  </section>

  <section class="order-banner">
    <div class="banner-mark" aria-hidden="true">R88<span>.</span></div>
    <div class="banner-copy">
      <span class="section-kicker">READY TO BUILD</span>
      <h2>Have your material list?<br><span>Submit your order online.</span></h2>
    </div>
    <?php if ($loggedIn): ?>
      <a class="btn primary banner-btn" href="r88_order.php">Place an Order <span aria-hidden="true">↗</span></a>
    <?php else: ?>
      <button type="button" class="btn primary banner-btn" data-auth-open="login" data-auth-next="r88_order.php" data-auth-reason="Sign in or create an account to place an order.">Place an Order <span aria-hidden="true">↗</span></button>
    <?php endif; ?>
  </section>
</main>

<?php require __DIR__ . '/site_footer.php'; ?>

<?php require __DIR__ . '/auth_modal.php'; ?>
</body>
</html>