<?php
$pageTitle = "Inventory Management";
$activePage = "inventory";
require_once "db.php"; // provides $pdo (PDO instance, or null if the connection failed)

// Derive the status label from quantity
function stockStatus(int $qty): string {
    if ($qty > 20) return "In Stock";
    if ($qty > 0)  return "Low Stock";
    return "Out of Stock";
}

$errors = [];
$old = ['itemNumber' => '', 'itemName' => '', 'itemCateg' => '', 'itemQuant' => '', 'itemDesc' => ''];
$actionError = '';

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

    // --- Remove product ---
    if (isset($_POST['remove_product'])) {
        $itemId = filter_var($_POST['item_id'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        if ($itemId === false) {
            $actionError = "Invalid inventory item.";
        } else {
            $stmt = $pdo->prepare("DELETE FROM tbl_inventoryinfo WHERE id = ?");
            $stmt->execute([$itemId]);

            if ($stmt->rowCount() === 0) {
                $actionError = "That inventory item could not be found.";
            } else {
                header("Location: inventory.php?removed=1");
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

require_once "header.php";
?>

<style>
    .flash-success {
        background: rgba(34, 197, 94, 0.12);
        border: 1px solid rgba(34, 197, 94, 0.45);
        color: #4ade80;
        padding: 0.75rem 1rem;
        border-radius: 10px;
        margin-bottom: 1rem;
        transition: opacity 0.5s ease, transform 0.5s ease;
    }
    .flash-success.is-hiding { opacity: 0; transform: translateY(-6px); }

    .flash-error {
        background: rgba(239, 68, 68, 0.12);
        border: 1px solid rgba(239, 68, 68, 0.45);
        color: #fca5a5;
        padding: 0.75rem 1rem;
        border-radius: 10px;
        margin-bottom: 1rem;
    }

    .item-actions { white-space: nowrap; }
    .remove-form { display: inline; }
    .btn-remove {
        background: transparent;
        border: 1px solid rgba(239, 68, 68, 0.55);
        color: #fca5a5;
        cursor: pointer;
        padding: 0.4rem 0.65rem;
        border-radius: 7px;
        font: inherit;
        font-size: 0.85rem;
    }
    .btn-remove:hover { background: rgba(239, 68, 68, 0.15); color: #fff; }

    .inventory-search {
        display: flex;
        gap: 0.6rem;
        margin-bottom: 1.25rem;
        max-width: 620px;
    }
    .inventory-search input {
        flex: 1;
        min-width: 0;
        background: #0a1a12;
        color: #fff;
        border: 1px solid rgba(255, 255, 255, 0.14);
        border-radius: 8px;
        padding: 0.65rem 0.8rem;
        font: inherit;
    }
    .inventory-search input:focus {
        outline: none;
        border-color: #22c55e;
        box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.2);
    }
    .inventory-search button { white-space: nowrap; }
    .search-empty { display: none; }

    .modal-overlay {
        position: fixed; inset: 0; z-index: 1000;
        display: none; align-items: center; justify-content: center;
        padding: 1rem;
        background: rgba(2, 10, 7, 0.72);
        backdrop-filter: blur(4px);
    }
    .modal-overlay.is-open { display: flex; animation: modalFade 0.2s ease; }

    .modal-card {
        position: relative;
        width: 100%; max-width: 440px; max-height: 92vh; overflow-y: auto;
        background: #0f2219;
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 18px;
        padding: 2rem 2rem 1.75rem;
        box-shadow: 0 24px 60px rgba(0, 0, 0, 0.55);
        animation: modalPop 0.25s ease;
    }
    .modal-close {
        position: absolute; top: 0.75rem; right: 0.9rem;
        background: none; border: 0; cursor: pointer;
        color: #9db5a8; font-size: 1.6rem; line-height: 1;
    }
    .modal-close:hover { color: #fff; }

    .modal-title { margin: 0 0 0.35rem; font-size: 1.6rem; text-align: center; }
    .modal-sub   { margin: 0 0 1.5rem; text-align: center; color: #9db5a8; font-size: 0.9rem; }

    .form-errors {
        background: rgba(239, 68, 68, 0.12);
        border: 1px solid rgba(239, 68, 68, 0.45);
        color: #fca5a5;
        padding: 0.65rem 0.9rem; border-radius: 10px;
        margin-bottom: 1rem; font-size: 0.875rem;
    }

    .modal-form .field { margin-bottom: 1rem; }
    .modal-form .field-row { display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; }
    .modal-form label { display: block; margin-bottom: 0.35rem; font-size: 0.85rem; color: #cfe3d8; }
    .modal-form .optional { color: #7f9a8c; }

    .modal-form input,
    .modal-form textarea {
        width: 100%; box-sizing: border-box;
        background: #0a1a12;
        color: #fff;
        border: 1px solid rgba(255, 255, 255, 0.14);
        border-radius: 10px;
        padding: 0.65rem 0.8rem;
        font: inherit; font-size: 0.95rem;
        outline: none;
        transition: border-color 0.15s, box-shadow 0.15s;
    }
    .modal-form textarea { resize: vertical; }
    .modal-form input::placeholder,
    .modal-form textarea::placeholder { color: #5f7a6c; }
    .modal-form input:focus,
    .modal-form textarea:focus {
        border-color: #22c55e;
        box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.2);
    }

    .modal-submit { width: 100%; padding: 0.75rem; font-size: 1rem; margin-top: 0.25rem; }
    .modal-cancel {
        display: block; width: 100%; margin-top: 0.6rem;
        background: none; border: 0; cursor: pointer;
        color: #9db5a8; font: inherit; font-size: 0.875rem; padding: 0.4rem;
    }
    .modal-cancel:hover { color: #fff; }

    @keyframes modalFade { from { opacity: 0; } to { opacity: 1; } }
    @keyframes modalPop  { from { opacity: 0; transform: translateY(12px) scale(0.98); } to { opacity: 1; transform: none; } }
</style>

<main class="page-container">
    <div class="page-header">
        <h1 class="page-title">Inventory Control</h1>
    </div>

    <?php if (isset($_GET['added'])): ?>
        <div id="flashMsg" class="flash-success" role="status">Product added successfully.</div>
    <?php endif; ?>
    <?php if (isset($_GET['removed'])): ?>
        <div id="flashMsg" class="flash-success" role="status">Product removed successfully.</div>
    <?php endif; ?>
    <?php if ($actionError): ?>
        <div class="flash-error" role="alert"><?php echo htmlspecialchars($actionError); ?></div>
    <?php endif; ?>

    <div style="margin-bottom: 1.25rem;">
        <button type="button" id="openAddModal" class="btn btn-primary">+ Add Product</button>
    </div>

    <form id="inventorySearch" class="inventory-search" role="search">
        <input type="search" id="inventorySearchInput" placeholder="Search by SKU or product name" aria-label="Search inventory by SKU or product name">
        <button type="submit" class="btn btn-primary">Search</button>
    </form>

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

                <button type="submit" class="btn btn-primary modal-submit">Save Product</button>
                <button type="button" class="modal-cancel" id="cancelAddModal">Cancel</button>
            </form>
        </div>
    </div>

    <div class="data-table-container">
        <table class="data-table">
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
                <tr>
                    <td colspan="6" style="text-align:center;">Unable to load inventory. Please check the database connection.</td>
                </tr>
                <?php elseif (empty($inventory)): ?>
                <tr>
                    <td colspan="6" style="text-align:center;">No inventory items found.</td>
                </tr>
                <?php endif; ?>
                <tr id="searchEmpty" class="search-empty">
                    <td colspan="6" style="text-align:center;">No matching inventory items found.</td>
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
                            <span class="status-badge badge-success">In Stock</span>
                        <?php elseif ($qty > 0): ?>
                            <span class="status-badge badge-warning">Low Stock</span>
                        <?php else: ?>
                            <span class="status-badge badge-danger">Out of Stock</span>
                        <?php endif; ?>
                    </td>
                    <td class="item-actions">
                        <form method="post" class="remove-form" onsubmit="return confirm('Remove this item from inventory?');">
                            <input type="hidden" name="remove_product" value="1">
                            <input type="hidden" name="item_id" value="<?php echo (int) $item['id']; ?>">
                            <button type="submit" class="btn-remove">Remove</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>

<script src="inventory.js" defer></script>

<?php require_once "footer.php"; ?>
