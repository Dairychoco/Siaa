<?php
// Top navigation shared by all admin pages (modules + storefront link + logout).
// Set $activePage before including: home | inventory | orders | notifications | reports
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$activePage = $activePage ?? '';
$admAlertCount = 0;
if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $readKeys      = is_array($_SESSION['notif_read'] ?? null) ? $_SESSION['notif_read'] : [];
        $dismissedKeys = is_array($_SESSION['notif_dismissed'] ?? null) ? $_SESSION['notif_dismissed'] : [];
        $ignoredKeys   = array_flip(array_merge($readKeys, $dismissedKeys));

        $stRows = $pdo->query("SELECT id, itemQuant FROM tbl_inventoryinfo WHERE itemQuant <= 20")->fetchAll();
        foreach ($stRows as $sr) {
            $k = 'stock:' . (int)$sr['id'] . ':' . ((int)$sr['itemQuant'] <= 0 ? 'out' : 'low');
            if (!isset($ignoredKeys[$k])) $admAlertCount++;
        }

        $ordStmt = $pdo->prepare("SELECT id FROM tbl_orderinfo WHERE `date` >= ? ORDER BY id DESC LIMIT 20");
        $ordStmt->execute([date('Y-m-d', strtotime('-14 days'))]);
        foreach ($ordStmt->fetchAll() as $or) {
            $k = 'order:' . (int)$or['id'];
            if (!isset($ignoredKeys[$k])) $admAlertCount++;
        }
    } catch (PDOException $e) {
        $admAlertCount = 0;
    }
}
$navItems = [
    'home' => [
        'href'  => 'homedb.php',
        'label' => 'Dashboard',
        'svg'   => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
    ],
    'inventory' => [
        'href'  => 'inventory.php',
        'label' => 'Inventory',
        'svg'   => '<path d="M12 3l8 4.5v9L12 21l-8-4.5v-9z"/><path d="M4 7.5l8 4.5 8-4.5M12 12v9"/>',
    ],
    'orders' => [
        'href'  => 'order.php',
        'label' => 'Orders',
        'svg'   => '<path d="M3 4h2.5l2.2 10.5h9.6L19.5 8H6.2"/><circle cx="9" cy="19" r="1.3"/><circle cx="16.5" cy="19" r="1.3"/>',
    ],
    'notifications' => [
        'href'  => 'notification.php',
        'label' => 'Notifications',
        'svg'   => '<path d="M6 16V11a6 6 0 1112 0v5l1.5 2h-15z"/><path d="M10 21h4"/>',
    ],
    'reports' => [
        'href'  => 'reports.php',
        'label' => 'Reports',
        'svg'   => '<rect x="4" y="12" width="4" height="8"/><rect x="10" y="4" width="4" height="16"/><rect x="16" y="9" width="4" height="11"/>',
    ],
];
?>

<header class="adm-nav" role="navigation" aria-label="Admin modules">
    <a class="adm-brand" href="homedb.php" aria-label="R88 Trading Admin Dashboard">
        <img src="logo.png" alt="R88 Trading">
    </a>

    <nav class="adm-links" aria-label="Admin sections">
        <?php foreach ($navItems as $key => $item): ?>
            <a
                href="<?= htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8') ?>"
                class="<?= $activePage === $key ? 'active' : '' ?>"
                <?= $activePage === $key ? 'aria-current="page"' : '' ?>
            >
                <svg class="adm-nav-ic" viewBox="0 0 24 24" aria-hidden="true"><?= $item['svg'] ?></svg>
                <?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>
                <?php if ($key === 'notifications' && $admAlertCount > 0): ?>
                    <span class="adm-nav-badge" aria-label="<?= $admAlertCount ?> active alerts"><?= $admAlertCount > 99 ? '99+' : $admAlertCount ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="adm-nav-right">
        <link rel="stylesheet" href="profile-menu.css?v=<?= (int) @filemtime(__DIR__ . '/profile-menu.css') ?>">
        <?php if (!empty($_SESSION['user_id'])): ?>
            <?php require __DIR__ . '/profile_menu.php'; ?>
        <?php endif; ?>
        <a href="landingpage.php" class="adm-btn alt">View Site</a>
        <form method="post" action="logout.php" class="adm-logout">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf'], ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit" class="adm-btn dark">Logout</button>
        </form>
    </div>
</header>
