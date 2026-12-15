<?php
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

function landingEsc($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirectTargetForRole(?string $role, string $nextPage = ''): string {
    $allowedNext = ['r88_home.php', 'r88_products.php', 'r88_projects.php', 'r88_about.php', 'r88_contact.php', 'r88_order.php', 'r88_profile.php'];
    if ($nextPage !== '' && in_array($nextPage, $allowedNext, true)) {
        return $nextPage;
    }
    return 'r88_home.php';
}

$isAjax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest');

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$loggedIn = !empty($_SESSION['user_id']);
$currentRole = $loggedIn && $pdo ? refreshRole($pdo) : null;
if ($loggedIn && $currentRole === null && $pdo) {
    $loggedIn = false;
}
$dashboardUrl = $loggedIn ? redirectTargetForRole($currentRole ?? ($_SESSION['role'] ?? 'user')) : 'r88_home.php';

$authError = '';
$authMode  = 'login';
$authEmail = '';
$authNext  = '';
$openModalOnLoad = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['auth_action'])) {
    $authMode     = (($_POST['mode'] ?? 'login') === 'register') ? 'register' : 'login';
    $authUsername = trim((string)($_POST['username'] ?? ''));
    $authEmail    = trim((string)($_POST['email'] ?? ''));
    $authNext     = trim((string)($_POST['next'] ?? ''));
    $password     = (string)($_POST['password'] ?? '');

    if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        $authError = 'Invalid request. Please refresh and try again.';
    } elseif (!$pdo) {
        $authError = 'Database connection is currently unavailable.';
    } elseif (!filter_var($authEmail, FILTER_VALIDATE_EMAIL)) {
        $authError = 'Please enter a valid email address.';
    } elseif ($authMode === 'register') {
        $regAttempts = array_values(array_filter((array)($_SESSION['reg_attempts'] ?? []), fn($t) => (time() - (int)$t) < 900));
        $_SESSION['reg_attempts'] = $regAttempts;
        if (count($regAttempts) >= 3) {
            $authError = 'Too many registration attempts. Please wait a few minutes before creating another account.';
        } elseif ($authUsername === '') {
            $authUsername = preg_replace('/[^A-Za-z0-9._-]/', '', explode('@', $authEmail)[0]);
            if (strlen($authUsername) < 3) $authUsername = 'user' . random_int(100, 999);
        }
        if ($authError === '' && !preg_match('/^[A-Za-z0-9._-]{3,30}$/', $authUsername)) {
            $authError = 'Username must be 3–30 characters (letters, numbers, ., _, -).';
        } elseif (
            strlen($password) < 8
            || !preg_match('/[A-Z]/', $password)
            || !preg_match('/[a-z]/', $password)
            || !preg_match('/[0-9]/', $password)
            || !preg_match('/[^A-Za-z0-9]/', $password)
        ) {
            $authError = 'Password must be 8+ characters with uppercase, lowercase, a number, and a special character.';
        } else {
            try {
                $stmt = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = LOWER(?) OR LOWER(username) = LOWER(?) LIMIT 1');
                $stmt->execute([$authEmail, $authUsername]);
                if ($stmt->fetch()) {
                    $authError = 'An account with that email or username already exists.';
                } else {
                    $stmt = $pdo->prepare('INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)');
                    $stmt->execute([$authUsername, $authEmail, password_hash($password, PASSWORD_DEFAULT)]);
                    $newId = (int)$pdo->lastInsertId();
                    $_SESSION['reg_attempts'][] = time();
                    session_regenerate_id(true);
                    $_SESSION['user_id']  = $newId;
                    $_SESSION['username'] = $authUsername;
                    $_SESSION['email']    = $authEmail;
                    $role = refreshRole($pdo) ?? 'user';
                    $target = redirectTargetForRole($role, $authNext);

                    if ($isAjax) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['ok' => true, 'redirect' => $target]);
                        exit;
                    }
                    header('Location: ' . $target);
                    exit;
                }
            } catch (PDOException $e) {
                $authError = 'Unable to create your account right now. Please try again.';
            }
        }
    } else {
        // Brute-force protection: max 5 failed login attempts per 5 minutes
        $failTs = array_values(array_filter((array)($_SESSION['login_fails'] ?? []), fn($t) => (time() - (int)$t) < 300));
        $_SESSION['login_fails'] = $failTs;
        if (count($failTs) >= 5) {
            $waitSec = max(1, 300 - (time() - (int)$failTs[0]));
            $authError = "Too many failed login attempts. Please wait {$waitSec} seconds before trying again.";
        } else {
        try {
            $stmt = $pdo->prepare('SELECT id, username, password_hash, role FROM users WHERE email = ?');
            $stmt->execute([$authEmail]);
            $user = $stmt->fetch();
            if ($user && password_verify($password, $user['password_hash'])) {
                unset($_SESSION['login_fails']);
                session_regenerate_id(true);
                if (!empty($_POST['remember'])) {
                    setcookie(session_name(), session_id(), [
                        'expires'  => time() + 60 * 60 * 24 * 30,
                        'path'     => '/',
                        'httponly' => true,
                        'samesite' => 'Lax',
                    ]);
                }
                $_SESSION['user_id']  = (int)$user['id'];
                $_SESSION['username'] = (string)($user['username'] ?? '');
                $_SESSION['email']    = $authEmail;
                $_SESSION['role']     = $user['role'] ?? 'user';
                $target = redirectTargetForRole($_SESSION['role'], $authNext);

                if ($isAjax) {
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['ok' => true, 'redirect' => $target]);
                    exit;
                }
                header('Location: ' . $target);
                exit;
            }
            $_SESSION['login_fails'][] = time();
            $authError = 'Incorrect email or password.';
        } catch (PDOException $e) {
            $authError = 'Unable to sign in right now. Please try again.';
        }
        }
    }

    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => $authError, 'mode' => $authMode]);
        exit;
    }

    $openModalOnLoad = true;
}

