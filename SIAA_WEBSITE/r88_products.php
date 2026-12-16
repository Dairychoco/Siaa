<?php
require_once __DIR__ . '/r88_bootstrap.php';

$productsByCategory = ['Roof' => [], 'Glass' => [], 'Aluminum' => [], 'Stainless' => []];
$rawCatParam = strtolower(trim((string)($_GET['category'] ?? '')));
$catParamMap = [
    'roof'      => 'Roof',
    'roofing'   => 'Roof',
    'glass'     => 'Glass',
    'aluminum'  => 'Aluminum',
    'stainless' => 'Stainless',
];
$initialCat = $catParamMap[$rawCatParam] ?? 'All';
if ($pdo) {
    try {
        $rows = $pdo->query(
            "SELECT id, itemNumber, itemName, itemDesc, itemCateg, itemQuant, itemPrice, itemUnit
             FROM tbl_inventoryinfo
             ORDER BY itemCateg, itemName"
        )->fetchAll();

        foreach ($rows as $row) {
            $cat = $catAlias[strtolower(trim((string) ($row['itemCateg'] ?? '')))] ?? null;
            if (!$cat) continue;
            $productsByCategory[$cat][] = $row;
        }
    } catch (PDOException $e) {
        // Fallback to empty categories
    }
}

$swatches = [
    'Roof'     => 'linear-gradient(135deg, #2d3439, #525d66)',
    'Glass'    => 'linear-gradient(135deg, #b8d0d8, #dce9ed)',
    'Aluminum' => 'linear-gradient(135deg, #9aa2a8, #cfd5d9)',
];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#171b1e">
<title><?= e($siteName) ?> · Products</title>
<link rel="icon" type="image/png" href="favicon.png?v=2">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="products.css?v=<?= filemtime(__DIR__ . '/products.css') ?>">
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
    <a class="active" href="r88_products.php">Products</a>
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

<main class="page-shell">
  <div class="page-heading">
    <div>
      <span class="eyebrow">R88 Trading Catalogue</span>
      <h1>Construction Materials</h1>
    </div>
    <input type="search" id="productSearch" placeholder="Search SKU or material name..." aria-label="Search products">
  </div>

  <div class="category-tabs" role="tablist">
    <button type="button" class="<?= $initialCat === 'All' ? 'active' : '' ?>" data-cat="All">All Materials</button>
    <button type="button" class="<?= $initialCat === 'Roof' ? 'active' : '' ?>" data-cat="Roof">Roofing</button>
    <button type="button" class="<?= $initialCat === 'Glass' ? 'active' : '' ?>" data-cat="Glass">Glass &amp; Polycarbonate</button>
    <button type="button" class="<?= $initialCat === 'Aluminum' ? 'active' : '' ?>" data-cat="Aluminum">Aluminum</button>
    <button type="button" class="<?= $initialCat === 'Stainless' ? 'active' : '' ?>" data-cat="Stainless">Stainless</button>
  </div>

  <?php
  $hasAny = false;
  foreach ($productsByCategory as $cat => $items):
      if (!$items) continue;
      $hasAny = true;
  ?>
  <section class="category" data-category="<?= e($cat) ?>">
    <div class="product-grid">
      <?php foreach ($items as $item):
          $qty = (int) ($item['itemQuant'] ?? 0);
          $imgSrc = productImagePath((string)$item['itemName'], (string)$cat);
      ?>
      <article class="product-card" data-search="<?= e(strtolower($item['itemName'] . ' ' . $item['itemNumber'] . ' ' . $cat)) ?>">
        <div class="product-photo">
          <img src="<?= e($imgSrc) ?>" alt="<?= e($item['itemName']) ?>" loading="lazy">
          <span class="product-cat-tag"><?= e($cat) ?></span>
        </div>
        <div class="product-body">
          <h2><?= e($item['itemName']) ?></h2>
          <p class="product-sku">SKU: <?= e($item['itemNumber']) ?></p>
          <?php
            $price = (float)($item['itemPrice'] ?? 0);
            $unit  = trim((string)($item['itemUnit'] ?? ''));
          ?>
          <?php if ($price > 0): ?>
            <p class="product-price">
              &#8369;<?= number_format($price, 2) ?>
              <?php if ($unit !== ''): ?><span>/ <?= e($unit) ?></span><?php endif; ?>
            </p>
          <?php endif; ?>
          <?php if (!empty($item['itemDesc'])): ?>
            <p class="product-desc"><?= e((string)$item['itemDesc']) ?></p>
          <?php endif; ?>
          <div class="product-foot">
            <span class="stock-pill <?= $qty > 0 ? 'in' : 'out' ?>">
              <?= $qty > 0 ? "{$qty} in stock" : "Out of stock" ?>
            </span>
            <?php if ($loggedIn): ?>
              <a class="order-mini-btn" href="r88_order.php">Order ↗</a>
            <?php else: ?>
              <a class="order-mini-btn" href="r88_order.php" data-auth-open="login" data-auth-next="r88_order.php" data-auth-reason="Sign in or create an account to place an order.">Order ↗</a>
            <?php endif; ?>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endforeach; ?>

  <p class="empty" id="emptyNotice"<?= $hasAny ? ' hidden' : '' ?>>No matching materials found in warehouse inventory.</p>
</main>

<?php require __DIR__ . '/site_footer.php'; ?>

<script>
(function () {
  const tabs   = document.querySelectorAll('.category-tabs button');
  const panels = document.querySelectorAll('.category');
  const search = document.getElementById('productSearch');
  const empty  = document.getElementById('emptyNotice');
  let activeCat = <?= json_encode($initialCat) ?>;

  function filterProducts() {
    const q = (search.value || '').trim().toLowerCase();
    let visibleCount = 0;

    panels.forEach(panel => {
      const catMatch = activeCat === 'All' || panel.dataset.category === activeCat;
      let panelHasVisible = false;

      panel.querySelectorAll('.product-card').forEach(card => {
        const textMatch = !q || card.dataset.search.includes(q);
        const show = catMatch && textMatch;
        card.hidden = !show;
        if (show) {
          panelHasVisible = true;
          visibleCount++;
        }
      });

      panel.hidden = !panelHasVisible;
    });

    if (empty) empty.hidden = visibleCount > 0;
  }

  tabs.forEach(btn => {
    btn.addEventListener('click', () => {
      activeCat = btn.dataset.cat;
      tabs.forEach(t => t.classList.toggle('active', t === btn));
      filterProducts();
    });
  });

  if (search) search.addEventListener('input', filterProducts);
  filterProducts();
})();
</script>
<?php require __DIR__ . '/auth_modal.php'; ?>
</body>
</html>