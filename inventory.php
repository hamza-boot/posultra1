<?php
// inventory.php — إدارة المنتجات والمخزون
require_once 'includes/header.php';
$current_branch_id = $_SESSION['branch_id'] ?? 1;
if ($_SESSION['role'] === 'admin' && empty($_SESSION['branch_id'])) {
    $current_branch_id = 1;
}
?>

<div class="space-y-6">
    <div class="flex flex-col md:flex-row justify-between items-center bg-white p-4 rounded-2xl shadow-sm border border-gray-100 gap-4">
        <div>
            <h1 class="text-xl font-bold text-gray-800">إدارة المنتجات والمخزون العام</h1>
            <p class="text-sm text-gray-500">مراقبة وتحديث كميات وحالات السلع — فرع <?php echo (int)$current_branch_id; ?></p>
        </div>

        <div class="w-full md:w-1/3">
            <input type="text" id="searchInput" onkeyup="loadInventory()"
                   placeholder="🔍 ابحث بالاسم، الباركود، أو الفئة..."
                   class="w-full px-4 py-2 border rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>

        <?php if (user_can('add_products')): ?>
        <button onclick="openAddModal()" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2 rounded-xl font-medium flex items-center gap-2 shrink-0">
            <i class="fa-solid fa-plus"></i> إضافة منتج جديد
        </button>
        <?php endif; ?>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto table-scroll">
            <table class="w-full text-right border-collapse text-sm">
                <thead>
                    <tr class="bg-gray-100 text-gray-600 font-bold border-b">
                        <th class="p-4">الباركود</th>
                        <th class="p-4">اسم المنتج</th>
                        <th class="p-4">الفئة</th>
                        <th class="p-4">سعر الشراء</th>
                        <th class="p-4">جملة</th>
                        <th class="p-4">تجزئة</th>
                        <th class="p-4">الكمية</th>
                        <th class="p-4">حالة المخزون</th>
                        <?php if (user_can('edit_inventory') || user_can('delete_products')): ?>
                        <th class="p-4 text-center">إجراءات</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody id="inventoryTableBody">
                    <tr><td colspan="<?php echo (user_can('edit_inventory') || user_can('delete_products')) ? 9 : 8; ?>" class="p-8 text-center text-gray-400">جاري التحميل...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div id="productModal" class="fixed inset-0 bg-gray-900/50 hidden justify-center items-center p-4 z-50">
    <div class="bg-white rounded-2xl shadow-xl max-w-2xl w-full overflow-hidden max-h-[90vh] overflow-y-auto">
        <div class="bg-blue-600 text-white px-6 py-4 flex justify-between items-center sticky top-0">
            <h3 id="productModalTitle" class="text-lg font-bold">تسجيل منتج / زيادة مخزون</h3>
            <button type="button" onclick="toggleModal(false)" class="text-2xl hover:text-gray-200">&times;</button>
        </div>

        <form id="productForm" onsubmit="saveProduct(event)" class="p-6 space-y-4">
            <input type="hidden" name="branch_id" value="<?php echo (int)$current_branch_id; ?>">
            <input type="hidden" id="editProductId" value="">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1">الباركود *</label>
                    <input type="text" name="barcode" id="formBarcode" onblur="checkSmartLink()" required
                           class="w-full p-2 border rounded-lg font-mono focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">اسم المنتج *</label>
                    <input type="text" name="name" id="formName" required class="w-full p-2 border rounded-lg">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">الفئة *</label>
                    <input type="text" name="category" id="formCategory" required class="w-full p-2 border rounded-lg">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">المورد (اختياري)</label>
                    <input type="number" name="supplier_id" id="formSupplier" class="w-full p-2 border rounded-lg" placeholder="رقم المورد">
                </div>
            </div>

            <hr>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-bold text-green-700 mb-1">سعر الشراء *</label>
                    <input type="number" step="0.01" name="cost_price" required
                           class="w-full p-2 border border-green-300 bg-green-50 rounded-lg">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">سعر الجملة *</label>
                    <input type="number" step="0.01" name="wholesale_price" id="formWholesale" required class="w-full p-2 border rounded-lg">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">سعر التجزئة *</label>
                    <input type="number" step="0.01" name="retail_price" id="formRetail" required class="w-full p-2 border rounded-lg">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label id="qtyLabel" class="block text-sm font-bold text-blue-700 mb-1">الكمية المضافة *</label>
                    <input type="number" name="quantity" id="formQuantity" required class="w-full p-2 border border-blue-300 bg-blue-50 rounded-lg">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">حد الأمان *</label>
                    <input type="number" name="safety_limit" id="formSafety" required value="5" class="w-full p-2 border rounded-lg">
                </div>
            </div>

            <p class="text-xs text-amber-700 bg-amber-50 p-2 rounded-lg border border-amber-100">
                💡 الربط الذكي: عند إدخال باركود موجود، تُملأ البيانات الأساسية تلقائياً ويبقى لك تحديث سعر الشراء والكمية فقط.
            </p>

            <div class="flex justify-end gap-3 pt-4 border-t">
                <button type="button" onclick="toggleModal(false)" class="px-4 py-2 border rounded-xl text-gray-600">إلغاء</button>
                <button type="submit" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-bold">حفظ في المخزن</button>
            </div>
        </form>
    </div>
