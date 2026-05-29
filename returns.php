<?php
require_once 'includes/header.php';
require_once 'config/db.php';
if (!user_can('process_returns')) exit;
$branch_id = $current_branch_id;
$search = trim($_GET['search'] ?? '');
$invoices = [];
if ($search !== '') {
    $stmt = $pdo->prepare(
        "SELECT si.id, si.invoice_number, si.net_amount, si.created_at, u.username
         FROM sales_invoices si JOIN users u ON si.user_id = u.id
         WHERE si.branch_id = ? AND (si.invoice_number LIKE ? OR DATE(si.created_at) = ?)
         ORDER BY si.created_at DESC LIMIT 20"
    );
    $stmt->execute([$branch_id, "%$search%", $search]);
    $invoices = $stmt->fetchAll();
}
?>

<div class="space-y-4 max-w-4xl mx-auto">
    <div class="bg-white p-4 rounded-2xl border">
        <h1 class="font-bold mb-2">إرجاع مبيعات</h1>
        <form method="GET" class="flex gap-2">
            <input name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="رقم الفاتورة أو التاريخ YYYY-MM-DD" class="flex-1 border rounded-xl px-3 py-2 text-sm">
            <button class="bg-blue-600 text-white px-4 rounded-xl text-sm font-bold">بحث</button>
        </form>
    </div>

    <?php foreach ($invoices as $inv): ?>
    <div class="bg-white rounded-2xl border p-4" id="inv-<?php echo $inv['id']; ?>">
        <div class="flex justify-between mb-3">
            <div>
                <span class="font-mono font-bold"><?php echo $inv['invoice_number']; ?></span>
                <span class="text-xs text-gray-500 block"><?php echo $inv['created_at']; ?> — <?php echo $inv['username']; ?></span>
            </div>
            <span class="font-bold text-blue-600"><?php echo number_format($inv['net_amount'], 2); ?> د.م</span>
        </div>
        <div id="items-<?php echo $inv['id']; ?>" class="text-sm text-gray-500">جاري التحميل...</div>
        <button onclick="submitReturn(<?php echo $inv['id']; ?>)" class="mt-3 w-full bg-amber-600 text-white py-2 rounded-xl font-bold text-sm">تأكيد الإرجاع</button>
    </div>
    <?php endforeach; ?>
</div>

<script>
const branchId = <?php echo $branch_id; ?>;
const invoiceItems = {};

<?php if (!empty($invoices)): foreach ($invoices as $inv): ?>
fetch(`sales_invoices.php?action=get_details&invoice_id=<?php echo $inv['id']; ?>`)
  .then(r=>r.json()).then(res=>{
    if(!res.success) return;
    invoiceItems[<?php echo $inv['id']; ?>] = res.data;
    const el = document.getElementById('items-<?php echo $inv['id']; ?>');
    el.innerHTML = res.data.map(it => `
      <label class="flex items-center gap-2 border-b py-2">
        <input type="checkbox" class="ret-chk" data-pid="${it.barcode}" value="${it.quantity}" data-name="${it.name}">
        <span class="flex-1">${it.name} (${it.barcode})</span>
        <input type="number" min="1" max="${it.quantity}" value="${it.quantity}" class="ret-qty w-16 border rounded text-center" data-price="${it.selling_price}">
        <span>${parseFloat(it.selling_price).toFixed(2)} د.م</span>
      </label>`).join('');
    // fix product id - need product_id from API
  });
<?php endforeach; endif; ?>

// Enhanced load with product_id
<?php if (!empty($invoices)): ?>
document.addEventListener('DOMContentLoaded', () => {
  <?php foreach ($invoices as $inv): ?>
  fetch(`api/invoice_items.php?invoice_id=<?php echo $inv['id']; ?>`).then(r=>r.json()).then(res=>{
    if(!res.success) return;
    invoiceItems[<?php echo $inv['id']; ?>] = res.data;
    document.getElementById('items-<?php echo $inv['id']; ?>').innerHTML = res.data.map(it => `
      <label class="flex flex-wrap items-center gap-2 border-b py-2">
        <input type="checkbox" class="ret-chk-<?php echo $inv['id']; ?>" data-pid="${it.product_id}">
        <span class="flex-1 text-gray-800">${it.name}</span>
        <input type="number" class="ret-qty-<?php echo $inv['id']; ?> w-14 border rounded text-center" min="1" max="${it.quantity}" value="${it.quantity}" data-pid="${it.product_id}" data-price="${it.selling_price}">
        <span class="text-xs">${parseFloat(it.selling_price).toFixed(2)}</span>
      </label>`).join('');
  });
  <?php endforeach; ?>
});
<?php endif; ?>

function submitReturn(invoiceId) {
  const items = [];
  document.querySelectorAll(`.ret-chk-${invoiceId}:checked`).forEach(chk => {
    const pid = chk.dataset.pid;
    const qtyInp = document.querySelector(`.ret-qty-${invoiceId}[data-pid="${pid}"]`);
    items.push({ product_id: parseInt(pid), quantity: parseInt(qtyInp.value), unit_price: parseFloat(qtyInp.dataset.price) });
  });
  if (!items.length) { alert('اختر منتجات للإرجاع'); return; }
  if (!confirm('تأكيد إرجاع المنتجات واستعادة المخزون؟')) return;
  fetch('api/process_return.php', {
    method: 'POST', headers: {'Content-Type':'application/json'},
    body: JSON.stringify({ invoice_id: invoiceId, branch_id: branchId, items })
  }).then(r=>r.json()).then(res => {
    alert(res.success ? 'تم الإرجاع: ' + res.return_number : res.message);
    if (res.success) location.reload();
  });
}
</script>
<?php require_once 'includes/footer.php'; ?>
