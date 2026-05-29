<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/security.php';
init_secure_session();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/permissions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'طريقة غير مسموحة']);
    exit;
}
require_csrf_for_post();
require_permission('delete_products');

$product_id = (int)($_POST['product_id'] ?? 0);

try {
    $branch_id = resolve_branch_id((int)($_POST['branch_id'] ?? 0));
} catch (RuntimeException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit;
}

if ($product_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'معرف غير صالح']);
    exit;
}

try {
    $sold = $pdo->prepare('SELECT COUNT(*) FROM sales_invoice_items WHERE product_id = ?');
    $sold->execute([$product_id]);
    if ((int)$sold->fetchColumn() > 0) {
        throw new Exception('لا يمكن حذف منتج له سجل مبيعات. يمكنك تعديل الكمية إلى صفر.');
    }

    $pdo->beginTransaction();
    $pdo->prepare('DELETE FROM branch_inventory WHERE product_id = ? AND branch_id = ?')->execute([$product_id, $branch_id]);
    $other = $pdo->prepare('SELECT COUNT(*) FROM branch_inventory WHERE product_id = ?');
    $other->execute([$product_id]);
    if ((int)$other->fetchColumn() === 0) {
        $pdo->prepare('DELETE FROM quick_sale_buttons WHERE product_id = ?')->execute([$product_id]);
        $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$product_id]);
    }
    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'تم الحذف']);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
