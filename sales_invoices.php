<?php
// sales_invoices.php
require_once __DIR__ . '/includes/security.php';
init_secure_session();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/permissions.php';

// نقطة اتصال مضمنة (Embedded API) لجلب تفاصيل الفاتورة
if (isset($_GET['action']) && $_GET['action'] === 'get_details' && isset($_GET['invoice_id'])) {
    header('Content-Type: application/json; charset=utf-8');
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'غير مسجل']);
        exit;
    }
    if (!user_can('view_sales_invoices')) {
        echo json_encode(['success' => false, 'message' => 'غير مصرح']);
        exit;
    }
    $invoice_id = intval($_GET['invoice_id']);
    try {
        $chk = $pdo->prepare('SELECT branch_id FROM sales_invoices WHERE id = ?');
        $chk->execute([$invoice_id]);
        $branchId = (int)$chk->fetchColumn();
        if (!$branchId || !user_can_access_branch($branchId)) {
            echo json_encode(['success' => false, 'message' => 'غير مصرح']);
            exit;
        }
        $stmt = $pdo->prepare("SELECT p.name, p.barcode, sii.quantity, sii.selling_price 
                               FROM sales_invoice_items sii 
                               JOIN products p ON sii.product_id = p.id 
                               WHERE sii.invoice_id = ?");
        $stmt->execute([$invoice_id]);
        $items = $stmt->fetchAll();
        echo json_encode(['success' => true, 'data' => $items]);
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'message' => 'حدث خطأ']);
    }
    exit;
}

require_once 'includes/header.php';
$branch_id = $_SESSION['branch_id'] ?? 1;

// استقبال شروط الفلترة والبحث
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

try {
    // استعلام فواتير المبيعات
    $query = "SELECT si.id, si.invoice_number, si.total_amount, si.profit, si.created_at, u.username as cashier_name 
              FROM sales_invoices si 
              JOIN users u ON si.user_id = u.id 
              WHERE si.branch_id = :branch_id";

    if (!empty($search)) {
        $query .= " AND (si.invoice_number LIKE :search OR DATE(si.created_at) = :search_date)";
    }
    
    $query .= " ORDER BY si.created_at DESC";

    $stmt = $pdo->prepare($query);
    $stmt->bindValue(':branch_id', $branch_id, PDO::PARAM_INT);

    if (!empty($search)) {
        $stmt->bindValue(':search', '%' . $search . '%', PDO::PARAM_STR);
        $stmt->bindValue(':search_date', $search, PDO::PARAM_STR);
    }

    $stmt->execute();
    $invoices = $stmt->fetchAll();

} catch (\PDOException $e) {
    echo '<div class="bg-red-50 text-red-700 p-4 rounded-lg">حدث خطأ أثناء جلب الفواتير: ' . $e->getMessage() . '</div>';
}
?>

