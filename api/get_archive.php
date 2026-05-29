<?php
/**
 * PosUltra1 — نقطة اتصال واجهة الأرشيف
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/security.php';
init_secure_session();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/permissions.php';
require_once __DIR__ . '/../includes/archive_helper.php';

if (!function_exists('archive_map_to_list')) {
    /** تحويل JSON {اسم: قيمة} إلى مصفوفة للواجهة */
    function archive_map_to_list($data, string $valueKey = 'qty'): array {
        if (!is_array($data)) {
            return [];
        }
        $list = [];
        foreach ($data as $name => $val) {
            if (is_array($val)) {
                $list[] = $val;
            } else {
                $list[] = ['name' => (string)$name, $valueKey => $val];
            }
        }
        return $list;
    }
}

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'يجب تسجيل الدخول']);
    exit;
}

// يحتاج صلاحية view_dashboard لرؤية الأرشيف
if (!user_can('view_dashboard')) {
    echo json_encode(['success' => false, 'message' => 'غير مصرح']);
    exit;
}

// تشغيل الأرشفة الرجعية وتحديث الملخصات عند فتح الأرشيف
try {
    $c1 = (int)$pdo->query('SELECT COUNT(*) FROM archive_records')->fetchColumn();
    $c2 = (int)$pdo->query('SELECT COUNT(*) FROM sales_invoices')->fetchColumn();
    if ($c1 === 0 && $c2 > 0) {
        retroactive_archive_all($pdo);
    } else {
        check_and_generate_archives($pdo);
    }
} catch (Exception $e) {
    // ignore
}

$view       = $_GET['view'] ?? 'records';
$start_date = $_GET['start_date'] ?? '';
$end_date   = $_GET['end_date'] ?? '';
$branch     = $_GET['branch'] ?? '';
$product    = $_GET['product'] ?? '';
$month      = $_GET['month'] ?? '';
$year       = $_GET['year'] ?? '';

try {
    // 1. عرض تفاصيل السجلات الفردية (فلاتر بالمنتج والفرع والتاريخ)
    if ($view === 'records') {
        $sql = "SELECT * FROM archive_records WHERE 1=1";
        $params = [];
        
        if ($start_date !== '') {
            $sql .= " AND date >= ?";
            $params[] = $start_date;
        }
        if ($end_date !== '') {
            $sql .= " AND date <= ?";
            $params[] = $end_date;
        }
        if ($branch !== '') {
            $sql .= " AND branch_name = ?";
            $params[] = $branch;
        }
        if ($product !== '') {
            $sql .= " AND product_name LIKE ?";
            $params[] = '%' . $product . '%';
        }
        
        $sql .= " ORDER BY date DESC, id DESC LIMIT 1000";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll();
        
        echo json_encode(['success' => true, 'data' => $data]);
        exit;
    }
    
    // 2. عرض الأرشيف اليومي المغلق
    if ($view === 'daily') {
        $sql = "SELECT * FROM daily_archives WHERE 1=1";
        $params = [];
        
        if ($start_date !== '') {
            $sql .= " AND archive_date >= ?";
            $params[] = $start_date;
        }
        if ($end_date !== '') {
            $sql .= " AND archive_date <= ?";
            $params[] = $end_date;
        }
        
        $sql .= " ORDER BY archive_date DESC LIMIT 500";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll();
        
        // فك شفرة الـ JSON للمنتجات المضمنة لتسهيل قراءتها بالجافاسكريبت
        foreach ($data as &$row) {
            $row['products_sold'] = json_decode($row['products_sold_json'], true) ?: [];
        }
        
        echo json_encode(['success' => true, 'data' => $data]);
        exit;
    }
    
    // 3. عرض الأرشيف الشهري التفصيلي
    if ($view === 'monthly') {
        if ($month !== '') {
            // تحديث إحصائيات الشهر الجاري تحسباً لوجود مبيعات جديدة اليوم
            if ($month === date('Y-m')) {
                update_monthly_archive($pdo, $month);
            }
            
            $stmt = $pdo->prepare("SELECT * FROM monthly_archives WHERE archive_month = ?");
            $stmt->execute([$month]);
            $data = $stmt->fetch();
            
            if ($data) {
                $data['top_qty'] = archive_map_to_list(json_decode($data['top_products_qty_json'], true) ?: [], 'qty');
                $data['top_rev'] = archive_map_to_list(json_decode($data['top_products_rev_json'], true) ?: [], 'revenue');
                $data['worst']   = archive_map_to_list(json_decode($data['worst_products_json'], true) ?: [], 'qty');
            }
            
            echo json_encode(['success' => true, 'data' => $data]);
            exit;
        }
        
        // في حال جلب قائمة الشهور كلها
        $stmt = $pdo->query("SELECT * FROM monthly_archives ORDER BY archive_month DESC");
        $data = $stmt->fetchAll();
        echo json_encode(['success' => true, 'data' => $data]);
        exit;
    }
    
    // 4. عرض الأرشيف السنوي التفصيلي
    if ($view === 'annual') {
        if ($year !== '') {
            $year_int = (int)$year;
            if ($year_int === (int)date('Y')) {
                update_annual_archive($pdo, $year_int);
            }
            
            $stmt = $pdo->prepare("SELECT * FROM annual_archives WHERE archive_year = ?");
            $stmt->execute([$year_int]);
            $data = $stmt->fetch();
            
            if ($data) {
                $data['top_products'] = archive_map_to_list(json_decode($data['top_products_json'], true) ?: [], 'qty');
            }
            
            echo json_encode(['success' => true, 'data' => $data]);
            exit;
        }
        
        $stmt = $pdo->query("SELECT * FROM annual_archives ORDER BY archive_year DESC");
        $data = $stmt->fetchAll();
        echo json_encode(['success' => true, 'data' => $data]);
        exit;
    }
    
    echo json_encode(['success' => false, 'message' => 'نوع تقرير غير مدعوم']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
