<?php
session_start();
require_once "auth.php";

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$loggedIn = !empty($_SESSION['user_id']);
$isAdmin  = false;
if ($loggedIn && $pdo) {
    $currentRole = refreshRole($pdo);
    if ($currentRole === null) {
        $loggedIn = false;
    } elseif ($currentRole === 'admin') {
        $isAdmin = true;
    }
}

if (!empty($requireAuth) && !$loggedIn) {
    header("Location: landingpage.php");
    exit;
}

// ==========================================================
// R88 Trading — siaahome.php
// Same markup/behaviour as siaahome.html, but data-driven.
// ==========================================================

$siteName = 'R88 Trading';
$tagline  = 'Better Stock Control. Faster Operations. Happier Customers.';

// Small helper for safe output
function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

// Hero product cards (class, label, background image, target page)
$cards = [
    ['class' => 'c1', 'label' => 'Roof',     'img' => 'pictureSiaa2.jpg', 'go' => 'Roof'],
    ['class' => 'c2', 'label' => 'Glass',    'img' => 'pictureSiaa3.jpg', 'go' => 'Glass'],
    ['class' => 'c3', 'label' => 'Aluminum', 'img' => 'pictureSiaa.jpg',  'go' => 'Aluminum'],
];

// Product catalogue: category => list of types (name, short description, swatch colours)
$catalog = [
    'Roof' => [
        ['Corrugated Sheet',   'Classic wavy profile. Light, affordable and easy to install.',        '#8e9bb5', '#c9d1dc'],
        ['Rib-Type Long Span', 'Cut to length for one-piece runs with fewer leaks.',                  '#4b5159', '#a9b0b8'],
        ['Tile-Span',          'Pre-painted sheet with a clay-tile look.',                            '#a8553a', '#d98b6a'],
        ['Insulated Panel',    'Steel skin with an insulating core to keep the heat out.',            '#6c7a89', '#dfe5ea'],
        ['Polycarbonate',      'Translucent roofing for carports, walkways and skylights.',           '#7cc3d6', '#e2f3f8'],
        ['Ridge & Accessories','Ridge rolls, flashings, gutters and fasteners.',                      '#3b4a45', '#8aa095'],
    ],
    'Glass' => [
        ['Clear Glass',     'Standard float glass for windows and doors.',                            '#b9dfe8', '#eaf6f9'],
        ['Tinted Glass',    'Reduces glare and heat. Available in bronze, grey and green.',           '#4f6b73', '#9fb8bf'],
        ['Tempered Glass',  'Heat-treated for strength. Breaks into small, safer pieces.',            '#2a7d96', '#8fd0e2'],
        ['Laminated Glass', 'Two layers bonded together. Holds in place when cracked.',               '#5d8fa3', '#cfe4ec'],
        ['Frosted Glass',   'Diffused finish for bathrooms and partitions.',                          '#c8d6da', '#f1f5f6'],
        ['Mirror',          'Silvered glass cut to size for walls and cabinets.',                     '#9aa6ad', '#e6eaec'],
    ],
    'Aluminum' => [
        ['Sliding Window & Door Frames', 'Powder-coated frames for sliding systems.',                 '#4b5159', '#c9cdd2'],
        ['Casement & Awning Frames',     'Side- or top-hinged frames with tight seals.',              '#59616b', '#b5bcc4'],
        ['Composite Panel',              'Flat panels for facades, signage and cladding.',            '#1a7d96', '#7fc4d6'],
        ['Tubes & Square Bars',          'Hollow sections for railings, frames and fabrication.',     '#8e9bb5', '#d7dde6'],
        ['Angle & Flat Bars',            'Structural sections cut to your length.',                   '#6b7280', '#c4c9d0'],
        ['Plain Sheet & Checkered Plate','Sheets for roofing, flooring and trim.',                    '#a9b0b8', '#e4e7ea'],
    ],
];

// ----------------------------------------------------------
// Live inventory from the database (same table inventory.php uses)
// ----------------------------------------------------------
require_once "db.php"; // provides $pdo (PDO instance, or null if the connection failed)

// Inventory category name => catalogue tab name
$catAlias = [
    'roof' => 'Roof', 'roofing' => 'Roof',
    'glass' => 'Glass',
    'aluminum' => 'Aluminum', 'aluminium' => 'Aluminum',
    'stainless' => 'Aluminum', 'stainless steel' => 'Aluminum',
];