<div class="space-y-6">
    <!-- حقل البحث والفلترة -->
    <div class="bg-white p-4 rounded-2xl shadow-sm border border-gray-100 flex flex-col md:flex-row justify-between items-center gap-4">
        <div>
            <h1 class="text-xl font-bold text-gray-800">سجل فواتير المبيعات</h1>
            <p class="text-xs text-gray-500 mt-1">تتبع كافة فواتير المبيعات الصادرة والربحية المحققة لكل منها</p>
        </div>
        <div class="w-full md:w-1/3">
            <form method="GET" action="sales_invoices.php" class="flex gap-2">
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                       placeholder="🔍 ابحث برقم الفاتورة أو التاريخ YYYY-MM-DD..." 
                       class="w-full px-4 py-2 border rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-xl text-sm font-medium transition">بحث</button>
            </form>
        </div>
    </div>

    <!-- جدول عرض الفواتير -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto table-scroll">
            <table class="w-full text-right border-collapse text-sm">
                <thead>
                    <tr class="bg-gray-100 text-gray-600 font-bold border-b">
                        <th class="p-4">رقم الفاتورة</th>
                        <th class="p-4">الكاشير المسؤول</th>
                        <th class="p-4">تاريخ المعاملة</th>
                        <th class="p-4 text-center">إجمالي الفاتورة</th>
                        <th class="p-4 text-center">صافي أرباح الفاتورة</th>
                        <th class="p-4 text-center">الإجراء</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($invoices)): ?>
                        <tr>
                            <td colspan="6" class="p-12 text-center text-gray-400">
                                <i class="fa-solid fa-file-excel text-4xl mb-2 block"></i>
                                لا توجد فواتير مبيعات مطابقة لبحثك.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($invoices as $inv): ?>
                            <tr class="hover:bg-gray-50 transition">
                                <td class="p-4 font-mono font-bold text-gray-800"><?php echo $inv['invoice_number']; ?></td>
                                <td class="p-4 text-gray-600"><?php echo $inv['cashier_name']; ?></td>
                                <td class="p-4 text-gray-500"><?php echo date('Y-m-d H:i:s', strtotime($inv['created_at'])); ?></td>
                                <td class="p-4 text-center font-black text-blue-600"><?php echo number_format($inv['total_amount'], 2); ?> د.م</td>
                                <td class="p-4 text-center font-black text-green-600">+<?php echo number_format($inv['profit'], 2); ?> د.م</td>
                                <td class="p-4 text-center">
                                    <button onclick="viewDetails(<?php echo $inv['id']; ?>, '<?php echo $inv['invoice_number']; ?>')" 
                                            class="bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1 mx-auto">
                                        <i class="fa-solid fa-eye"></i> عرض المواد
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- نافذة منبثقة (Popup Modal) لتفاصيل الفاتورة -->
<div id="detailsModal" class="fixed inset-0 bg-gray-900 bg-opacity-50 hidden justify-center items-center p-4 z-50">
    <div class="bg-white rounded-2xl shadow-xl max-w-2xl w-full overflow-hidden">
        <div class="bg-slate-900 text-white px-6 py-4 flex justify-between items-center">
            <h3 class="text-base font-bold flex items-center gap-2">
                <i class="fa-solid fa-circle-info text-blue-500"></i> تفاصيل الفاتورة: <span id="modalInvoiceNum" class="font-mono text-blue-400"></span>
            </h3>
            <button onclick="closeModal()" class="text-white text-2xl hover:text-gray-300">&times;</button>
        </div>
        
        <div class="p-6">
            <table class="w-full text-right border-collapse text-sm">
                <thead>
                    <tr class="bg-gray-100 text-gray-600 font-bold border-b">
                        <th class="p-3">اسم المنتج</th>
                        <th class="p-3">الباركود</th>
                        <th class="p-3 text-center">الكمية المباعة</th>
                        <th class="p-3 text-center">سعر البيع</th>
                        <th class="p-3 text-center">الإجمالي</th>
                    </tr>
                </thead>
                <tbody id="modalItemsBody" class="divide-y divide-gray-100">
                    <!-- سيتم تعبئة الجدول بالجافاسكريبت -->
                </tbody>
            </table>
            
            <div class="flex justify-end gap-3 pt-6 mt-6 border-t">
                <button onclick="closeModal()" class="px-5 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-xl font-medium text-sm transition">إغلاق النافذة</button>
            </div>
        </div>
    </div>
</div>

<script>
function viewDetails(invoiceId, invoiceNumber) {
    document.getElementById('modalInvoiceNum').innerText = invoiceNumber;
    const body = document.getElementById('modalItemsBody');
    body.innerHTML = `
        <tr>
            <td colspan="5" class="p-6 text-center text-gray-500">
                <i class="fa-solid fa-spinner animate-spin text-xl mb-1 block"></i> جاري تحميل تفاصيل الفاتورة...
            </td>
        </tr>
    `;
    
    // فتح النافذة المنبثقة
    const modal = document.getElementById('detailsModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');

    // طلب التفاصيل من الـ API المضمن
    fetch(`sales_invoices.php?action=get_details&invoice_id=${invoiceId}`)
    .then(res => res.json())
    .then(res => {
        if (res.success) {
            body.innerHTML = '';
            if (res.data.length === 0) {
                body.innerHTML = '<tr><td colspan="5" class="p-4 text-center">لا توجد مواد مسجلة لهذه الفاتورة</td></tr>';
                return;
            }
            res.data.forEach(item => {
                let qty = parseInt(item.quantity);
                let price = parseFloat(item.selling_price);
                let total = qty * price;
                body.innerHTML += `
                    <tr class="hover:bg-gray-50">
                        <td class="p-3 font-bold text-gray-800">${item.name}</td>
                        <td class="p-3 font-mono text-gray-500 text-xs">${item.barcode}</td>
                        <td class="p-3 text-center font-black text-slate-800">${qty}</td>
                        <td class="p-3 text-center">${price.toFixed(2)} د.م</td>
                        <td class="p-3 text-center font-bold text-blue-600">${total.toFixed(2)} د.م</td>
                    </tr>
                `;
            });
        } else {
            body.innerHTML = `<tr><td colspan="5" class="p-4 text-center text-red-500">فشل في جلب البيانات: ${res.message}</td></tr>`;
        }
    })
    .catch(err => {
        body.innerHTML = `<tr><td colspan="5" class="p-4 text-center text-red-500">حدث خطأ أثناء الاتصال بالسيرفر.</td></tr>`;
    });
}

function closeModal() {
    const modal = document.getElementById('detailsModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
</script>

<?php
require_once 'includes/footer.php';
?>
