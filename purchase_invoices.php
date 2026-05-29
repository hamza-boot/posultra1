<?php
// purchase_invoices.php — فواتير المشتريات والربط التلقائي بالمخزون
require_once __DIR__ . '/includes/security.php';
init_secure_session();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/permissions.php';

if (isset($_GET['action']) && $_GET['action'] === 'get_details' && isset($_GET['purchase_id'])) {
    header('Content-Type: application/json; charset=utf-8');
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'غير مسجل']);
        exit;
    }
    if (!user_can('view_purchase_invoices')) {
        echo json_encode(['success' => false, 'message' => 'غير مصرح']);
        exit;
    }
    $purchase_id = intval($_GET['purchase_id']);
    try {
        $chk = $pdo->prepare('SELECT branch_id FROM purchase_invoices WHERE id = ?');
        $chk->execute([$purchase_id]);
        $branchId = (int)$chk->fetchColumn();
        if (!$branchId || !user_can_access_branch($branchId)) {
            echo json_encode(['success' => false, 'message' => 'غير مصرح']);
            exit;
        }
        $stmt = $pdo->prepare(
            "SELECT p.name, p.barcode, pii.quantity, pii.cost_price
             FROM purchase_invoice_items pii
             JOIN products p ON pii.product_id = p.id
             WHERE pii.purchase_id = ?"
        );
        $stmt->execute([$purchase_id]);
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'حدث خطأ']);
    }
    exit;
}

require_once 'includes/header.php';
$branch_id = $_SESSION['branch_id'] ?? 1;
if ($_SESSION['role'] === 'admin' && empty($_SESSION['branch_id'])) {
    $branch_id = 1;
}
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

try {
    $suppliers = $pdo->query("SELECT id, name FROM suppliers ORDER BY name")->fetchAll();

    $query = "SELECT pi.id, pi.total_cost, pi.created_at, s.name AS supplier_name
              FROM purchase_invoices pi
              JOIN suppliers s ON pi.supplier_id = s.id
              WHERE pi.branch_id = :branch_id";

    if ($search !== '') {
        $query .= " AND (
            s.name LIKE :search
            OR pi.id IN (
                SELECT pii.purchase_id FROM purchase_invoice_items pii
                JOIN products p ON pii.product_id = p.id
                WHERE p.name LIKE :search2 OR p.barcode LIKE :search3
            )
        )";
    }
    $query .= " ORDER BY pi.created_at DESC";

    $stmt = $pdo->prepare($query);
    $stmt->bindValue(':branch_id', $branch_id, PDO::PARAM_INT);
    if ($search !== '') {
        $like = '%' . $search . '%';
        $stmt->bindValue(':search', $like);
        $stmt->bindValue(':search2', $like);
        $stmt->bindValue(':search3', $like);
    }
    $stmt->execute();
    $invoices = $stmt->fetchAll();
} catch (PDOException $e) {
    $invoices = [];
    echo '<div class="bg-red-50 text-red-700 p-4 rounded-lg mb-4">' . htmlspecialchars($e->getMessage()) . '</div>';
}
?>