// Match an inventory item name/category to its local product photo in Products/
function productImagePath(string $name, string $category = ''): string {
    $n = strtolower(trim($name));
    if (strpos($n, 'wpc') !== false) {
        if (strpos($n, '27') !== false) return 'Products/wpc-panel-27mm.jpg';
        if (strpos($n, '24') !== false) return 'Products/wpc-panel-24mm.jpg';
        if (strpos($n, '14') !== false) return 'Products/wpc-panel-14mm.jpg';
        return 'Products/wpc-panel-9mm.jpg';
    }
    if (strpos($n, 'pvc ceiling') !== false) {
        if (strpos($n, '10') !== false) return 'Products/pvc-ceiling-10.jpg';
        return 'Products/pvc-ceiling-8.jpg';
    }
    if (strpos($n, 'twin wall') !== false) return 'Products/twin-wall-polycarbonate.jpg';
    if (strpos($n, 'embossed') !== false) return 'Products/solid-polycarbonate-embossed.jpg';
    if (strpos($n, 'solid polycarbonate') !== false) {
        if (strpos($n, '4.5') !== false) return 'Products/solid-polycarbonate-45mm.jpg';
        if (strpos($n, '3mm') !== false) return 'Products/solid-polycarbonate-3mm.jpg';
        return 'Products/solid-polycarbonate-2mm.jpg';
    }
    if (strpos($n, 'corrugated') !== false) return 'Products/corrugated-sheet.jpg';
    if (strpos($n, 'rib-type') !== false || strpos($n, 'rib type') !== false) return 'Products/rib-type-long-span.jpg';
    if (strpos($n, 'tile-span') !== false || strpos($n, 'tile span') !== false) return 'Products/tile-span.jpg';
    if (strpos($n, 'bended') !== false || strpos($n, 'flashing') !== false) return 'Products/bended-flashing.jpg';
    if (strpos($n, 'sealant') !== false) return 'Products/sealant.jpg';
    if (strpos($n, 'tekscrew') !== false || strpos($n, 'screw') !== false) return 'Products/tekscrew.png';
    if (strpos($n, 'p.e. foam') !== false || strpos($n, 'pe foam') !== false || strpos($n, 'insulation') !== false) return 'Products/pe-foam-insulation.png';
    if (strpos($n, 'rivet') !== false) return 'Products/blind-rivets.jpg';
    if (strpos($n, 'stainless') !== false) return 'Products/stainless-sheet.jpg';
    if (strpos($n, 'aluminum') !== false || strpos($n, 'h-profile') !== false || strpos($n, 'u clip') !== false) {
        return 'Products/aluminum-profile.jpg';
    }

    $c = strtolower(trim($category));
    if (strpos($c, 'glass') !== false) return 'pictureSiaa.jpg';
    if (strpos($c, 'alum') !== false) return 'pictureSiaa3.jpg';
    if (strpos($c, 'stain') !== false) return 'Products/stainless-sheet.jpg';
    return 'pictureSiaa2.jpg';
}

function stockLabel(int $qty): array {
    if ($qty > 20) return ['In Stock', 'in'];
    if ($qty > 0)  return ['Low Stock', 'low'];
    return ['Out of Stock', 'out'];
}

// Display one clean product name by removing variant sizes/thicknesses.
function productDisplayName(string $name): string {
    $name = trim($name);
    $name = preg_replace('/\s*[-–—]\s*\d+(?:\.\d+)?\s*(?:mm|cm|m|in|inch|inches|ft|feet|["”’])\s*$/iu', '', $name) ?? $name;
    $name = preg_replace('/\s+\d+(?:\.\d+)?\s*(?:mm|cm|m|in|inch|inches|ft|feet|["”’])\s*$/iu', '', $name) ?? $name;
    return trim($name);
}

$stock = ['Roof' => [], 'Glass' => [], 'Aluminum' => []];
if ($pdo) {
    try {
        $rows = $pdo->query(
            "SELECT id, itemNumber, itemName, itemDesc, itemCateg, itemQuant
             FROM tbl_inventoryinfo
             WHERE itemQuant > 0
             ORDER BY itemName"
        )->fetchAll();
        $grouped = [];
        foreach ($rows as $r) {
            $key = $catAlias[strtolower(trim((string) ($r['itemCateg'] ?? '')))] ?? null;
            if (!$key) continue;

            $displayName = productDisplayName((string) $r['itemName']);
            $variantName = (string) $r['itemName'];
            $groupKey = strtolower($displayName);
            if (!isset($grouped[$key][$groupKey])) {
                $r['itemName'] = $displayName;
                $r['itemQuant'] = (int) $r['itemQuant'];
                $r['variants'] = [[
                    'id' => (int) $r['id'],
                    'name' => $variantName,
                    'qty' => (int) $r['itemQuant'],
                ]];
                $grouped[$key][$groupKey] = $r;
            } else {
                $grouped[$key][$groupKey]['itemQuant'] += (int) $r['itemQuant'];
                $grouped[$key][$groupKey]['variants'][] = [
                    'id' => (int) $r['id'],
                    'name' => (string) $r['itemName'],
                    'qty' => (int) $r['itemQuant'],
                ];
            }
        }
        foreach ($stock as $category => $_items) {
            $stock[$category] = array_values($grouped[$category] ?? []);
        }
    } catch (PDOException $e) {
        // Leave $stock empty: the page still works without live stock
    }
}

// Keep the customer-facing catalogue in sync with products that are actually available.
$catalogSwatches = [
    'Roof' => ['#8e9bb5', '#c9d1dc'],
    'Glass' => ['#b9dfe8', '#eaf6f9'],
    'Aluminum' => ['#59616b', '#c9cdd2'],
];
foreach ($stock as $cat => $items) {
    $catalog[$cat] = [];
    foreach ($items as $item) {
        $desc = trim((string) ($item['itemDesc'] ?? ''));
        $catalog[$cat][] = [
            (string) $item['itemName'],
            $desc !== '' ? $desc : 'Available for your next project.',
            $catalogSwatches[$cat][0],
            $catalogSwatches[$cat][1],
            (string) ($item['itemNumber'] ?? ''),
        ];
    }
}


// Fresh list used by the products and order pages.
$orderable = [];
if ($pdo) {
    try {
        $orderable = $pdo->query("SELECT id, itemNumber, itemName, itemCateg, itemQuant FROM tbl_inventoryinfo WHERE itemQuant > 0 ORDER BY itemCateg, itemName")->fetchAll();
    } catch (PDOException $e) { $orderable = []; }
}
