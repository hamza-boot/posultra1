<?php
// api/create_purchase.php — تسجيل فاتورة شراء وربط المخزون تلقائياً
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/security.php';
init_secure_session();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/permissions.php';
require_once __DIR__ . '/../includes/inventory_log.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'طريقة الطلب غير مسموح بها']);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'غير مسجل']);
    exit;
}
require_permission('create_purchase_invoices');
verify_csrf();

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!$data || empty($data['items']) || empty($data['supplier_id'])) {
    echo json_encode(['success' => false, 'message' => 'بيانات الفاتورة غير مكتملة']);
    exit;
}

try {
    $branch_id = resolve_branch_id((int)($data['branch_id'] ?? 0));
    $supplier_id = intval($data['supplier_id']);
    $items = $data['items'];

    $pdo->beginTransaction();

    $total_cost = 0.0;
    foreach ($items as $item) {
        $qty  = intval($item['quantity'] ?? 0);
        $cost = floatval($item['cost_price'] ?? 0);
        if ($qty <= 0 || $cost < 0) {
            throw new Exception('كمية أو سعر شراء غير صالح في أحد البنود');
        }
        $total_cost += $qty * $cost;
    }

    $stmt_pi = $pdo->prepare("INSERT INTO purchase_invoices (supplier_id, branch_id, total_cost) VALUES (?, ?, ?)");
    $stmt_pi->execute([$supplier_id, $branch_id, $total_cost]);
    $purchase_id = $pdo->lastInsertId();

    $stmt_find = $pdo->prepare("SELECT id FROM products WHERE barcode = ? LIMIT 1");
    $stmt_insert_prod = $pdo->prepare(
        "INSERT INTO products (barcode, name, category, supplier_id, wholesale_price, retail_price, safety_limit)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt_inv = $pdo->prepare(
        "INSERT INTO branch_inventory (product_id, branch_id, quantity, cost_price)
         VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
         quantity = quantity + VALUES(quantity),
         cost_price = VALUES(cost_price)"
    );
    $stmt_pii = $pdo->prepare(
        "INSERT INTO purchase_invoice_items (purchase_id, product_id, quantity, cost_price) VALUES (?, ?, ?, ?)"
    );

    foreach ($items as $item) {
        $barcode          = trim($item['barcode'] ?? '');
        $name             = trim($item['name'] ?? '');
        $category         = trim($item['category'] ?? 'عام');
        $quantity         = intval($item['quantity']);
        $cost_price       = floatval($item['cost_price']);
        $wholesale_price  = floatval($item['wholesale_price'] ?? $cost_price * 1.2);
        $retail_price     = floatval($item['retail_price'] ?? $cost_price * 1.5);
        $safety_limit     = intval($item['safety_limit'] ?? 5);

        if ($barcode === '' || $name === '') {
            throw new Exception('الباركود واسم المنتج مطلوبان لكل بند');
        }

        $stmt_find->execute([$barcode]);
        $existing = $stmt_find->fetch();

        if ($existing) {
            $product_id = intval($existing['id']);
        } else {
            $stmt_insert_prod->execute([
                $barcode, $name, $category, $supplier_id,
                $wholesale_price, $retail_price, $safety_limit
            ]);
            $product_id = intval($pdo->lastInsertId());
        }

        $st = $pdo->prepare('SELECT quantity FROM branch_inventory WHERE product_id = ? AND branch_id = ?');
        $st->execute([$product_id, $branch_id]);
        $br = $st->fetch();
        $qty_before = $br ? (int)$br['quantity'] : 0;

        $stmt_inv->execute([$product_id, $branch_id, $quantity, $cost_price]);
        $stmt_pii->execute([$purchase_id, $product_id, $quantity, $cost_price]);

        log_inventory_movement($pdo, $product_id, $branch_id, (int)$_SESSION['user_id'], 'شراء', $qty_before, $qty_before + $quantity, 'فاتورة شراء', 'purchase', $purchase_id);
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'تم تسجيل فاتورة الشراء وتحديث المخزون بنجاح',
        'purchase_id' => $purchase_id
    ]);
} catch (RuntimeException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
