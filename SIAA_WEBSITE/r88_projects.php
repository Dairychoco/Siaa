<?php
require_once __DIR__ . '/r88_bootstrap.php';

$projects = [
    [
        'id'       => 'proj-01',
        'num'      => '01',
        'title'    => 'AQUAMIRA RESORT IN CAVITE',
        'location' => 'Cavite',
        'images'   => [
            'Projects/AQUAMIRA RESORT IN CAVITE.jpg',
            'Projects/AQUAMIRA RESORT IN CAVITE 2.jpg',
        ],
        'summary'  => '',
    ],
    [
        'id'       => 'proj-02',
        'num'      => '02',
        'title'    => 'ENCLAVE PAMPANGA',
        'location' => 'Pampanga',
        'images'   => [
            'Projects/ENCLAVE PAMPANGA.jpg',
            'Projects/ENCLAVE PAMPANGA 2.jpg',
            'Projects/ENCLAVE PAMPANGA 3.jpg',
        ],
        'summary'  => '',
    ],
    [
        'id'       => 'proj-03',
        'num'      => '03',
        'title'    => 'SAINT MONIQUE VALIAS',
        'location' => 'Binangonan, Rizal',
        'images'   => [
            'Projects/SAINT MONIQUE VALIAS.jpg',
            'Projects/SAINT MONIQUE VALIAS 2.jpg',
        ],
        'summary'  => '',
    ],
    [
        'id'       => 'proj-04',
        'num'      => '04',
        'title'    => 'SOTTO GRANDE HOTEL ILO ILO',
        'location' => 'Iloilo City',
        'images'   => [
            'Projects/SOTTO GRANDE HOTEL ILO ILO(front).jpg',
            'Projects/SOTTO GRANDE HOTEL ILO ILO.jpg',
        ],
        'summary'  => '',
    ],
    [
        'id'       => 'proj-05',
        'num'      => '05',
        'title'    => 'VALENZUELA CITY SCHOOL OF MATHEMATICS AND SCIENCE',
        'location' => 'Valenzuela City',
        'images'   => [
            'Projects/VALENZUELA CITY SCHOOL OF MATHEMATICS AND SCIENCE.jpg',
            'Projects/VALENZUELA CITY SCHOOL OF MATHEMATICS AND SCIENCE 2.jpg',
        ],
        'summary'  => '',
    ],
    // Slot 06 — uncomment or replace 'images' once you upload your 6th project photo
    [
        'id'       => 'proj-06',
        'num'      => '06',
        'title'    => 'PROJECT 06',
        'location' => '',
        'images'   => [
            'pictureSiaa2.jpg',
        ],
        'summary'  => '',
    ],
];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#171b1e">
<title><?= e($siteName) ?> · Projects</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="r88_projects.css?v=<?= filemtime(__DIR__ . '/r88_projects.css') ?>">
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
    <a class="active" href="r88_projects.php">Projects</a>
    <a href="r88_about.php">About</a>
    <a href="r88_contact.php">Contact</a>
    <?php if ($loggedIn): ?>
      <a href="r88_order.php">Orders</a>
    <?php else: ?>
      <a href="r88_order.php" data-auth-open="login" data-auth-next="r88_order.php" data-auth-reason="Sign in or create an account to place an order.">Orders</a>
    <?php endif; ?>
  </nav>
  <?php require __DIR__ . '/r88_header_actions.php'; ?>
</header>

<main class="projects-page">
  <section class="projects-hero">
    <div class="hero-grid" aria-hidden="true"></div>
    <div class="projects-hero-inner">
      <div>
        <span class="eyebrow"><span class="eyebrow-line"></span> R88 Trading <span class="eyebrow-dot">/</span> Portfolio</span>
        <h1>Built with precision.<br><span>Proven on site.</span></h1>
        <p>Click any project photo below to view the enlarged gallery and project details.</p>
      </div>
      <div class="hero-stats" aria-label="Project highlights">
        <div class="stat-box">
          <strong><?= str_pad((string) count($projects), 2, '0', STR_PAD_LEFT) ?></strong>
          <span>Featured Builds</span>
        </div>
        <div class="stat-box">
          <strong>100%</strong>
          <span>Custom Fabricated</span>
        </div>
      </div>
    </div>
  </section>

  <section class="projects-section">
    <div class="section-meta">
      <span class="section-label">FEATURED GALLERY</span>
      <span class="filter-count">Hover to zoom &bull; Click any photo to enlarge</span>
    </div>

    <div class="projects-grid">
      <?php foreach ($projects as $p):
          $imgCount = count($p['images']);
      ?>
      <button
        type="button"
        class="project-photo-card"
        data-num="<?= e($p['num']) ?>"
        data-title="<?= e($p['title']) ?>"
        data-location="<?= e($p['location']) ?>"
        data-images="<?= e(json_encode($p['images'])) ?>"
        data-summary="<?= e($p['summary']) ?>"
        aria-label="Inspect project: <?= e($p['title']) ?>"
      >
        <div class="card-slides">
          <?php foreach ($p['images'] as $idx => $imgFile): ?>
          <img
            src="<?= e($imgFile) ?>"
            alt="<?= e($p['title']) ?>"
            class="card-slide<?= $idx === 0 ? ' is-active' : '' ?>"
          >
          <?php endforeach; ?>
        </div>

        <span class="project-badge">
          <?= e($p['num']) ?><?= $imgCount > 1 ? ' · ' . $imgCount . ' PHOTOS' : '' ?>
        </span>

        <?php if ($imgCount > 1): ?>
        <div class="slide-dots" aria-hidden="true">
          <?php for ($d = 0; $d < $imgCount; $d++): ?>
          <span class="slide-dot<?= $d === 0 ? ' is-active' : '' ?>"></span>
          <?php endfor; ?>
        </div>
        <?php endif; ?>

        <div class="photo-overlay">
          <h2><?= e($p['title']) ?></h2>
          <span class="photo-hint">Click to enlarge ↗</span>
        </div>
      </button>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="order-banner">
    <div class="banner-mark" aria-hidden="true">R88<span>.</span></div>
    <div class="banner-copy">
      <span class="section-kicker">START YOUR BUILD</span>
      <h2>Planning a roofing, glass,<br><span>or aluminum installation?</span></h2>
      <p>Check real-time warehouse stock or submit your material list directly through our online ordering form.</p>
    </div>
    <a class="btn primary banner-btn" href="r88_order.php">Place an order <span aria-hidden="true">↗</span></a>
  </section>
