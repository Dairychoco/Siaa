<?php
// Top navigation shared by all admin pages (modules + logout).
// Set $activePage before including: home | inventory | orders | notifications | reports
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$activePage = $activePage ?? '';
$navItems = [
    'home'          => ['homedb.php',       '🏠', 'Dashboard'],
    'inventory'     => ['inventory.php',    '📦', 'Inventory'],
    'orders'        => ['order.php',        '🛒', 'Orders'],
    'notifications' => ['notification.php', '🔔', 'Notifications'],
    'reports'       => ['reports.php',      '📊', 'Reports'],
];
?>

<div class="adm-nav" role="navigation" aria-label="Admin modules">
    <a class="adm-brand" href="homedb.php" aria-label="R88 Trading dashboard">
        <img src="logo.png" alt="R88 Trading">
    </a>

    <div class="adm-links">
        <?php foreach ($navItems as $key => [$href, $icon, $label]): ?>
            <a
                href="<?php echo htmlspecialchars($href, ENT_QUOTES, 'UTF-8'); ?>"
                class="<?php echo $activePage === $key ? 'active' : ''; ?>"
                <?php echo $activePage === $key ? 'aria-current="page"' : ''; ?>
            >
                <span aria-hidden="true"><?php echo $icon; ?></span>
                <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
            </a>
        <?php endforeach; ?>
    </div>

    <form method="post" action="logout.php" class="adm-logout">
        <input
            type="hidden"
            name="csrf"
            value="<?php echo htmlspecialchars($_SESSION['csrf'], ENT_QUOTES, 'UTF-8'); ?>"
        >
        <button type="submit" class="adm-btn alt">Logout</button>
    </form>
</div>
