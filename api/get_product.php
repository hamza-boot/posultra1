<?php
header('Content-Type: application/json; charset=utf-8');
session_start();
require_once __DIR__ . '/../config/db.php';

$id = (int)($_GET['id'] ?? 0);
$branch_id = (int)($_GET['branch_id'] ?? $_SESSION['branch_id'] ?? 1);

$stmt = $pdo->prepare(
    'SELECT p.*, COALESCE(bi.quantity,0) AS quantity, COALESCE(bi.cost_price,0) AS cost_price
     FROM products p
     LEFT JOIN branch_inventory bi ON p.id = bi.product_id AND bi.branch_id = ?
     WHERE p.id = ?'
);
$stmt->execute([$branch_id, $id]);
$row = $stmt->fetch();
if (!$row) {
    echo json_encode(['success' => false, 'message' => 'غير موجود']);
    exit;
}
echo json_encode(['success' => true, 'data' => $row]);
