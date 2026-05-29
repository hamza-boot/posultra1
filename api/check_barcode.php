<?php
// api/check_barcode.php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/security.php';
init_secure_session();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/permissions.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'exists' => false, 'error' => 'يجب تسجيل الدخول']);
    exit;
}
if (!user_can('use_pos') && !user_can('view_inventory')) {
    echo json_encode(['status' => 'error', 'exists' => false, 'error' => 'غير مصرح']);
    exit;
}

if (isset($_GET['barcode'])) {
    $barcode = trim($_GET['barcode']);

    if (empty($barcode)) {
        echo json_encode(['status' => 'not_found', 'exists' => false, 'message' => 'الباركود فارغ']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT id, name, category, wholesale_price, retail_price, safety_limit, barcode FROM products WHERE barcode = ? LIMIT 1");
        $stmt->execute([$barcode]);
        $product = $stmt->fetch();

        if ($product) {
            $product_id = $product['id'];

            $stock_stmt = $pdo->prepare("SELECT branch_id, quantity FROM branch_inventory WHERE product_id = ?");
            $stock_stmt->execute([$product_id]);
            $stocks = $stock_stmt->fetchAll();

            $branches_output = [];
            foreach ($stocks as $stock) {
                $branches_output[$stock['branch_id']] = [
                    'quantity' => (int)$stock['quantity']
                ];
            }

            // أرسلنا جميع المسميات المحتملة لضمان التوافق 100% مع الجافاسكريبت لديك
            echo json_encode([
                'status' => 'found',
                'exists' => true,
                'id' => $product['id'],
                'product_id' => $product['id'],
                'name' => $product['name'],
                'product_name' => $product['name'],
                'barcode' => $product['barcode'],
                'price' => (float)$product['retail_price'],
                'retail_price' => (float)$product['retail_price'],
                'branches' => $branches_output,
                'data' => $product
            ]);
        } else {
            echo json_encode([
                'status' => 'not_found',
                'exists' => false
            ]);
        }
    } catch (\PDOException $e) {
        echo json_encode(['status' => 'error', 'exists' => false, 'error' => $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'exists' => false, 'error' => 'الباركود مطلوب']);
}
?>