<?php
require_once __DIR__ . '/includes/security.php';
init_secure_session();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/permissions.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    die('يجب تسجيل الدخول لعرض الفاتورة');
}
if (!user_can('view_sales_invoices') && !user_can('use_pos')) {
    http_response_code(403);
    die('غير مصرح');
}

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(404);
    die('فاتورة غير موجودة');
}

$inv = $pdo->prepare(
    'SELECT si.*, u.username FROM sales_invoices si JOIN users u ON si.user_id = u.id WHERE si.id = ?'
);
$inv->execute([$id]);
$invoice = $inv->fetch();
if (!$invoice) {
    http_response_code(404);
    die('فاتورة غير موجودة');
}
if (!user_can_access_branch((int)$invoice['branch_id'])) {
    http_response_code(403);
    die('غير مصرح لهذا الفرع');
}

$shop = $pdo->query('SELECT * FROM shop_settings WHERE id = 1')->fetch();
$items = $pdo->prepare(
    'SELECT sii.*, p.name, p.barcode FROM sales_invoice_items sii JOIN products p ON sii.product_id = p.id WHERE invoice_id = ?'
);
$items->execute([$id]);
$lines = $items->fetchAll();
$pdf = isset($_GET['pdf']);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>فاتورة <?php echo htmlspecialchars($invoice['invoice_number']); ?></title>
<style>
body{font-family:Tahoma,sans-serif;max-width:400px;margin:auto;padding:20px}
h1{font-size:18px;text-align:center;margin:0}
table{width:100%;border-collapse:collapse;margin:12px 0;font-size:13px}
th,td{border-bottom:1px dashed #ccc;padding:6px 4px;text-align:right}
.total{font-size:16px;font-weight:bold;text-align:left}
@media print{.no-print{display:none}}
</style>
</head>
<body onload="<?php echo $pdf ? '' : 'window.print()'; ?>">
<div class="no-print" style="margin-bottom:10px">
<button onclick="window.print()">طباعة</button>
</div>
<h1><?php echo htmlspecialchars($shop['shop_name'] ?? 'PosUltra1'); ?></h1>
<p style="text-align:center;font-size:12px;color:#666"><?php echo htmlspecialchars($shop['address'] ?? ''); ?></p>
<hr>
<p><b>رقم:</b> <?php echo htmlspecialchars($invoice['invoice_number']); ?><br>
<b>تاريخ:</b> <?php echo htmlspecialchars($invoice['created_at']); ?><br>
<b>الموظف:</b> <?php echo htmlspecialchars($invoice['username']); ?><br>
<b>الدفع:</b> <?php echo htmlspecialchars($invoice['payment_method'] ?? 'نقد'); ?></p>
<table>
<tr><th>المنتج</th><th>كم</th><th>سعر</th><th>مجموع</th></tr>
<?php foreach ($lines as $l):
  $lt = $l['quantity'] * $l['selling_price'] - ($l['line_discount'] ?? 0);
?>
<tr>
<td><?php echo htmlspecialchars($l['name']); ?><br><small><?php echo htmlspecialchars($l['barcode']); ?></small></td>
<td><?php echo (int)$l['quantity']; ?></td>
<td><?php echo number_format((float)$l['selling_price'], 2); ?></td>
<td><?php echo number_format($lt, 2); ?></td>
</tr>
<?php endforeach; ?>
</table>
<p class="total">خصم: <?php echo number_format((float)$invoice['discount'], 2); ?> د.م</p>
<p class="total">الإجمالي: <?php echo number_format((float)$invoice['net_amount'], 2); ?> د.م</p>
<p style="text-align:center;font-size:11px;margin-top:20px">
<img src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=<?php echo urlencode($invoice['invoice_number']); ?>" alt="QR"><br>
<?php echo htmlspecialchars($invoice['invoice_number']); ?>
</p>
</body>
</html>
