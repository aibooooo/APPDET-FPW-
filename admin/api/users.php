<?php
session_start();
require_once __DIR__ . '/../../includes/db.php';

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'create') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $address  = trim($_POST['address'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');

    $parts = explode(' ', $fullName, 2);
    $first = $parts[0];
    $last  = $parts[1] ?? '';
    $username = strtolower(str_replace(' ', '', $fullName)) . rand(100,999);
    $passHash = password_hash('fpw_default_2026', PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, email, username, password_hash, phone, address) VALUES (?,?,?,?,?,?,?)");
    $stmt->execute([$first, $last, $email, $username, $passHash, $phone, $address]);
    header("Location: ../users.php");
    exit;
}

if ($action === 'update') {
    $id       = intval($_POST['id'] ?? 0);
    $fullName = trim($_POST['full_name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $address  = trim($_POST['address'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');

    $parts = explode(' ', $fullName, 2);
    $first = $parts[0];
    $last  = $parts[1] ?? '';

    $pdo->prepare("UPDATE users SET first_name=?, last_name=?, email=?, phone=?, address=? WHERE id=?")->execute([$first, $last, $email, $phone, $address, $id]);
    header("Location: ../users.php");
    exit;
}

if ($action === 'delete' || isset($_GET['delete'])) {
    $id = intval($_GET['delete'] ?? $_POST['id'] ?? 0);
    $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
    header("Location: ../users.php");
    exit;
}
