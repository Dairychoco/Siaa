<?php
$pageTitle = "Orders Management";
$activePage = "orders";
require_once "header.php";
require_once "db.php"; // provides $pdo (PDO instance, or null if the connection failed)

// Orders placed from siaahome.php are stored in tbl_orderinfo
$orders = [];
$dbError = false;

if ($pdo) {
    try {
        $stmt = $pdo->query(
            "SELECT id, orderID, orderName, email, orderDetails, `date`
             FROM tbl_orderinfo
             ORDER BY id DESC"
        );
        $orders = $stmt->fetchAll();
    } catch (PDOException $e) {
        $dbError = true;
    }
} else {
    $dbError = true;
}
?>

<main class="page-container">
    <div class="page-header">
        <h1 class="page-title">Customer Orders</h1>
    </div>

    <div class="data-table-container">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Customer Name</th>
                    <th>Email</th>
                    <th>Order Details</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($dbError): ?>
                <tr>
                    <td colspan="5" style="text-align:center;">Unable to load orders. Please check the database connection.</td>
                </tr>
                <?php elseif (empty($orders)): ?>
                <tr>
                    <td colspan="5" style="text-align:center;">No orders yet.</td>
                </tr>
                <?php endif; ?>

                <?php foreach ($orders as $ord): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars((string) $ord['orderID']); ?></strong></td>
                    <td><?php echo htmlspecialchars((string) $ord['orderName']); ?></td>
                    <td><?php echo htmlspecialchars((string) $ord['email']); ?></td>
                    <td><?php echo nl2br(htmlspecialchars((string) $ord['orderDetails'])); ?></td>
                    <td><?php echo htmlspecialchars((string) $ord['date']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>

<?php require_once "footer.php"; ?>