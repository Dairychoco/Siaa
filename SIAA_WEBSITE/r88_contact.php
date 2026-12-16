<?php
require_once __DIR__ . '/r88_bootstrap.php';
require_once __DIR__ . '/r88_notify_service.php';

// Anti-spam limits
const CONTACT_COOLDOWN_SEC   = 60;   // 1 message per 60 seconds
const CONTACT_MAX_PER_HOUR   = 3;    // max 3 messages per hour per IP / contact
const CONTACT_MIN_FILL_SEC   = 3;    // reject instant bot submissions (<3s)
const CONTACT_DUP_WINDOW_MIN = 15;   // block identical duplicate message within 15 minutes

// Ensure contact messages table exists
if ($pdo) {
    try {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS tbl_contact_messages (
                id INT AUTO_INCREMENT PRIMARY KEY,
                channel ENUM('email','sms') NOT NULL DEFAULT 'email',
                sender_name VARCHAR(120) NOT NULL,
                contact_value VARCHAR(255) NOT NULL,
                topic VARCHAR(100) NOT NULL,
                message TEXT NOT NULL,
                ip_address VARCHAR(45) NOT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_ip_created (ip_address, created_at),
                INDEX idx_contact_created (contact_value, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    } catch (PDOException $e) {
        // Table creation failed gracefully
    }
}

$clientIp = substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
$now      = time();

$errors = [];
$old = [
    'channel' => 'email',
    'name'    => '',
    'email'   => $loggedIn ? (string)($_SESSION['email'] ?? '') : '',
    'phone'   => '',
    'topic'   => 'Product Quotation',
    'message' => '',
];

$allowedTopics = [
    'Product Quotation',
    'Bulk Order / Project Supply',
    'Delivery & Stock Availability',
    'General Inquiry',
];

// Check remaining cooldown from session + database
function getRemainingCooldown(?PDO $pdo, string $ip, int $now): int {
    $rem = 0;
    $lastSession = (int)($_SESSION['last_contact_ts'] ?? 0);
    if ($lastSession > 0 && ($now - $lastSession) < CONTACT_COOLDOWN_SEC) {
        $rem = max($rem, CONTACT_COOLDOWN_SEC - ($now - $lastSession));
    }
    if ($pdo) {
        try {
            $stmt = $pdo->prepare(
                "SELECT UNIX_TIMESTAMP(created_at) AS ts
                 FROM tbl_contact_messages
                 WHERE ip_address = ?
                 ORDER BY id DESC
                 LIMIT 1"
            );
            $stmt->execute([$ip]);
            $lastDb = (int)($stmt->fetchColumn() ?: 0);
            if ($lastDb > 0 && ($now - $lastDb) < CONTACT_COOLDOWN_SEC) {
                $rem = max($rem, CONTACT_COOLDOWN_SEC - ($now - $lastDb));
            }
        } catch (PDOException $e) {
            // Ignore DB check error
        }
    }
    return $rem;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_contact'])) {
    $old['channel'] = (($_POST['channel'] ?? 'email') === 'sms') ? 'sms' : 'email';
    $old['name']    = trim((string)($_POST['sender_name'] ?? ''));
    $old['email']   = trim((string)($_POST['email'] ?? ''));
    $old['phone']   = trim((string)($_POST['phone'] ?? ''));
    $old['topic']   = trim((string)($_POST['topic'] ?? 'Product Quotation'));
    $old['message'] = trim((string)($_POST['message'] ?? ''));
    $honeypot       = trim((string)($_POST['company_website'] ?? ''));

    if (!in_array($old['topic'], $allowedTopics, true)) {
        $old['topic'] = 'General Inquiry';
    }

    // 1. CSRF check
    if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        $errors[] = 'Your session expired. Please refresh the page and try again.';
    }

    // 2. Honeypot check (silent rejection for bots)
    if (!$errors && $honeypot !== '') {
        header('Location: r88_contact.php?sent=1');
        exit;
    }

    // 3. Minimum fill-time check (prevents instant automated floods)
    $formIssuedAt = (int)($_SESSION['contact_form_ts'] ?? 0);
    if (!$errors && ($formIssuedAt === 0 || ($now - $formIssuedAt) < CONTACT_MIN_FILL_SEC)) {
        $errors[] = 'Please take a few seconds to review your message before sending.';
    }

    // 4. Cooldown check (60s between messages)
    $cooldownLeft = getRemainingCooldown($pdo, $clientIp, $now);
    if (!$errors && $cooldownLeft > 0) {
        $errors[] = "To prevent spam, please wait {$cooldownLeft} seconds before sending another message.";
    }

    // 5. Input validation
    if (mb_strlen($old['name']) < 2 || mb_strlen($old['name']) > 100) {
        $errors[] = 'Please enter your name (2 to 100 characters).';
    }

    $contactValue = '';
    if ($old['channel'] === 'email') {
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 255) {
            $errors[] = 'Please enter a valid email address.';
        } else {
            $contactValue = strtolower($old['email']);
        }
    } else {
        $digitsOnly = preg_replace('/\D+/', '', $old['phone']);
        if (strlen($digitsOnly) !== 11) {
            $errors[] = 'Please enter a valid 11-digit mobile number (e.g., 09171234567).';
        } else {
            $contactValue = $digitsOnly;
        }
    }

    if (mb_strlen($old['message']) < 10 || mb_strlen($old['message']) > 1000) {
        $errors[] = 'Your message must be between 10 and 1,000 characters.';
    }

    // 6. Hourly cap & duplicate message check in DB
    if (!$errors && $pdo) {
        try {
            $hourStmt = $pdo->prepare(
                "SELECT COUNT(*) FROM tbl_contact_messages
                 WHERE (ip_address = ? OR contact_value = ?)
                   AND created_at >= (NOW() - INTERVAL 1 HOUR)"
            );
            $hourStmt->execute([$clientIp, $contactValue]);
            if ((int)$hourStmt->fetchColumn() >= CONTACT_MAX_PER_HOUR) {
                $errors[] = 'You have reached the limit of ' . CONTACT_MAX_PER_HOUR . ' messages per hour. Please try again later.';
            }

            if (!$errors) {
                $dupStmt = $pdo->prepare(
                    "SELECT COUNT(*) FROM tbl_contact_messages
                     WHERE (ip_address = ? OR contact_value = ?)
                       AND message = ?
                       AND created_at >= (NOW() - INTERVAL " . CONTACT_DUP_WINDOW_MIN . " MINUTE)"
                );
                $dupStmt->execute([$clientIp, $contactValue, $old['message']]);
                if ((int)$dupStmt->fetchColumn() > 0) {
                    $errors[] = 'This exact message was already sent recently. We will get back to you shortly.';
                }
            }
        } catch (PDOException $e) {
            $errors[] = 'Unable to verify your request right now. Please try again later.';
        }
    }

    // 7. Save message & dispatch
    if (!$errors) {
        $refNo = '';
        if ($pdo) {
            try {
                $uid = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
                $ins = $pdo->prepare(
                    "INSERT INTO tbl_contact_messages (user_id, channel, sender_name, contact_value, topic, message, ip_address)
                     VALUES (?, ?, ?, ?, ?, ?, ?)"
                );
                $ins->execute([
                    $uid,
                    $old['channel'],
                    $old['name'],
                    $contactValue,
                    $old['topic'],
                    $old['message'],
                    $clientIp,
                ]);
                $newInqId = (int)$pdo->lastInsertId();
                $refNo    = sprintf('INQ-%04d', $newInqId);
                $inqDispatch = r88NotifyInquiryEvent($pdo, $newInqId, 'submitted');
            } catch (PDOException $e) {
                $errors[] = 'Could not save your message right now. Please try again later.';
            }
        } else {
            $errors[] = 'Database connection is currently unavailable.';
        }

        if (!$errors) {
            $_SESSION['last_contact_ts'] = $now;
            $_SESSION['contact_form_ts'] = $now;

            if ($old['channel'] === 'email') {
                $mailSubject = "[R88 Trading] {$old['topic']} ({$refNo})";
                $mailBody    = "Reference: {$refNo}\nFrom: {$old['name']} <{$contactValue}>\nChannel: Email\nTopic: {$old['topic']}\n\n{$old['message']}";
                $headers     = "From: R88Trading@gmail.com\r\nReply-To: {$contactValue}\r\nX-Mailer: PHP/" . phpversion();
                @mail('R88Trading@gmail.com', $mailSubject, $mailBody, $headers);
            }

            $_SESSION['contact_success'] = [
                'ref'           => $refNo,
                'channel'       => $old['channel'],
                'recipient'     => $contactValue,
                'receiverPhone' => (string)($inqDispatch['receiverPhone'] ?? ''),
                'delivered'     => !empty($inqDispatch['delivered']),
                'topic'         => $old['topic'],
                'sentAt'        => date('M j, Y') . ' | ' . date('g:i A') . ' PHT',
            ];
            header('Location: r88_contact.php?sent=1');
            exit;
        }
    }
}