<div class="space-y-6">
    <div class="bg-white p-4 rounded-2xl shadow-sm border border-gray-100 flex flex-col md:flex-row justify-between items-center gap-4">
        <div>
            <h1 class="text-xl font-bold text-gray-800">فواتير المشتريات</h1>
            <p class="text-xs text-gray-500 mt-1">تسجيل مشتريات الموردين مع إضافة المنتجات للمخزون تلقائياً عبر الباركود</p>
        </div>
        <div class="flex flex-col sm:flex-row gap-2 w-full md:w-auto">
            <form method="GET" class="flex gap-2 flex-1">
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>"
                       placeholder="🔍 ابحث باسم المورد أو المنتج أو الباركود..."
                       class="w-full md:w-64 px-4 py-2 border rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                <button type="submit" class="bg-slate-700 hover:bg-slate-800 text-white px-4 py-2 rounded-xl text-sm font-medium">بحث</button>
            </form>
            <button onclick="openPurchaseModal()" class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-xl text-sm font-bold flex items-center gap-2 justify-center">
                <i class="fa-solid fa-plus"></i> فاتورة شراء جديدة
            </button>
        </div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto table-scroll">
            <table class="w-full text-right border-collapse text-sm">
                <thead>
                    <tr class="bg-gray-100 text-gray-600 font-bold border-b">
                        <th class="p-4">رقم الفاتورة</th>
                        <th class="p-4">المورد</th>
                        <th class="p-4">تاريخ التسجيل</th>
                        <th class="p-4 text-center">إجمالي التكلفة</th>
                        <th class="p-4 text-center">الإجراء</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($invoices)): ?>
                        <tr>
                            <td colspan="5" class="p-12 text-center text-gray-400">
                                <i class="fa-solid fa-truck-ramp-box text-4xl mb-2 block"></i>
                                لا توجد فواتير مشتريات مطابقة.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($invoices as $inv): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="p-4 font-mono font-bold">PUR-<?php echo str_pad($inv['id'], 5, '0', STR_PAD_LEFT); ?></td>
                                <td class="p-4"><?php echo htmlspecialchars($inv['supplier_name']); ?></td>
                                <td class="p-4 text-gray-500"><?php echo date('Y-m-d H:i', strtotime($inv['created_at'])); ?></td>
                                <td class="p-4 text-center font-black text-emerald-700"><?php echo number_format($inv['total_cost'], 2); ?> د.م</td>
                                <td class="p-4 text-center">
                                    <button onclick="viewPurchaseDetails(<?php echo $inv['id']; ?>, 'PUR-<?php echo str_pad($inv['id'], 5, '0', STR_PAD_LEFT); ?>')"
                                            class="bg-emerald-50 text-emerald-700 hover:bg-emerald-600 hover:text-white px-3 py-1.5 rounded-lg text-xs font-bold transition mx-auto">
                                        <i class="fa-solid fa-eye"></i> التفاصيل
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

<!-- نافذة تفاصيل فاتورة -->
<div id="detailsModal" class="fixed inset-0 bg-gray-900/50 hidden justify-center items-center p-4 z-50">
    <div class="bg-white rounded-2xl shadow-xl max-w-2xl w-full overflow-hidden">
        <div class="bg-emerald-800 text-white px-6 py-4 flex justify-between items-center">
            <h3 class="font-bold">تفاصيل فاتورة: <span id="modalPurchaseNum" class="font-mono text-emerald-200"></span></h3>
            <button onclick="closeDetailsModal()" class="text-2xl hover:text-gray-300">&times;</button>
        </div>
        <div class="p-6 overflow-x-auto table-scroll">
            <table class="w-full text-right text-sm">
                <thead>
                    <tr class="bg-gray-100 font-bold border-b">
                        <th class="p-3">المنتج</th>
                        <th class="p-3">الباركود</th>
                        <th class="p-3 text-center">الكمية</th>
                        <th class="p-3 text-center">سعر الشراء</th>
                        <th class="p-3 text-center">الإجمالي</th>
                    </tr>
                </thead>
                <tbody id="detailsBody" class="divide-y"></tbody>
            </table>
        </div>
        <div class="px-6 pb-6 flex justify-end">
            <button onclick="closeDetailsModal()" class="px-5 py-2 bg-slate-800 text-white rounded-xl text-sm">إغلاق</button>
        </div>
    </div>
</div>

