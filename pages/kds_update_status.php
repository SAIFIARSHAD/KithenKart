<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

// Only admin + kds
requireRole('admin','kds');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid method']);
    exit;
}

$id     = (int)($_POST['id']     ?? 0);
$status = $_POST['status']       ?? '';

$allowed = ['pending','preparing','ready','served'];
if (!$id || !in_array($status, $allowed, true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid data']);
    exit;
}

mysqli_query($conn,
    "UPDATE orders SET status='$status' WHERE id=$id"
);

echo json_encode(['success' => true]);
