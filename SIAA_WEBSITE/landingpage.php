<?php
session_start();
$loggedIn = !empty($_SESSION['user_id']);
$entry    = $loggedIn ? "homedb.php" : "loginPage.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>R88 Trading — Inventory &amp; Ordering</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="landingPage.css">
</head>
<body>

<header>
  <a class="logo" href="landingPage.php" aria-label="R88 Trading - Home"><img src="logo.png" alt="R88 Trading"></a>
  <nav aria-label="Main">
    <a href="#products">Products</a>
    <a href="#features">Features</a>
    <a href="#contact">Contact</a>
  </nav>
  <div class="right">
    <?php if ($loggedIn): ?>
    <a class="btn ghost" href="logout.php">Log Out</a>
    <?php else: ?>
    <a class="btn ghost" href="loginPage.php" id="loginBtn">Log In</a>
    <?php endif; ?>
    <a class="btn p" href="homedb.php">Get Started</a>
  </div>
</header>

<main>
  <section class="hero">
    <div class="dark">
      <p class="eyebrow">R88 Trading</p>
      <h1>Quality roofing, glass and aluminum for your <span>next project</span></h1>
   <p class = "lead">R88 Trading supplies, fabricates and installs the materials, and invites people to log in for live stock or reach the team.</p>
      <div class="btns">
        <a class="btn s" href="#features">See How It Works</a>
      </div>
    </div>
    <div class="cards" id="slideshow" aria-label="Our products">
      <figure class="slide" data-pos="2"><img src="pictureSiaa2.jpg" alt="Steel roof trusses against the sky"><figcaption>Roof</figcaption></figure>
      <figure class="slide" data-pos="0"><img src="pictureSiaa.jpg" alt="Black aluminum-framed awning windows with glass panes"><figcaption>Glass</figcaption></figure>
      <figure class="slide" data-pos="1"><img src="pictureSiaa3.jpg" alt="Building facade with aluminum frames and railings"><figcaption>Aluminum</figcaption></figure>
      <div class="dots" role="tablist" aria-label="Choose product"></div>
    </div>
    </section>

  <section class="features" id="features">
    <div class="feat"><span class="ic" style="background:#d4e8dd"><svg viewBox="0 0 24 24"><path d="M12 3l8 4.5v9L12 21l-8-4.5v-9z"/><path d="M4 7.5l8 4.5 8-4.5M12 12v9"/></svg></span><h3>Inventory Management</h3><p>Track stock levels, manage product availability, and avoid stockouts.</p></div>
    <div class="feat"><span class="ic" style="background:#f6e5cf"><svg viewBox="0 0 24 24"><path d="M3 4h2.5l2.2 10.5h9.6L19.5 8H6.2"/><circle cx="9" cy="19" r="1.3"/><circle cx="16.5" cy="19" r="1.3"/></svg></span><h3>Online Ordering</h3><p>Process customer orders quickly and easily, anytime, anywhere.</p></div>
    <div class="feat"><span class="ic" style="background:#dcdcf5"><svg viewBox="0 0 24 24"><path d="M6 16V11a6 6 0 1112 0v5l1.5 2h-15z"/><path d="M10 21h4"/></svg></span><h3>Email &amp; SMS Notifications</h3><p>Get instant updates for orders, stock changes, and important system alerts.</p></div>
    <div class="feat"><span class="ic" style="background:#d4e8dd"><svg viewBox="0 0 24 24"><rect x="4" y="12" width="4" height="8"/><rect x="10" y="4" width="4" height="16"/><rect x="16" y="9" width="4" height="11"/></svg></span><h3>Reports &amp; Analytics</h3><p>Make better decisions with real-time sales, inventory, and business insights.</p></div>
  </section>

  <section class="products" id="products">
    <h2>What we stock</h2>
    <p class="sub">Log in to see live stock levels and place an order.</p>
    <div class="grid">
      <a class="tile t1" href="<?= $entry ?>"><span>Roof</span></a>
      <a class="tile t2" href="<?= $entry ?>"><span>Glass</span></a>
      <a class="tile t3" href="<?= $entry ?>"><span>Aluminum</span></a>
    </div>
  </section>

  <section class="cta" id="contact">
    <h2>Ready to order or check your stock?</h2>
    <p>Sign in to your R88 Trading account, or create one in under a minute.</p>
    <a class="btn p" href="<?= $entry ?>"><?= $loggedIn ? "Go to Dashboard" : "Log In" ?></a>
  </section>
</main>

<footer>R88 Trading — Better Stock Control. Faster Operations. Happier Customers.</footer>

<script src="landing.js"></script>
</body>
</html>