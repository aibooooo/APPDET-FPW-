<?php
session_start();
require_once __DIR__ . '/../../includes/db.php';

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'create') {
    $name  = trim($_POST['item_name'] ?? '');
    $category = trim($_POST['category'] ?? 'Apparel');
    $description = trim($_POST['description'] ?? '');
    $color = trim($_POST['color'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $unisex = $_POST['unisex'] ?? 'Yes';
    $hasSizes = intval($_POST['has_sizes'] ?? 0);

    // Size handling
    $sizeLabels = $_POST['size_labels'] ?? [];
    $sizeStocks = $_POST['size_stocks'] ?? [];
    $singleStock = intval($_POST['stock'] ?? 0);

    // If has sizes, total stock = sum of all size stocks; otherwise use single stock
    $totalStock = 0;
    $sizeData = [];
    if ($hasSizes && !empty($sizeLabels)) {
        foreach ($sizeLabels as $i => $label) {
            $label = trim($label);
            if ($label === '') continue;
            $qty = max(0, intval($sizeStocks[$i] ?? 0));
            $sizeData[] = ['label' => $label, 'stock' => $qty];
            $totalStock += $qty;
        }
        if (empty($sizeData)) { $hasSizes = 0; $totalStock = $singleStock; }
    } else {
        $hasSizes = 0;
        $totalStock = $singleStock;
    }

    $imagePath = null;
    $extraImages = [];
    $allowed = ['jpg','jpeg','png','gif','webp'];
    $uploadDir = __DIR__ . '/../uploads/merch/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    if (isset($_FILES['images']) && is_array($_FILES['images']['name'])) {
        $count = count($_FILES['images']['name']);
        for ($i = 0; $i < $count; $i++) {
            if ($_FILES['images']['error'][$i] === UPLOAD_ERR_OK && !empty($_FILES['images']['tmp_name'][$i])) {
                $ext = strtolower(pathinfo($_FILES['images']['name'][$i], PATHINFO_EXTENSION));
                if (in_array($ext, $allowed)) {
                    $fname = 'merch_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                    $dest = $uploadDir . $fname;
                    if (move_uploaded_file($_FILES['images']['tmp_name'][$i], $dest)) {
                        $path = 'admin/uploads/merch/' . $fname;
                        if ($imagePath === null) {
                            $imagePath = $path;
                        } else {
                            $extraImages[] = $path;
                        }
                    }
                }
            }
        }
    }

    if ($imagePath === null && isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK && !empty($_FILES['image']['tmp_name'])) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $fname = 'merch_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $dest = $uploadDir . $fname;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                $imagePath = 'admin/uploads/merch/' . $fname;
            }
        }
    }

    $imagesJson = !empty($extraImages) ? json_encode($extraImages) : null;

    // Legacy size field: store comma-separated size labels for backward compat
    $sizeLegacy = $hasSizes ? implode(', ', array_column($sizeData, 'label')) : '';

    $stmt = $pdo->prepare("INSERT INTO merchandise (item_name, category, description, size, color, price, stock, unisex, has_sizes, image_path, extra_images) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
    $stmt->execute([$name, $category, $description, $sizeLegacy, $color, $price, $totalStock, $unisex, $hasSizes, $imagePath, $imagesJson]);
    $merchId = $pdo->lastInsertId();

    // Insert size rows
    if ($hasSizes && !empty($sizeData)) {
        $sizeStmt = $pdo->prepare("INSERT INTO merch_sizes (merch_id, size_label, stock) VALUES (?,?,?)");
        foreach ($sizeData as $sd) {
            $sizeStmt->execute([$merchId, $sd['label'], $sd['stock']]);
        }
    }

    header("Location: ../merchandise.php");
    exit;
}

if ($action === 'inline_update') {
    $id    = intval($_POST['id'] ?? 0);
    $price = floatval($_POST['price'] ?? 0);
    $name  = trim($_POST['item_name'] ?? '');

    // Check if this product has sizes
    $hasSizes = $pdo->prepare("SELECT has_sizes FROM merchandise WHERE id=?");
    $hasSizes->execute([$id]);
    $hs = $hasSizes->fetchColumn();

    if ($hs) {
        // Update per-size stocks
        $sizeIds = $_POST['size_ids'] ?? [];
        $sizeStocks = $_POST['size_stocks'] ?? [];
        $totalStock = 0;
        $updateStmt = $pdo->prepare("UPDATE merch_sizes SET stock=? WHERE id=? AND merch_id=?");
        foreach ($sizeIds as $i => $sizeId) {
            $qty = max(0, intval($sizeStocks[$i] ?? 0));
            $updateStmt->execute([$qty, intval($sizeId), $id]);
            $totalStock += $qty;
        }
        $pdo->prepare("UPDATE merchandise SET item_name=?, price=?, stock=? WHERE id=?")->execute([$name, $price, $totalStock, $id]);
    } else {
        $stock = intval($_POST['stock'] ?? 0);
        $pdo->prepare("UPDATE merchandise SET item_name=?, price=?, stock=? WHERE id=?")->execute([$name, $price, $stock, $id]);
    }

    // If called via fetch (no Referer expecting redirect), return JSON
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'delete' || isset($_GET['delete'])) {
    $id = intval($_POST['id'] ?? $_GET['delete'] ?? 0);
    if ($id > 0) {
        $pdo->prepare("DELETE FROM merchandise WHERE id=?")->execute([$id]);
    }
    header("Location: ../merchandise.php");
    exit;
}
