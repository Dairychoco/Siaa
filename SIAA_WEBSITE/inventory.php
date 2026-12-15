<?php
$pageTitle = "Inventory Management";
$activePage = "inventory";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "auth.php";
requireAdminGuard($pdo);

// Derive the status label from quantity
function stockStatus(int $qty): string {
    if ($qty > 20) return "In Stock";
    if ($qty > 0)  return "Low Stock";
    return "Out of Stock";
}

$errors = [];
$old = ['itemNumber' => '', 'itemName' => '', 'itemCateg' => '', 'itemQuant' => '', 'itemDesc' => ''];
$stockError = '';

// Handle POST actions BEFORE any HTML output so redirects work
if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST') {

    // --- Add product ---
    if (isset($_POST['add_product'])) {
        $old['itemNumber'] = trim($_POST['itemNumber'] ?? '');
        $old['itemName']   = trim($_POST['itemName'] ?? '');
        $old['itemCateg']  = trim($_POST['itemCateg'] ?? '');
        $old['itemQuant']  = trim($_POST['itemQuant'] ?? '');
        $old['itemDesc']   = trim($_POST['itemDesc'] ?? '');

        if ($old['itemNumber'] === '') $errors[] = "SKU is required.";
        if ($old['itemName'] === '')   $errors[] = "Item name is required.";
        if ($old['itemCateg'] === '')  $errors[] = "Category is required.";

        if ($old['itemQuant'] === '' || filter_var($old['itemQuant'], FILTER_VALIDATE_INT) === false || (int) $old['itemQuant'] < 0) {
            $errors[] = "Quantity must be a whole number, 0 or higher.";
        }

        // Prevent duplicate SKUs
        if (!$errors) {
            $check = $pdo->prepare("SELECT COUNT(*) FROM tbl_inventoryinfo WHERE itemNumber = ?");
            $check->execute([$old['itemNumber']]);
            if ($check->fetchColumn() > 0) {
                $errors[] = "That SKU already exists.";
            }
        }

        if (!$errors) {
            $qty = (int) $old['itemQuant'];
            $stmt = $pdo->prepare(
                "INSERT INTO tbl_inventoryinfo (itemNumber, itemName, itemDesc, itemCateg, itemQuant, itemStats)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $old['itemNumber'],
                $old['itemName'],
                $old['itemDesc'] !== '' ? $old['itemDesc'] : null,
                $old['itemCateg'],
                $qty,
                stockStatus($qty),
            ]);

            // Post/Redirect/Get: avoids re-submitting on refresh
            header("Location: inventory.php?added=1");
            exit;
        }
    }

    // --- Add stock to an existing product ---
    if (isset($_POST['add_stock'])) {
        $itemId = filter_var($_POST['item_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $amount = filter_var($_POST['stock_amount'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($itemId === false || $amount === false) {
            $stockError = 'Enter a valid item and a stock quantity of at least 1.';
        } else {
            $pdo->beginTransaction();
            $find = $pdo->prepare('SELECT itemQuant FROM tbl_inventoryinfo WHERE id = ? FOR UPDATE');
            $find->execute([$itemId]);
            $current = $find->fetchColumn();

            if ($current === false) {
                $pdo->rollBack();
                $stockError = 'That inventory item could not be found.';
            } else {
                $newQty = (int)$current + (int)$amount;
                $update = $pdo->prepare('UPDATE tbl_inventoryinfo SET itemQuant = ?, itemStats = ? WHERE id = ?');
                $update->execute([$newQty, stockStatus($newQty), $itemId]);
                $pdo->commit();
                header('Location: inventory.php?stock_added=1');
                exit;
            }
        }
    }

}

// Fetch inventory
$inventory = [];
$dbError = false;

if ($pdo) {
    try {
        $stmt = $pdo->query(
            "SELECT id, itemNumber, itemName, itemCateg, itemQuant
             FROM tbl_inventoryinfo
             ORDER BY itemCateg, itemName"
        );
        $inventory = $stmt->fetchAll();
    } catch (PDOException $e) {
        $dbError = true;
    }
} else {
    $dbError = true;
}

// Category suggestions: defaults + whatever already exists
$categories = array_unique(array_merge(
    ['Roofing', 'Glass', 'Aluminum'],
    array_filter(array_column($inventory, 'itemCateg'))
));

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?> - R88 TRADING</title>
<link rel="icon" type="image/png" href="favicon.png?v=2">
    <link rel="stylesheet" href="homedbStyle.css?v=<?php echo (int) @filemtime(__DIR__ . '/homedbStyle.css'); ?>">
    <style>
        .stock-add-form { display: flex; align-items: center; gap: 6px; width: max-content; margin: 0; }
        .stock-add-form .stock-add-qty { width: 68px; min-width: 68px; padding: 7px 8px; font-size: 13px; }
        .stock-add-form .stock-add-button { padding: 7px 10px; font-size: 12px; white-space: nowrap; }
        @media (max-width: 600px) {
            .stock-add-form { width: auto; }
            .stock-add-form .stock-add-qty { width: 58px; min-width: 58px; }
            .stock-add-form .stock-add-button { padding: 6px 8px; }
        }
    </style>
</head>
<body class="adm-body">

<?php require_once "adm_nav.php"; ?>

