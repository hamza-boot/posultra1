<?php
require_once 'includes/header.php';
if (!user_can('use_pos')) exit;
?>

<div class="flex flex-col lg:flex-row gap-3 min-h-[70vh]">
        <section class="lg:w-7/12 bg-white rounded-xl shadow-md flex flex-col overflow-hidden order-2 lg:order-1">
            <!-- عنوان السلة -->
            <div class="bg-gray-50 p-4 border-b flex justify-between items-center">
                <h2 class="text-lg font-bold text-gray-700"><i class="fa-solid fa-shopping-cart text-blue-600 ml-2"></i> سلة المشتريات</h2>
                <button onclick="clearCart()" class="text-red-500 hover:text-red-700 text-sm font-medium">
                    <i class="fa-solid fa-trash-can ml-1"></i> تفريغ السلة
                </button>
            </div>

            <!-- جدول المنتجات المضافة داخل السلة -->
            <div class="flex-1 overflow-y-auto p-2 pos-cart-desktop">
                <div class="table-scroll">
                <table class="w-full text-right border-collapse pos-cart-table">
                    <thead>
                        <tr class="bg-gray-100 text-gray-600 text-xs border-b">
                            <th class="py-2 px-2">المنتج</th>
                            <th class="py-2 px-1 text-center">سعر</th>
                            <th class="py-2 px-1 text-center">خصم</th>
                            <th class="py-2 px-1 text-center">كمية</th>
                            <th class="py-2 px-1 text-center">مجموع</th>
                            <th class="py-2 px-1"></th>
                        </tr>
                    </thead>
                    <tbody id="cart-table-body" class="text-gray-600 text-sm font-light">
                        <!-- المنتجات المضافة ستظهر هنا عبر الجافاسكريبت -->
                        <tr id="empty-cart-row">
                            <td colspan="5" class="text-center py-10 text-gray-400">
                                <i class="fa-solid fa-basket-shopping text-4xl mb-2 block"></i>
                                السلة فارغة حالياً، قم بمسح باركود أو اختر منتجاً
                            </td>
                        </tr>
                    </tbody>
                </table>
                </div>
            </div>
            <!-- عرض بطاقات السلة على الهاتف -->
            <div id="cart-mobile-list" class="flex-1 overflow-y-auto p-2 pos-cart-mobile hidden">
                <div id="cart-mobile-empty" class="text-center py-10 text-gray-400">
                    <i class="fa-solid fa-basket-shopping text-4xl mb-2 block"></i>
                    السلة فارغة — امسح باركوداً أو اختر منتجاً
                </div>
            </div>

            <!-- ملخص الفاتورة والدفع -->
            <div class="bg-gray-50 p-4 border-t border-gray-200">
                <div class="flex justify-between items-center mb-2">
                    <span class="text-gray-600 font-medium">عدد المواد:</span>
                    <span id="total-items-count" class="font-bold text-gray-800">0</span>
                </div>
                <div class="text-sm text-gray-600 mb-1">المجموع الفرعي: <span id="cart-subtotal">0.00</span> د.م</div>
                <div class="grid grid-cols-3 gap-2 mb-2">
                    <select id="cart-discount-type" class="border rounded p-1.5 text-sm col-span-1">
                        <option value="fixed">خصم ثابت</option>
                        <option value="percent">خصم %</option>
                    </select>
                    <input type="number" id="cart-discount-value" value="0" min="0" step="0.01" placeholder="قيمة الخصم" class="border rounded p-1.5 text-sm col-span-2" oninput="renderCart()">
                </div>
                <div class="flex justify-between items-center p-3 bg-blue-50 rounded-lg border mb-3">
                    <span class="text-blue-700 font-bold">الإجمالي:</span>
                    <span id="cart-total-price" class="text-xl font-black text-blue-700">0.00 د.م</span>
                </div>
                <div class="mb-2">
                    <label class="text-xs text-gray-500">طريقة الدفع</label>
                    <select id="payment-method" class="w-full border rounded p-2 text-sm">
                        <option>نقد</option><option>بطاقة</option><option>تحويل</option><option>آجل</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1">المبلغ المدفوع من الزبون:</label>
                        <input type="number" id="customer-paid" oninput="calculateChange()" placeholder="0.00" class="w-full p-2 border rounded focus:outline-none focus:border-blue-500 font-bold text-lg text-center">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1">المتبقي (الـصرف):</label>
                        <div id="customer-change" class="w-full p-2 bg-gray-200 text-gray-700 rounded font-bold text-lg text-center border">0.00 درهم</div>
                    </div>
                </div>

                <button onclick="submitInvoice()" class="w-full mt-3 bg-green-600 hover:bg-green-700 text-white font-bold py-3 rounded-xl flex justify-center items-center gap-2">
                    <i class="fa-solid fa-circle-check"></i> إتمام البيع (F8)
                </button>
            </div>
        </section>

        <section class="lg:w-5/12 bg-white rounded-xl shadow-md flex flex-col overflow-hidden order-1 lg:order-2">
            <!-- حقل مسح وقراءة الباركود والبحث المباشر -->
            <div class="p-4 border-b bg-gray-50 space-y-2">
                <?php if (user_can('manage_quick_buttons')): ?>
                <button type="button" onclick="openQuickManageModal()" class="w-full bg-amber-500 hover:bg-amber-600 text-white text-sm font-bold py-2 rounded-lg flex items-center justify-center gap-2">
                    <i class="fa-solid fa-bolt"></i> إدارة البيع السريع
                </button>
                <?php endif; ?>
                <div class="relative">
                    <span class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none text-gray-400">
                        <i class="fa-solid fa-barcode text-xl"></i>
                    </span>
                    <input type="text" id="barcode-search-input" autofocus placeholder="امسح الباركود بجهاز القارئ أو اكتب هنا للبحث..." 
                           class="w-full p-3 pr-10 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 font-medium">
                </div>
            </div>

            <!-- قائمة عرض سريعة للمنتجات الأكثر مبيعاً أو المتوفرة لتسهيل اللمس والضغط -->
            <div class="flex-1 overflow-y-auto p-3">
                <h3 class="text-xs font-bold text-gray-500 mb-2">أزرار بيع سريع</h3>
                <div id="quick-buttons-grid" class="grid grid-cols-3 gap-2 mb-4 pos-quick-grid"></div>
                <h3 class="text-xs font-bold text-gray-500 mb-2">منتجات / بحث بالاسم</h3>
                <div id="fast-products-grid" class="grid grid-cols-2 gap-2 pos-products-grid"></div>
            </div>
        </section>