// Refresh form timestamp for new GET loads
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['contact_form_ts'] = $now;
}

$successFlash = $_SESSION['contact_success'] ?? null;
unset($_SESSION['contact_success']);

$cooldownRemaining = getRemainingCooldown($pdo, $clientIp, $now);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#171b1e">
<title><?= e($siteName) ?> · Contact Us</title>
<link rel="icon" type="image/png" href="favicon.png?v=2">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="r88_contact.css?v=<?= filemtime(__DIR__ . '/r88_contact.css') ?>">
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
    <a href="r88_about.php">About</a>
    <a class="active" href="r88_contact.php">Contact</a>
    <?php if ($loggedIn): ?>
      <a href="r88_order.php">Order</a>
    <?php else: ?>
      <a href="r88_order.php" data-auth-open="login" data-auth-next="r88_order.php" data-auth-reason="Sign in or create an account to place an order.">Order</a>
    <?php endif; ?>
  </nav>
  <?php require __DIR__ . '/r88_header_actions.php'; ?>
</header>

<main class="contact-page">
  <section class="contact-hero">
    <div class="hero-grid" aria-hidden="true"></div>
    <div class="contact-hero-inner">
      <span class="eyebrow"><span class="eyebrow-line"></span> R88 Trading <span class="eyebrow-dot">/</span> Contact Us</span>
      <h1>Send us a<br><span>direct message.</span></h1>
    </div>
  </section>

  <section class="contact-shell">
    <aside class="contact-info-stack" aria-label="Contact channels">
      <div class="info-card featured">
        <span class="info-tag">MAIN BRANCH</span>
        <h2>Main Branch</h2>
        <p>
          <strong>Blk 157 Lot 40, Felix Ave., Karangalan Village, Cainta, Rizal</strong><br>
          <a href="https://www.google.com/maps/search/?api=1&amp;query=Blk+157+Lot+40+Felix+Ave+Karangalan+Village+Cainta+Rizal" target="_blank" rel="noopener noreferrer" style="display:inline-block;margin-top:8px;color:#9a6b1f;font-weight:700;text-decoration:none;">View on Google Maps ↗</a>
        </p>
      </div>

      <div class="info-card">
        <span class="info-tag">EMAIL SUPPORT</span>
        <h2>Email Inquiries</h2>
        <p>Direct email for material lists, drawings, and quotations:<br><strong>R88Trading@gmail.com</strong></p>
      </div>

      <div class="info-card">
        <span class="info-tag">SMS SUPPORT</span>
        <h2>SMS Updates &amp; Inquiries</h2>
        <p>Prefer text messaging? Select the <strong>SMS</strong> option in the form and leave your mobile number so our team can text you back directly.</p>
      </div>

      <div class="info-card">
        <span class="info-tag">FAIR-USE PROTECTION</span>
        <h2>Anti-Spam Safeguards</h2>
        <p>To keep response times fast and prevent inbox flooding:</p>
        <ul class="spam-policy-list">
          <li>60-second cooldown between consecutive messages</li>
          <li>Up to 3 inquiries per hour per sender</li>
          <li>Duplicate &amp; automated bot submissions are blocked automatically</li>
        </ul>
      </div>
    </aside>

    <div class="contact-card">
      <h2>Message R88 Trading</h2>

      <?php if ($successFlash): ?>
        <div class="contact-notice success" role="status">
          <div style="margin-bottom:6px;">
            <strong>Inquiry received!</strong>
            Reference <strong><?= e($successFlash['ref']) ?></strong> has been logged via
            <strong><?= $successFlash['channel'] === 'sms' ? 'SMS' : 'Email' ?></strong>.
          </div>
          <div style="font-size:12px;line-height:1.6;padding-top:6px;border-top:1px solid rgba(31,110,67,.2);">
            <div><strong>Sender <?= $successFlash['channel'] === 'sms' ? 'Mobile' : 'Email' ?>:</strong> <?= e($successFlash['recipient'] ?? '') ?></div>
            <?php if ($successFlash['channel'] === 'sms' && !empty($successFlash['receiverPhone'])): ?>
              <div><strong>Receiver (R88 Trading):</strong> <?= e($successFlash['receiverPhone']) ?></div>
            <?php endif; ?>
            <div><strong>Topic:</strong> <?= e($successFlash['topic'] ?? 'General Inquiry') ?> &middot; <strong>Status:</strong> Received</div>
            <?php if (!empty($successFlash['sentAt'])): ?>
              <div><strong>Logged:</strong> <?= e($successFlash['sentAt']) ?></div>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>

      <?php if ($errors): ?>
        <div class="contact-notice error" role="alert">
          <?php foreach ($errors as $err): ?>
            <div><?= e($err) ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if ($cooldownRemaining > 0): ?>
        <div class="contact-notice cooldown" id="cooldownBanner" data-seconds="<?= (int)$cooldownRemaining ?>" role="status">
          Please wait <strong id="cooldownCount"><?= (int)$cooldownRemaining ?></strong> seconds before sending another message.
        </div>
      <?php endif; ?>

      <form method="post" action="r88_contact.php" id="contactForm">
        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
        <input type="hidden" name="send_contact" value="1">

        <!-- Anti-spam honeypot field (hidden from real visitors) -->
        <div class="hp-field" aria-hidden="true">
          <label for="companyWebsite">Company Website</label>
          <input type="text" id="companyWebsite" name="company_website" tabindex="-1" autocomplete="off" value="">
        </div>

        <div class="channel-grid" role="radiogroup" aria-label="Message channel">
          <label class="channel-option<?= $old['channel'] === 'email' ? ' active' : '' ?>" id="optEmail">
            <input type="radio" name="channel" value="email"<?= $old['channel'] === 'email' ? ' checked' : '' ?>>
            <span class="channel-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
            </span>
            <span>
              <strong>Email Message</strong>
              <small>We reply to your email address</small>
            </span>
          </label>

          <label class="channel-option<?= $old['channel'] === 'sms' ? ' active' : '' ?>" id="optSms">
            <input type="radio" name="channel" value="sms"<?= $old['channel'] === 'sms' ? ' checked' : '' ?>>
            <span class="channel-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
            </span>
            <span>
              <strong>SMS Message</strong>
              <small>We reply to your mobile number</small>
            </span>
          </label>
        </div>

        <div class="field-row">
          <div class="form-field">
            <label for="senderName">Your Name</label>
            <input type="text" id="senderName" name="sender_name" required minlength="2" maxlength="100" placeholder="Juan Dela Cruz" value="<?= e($old['name']) ?>">
          </div>

          <div class="form-field">
            <label for="inquiryTopic">Inquiry Topic</label>
            <select id="inquiryTopic" name="topic">
              <?php foreach ($allowedTopics as $topic): ?>
                <option value="<?= e($topic) ?>"<?= $old['topic'] === $topic ? ' selected' : '' ?>><?= e($topic) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-field" id="emailFieldGroup"<?= $old['channel'] === 'sms' ? ' hidden' : '' ?>>
          <label for="contactEmail">Your Email Address</label>
          <input type="email" id="contactEmail" name="email" maxlength="255" placeholder="name@company.com" value="<?= e($old['email']) ?>"<?= $old['channel'] === 'email' ? ' required' : '' ?>>
        </div>

        <div class="form-field" id="phoneFieldGroup"<?= $old['channel'] === 'email' ? ' hidden' : '' ?>>
          <label for="contactPhone">Your Mobile Number (SMS)</label>
          <input type="tel" id="contactPhone" name="phone" maxlength="11" inputmode="numeric" pattern="[0-9]{11}" placeholder="09171234567" oninput="this.value=this.value.replace(/\D/g,'').slice(0,11)" value="<?= e(substr(preg_replace('/\D+/', '', $old['phone']), 0, 11)) ?>"<?= $old['channel'] === 'sms' ? ' required' : '' ?>>
        </div>

        <div class="form-field">
          <label for="contactMessage">Message</label>
          <textarea id="contactMessage" name="message" required minlength="10" maxlength="1000" placeholder="Tell us the materials, dimensions, or questions you have..."><?= e($old['message']) ?></textarea>
          <div class="field-meta">
            <span>Minimum 10 characters</span>
            <span id="charCount">0 / 1000</span>
          </div>
        </div>

        <button type="submit" class="contact-submit" id="contactSubmitBtn"<?= $cooldownRemaining > 0 ? ' disabled' : '' ?>>
          <?= $cooldownRemaining > 0 ? "Please wait ({$cooldownRemaining}s)" : ($old['channel'] === 'sms' ? 'Send SMS Inquiry' : 'Send Email Inquiry') ?>
        </button>
      </form>
    </div>
  </section>
