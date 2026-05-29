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
if (!user_can('use_pos') && !user_can('view_inventory')) {
    echo json_encode(['success' => false, 'message' => 'غير مصرح']);
    exit;
}
require_once __DIR__ . '/../includes/inventory_log.php';

$branch_id = (int)($_GET['branch_id'] ?? $_SESSION['branch_id'] ?? 1);

$stmt = $pdo->prepare(
    "SELECT p.id, p.barcode, p.name, p.category, p.wholesale_price, p.retail_price, p.safety_limit,
            COALESCE(bi.quantity,0) AS quantity, COALESCE(bi.cost_price,0) AS purchase_price
     FROM products p
     LEFT JOIN branch_inventory bi ON p.id = bi.product_id AND bi.branch_id = ?
     ORDER BY p.name"
);
$stmt->execute([$branch_id]);
$data = [];
foreach ($stmt->fetchAll() as $row) {
    $q = (int)$row['quantity'];
    $data[] = [
        'id' => $row['id'],
        'barcode' => $row['barcode'],
        'name' => $row['name'],
        'category' => $row['category'],
        'purchase_price' => round((float)$row['purchase_price'], 2),
        'wholesale_price' => round((float)$row['wholesale_price'], 2),
        'retail_price' => round((float)$row['retail_price'], 2),
        'quantity' => $q,
        'stock_status' => stock_status_label($q, (int)$row['safety_limit']),
    ];
}
echo json_encode(['success' => true, 'data' => $data, 'cached_at' => date('c')]);
