<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/security.php';
init_secure_session();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/permissions.php';
require_once __DIR__ . '/../includes/inventory_log.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'طريقة غير مسموحة']);
    exit;
}
require_csrf_for_post();
require_permission('edit_inventory');

try {
$product_id = (int)($_POST['product_id'] ?? 0);
$branch_id = resolve_branch_id((int)($_POST['branch_id'] ?? 0));
$name = trim($_POST['name'] ?? '');
$barcode = trim($_POST['barcode'] ?? '');
$category = trim($_POST['category'] ?? '');
$wholesale = round((float)($_POST['wholesale_price'] ?? 0), 2);
$retail = round((float)($_POST['retail_price'] ?? 0), 2);
$safety = (int)($_POST['safety_limit'] ?? 5);
$cost = round((float)($_POST['cost_price'] ?? 0), 2);
$quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : null;
$supplier_id = !empty($_POST['supplier_id']) ? (int)$_POST['supplier_id'] : null;

if ($product_id <= 0 || $name === '' || $barcode === '') {
    echo json_encode(['success' => false, 'message' => 'بيانات ناقصة']);
    exit;
}

    $pdo->beginTransaction();

    $dup = $pdo->prepare('SELECT id FROM products WHERE barcode = ? AND id != ?');
    $dup->execute([$barcode, $product_id]);
    if ($dup->fetch()) {
        throw new Exception('الباركود مستخدم لمنتج آخر');
    }

    $pdo->prepare(
        'UPDATE products SET name=?, barcode=?, category=?, supplier_id=?, wholesale_price=?, retail_price=?, safety_limit=? WHERE id=?'
    )->execute([$name, $barcode, $category, $supplier_id, $wholesale, $retail, $safety, $product_id]);

    if ($quantity !== null) {
        $st = $pdo->prepare('SELECT quantity FROM branch_inventory WHERE product_id = ? AND branch_id = ?');
        $st->execute([$product_id, $branch_id]);
        $row = $st->fetch();
        $before = $row ? (int)$row['quantity'] : 0;
        if ($row) {
            $pdo->prepare('UPDATE branch_inventory SET quantity = ?, cost_price = ? WHERE product_id = ? AND branch_id = ?')
                ->execute([$quantity, $cost, $product_id, $branch_id]);
        } else {
            $pdo->prepare('INSERT INTO branch_inventory (product_id, branch_id, quantity, cost_price) VALUES (?,?,?,?)')
                ->execute([$product_id, $branch_id, $quantity, $cost]);
        }
        log_inventory_movement($pdo, $product_id, $branch_id, (int)$_SESSION['user_id'], 'تعديل يدوي', $before, $quantity, 'تعديل من المخزون', 'edit', $product_id);
    } else {
        $pdo->prepare('UPDATE branch_inventory SET cost_price = ? WHERE product_id = ? AND branch_id = ?')
            ->execute([$cost, $product_id, $branch_id]);
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'تم تحديث المنتج']);
} catch (RuntimeException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