<!-- نافذة إنشاء فاتورة شراء -->
<div id="purchaseModal" class="fixed inset-0 bg-gray-900/50 hidden justify-center items-center p-4 z-50 overflow-y-auto">
    <div class="bg-white rounded-2xl shadow-xl max-w-4xl w-full my-8">
        <div class="bg-slate-900 text-white px-6 py-4 flex justify-between items-center rounded-t-2xl">
            <h3 class="font-bold"><i class="fa-solid fa-file-circle-plus text-emerald-400 ml-2"></i>تسجيل فاتورة شراء جديدة</h3>
            <button onclick="closePurchaseModal()" class="text-2xl">&times;</button>
        </div>
        <div class="p-6 space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-bold mb-1">المورد *</label>
                    <select id="purchaseSupplier" class="w-full p-2 border rounded-lg">
                        <option value="">— اختر المورد —</option>
                        <?php foreach ($suppliers as $s): ?>
                            <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-bold mb-1">الفرع</label>
                    <input type="text" readonly value="فرع <?php echo $branch_id; ?>" class="w-full p-2 border rounded-lg bg-gray-50">
                </div>
            </div>

            <div class="border rounded-xl overflow-hidden">
                <div class="bg-gray-50 px-4 py-2 flex justify-between items-center border-b">
                    <span class="text-sm font-bold text-gray-600">بنود الفاتورة (امسح الباركود أو أدخله يدوياً)</span>
                    <button type="button" onclick="addPurchaseLine()" class="text-blue-600 text-sm font-bold hover:underline">+ إضافة سطر</button>
                </div>
                <div class="overflow-x-auto table-scroll">
                    <table class="w-full text-sm text-right">
                        <thead class="bg-gray-100 text-gray-600">
                            <tr>
                                <th class="p-2">الباركود</th>
                                <th class="p-2">الاسم</th>
                                <th class="p-2">الفئة</th>
                                <th class="p-2 w-20">الكمية</th>
                                <th class="p-2 w-24">سعر الشراء</th>
                                <th class="p-2 w-24">جملة</th>
                                <th class="p-2 w-24">تجزئة</th>
                                <th class="p-2 w-16"></th>
                            </tr>
                        </thead>
                        <tbody id="purchaseLines"></tbody>
                    </table>
                </div>
            </div>

            <div class="flex justify-between items-center pt-4 border-t">
                <span class="text-lg font-bold">المجموع التقديري: <span id="purchaseTotalPreview" class="text-emerald-700">0.00</span> د.م</span>
                <div class="flex gap-2">
                    <button onclick="closePurchaseModal()" class="px-4 py-2 border rounded-xl text-gray-600">إلغاء</button>
                    <button onclick="submitPurchase()" class="px-6 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold">حفظ وتحديث المخزون</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const purchaseBranchId = <?php echo (int)$branch_id; ?>;

function viewPurchaseDetails(id, num) {
    document.getElementById('modalPurchaseNum').innerText = num;
    const body = document.getElementById('detailsBody');
    body.innerHTML = '<tr><td colspan="5" class="p-6 text-center text-gray-400">جاري التحميل...</td></tr>';
    document.getElementById('detailsModal').classList.replace('hidden', 'flex');
    fetch(`purchase_invoices.php?action=get_details&purchase_id=${id}`)
        .then(r => r.json())
        .then(res => {
            if (!res.success) {
                body.innerHTML = `<tr><td colspan="5" class="p-4 text-red-500 text-center">${res.message}</td></tr>`;
                return;
            }
            body.innerHTML = '';
            res.data.forEach(item => {
                const q = parseInt(item.quantity), c = parseFloat(item.cost_price);
                body.innerHTML += `<tr class="hover:bg-gray-50">
                    <td class="p-3 font-bold">${item.name}</td>
                    <td class="p-3 font-mono text-xs">${item.barcode}</td>
                    <td class="p-3 text-center font-bold">${q}</td>
                    <td class="p-3 text-center">${c.toFixed(2)}</td>
                    <td class="p-3 text-center text-emerald-700 font-bold">${(q*c).toFixed(2)}</td>
                </tr>`;
            });
        });
}

function closeDetailsModal() {
    document.getElementById('detailsModal').classList.replace('flex', 'hidden');
}

function openPurchaseModal() {
    document.getElementById('purchaseModal').classList.replace('hidden', 'flex');
    document.getElementById('purchaseSupplier').value = '';
    document.getElementById('purchaseLines').innerHTML = '';
    addPurchaseLine();
}

function closePurchaseModal() {
    document.getElementById('purchaseModal').classList.replace('flex', 'hidden');
}

