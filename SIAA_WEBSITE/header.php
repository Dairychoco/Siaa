<?php
// includes/header.php
if (!isset($pageTitle)) {
    $pageTitle = 'R88 TRADING';
}
if (!isset($activePage)) {
    $activePage = 'home';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?> - R88 TRADING</title>
    <link rel="stylesheet" href="homedbStyle.css">
</head>
<body>

<nav class="navbar">
    <a href="homedb.php" class="brand">
        <div class="brand-icon">R88</div>
        <span>TRADING</span>
    </a>
    
    <ul class="nav-links">
        <li><a href="homedb.php" class="<?php echo $activePage === 'home' ? 'active' : ''; ?>">Home</a></li>
        <li><a href="inventory.php" class="<?php echo $activePage === 'inventory' ? 'active' : ''; ?>">Inventory</a></li>
        <li><a href="order.php" class="<?php echo $activePage === 'orders' ? 'active' : ''; ?>">Orders</a></li>
        <li><a href="notification.php" class="<?php echo $activePage === 'notifications' ? 'active' : ''; ?>">Notifications</a></li>
        <li><a href="reports.php" class="<?php echo $activePage === 'reports' ? 'active' : ''; ?>">Reports</a></li>
    </ul>

    </div>
</nav>