</div>

<script>
const branchId = <?php echo (int)$current_branch_id; ?>;
const canEdit = <?php echo user_can('edit_inventory') ? 'true' : 'false'; ?>;
const canDelete = <?php echo user_can('delete_products') ? 'true' : 'false'; ?>;
const invColSpan = (canEdit || canDelete) ? 9 : 8;
let modalMode = 'add';

function openAddModal() {
    modalMode = 'add';
    document.getElementById('editProductId').value = '';
    document.getElementById('productModalTitle').innerText = 'إضافة منتج / زيادة مخزون';
    document.getElementById('qtyLabel').innerText = 'الكمية المضافة *';
    document.getElementById('formBarcode').readOnly = false;
    toggleModal(true);
}

function openEditModal(id) {
    modalMode = 'edit';
    fetch(`api/get_product.php?id=${id}&branch_id=${branchId}`).then(r=>r.json()).then(res => {
        if (!res.success) { alert(res.message); return; }
        const p = res.data;
        document.getElementById('editProductId').value = p.id;
        document.getElementById('formBarcode').value = p.barcode;
        document.getElementById('formName').value = p.name;
        document.getElementById('formCategory').value = p.category;
        document.getElementById('formWholesale').value = p.wholesale_price;
        document.getElementById('formRetail').value = p.retail_price;
        document.getElementById('formSafety').value = p.safety_limit;
        document.getElementById('formSupplier').value = p.supplier_id || '';
        document.querySelector('[name=cost_price]').value = p.cost_price;
        document.getElementById('formQuantity').value = p.quantity;
        document.getElementById('productModalTitle').innerText = 'تعديل المنتج';
        document.getElementById('qtyLabel').innerText = 'الكمية الحالية في الفرع *';
        document.getElementById('formBarcode').readOnly = true;
        enableFormFields(true);
        toggleModal(true);
    });
}

function deleteProduct(id, name) {
    if (!confirm('حذف المنتج: ' + name + '؟')) return;
    const fd = new FormData();
    fd.append('product_id', id);
    fd.append('branch_id', branchId);
    fetch('api/delete_product.php', { method: 'POST', body: fd }).then(r=>r.json()).then(res => {
        alert(res.message || (res.success ? 'تم الحذف' : 'خطأ'));
        if (res.success) loadInventory();
    });
}

function toggleModal(show) {
    const modal = document.getElementById('productModal');
    if (show) {
        modal.classList.replace('hidden', 'flex');
        if (modalMode === 'add') {
            document.getElementById('productForm').reset();
            enableFormFields(true);
        }
    } else {
        modal.classList.replace('flex', 'hidden');
    }
}

function enableFormFields(enable) {
    ['formName', 'formCategory', 'formWholesale', 'formRetail', 'formSafety'].forEach(id => {
        const el = document.getElementById(id);
        el.readOnly = !enable;
        el.classList.toggle('bg-gray-100', !enable);
        el.classList.toggle('text-gray-500', !enable);
    });
}