</div>

<div id="quick-manage-modal" class="fixed inset-0 bg-black/50 hidden justify-center items-center z-50 p-4 modal-mobile-full">
    <div class="bg-white rounded-2xl max-w-md w-full max-h-[85vh] overflow-hidden flex flex-col">
        <div class="bg-amber-500 text-white px-4 py-3 flex justify-between items-center">
            <h3 class="font-bold">أزرار البيع السريع</h3>
            <button type="button" onclick="closeQuickManageModal()" class="text-2xl">&times;</button>
        </div>
        <div class="p-4 space-y-2 overflow-y-auto flex-1">
            <form id="quickAddForm" class="grid grid-cols-1 gap-2 border-b pb-3" onsubmit="addQuickButton(event)">
                <input id="qb-label" required placeholder="نص الزر" class="border rounded-lg p-2 text-sm">
                <input id="qb-barcode" required placeholder="باركود المنتج" class="border rounded-lg p-2 text-sm font-mono">
                <input type="color" id="qb-color" value="#2563eb" class="w-full h-10">
                <button type="submit" class="bg-blue-600 text-white py-2 rounded-lg font-bold text-sm">إضافة زر</button>
            </form>
            <div id="quick-manage-list" class="space-y-2"></div>
        </div>
    </div>
</div>

<div id="checkout-modal" class="fixed inset-0 bg-black/50 hidden justify-center items-center z-50 p-4">
    <div class="bg-white rounded-2xl max-w-sm w-full p-6 text-center">
        <h3 class="font-bold text-lg mb-2">إتمام البيع</h3>
        <p id="checkout-summary" class="text-blue-700 font-black mb-4"></p>
        <div class="space-y-2">
            <button onclick="finalizeSale(() => window.open('print_invoice.php?id='+lastInvoice.invoice_id,'_blank'))" class="w-full bg-blue-600 text-white py-3 rounded-xl font-bold">طباعة الفاتورة</button>
            <button onclick="finalizeSale(() => window.open('print_invoice.php?id='+lastInvoice.invoice_id+'&pdf=1','_blank'))" class="w-full bg-emerald-600 text-white py-3 rounded-xl font-bold">تحميل PDF</button>
            <button onclick="finalizeSale()" class="w-full border py-3 rounded-xl font-bold">تخطي</button>
            <button onclick="closeCheckoutModal()" class="w-full text-gray-500 text-sm mt-2">إلغاء</button>
        </div>
    </div>
</div>

<script>
window.POS_BRANCH_ID = <?php echo (int)$current_branch_id; ?>;
window.POS_CAN_MANAGE_QUICK = <?php echo user_can('manage_quick_buttons') ? 'true' : 'false'; ?>;
</script>
<script src="assets/js/pos-app.js"></script>
<?php require_once 'includes/footer.php'; ?>
