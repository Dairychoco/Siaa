<?php
require_once __DIR__ . '/r88_bootstrap.php';

// Promotional image slots — replace image paths, titles, and captions anytime
$promotions = [
    [
        'tag'     => '01 / PROMOTION',
        'image'   => 'pictureSiaa2.jpg', // Replace with promo banner 1
        'alt'     => 'Roofing sheets and structural steel trusses promotion',
        'title'   => 'Long-Span Roofing Supply',
        'caption' => 'Bulk project pricing and custom-cut lengths on rib-type, corrugated, and tile-span roofing sheets.',
    ],
    [
        'tag'     => '02 / PROMOTION',
        'image'   => 'pictureSiaa.jpg', // Replace with promo banner 2
        'alt'     => 'Architectural glass panels and window frames promotion',
        'title'   => 'Architectural Glass & Windows',
        'caption' => 'Clear, tinted, and tempered safety glass panels prepared to your residential or commercial dimensions.',
    ],
    [
        'tag'     => '03 / PROMOTION',
        'image'   => 'pictureSiaa3.jpg', // Replace with promo banner 3
        'alt'     => 'Aluminum profiles and framing systems promotion',
        'title'   => 'Aluminum Framing Systems',
        'caption' => 'Powder-coated and anodized aluminum profiles, tracks, and structural sections ready for fast dispatch.',
    ],
];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#171b1e">
<title><?= e($siteName) ?> · About Us</title>
<link rel="icon" type="image/png" href="favicon.png?v=2">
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
  <a class="brand" href="landingpage.php" aria-label="<?= e($siteName) ?> landing page">
    <img src="logo.png" alt="<?= e($siteName) ?>">
  </a>
  <nav class="site-nav" aria-label="Main navigation">
    <a href="r88_home.php">Home</a>
    <a href="r88_products.php">Products</a>
    <a href="r88_projects.php">Projects</a>
    <a class="active" href="r88_about.php">About</a>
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
        <span class="eyebrow"><span class="eyebrow-line"></span> R88 Trading <span class="eyebrow-dot">/</span> About Us</span>
        <h1>Management<br><span>Philosophy.</span></h1>
        <p>Built on dependable construction supply, responsive service, and long-term partnerships with builders, contractors, and homeowners.</p>
      </div>
      <div class="hero-quote">
        <strong>OUR POLICY</strong>
        <p>&ldquo;Customer satisfaction is our policy.&rdquo;</p>
        <div style="margin-top:14px;padding-top:12px;border-top:1px solid rgba(255,255,255,.14);font-size:12.5px;line-height:1.5;color:#d6d4cc;">
          <strong style="display:block;font-size:10px;letter-spacing:.14em;color:#edc77f;margin-bottom:4px;">MAIN BRANCH</strong>
          Blk 157 Lot 40, Felix Ave., Karangalan Village, Cainta, Rizal
        </div>
      </div>
    </div>
  </section>

  <!-- Management Philosophy, Mission & Vision (from company profile) -->
  <section class="about-section" id="philosophy">
    <div class="section-heading">
      <div>
        <span class="section-kicker"><span class="eyebrow-line"></span> WHO WE ARE</span>
        <h2>Guided by <span>performance.</span></h2>
      </div>
    </div>

    <article class="philosophy-lead">
      <span class="pillar-tag">01 / CLIENT SATISFACTION</span>
      <h3>Client Satisfaction</h3>
      <p>
        The guiding word for <strong>R88 Trading</strong> is performance. Rendering performance is ultimately measured by the satisfaction of our clients. Our company is committed to superior performance above experience—at <strong>R88 Trading</strong>, we care for every client project from initial concept to completion.
      </p>
    </article>

    <div class="pillar-grid">
      <article class="pillar-card">
        <span class="pillar-tag">02 / MISSION</span>
        <h3>Our Mission</h3>
        <ul class="mission-list">
          <li>
            <span class="mission-num">01</span>
            <span>To strive for service excellence in the pursuit of customer satisfaction and goodwill.</span>
          </li>
          <li>
            <span class="mission-num">02</span>
            <span>To provide services with the highest degree of professionalism.</span>
          </li>
          <li>
            <span class="mission-num">03</span>
            <span>To align all projects to guidelines defined in equitable and sustained development programs.</span>
          </li>
        </ul>
      </article>

      <article class="pillar-card">
        <span class="pillar-tag">03 / VISION</span>
        <h3>Our Vision</h3>
        <p>
          We are committed to giving our clients fast and quality service because we always aim for a long-term business partnership with our clients through our works and services.
        </p>
        <div class="vision-policy">
          <span>Customer satisfaction is our policy.</span>
        </div>
      </article>
    </div>
  </section>

  <!-- Promotions & Featured Highlights (3 Picture Slots) -->
  <section class="about-section" id="promotions">
    <div class="section-heading">
      <div>
        <span class="section-kicker"><span class="eyebrow-line"></span> PROMOTIONS &amp; HIGHLIGHTS</span>
        <h2>Featured <span>Offers.</span></h2>
      </div>
    </div>

    <div class="promo-grid">
      <?php foreach ($promotions as $promo): ?>
        <article class="promo-card">
          <div class="promo-media">
            <img src="<?= e($promo['image']) ?>" alt="<?= e($promo['alt']) ?>" loading="lazy">
            <span class="promo-badge"><?= e($promo['tag']) ?></span>
          </div>
          <div class="promo-body">
            <h3><?= e($promo['title']) ?></h3>
            <p><?= e($promo['caption']) ?></p>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="about-cta">
    <div>
      <span class="eyebrow" style="color:var(--gold-light);"><span class="eyebrow-line"></span> WORK WITH US</span>
      <h2>Planning a project?<br><span>Talk to R88 Trading today.</span></h2>
      <p>Reach out via Email or SMS for product quotations, bulk availability, or custom cut sizes.</p>
    </div>
    <div class="cta-actions">
      <a class="btn primary" href="r88_contact.php">Contact Us <span aria-hidden="true">↗</span></a>
      <a class="btn ghost" href="r88_products.php">Browse Products</a>
    </div>
  </section>
</main>

<?php require __DIR__ . '/site_footer.php'; ?>
<?php require __DIR__ . '/auth_modal.php'; ?>
</body>
</html>