$isAdmin     = $loggedIn && ($currentRole === 'admin');
$productsUrl = $isAdmin ? 'inventory.php' : 'r88_products.php';
$projectsUrl = 'r88_projects.php';
$orderUrl    = $isAdmin ? 'order.php' : 'r88_order.php';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#171b1e">
<title>R88 Trading · Construction Supply &amp; Ordering</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="landingPage.css?v=<?= filemtime(__DIR__ . '/landingPage.css') ?>">
<link rel="stylesheet" href="profile-menu.css?v=<?= filemtime(__DIR__ . '/profile-menu.css') ?>">
<link rel="stylesheet" href="auth_modal.css?v=<?= filemtime(__DIR__ . '/auth_modal.css') ?>">
<link rel="stylesheet" href="site_footer.css?v=<?= filemtime(__DIR__ . '/site_footer.css') ?>">
</head>
<body>

<header class="site-header">
  <a class="brand" href="landingpage.php" aria-label="R88 Trading - Home">
    <img src="logo.png" alt="R88 Trading">
  </a>
  <nav class="site-nav" aria-label="Main navigation">
    <a href="#highlights">Overview</a>
    <a href="<?= landingEsc($productsUrl) ?>">Products</a>
    <a href="<?= landingEsc($projectsUrl) ?>">Projects</a>
    <a href="r88_about.php">About</a>
    <a href="r88_contact.php">Contact</a>
    <?php if ($loggedIn): ?>
      <a href="<?= landingEsc($orderUrl) ?>">Order</a>
    <?php else: ?>
      <a href="<?= landingEsc($orderUrl) ?>" data-auth-open="login" data-auth-next="r88_order.php" data-auth-reason="Sign in or create an account to place an order.">Order</a>
    <?php endif; ?>
  </nav>
  <?php
    if ($loggedIn):
      if (!function_exists('e')) {
          function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
      }
      require __DIR__ . '/r88_header_actions.php';
    else:
  ?>
  <div class="header-actions">
    <button type="button" class="btn header-ghost" id="loginBtn" data-auth-open="login">Log In</button>
    <button type="button" class="btn header-primary" id="registerBtn" data-auth-open="register">Create Account</button>
  </div>
  <?php endif; ?>
</header>