</main>

<!-- Enlarged Lightbox Modal (No Action Buttons, Empty Description Ready) -->
<div class="project-modal" id="projectModal" hidden aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
  <div class="project-modal-backdrop" data-close-modal></div>
  <div class="project-modal-dialog">
    <button type="button" class="modal-close" data-close-modal aria-label="Close project details">&times;</button>
    <div class="modal-media">
      <img id="modalImg" src="" alt="">
      <span class="project-badge" id="modalBadge"></span>
      <div class="modal-dots" id="modalDots"></div>
    </div>
    <div class="modal-body">
      <span class="project-kicker" id="modalLocation"></span>
      <h2 id="modalTitle"></h2>
      <p class="project-desc" id="modalSummary"></p>
    </div>
  </div>
</div>

<?php require __DIR__ . '/site_footer.php'; ?>

<script>
(function () {
  const modal      = document.getElementById('projectModal');
  const modalImg   = document.getElementById('modalImg');
  const modalBadge = document.getElementById('modalBadge');
  const modalLoc   = document.getElementById('modalLocation');
  const modalTitle = document.getElementById('modalTitle');
  const modalSum   = document.getElementById('modalSummary');
  const modalDots  = document.getElementById('modalDots');
  const cards      = document.querySelectorAll('.project-photo-card');
  const closers    = document.querySelectorAll('[data-close-modal]');
  let lastTrigger  = null;
  let modalTimer   = null;

  // Automatic slideshow on every multi-photo card
  cards.forEach(card => {
    const slides = card.querySelectorAll('.card-slide');
    const dots   = card.querySelectorAll('.slide-dot');
    if (slides.length <= 1) return;

    let current = 0;
    setInterval(() => {
      slides[current].classList.remove('is-active');
      if (dots[current]) dots[current].classList.remove('is-active');
      current = (current + 1) % slides.length;
      slides[current].classList.add('is-active');
      if (dots[current]) dots[current].classList.add('is-active');
    }, 3200);
  });

  function openModal(card) {
    lastTrigger = card;
    let images = [];
    try {
      images = JSON.parse(card.dataset.images || '[]');
    } catch (err) {}

    let currentIdx = 0;
    modalImg.src = images[0] || '';
    modalImg.alt = card.dataset.title || '';
    modalBadge.textContent = images.length > 1
      ? card.dataset.num + ' · 1 / ' + images.length
      : card.dataset.num;

    modalLoc.textContent   = card.dataset.location || 'R88 TRADING PROJECT';
    modalTitle.textContent = card.dataset.title || '';

    const summary = (card.dataset.summary || '').trim();
    if (summary) {
      modalSum.textContent = summary;
      modalSum.classList.remove('is-empty');
    } else {
      modalSum.textContent = '';
      modalSum.classList.add('is-empty');
    }

    modalDots.innerHTML = '';
    if (modalTimer) {
      clearInterval(modalTimer);
      modalTimer = null;
    }

    if (images.length > 1) {
      images.forEach((src, i) => {
        const dot = document.createElement('button');
        dot.type = 'button';
        dot.className = 'modal-dot' + (i === 0 ? ' is-active' : '');
        dot.setAttribute('aria-label', 'View photo ' + (i + 1));
        dot.addEventListener('click', () => setModalSlide(i));
        modalDots.appendChild(dot);
      });

      function setModalSlide(idx) {
        currentIdx = idx;
        modalImg.src = images[currentIdx];
        modalBadge.textContent = card.dataset.num + ' · ' + (currentIdx + 1) + ' / ' + images.length;
        modalDots.querySelectorAll('.modal-dot').forEach((d, i) => {
          d.classList.toggle('is-active', i === currentIdx);
        });
      }

      modalTimer = setInterval(() => {
        setModalSlide((currentIdx + 1) % images.length);
      }, 3200);
    }

    modal.hidden = false;
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
  }

  function closeModal() {
    if (modalTimer) {
      clearInterval(modalTimer);
      modalTimer = null;
    }
    modal.hidden = true;
    modal.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
    if (lastTrigger) lastTrigger.focus();
  }

  cards.forEach(card => {
    card.addEventListener('click', () => openModal(card));
  });

  closers.forEach(el => {
    el.addEventListener('click', closeModal);
  });

  document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && !modal.hidden) closeModal();
  });
})();
</script>
<?php require __DIR__ . '/auth_modal.php'; ?>
</body>
</html>