function addPurchaseLine() {
    const tbody = document.getElementById('purchaseLines');
    const tr = document.createElement('tr');
    tr.className = 'border-t purchase-line';
    tr.innerHTML = `
        <td class="p-2"><input type="text" class="line-barcode w-full p-1.5 border rounded font-mono text-xs" placeholder="باركود" onblur="smartFillLine(this)"></td>
        <td class="p-2"><input type="text" class="line-name w-full p-1.5 border rounded text-xs" placeholder="الاسم"></td>
        <td class="p-2"><input type="text" class="line-category w-full p-1.5 border rounded text-xs" value="عام"></td>
        <td class="p-2"><input type="number" class="line-qty w-full p-1.5 border rounded text-center" value="1" min="1" oninput="updatePurchasePreview()"></td>
        <td class="p-2"><input type="number" step="0.01" class="line-cost w-full p-1.5 border rounded text-center bg-green-50" oninput="updatePurchasePreview()"></td>
        <td class="p-2"><input type="number" step="0.01" class="line-wholesale w-full p-1.5 border rounded text-center text-xs"></td>
        <td class="p-2"><input type="number" step="0.01" class="line-retail w-full p-1.5 border rounded text-center text-xs"></td>
        <td class="p-2 text-center"><button type="button" onclick="this.closest('tr').remove(); updatePurchasePreview()" class="text-red-500"><i class="fa-solid fa-trash"></i></button></td>
    `;
    tbody.appendChild(tr);
}

function smartFillLine(barcodeInput) {
    const barcode = barcodeInput.value.trim();
    if (!barcode) return;
    const row = barcodeInput.closest('tr');
    fetch(`api/check_barcode.php?barcode=${encodeURIComponent(barcode)}`)
        .then(r => r.json())
        .then(res => {
            if (res.exists || res.status === 'found') {
                const d = res.data || res;
                row.querySelector('.line-name').value = d.name || res.name;
                row.querySelector('.line-category').value = d.category || 'عام';
                row.querySelector('.line-wholesale').value = d.wholesale_price || res.retail_price;
                row.querySelector('.line-retail').value = d.retail_price || res.price;
                row.querySelector('.line-name').readOnly = true;
                row.querySelector('.line-category').readOnly = true;
                row.querySelector('.line-wholesale').readOnly = true;
                row.querySelector('.line-retail').readOnly = true;
            } else {
                row.querySelector('.line-name').readOnly = false;
                row.querySelector('.line-category').readOnly = false;
            }
        });
}

function updatePurchasePreview() {
    let total = 0;
    document.querySelectorAll('.purchase-line').forEach(row => {
        const q = parseFloat(row.querySelector('.line-qty').value) || 0;
        const c = parseFloat(row.querySelector('.line-cost').value) || 0;
        total += q * c;
    });
    document.getElementById('purchaseTotalPreview').innerText = total.toFixed(2);
}

function submitPurchase() {
    const supplierId = document.getElementById('purchaseSupplier').value;
    if (!supplierId) {
        alert('يرجى اختيار المورد');
        return;
    }
    const items = [];
    document.querySelectorAll('.purchase-line').forEach(row => {
        const barcode = row.querySelector('.line-barcode').value.trim();
        const name = row.querySelector('.line-name').value.trim();
        const qty = parseInt(row.querySelector('.line-qty').value);
        const cost = parseFloat(row.querySelector('.line-cost').value);
        if (!barcode || !name || qty <= 0 || isNaN(cost)) return;
        items.push({
            barcode,
            name,
            category: row.querySelector('.line-category').value.trim() || 'عام',
            quantity: qty,
            cost_price: cost,
            wholesale_price: parseFloat(row.querySelector('.line-wholesale').value) || cost * 1.2,
            retail_price: parseFloat(row.querySelector('.line-retail').value) || cost * 1.5,
            safety_limit: 5
        });
    });
    if (items.length === 0) {
        alert('أضف بنداً واحداً على الأقل ببيانات صحيحة');
        return;
    }
    fetch('api/create_purchase.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ branch_id: purchaseBranchId, supplier_id: parseInt(supplierId), items })
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            alert(res.message);
            location.reload();
        } else {
            alert(res.message);
        }
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>