</main>

<?php require __DIR__ . '/site_footer.php'; ?>
<?php require __DIR__ . '/auth_modal.php'; ?>

<script>
(function () {
  var radios = document.querySelectorAll('input[name="channel"]');
  var optEmail = document.getElementById('optEmail');
  var optSms = document.getElementById('optSms');
  var emailGroup = document.getElementById('emailFieldGroup');
  var phoneGroup = document.getElementById('phoneFieldGroup');
  var emailInput = document.getElementById('contactEmail');
  var phoneInput = document.getElementById('contactPhone');
  var msgInput = document.getElementById('contactMessage');
  var charCount = document.getElementById('charCount');
  var submitBtn = document.getElementById('contactSubmitBtn');
  var cooldownBanner = document.getElementById('cooldownBanner');
  var cooldownCount = document.getElementById('cooldownCount');

  var secondsLeft = cooldownBanner ? parseInt(cooldownBanner.dataset.seconds || '0', 10) : 0;

  function activeChannel() {
    var checked = document.querySelector('input[name="channel"]:checked');
    return checked ? checked.value : 'email';
  }

  function syncChannel() {
    var ch = activeChannel();
    var isSms = ch === 'sms';
    optEmail.classList.toggle('active', !isSms);
    optSms.classList.toggle('active', isSms);
    emailGroup.hidden = isSms;
    phoneGroup.hidden = !isSms;
    emailInput.required = !isSms;
    phoneInput.required = isSms;
    if (secondsLeft <= 0) {
      submitBtn.textContent = isSms ? 'Send SMS Inquiry' : 'Send Email Inquiry';
    }
  }

  radios.forEach(function (r) {
    r.addEventListener('change', syncChannel);
  });

  function updateCount() {
    if (charCount && msgInput) {
      charCount.textContent = msgInput.value.length + ' / 1000';
    }
    if (msgInput) {
      msgInput.style.height = 'auto';
      msgInput.style.height = Math.max(120, msgInput.scrollHeight) + 'px';
    }
  }
  if (msgInput) {
    msgInput.addEventListener('input', updateCount);
    updateCount();
  }

  if (secondsLeft > 0) {
    var timer = setInterval(function () {
      secondsLeft--;
      if (secondsLeft <= 0) {
        clearInterval(timer);
        if (cooldownBanner) cooldownBanner.hidden = true;
        submitBtn.disabled = false;
        syncChannel();
      } else {
        if (cooldownCount) cooldownCount.textContent = String(secondsLeft);
        submitBtn.textContent = 'Please wait (' + secondsLeft + 's)';
      }
    }, 1000);
  }

  syncChannel();
})();
</script>
</body>
</html>