<main class="home-page">
  <section class="hero">
    <div class="hero-image" aria-hidden="true"></div>
    <div class="hero-grid" aria-hidden="true"></div>
    <div class="hero-copy">
      <span class="eyebrow">
        <span class="eyebrow-line"></span> R88 Trading
      </span>
      <h1>Materials made<br><span>easier to source.</span></h1>
      <p>Direct supply of durable roofing sheets, architectural glass, and structural aluminum frames—backed by real-time warehouse stock and online ordering.</p>
      <div class="actions">
        <a class="btn primary" href="<?= landingEsc($productsUrl) ?>">Explore Products <span aria-hidden="true">↗</span></a>
        <a class="btn ghost" href="<?= landingEsc($projectsUrl) ?>">View Projects <span aria-hidden="true">↗</span></a>
      </div>
      <div class="hero-note">
        <span class="note-mark">R88</span>
        <div>
          <strong>ROOFING · GLASS · ALUMINUM</strong><br>
          Real-time warehouse stock &amp; direct online ordering
        </div>
      </div>
    </div>
    <span class="hero-side-label" aria-hidden="true">ARCHITECTURAL SUPPLY · EST. R88</span>
  </section>

  <section class="intro-strip" id="highlights" aria-label="Service highlights">
    <div>
      <span class="strip-number">01</span>
      <div>
        <strong>Direct Warehouse Stock</strong>
        <small>Live inventory quantities</small>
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

  <section class="categories-section" id="products">
    <div class="section-heading">
      <div>
        <span class="section-kicker"><span class="eyebrow-line"></span> CORE MATERIALS</span>
        <h2>What we <span>stock.</span></h2>
      </div>
    </div>

    <div class="home-cards">
      <a class="home-card roof" href="<?= landingEsc($productsUrl) ?>">
        <div class="card-media">
          <img src="pictureSiaa2.jpg" alt="Steel roof trusses against the sky">
          <span class="card-number">01 / ROOFING</span>
        </div>
        <span class="card-content">
          <span class="card-title">Roofing Systems</span>
          <span class="card-description">Long-span rib-type sheets, corrugated panels, ridge rolls, and weather-resistant flashings.</span>
        </span>
        <span class="card-link">BROWSE ROOFING <span>↗</span></span>
      </a>

      <a class="home-card glass" href="<?= landingEsc($productsUrl) ?>">
        <div class="card-media">
          <img src="pictureSiaa.jpg" alt="Black aluminum-framed awning windows with glass panes">
          <span class="card-number">02 / GLASS</span>
        </div>
        <span class="card-content">
          <span class="card-title">Architectural Glass</span>
          <span class="card-description">Clear, tinted, reflective, and tempered safety glass panels cut for windows and storefronts.</span>
        </span>
        <span class="card-link">BROWSE GLASS <span>↗</span></span>
      </a>

      <a class="home-card aluminum" href="<?= landingEsc($productsUrl) ?>">
        <div class="card-media">
          <img src="pictureSiaa3.jpg" alt="Building facade with aluminum frames and railings">
          <span class="card-number">03 / ALUMINUM</span>
        </div>
        <span class="card-content">
          <span class="card-title">Aluminum Profiles</span>
          <span class="card-description">Powder-coated and anodized window sections, tubular bars, angles, and sliding tracks.</span>
        </span>
        <span class="card-link">BROWSE ALUMINUM <span>↗</span></span>
      </a>
    </div>
  </section>

  <section class="features-section" id="features">
    <div class="section-heading">
      <div>
        <span class="section-kicker"><span class="eyebrow-line"></span> PLATFORM CAPABILITIES</span>
        <h2>Built for <span>faster operations.</span></h2>
      </div>
    </div>

    <div class="features-grid">
      <div class="feature-card">
        <div class="feature-top">
          <span class="feature-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M12 3l8 4.5v9L12 21l-8-4.5v-9z"/><path d="M4 7.5l8 4.5 8-4.5M12 12v9"/></svg>
          </span>
          <span class="feature-num">01</span>
        </div>
        <h3>Inventory Management</h3>
        <p>Track stock levels, manage product availability, and avoid costly project stockouts.</p>
      </div>

      <div class="feature-card">
        <div class="feature-top">
          <span class="feature-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M3 4h2.5l2.2 10.5h9.6L19.5 8H6.2"/><circle cx="9" cy="19" r="1.3"/><circle cx="16.5" cy="19" r="1.3"/></svg>
          </span>
          <span class="feature-num">02</span>
        </div>
        <h3>Online Ordering</h3>
        <p>Process customer orders quickly and reserve available warehouse materials anytime.</p>
      </div>

      <div class="feature-card">
        <div class="feature-top">
          <span class="feature-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M6 16V11a6 6 0 1112 0v5l1.5 2h-15z"/><path d="M10 21h4"/></svg>
          </span>
          <span class="feature-num">03</span>
        </div>
        <h3>Email &amp; SMS Notifications</h3>
        <p>Receive instant updates for order confirmations, stock changes, and system alerts.</p>
      </div>

      <div class="feature-card">
        <div class="feature-top">
          <span class="feature-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><rect x="4" y="12" width="4" height="8"/><rect x="10" y="4" width="4" height="16"/><rect x="16" y="9" width="4" height="11"/></svg>
          </span>
          <span class="feature-num">04</span>
        </div>
        <h3>Reports &amp; Analytics</h3>
        <p>Make confident decisions with real-time sales, inventory movement, and order insights.</p>
      </div>
    </div>
  </section>

  <section class="faq-section" id="faq">
    <div class="section-heading">
      <div>
        <span class="section-kicker"><span class="eyebrow-line"></span> FREQUENTLY ASKED QUESTIONS</span>
        <h2>Common <span>questions.</span></h2>
      </div>
    </div>

    <div class="faq-grid">
      <details class="faq-item" open>
        <summary>Do I need an account to browse products and prices?</summary>
        <p>No. You can freely browse our Products, Projects, About, and live warehouse prices without signing in. You only need to sign in or create an account when you are ready to submit an order.</p>
      </details>

      <details class="faq-item">
        <summary>How do I place an order online?</summary>
        <p>Go to the Orders page, tap any product to open its options, select your preferred size and quantity, then click <strong>Order Now</strong> to check out immediately—or optionally use <strong>Add to Cart</strong> to combine multiple materials in one order.</p>
      </details>

      <details class="faq-item">
        <summary>Do you offer custom cut lengths and sizes?</summary>
        <p>Yes. Long-span roofing sheets, architectural glass, polycarbonate sheets, and aluminum sections can be prepared to your project dimensions. Include your exact measurements in the Order Notes field or reach out via our Contact page.</p>
      </details>

      <details class="faq-item">
        <summary>How accurate are the stock quantities shown on the site?</summary>
        <p>Stock counts are pulled directly from our live warehouse inventory database. When you submit an order, your requested quantities are reserved immediately so you avoid unexpected stockouts.</p>
      </details>

      <details class="faq-item">
        <summary>How will R88 Trading contact me about my order or inquiry?</summary>
        <p>Our team responds via Email or SMS. When sending a message through our Contact Us page, you can choose whether you prefer an Email reply or an SMS text reply.</p>
      </details>

      <details class="faq-item">
        <summary>What construction materials do you supply?</summary>
        <p>We supply Rib-Type &amp; Tile-Span roofing, Bended Flashings, Polycarbonate &amp; Architectural Glass, Aluminum profiles, Stainless Steel 304/202 sheets, WPC panels, PVC ceilings, P.E. foam insulation, and roofing accessories.</p>
      </details>
    </div>
  </section>

  <section class="order-banner" id="contact">
    <div class="banner-mark" aria-hidden="true">R88<span>.</span></div>
    <div class="banner-copy">
      <span class="section-kicker">READY TO BUILD</span>
      <h2>Have your material list?<br><span>Submit your order online.</span></h2>
    </div>
    <div class="banner-actions">
      <?php if ($loggedIn): ?>
        <a class="btn primary banner-btn" href="<?= landingEsc($orderUrl) ?>">Place an Order <span aria-hidden="true">↗</span></a>
      <?php else: ?>
        <button type="button" class="btn primary banner-btn" data-auth-open="login" data-auth-next="r88_order.php" data-auth-reason="Sign in or create an account to place an order.">Place an Order <span aria-hidden="true">↗</span></button>
        <button type="button" class="btn ghost banner-ghost" data-auth-open="register" data-auth-next="r88_order.php" data-auth-reason="Create an account to reserve warehouse stock and place an order.">Create Account</button>
      <?php endif; ?>
    </div>
  </section>
</main>

<?php require __DIR__ . '/site_footer.php'; ?>

<?php require __DIR__ . '/auth_modal.php'; ?>
</body>
</html>
