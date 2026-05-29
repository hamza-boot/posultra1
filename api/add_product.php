<?php
// api/add_product.php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/security.php';
init_secure_session();
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'يجب تسجيل الدخول']);
    exit;
}
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/permissions.php';
require_permission('add_products');
require_once __DIR__ . '/../includes/inventory_log.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_for_post();
    
    $barcode         = trim($_POST['barcode']);
    $name            = trim($_POST['name']);
    $category        = trim($_POST['category']);
    $supplier_id     = !empty($_POST['supplier_id']) ? intval($_POST['supplier_id']) : null;
    $wholesale_price = floatval($_POST['wholesale_price']);
    $retail_price    = floatval($_POST['retail_price']);
    $safety_limit    = intval($_POST['safety_limit']);
    
    $branch_id = resolve_branch_id((int)($_POST['branch_id'] ?? 0));
    $quantity        = intval($_POST['quantity']);   
    $cost_price      = floatval($_POST['cost_price']); 

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT id FROM products WHERE barcode = ?");
        $stmt->execute([$barcode]);
        $existing_product = $stmt->fetch();

        if ($existing_product) {
            $product_id = $existing_product['id'];
        } else {
            $sql_insert_product = "INSERT INTO products (barcode, name, category, supplier_id, wholesale_price, retail_price, safety_limit) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt_prod = $pdo->prepare($sql_insert_product);
            $stmt_prod->execute([$barcode, $name, $category, $supplier_id, $wholesale_price, $retail_price, $safety_limit]);
            
            $product_id = $pdo->lastInsertId();
        }
        $sql_inventory = "INSERT INTO branch_inventory (product_id, branch_id, quantity, cost_price) 
                          VALUES (?, ?, ?, ?) 
                          ON DUPLICATE KEY UPDATE 
                          quantity = quantity + VALUES(quantity), 
                          cost_price = VALUES(cost_price)";
        
        $stmt_before = $pdo->prepare('SELECT quantity FROM branch_inventory WHERE product_id = ? AND branch_id = ?');
        $stmt_before->execute([$product_id, $branch_id]);
        $before_row = $stmt_before->fetch();
        $qty_before = $before_row ? (int)$before_row['quantity'] : 0;

        $stmt_inv = $pdo->prepare($sql_inventory);
        $stmt_inv->execute([$product_id, $branch_id, $quantity, $cost_price]);

        $qty_after = $qty_before + $quantity;
        $uid = $_SESSION['user_id'] ?? null;
        log_inventory_movement($pdo, $product_id, $branch_id, $uid, 'تعديل يدوي', $qty_before, $qty_after, 'إضافة/تحديث مخزون', 'manual', null);

        $pdo->commit();

        echo json_encode(['success' => true, 'message' => 'تم حفظ المنتج وتحديث مخزون الفرع بنجاح!']);

    } catch (\PDOException $e) {
        $pdo->rollBack();
        error_log('add_product: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'حدث خطأ أثناء الحفظ']);
    } catch (RuntimeException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'طريقة الطلب غير مسموح بها']);
}
?>