<main class="adm">

    <div class="adm-top">
        <div>
            <h1>Inventory Control</h1>
            <p>Manage products and stock levels</p>
        </div>
    </div>

    <?php if (isset($_GET['added'])): ?>
        <div id="flashMsg" class="adm-flash ok" role="status">Product added successfully.</div>
    <?php endif; ?>
    <?php if (isset($_GET['stock_added'])): ?>
        <div id="flashMsg" class="adm-flash ok" role="status">Stock added successfully.</div>
    <?php endif; ?>
    <?php if ($stockError): ?>
        <div class="adm-flash err" role="alert"><?php echo htmlspecialchars($stockError); ?></div>
    <?php endif; ?>
    <section class="adm-card">
        <div class="adm-card-h">
            <h2>Products <span class="adm-count">(<?php echo count($inventory); ?>)</span></h2>
            <div class="adm-tools">
                <form id="inventorySearch" class="adm-search" role="search">
                    <input type="search" id="inventorySearchInput" placeholder="Search by SKU or product name" aria-label="Search inventory by SKU or product name">
                    <button type="submit" class="adm-btn">Search</button>
                </form>
                <button type="button" id="openAddModal" class="adm-btn">+ Add product</button>
            </div>
        </div>

        <div class="adm-table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>SKU</th>
                        <th>Item Description</th>
                        <th>Category</th>
                        <th>Quantity</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($dbError): ?>
                    <tr><td colspan="6" class="adm-empty">Unable to load inventory. Please check the database connection.</td></tr>
                    <?php elseif (empty($inventory)): ?>
                    <tr><td colspan="6" class="adm-empty">No inventory items found.</td></tr>
                    <?php endif; ?>
                    <tr id="searchEmpty" class="search-empty">
                        <td colspan="6" class="adm-empty">No matching inventory items found.</td>
                    </tr>

                    <?php foreach ($inventory as $item): ?>
                    <?php $qty = (int) $item['itemQuant']; ?>
                    <tr class="inventory-row" data-search="<?php echo htmlspecialchars(strtolower($item['itemNumber'] . ' ' . $item['itemName']), ENT_QUOTES, 'UTF-8'); ?>">
                        <td><?php echo htmlspecialchars($item['itemNumber']); ?></td>
                        <td><?php echo htmlspecialchars($item['itemName']); ?></td>
                        <td><?php echo htmlspecialchars($item['itemCateg'] ?? ''); ?></td>
                        <td><strong><?php echo $qty; ?></strong></td>
                        <td>
                            <?php if ($qty > 20): ?>
                                <span class="adm-badge success">In Stock</span>
                            <?php elseif ($qty > 0): ?>
                                <span class="adm-badge warning">Low Stock</span>
                            <?php else: ?>
                                <span class="adm-badge danger">Out of Stock</span>
                            <?php endif; ?>
                        </td>
                        <td class="adm-nowrap">
                            <form method="post" class="stock-add-form">
                                <input type="hidden" name="add_stock" value="1">
                                <input type="hidden" name="item_id" value="<?php echo (int)$item['id']; ?>">
                                <input class="stock-add-qty" type="number" name="stock_amount" min="1" step="1" value="1" aria-label="Quantity of stock to add for <?php echo htmlspecialchars($item['itemName'], ENT_QUOTES, 'UTF-8'); ?>" required>
                                <button type="submit" class="adm-btn stock-add-button">Add stock</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Add Product modal -->
    <div id="addModal" class="modal-overlay<?php echo $errors ? ' is-open' : ''; ?>" aria-hidden="<?php echo $errors ? 'false' : 'true'; ?>">
        <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="addModalTitle">
            <button type="button" class="modal-close" id="closeAddModal" aria-label="Close">&times;</button>
    
            <h2 id="addModalTitle" class="modal-title">Add New Product</h2>
            <p class="modal-sub">Fill in the details below to add an item to your inventory.</p>
    
            <?php if ($errors): ?>
                <div class="form-errors">
                    <?php foreach ($errors as $err): ?>
                        <div><?php echo htmlspecialchars($err); ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
    
            <form method="post" class="modal-form" autocomplete="off">
                <input type="hidden" name="add_product" value="1">
    
                <div class="field">
                    <label for="f_sku">SKU</label>
                    <input type="text" id="f_sku" name="itemNumber" required maxlength="100" placeholder="e.g. 01"
                           value="<?php echo htmlspecialchars($old['itemNumber']); ?>">
                </div>
    
                <div class="field">
                    <label for="f_name">Item Name</label>
                    <input type="text" id="f_name" name="itemName" required maxlength="255" placeholder="e.g. Corrugated Steel Sheet"
                           value="<?php echo htmlspecialchars($old['itemName']); ?>">
                </div>
    
                <div class="field-row">
                    <div class="field">
                        <label for="f_cat">Category</label>
                        <input type="text" id="f_cat" name="itemCateg" list="category-list" required maxlength="100" placeholder="e.g. Roofing"
                               value="<?php echo htmlspecialchars($old['itemCateg']); ?>">
                        <datalist id="category-list">
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat); ?>">
                            <?php endforeach; ?>
                        </datalist>
                    </div>
    
                    <div class="field">
                        <label for="f_qty">Quantity</label>
                        <input type="number" id="f_qty" name="itemQuant" min="0" step="1" required placeholder="0"
                               value="<?php echo htmlspecialchars($old['itemQuant']); ?>">
                    </div>
                </div>
    
                <div class="field">
                    <label for="f_desc">Description <span class="optional">(optional)</span></label>
                    <textarea id="f_desc" name="itemDesc" rows="3" placeholder="Short notes about this item"><?php echo htmlspecialchars($old['itemDesc']); ?></textarea>
                </div>
    
                <button type="submit" class="adm-btn modal-submit">Save Product</button>
                <button type="button" class="modal-cancel" id="cancelAddModal">Cancel</button>
            </form>
        </div>
    </div>

</main>

<script src="inventory.js" defer></script>

<?php require_once "footer.php"; ?>
