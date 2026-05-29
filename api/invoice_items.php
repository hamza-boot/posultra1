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
if (!user_can('view_sales_invoices') && !user_can('process_returns')) {
    echo json_encode(['success' => false, 'message' => 'غير مصرح']);
    exit;
}
$id = (int)($_GET['invoice_id'] ?? 0);
if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'معرف غير صالح']);
    exit;
}
$chk = $pdo->prepare('SELECT branch_id FROM sales_invoices WHERE id = ?');
$chk->execute([$id]);
$branchId = (int)$chk->fetchColumn();
if (!$branchId || !user_can_access_branch($branchId)) {
    echo json_encode(['success' => false, 'message' => 'غير مصرح']);
    exit;
}
$stmt = $pdo->prepare(
    'SELECT sii.product_id, p.name, p.barcode, sii.quantity, sii.selling_price
     FROM sales_invoice_items sii JOIN products p ON sii.product_id = p.id WHERE sii.invoice_id = ?'
);
$stmt->execute([$id]);
echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