function checkSmartLink() {
    const barcode = document.getElementById('formBarcode').value.trim();
    if (!barcode) return;
    fetch(`api/check_barcode.php?barcode=${encodeURIComponent(barcode)}`)
        .then(res => res.json())
        .then(res => {
            if (res.exists || res.status === 'found') {
                const d = res.data || res;
                document.getElementById('formName').value = d.name || res.name;
                document.getElementById('formCategory').value = d.category || 'عام';
                document.getElementById('formWholesale').value = d.wholesale_price;
                document.getElementById('formRetail').value = d.retail_price || res.price;
                document.getElementById('formSafety').value = d.safety_limit || 5;
                enableFormFields(false);
            } else {
                enableFormFields(true);
            }
        });
}

function loadInventory() {
    const search = document.getElementById('searchInput').value;
    fetch(`api/get_inventory.php?branch_id=${branchId}&search=${encodeURIComponent(search)}`)
        .then(res => res.json())
        .then(res => {
            const tbody = document.getElementById('inventoryTableBody');
            if (!res.success) {
                const msg = res.message ? res.message : 'فشل تحميل المخزون';
                tbody.innerHTML = `<tr><td colspan="${invColSpan}" class="p-4 text-red-500 text-center">${msg}</td></tr>`;
                return;
            }
            if (res.data.length === 0) {
                tbody.innerHTML = `<tr><td colspan="${invColSpan}" class="p-8 text-center text-gray-400">لا توجد منتجات</td></tr>`;
                return;
            }
            tbody.innerHTML = '';
            res.data.forEach(item => {
                let badge = 'bg-green-100 text-green-800';
                if (item.status_color === 'warning') badge = 'bg-amber-100 text-amber-800';
                if (item.status_color === 'danger') badge = 'bg-red-100 text-red-800';
                let actions = '';
                if (canEdit || canDelete) {
                    actions = '<td class="p-4 text-center flex justify-center gap-2">';
                    if (canEdit) actions += `<button onclick="openEditModal(${item.id})" class="text-blue-600 hover:bg-blue-50 p-1 rounded" title="تعديل"><i class="fa-solid fa-pen"></i></button>`;
                    if (canDelete) actions += `<button onclick="deleteProduct(${item.id}, '${item.name.replace(/'/g,"")}')" class="text-red-600 hover:bg-red-50 p-1 rounded" title="حذف"><i class="fa-solid fa-trash"></i></button>`;
                    actions += '</td>';
                }
                tbody.innerHTML += `<tr class="border-b hover:bg-gray-50">
                    <td class="p-4 font-mono text-xs">${item.barcode}</td>
                    <td class="p-4 font-bold">${item.name}</td>
                    <td class="p-4 text-gray-500">${item.category}</td>
                    <td class="p-4">${item.purchase_price ?? 0} د.م</td>
                    <td class="p-4">${item.wholesale_price} د.م</td>
                    <td class="p-4">${item.retail_price} د.م</td>
                    <td class="p-4 font-bold text-blue-600">${item.quantity}</td>
                    <td class="p-4"><span class="px-3 py-1 text-xs font-bold rounded-full ${badge}">${item.status}</span></td>
                    ${actions}
                </tr>`;
            });
        })
        .catch(() => {
            document.getElementById('inventoryTableBody').innerHTML =
                `<tr><td colspan="${invColSpan}" class="p-4 text-red-500 text-center">تعذر الاتصال بالخادم. تأكد أن Apache يعمل.</td></tr>`;
        });
}

function saveProduct(e) {
    e.preventDefault();
    enableFormFields(true);
    const editId = document.getElementById('editProductId').value;
    const url = editId ? 'api/update_product.php' : 'api/add_product.php';
    const fd = new FormData(document.getElementById('productForm'));
    if (editId) fd.append('product_id', editId);
    fetch(url, { method: 'POST', body: fd })
        .then(res => res.json())
        .then(res => {
            if (res.success) {
                toggleModal(false);
                loadInventory();
            } else {
                alert(res.message);
            }
        });
}

document.addEventListener('DOMContentLoaded', loadInventory);
</script>

<?php require_once 'includes/footer.php'; ?>
