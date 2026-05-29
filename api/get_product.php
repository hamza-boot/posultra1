<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/security.php';
init_secure_session();
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'يجب تسجيل الدخول']);
    exit;
}
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/permissions.php';
if (!user_can('view_inventory') && !user_can('edit_inventory')) {
    echo json_encode(['success' => false, 'message' => 'غير مصرح']);
    exit;
}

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
