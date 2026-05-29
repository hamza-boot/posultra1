<?php
// api/get_inventory.php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/db.php';

// جلب رقم الفرع (افتراضياً 1) وكلمة البحث من طلب الـ GET
$branch_id = isset($_GET['branch_id']) ? intval($_GET['branch_id']) : 1;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

try {
    // 1. بناء الاستعلام لربط المنتجات بمخزن الفرع المحدد
    $query = "SELECT p.id, p.barcode, p.name, p.category, p.wholesale_price, p.retail_price, p.safety_limit,
                     COALESCE(bi.quantity, 0) AS quantity, COALESCE(bi.cost_price, 0) AS cost_price
              FROM products p
              LEFT JOIN branch_inventory bi ON p.id = bi.product_id AND bi.branch_id = :branch_id";
    
    // 2. تفعيل شرط الـ WHERE في حال وجود كلمة بحث لضمان الفلترة اللحظية بالاسم أو الباركود أو الفئة
    if (!empty($search)) {
        // معاملات منفصلة: PDO لا يقبل تكرار :search ثلاث مرات مع EMULATE_PREPARES=false
        $query .= " WHERE p.name LIKE :search_name OR p.barcode LIKE :search_barcode OR p.category LIKE :search_category";
    }
    
    $stmt = $pdo->prepare($query);
    $stmt->bindValue(':branch_id', $branch_id, PDO::PARAM_INT);
    
    if (!empty($search)) {
        $like = '%' . $search . '%';
        $stmt->bindValue(':search_name', $like, PDO::PARAM_STR);
        $stmt->bindValue(':search_barcode', $like, PDO::PARAM_STR);
        $stmt->bindValue(':search_category', $like, PDO::PARAM_STR);
    }
    
    $stmt->execute();
    $products = $stmt->fetchAll();
    
    // 3. معالجة وتجهيز المخرجات لتتوافق مع الجافاسكريبت تماماً
    $result = [];
    foreach ($products as $row) {
        $quantity = intval($row['quantity']);
        $safety_limit = intval($row['safety_limit']);
        
        // تحديد الحالات والألوان لـ Tailwind
        if ($quantity == 0) {
            $status = 'نفد من المخزن';
            $color = 'danger';
        } elseif ($quantity <= $safety_limit) {
            $status = 'على وشك النفاد';
            $color = 'warning';
        } else {
            $status = 'متوفر';
            $color = 'success';
        }
        
        // بناء المصفوفة النهائية بالمفاتيح التي ينتظرها الجافاسكريبت في inventory.php
        $result[] = [
            'id'              => $row['id'],
            'barcode'         => $row['barcode'],
            'name'            => $row['name'],
            'category'        => $row['category'],
            'purchase_price'  => round((float)$row['cost_price'], 2),
            'wholesale_price' => $row['wholesale_price'],
            'retail_price'    => $row['retail_price'],
            'quantity'        => $quantity,
            'status'          => $status,
            'stock_status'    => $status,
            'status_color'    => $color,
        ];
    }
    
    // إرسال البيانات بنجاح
    echo json_encode(['success' => true, 'data' => $result]);

} catch (\PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'خطأ في جلب البيانات: ' . $e->getMessage()]);
}
?>