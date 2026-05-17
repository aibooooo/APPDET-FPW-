<?php
session_start();
require_once __DIR__ . '/../../includes/db.php';

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'create' || $action === 'update') {
    $id       = intval($_POST['id'] ?? 0);
    $title    = trim($_POST['title'] ?? '');
    $category = $_POST['category'] ?? 'General';
    $status   = $_POST['status'] ?? 'Draft';
    $content  = trim($_POST['content'] ?? '');

    $coverPath = null;
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK && !empty($_FILES['cover_image']['tmp_name'])) {
        $uploadDir = __DIR__ . '/../uploads/news/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $ext = strtolower(pathinfo($_FILES['cover_image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif','webp'];
        if (in_array($ext, $allowed)) {
            $fname = 'news_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $dest = $uploadDir . $fname;
            if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $dest)) {
                $coverPath = 'admin/uploads/news/' . $fname;
            }
        }
    }

    if ($action === 'create') {
        $stmt = $pdo->prepare("INSERT INTO news (title, category, status, content, cover_image) VALUES (?,?,?,?,?)");
        $stmt->execute([$title, $category, $status, $content, $coverPath]);
    } else {
        $sql = "UPDATE news SET title=?, category=?, status=?, content=?";
        $params = [$title, $category, $status, $content];
        if ($coverPath) { $sql .= ", cover_image=?"; $params[] = $coverPath; }
        $sql .= " WHERE id=?";
        $params[] = $id;
        $pdo->prepare($sql)->execute($params);
    }
    header("Location: ../news.php");
    exit;
}

if ($action === 'delete' || isset($_GET['delete'])) {
    $id = intval($_GET['delete'] ?? $_POST['id'] ?? 0);
    $pdo->prepare("DELETE FROM news WHERE id=?")->execute([$id]);
    header("Location: ../news.php");
    exit;
}
