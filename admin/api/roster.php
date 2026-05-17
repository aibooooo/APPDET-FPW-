<?php
session_start();
require_once __DIR__ . '/../../includes/db.php';

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'upload_image') {
    header('Content-Type: application/json');
    $id = intval($_POST['id'] ?? 0);
    if ($id <= 0) { echo json_encode(['success'=>false,'error'=>'Invalid wrestler id']); exit; }

    if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        $code = $_FILES['image']['error'] ?? -1;
        $msgs = [1=>'File too large (server limit)',2=>'File too large (form limit)',3=>'Partial upload',4=>'No file sent',6=>'No tmp folder',7=>'Cannot write to disk'];
        echo json_encode(['success'=>false,'error'=>$msgs[$code] ?? 'Upload error code '.$code]); exit;
    }

    $uploadDir = __DIR__ . '/../uploads/roster/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
    $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg','jpeg','png','gif','webp'];
    if (!in_array($ext, $allowed)) { echo json_encode(['success'=>false,'error'=>'File type not allowed: '.$ext]); exit; }

    $fname = 'wrestler_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest  = $uploadDir . $fname;
    if (!move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
        echo json_encode(['success'=>false,'error'=>'Could not save file. Dir writable: '.(is_writable($uploadDir)?'yes':'NO')]); exit;
    }

    $imagePath = 'admin/uploads/roster/' . $fname;
    // Update wrestlers table
    $pdo->prepare("UPDATE wrestlers SET image_path=? WHERE id=?")->execute([$imagePath, $id]);
    // Upsert wrestler_images
    $pdo->prepare("UPDATE wrestler_images SET is_primary=0 WHERE wrestler_id=?")->execute([$id]);
    $pdo->prepare("INSERT INTO wrestler_images (wrestler_id, image_path, is_primary) VALUES (?,?,1)")->execute([$id, $imagePath]);

    echo json_encode(['success'=>true,'image_path'=>$imagePath]);
    exit;
}

if ($action === 'create' || $action === 'update') {
    $id        = intval($_POST['id'] ?? 0);
    $ringName  = trim($_POST['ring_name'] ?? '');
    $weight    = trim($_POST['weight'] ?? '');
    $division  = $_POST['division'] ?? "Men's";
    $status    = $_POST['status'] ?? 'Active';
    $matches   = intval($_POST['total_matches'] ?? 0);
    $wins      = intval($_POST['wins'] ?? 0);
    $losses    = intval($_POST['losses'] ?? 0);

    $imagePath = null;
    $uploadError = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $uploadError = 'Upload error code: ' . $_FILES['image']['error'];
        } else {
            $uploadDir = __DIR__ . '/../uploads/roster/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png','gif','webp'];
            if (in_array($ext, $allowed)) {
                $fname = 'wrestler_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $dest = $uploadDir . $fname;
                if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                    $imagePath = 'admin/uploads/roster/' . $fname;
                } else {
                    $uploadError = 'move_uploaded_file failed. Dir writable: ' . (is_writable($uploadDir) ? 'yes' : 'NO');
                    error_log('FPW Upload Error: ' . $uploadError . ' dest=' . $dest);
                }
            } else {
                $uploadError = 'File type not allowed: ' . $ext;
            }
        }
    }

    if ($action === 'create') {
        $stmt = $pdo->prepare("INSERT INTO wrestlers (ring_name, weight, division, status, total_matches, wins, losses, image_path) VALUES (?,?,?,?,?,?,?,?)");
        $stmt->execute([$ringName, $weight, $division, $status, $matches, $wins, $losses, $imagePath]);
        $wrestlerId = $pdo->lastInsertId();

        if ($imagePath) {
            // Mark previous primaries (none yet, but safe to do)
            $pdo->prepare("UPDATE wrestler_images SET is_primary=0 WHERE wrestler_id=?")->execute([$wrestlerId]);
            $pdo->prepare("INSERT INTO wrestler_images (wrestler_id, image_path, is_primary) VALUES (?,?,1)")->execute([$wrestlerId, $imagePath]);
        }
    } else {
        $sql = "UPDATE wrestlers SET ring_name=?, weight=?, division=?, status=?, total_matches=?, wins=?, losses=?";
        $params = [$ringName, $weight, $division, $status, $matches, $wins, $losses];
        if ($imagePath) { $sql .= ", image_path=?"; $params[] = $imagePath; }
        $sql .= " WHERE id=?";
        $params[] = $id;
        $pdo->prepare($sql)->execute($params);

        if ($imagePath) {
            $pdo->prepare("UPDATE wrestler_images SET is_primary=0 WHERE wrestler_id=?")->execute([$id]);
            $pdo->prepare("INSERT INTO wrestler_images (wrestler_id, image_path, is_primary) VALUES (?,?,1)")->execute([$id, $imagePath]);
        }
    }
    header("Location: ../roster.php" . ($uploadError ? "?upload_error=" . urlencode($uploadError) : ""));
    exit;
}

if ($action === 'delete' || isset($_GET['delete'])) {
    $id = intval($_GET['delete'] ?? $_POST['id'] ?? 0);
    $pdo->prepare("DELETE FROM wrestlers WHERE id=?")->execute([$id]);
    header("Location: ../roster.php");
    exit;
}

if ($action === 'toggle_featured') {
    $id = intval($_POST['id'] ?? 0);
    if ($id > 0) {
        $pdo->prepare("UPDATE wrestlers SET featured = NOT featured WHERE id=?")->execute([$id]);
    }
    header("Location: ../roster.php");
    exit;
}
