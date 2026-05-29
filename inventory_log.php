<?php
require_once 'includes/header.php';
require_once 'config/db.php';
$branch_id = $current_branch_id;
$search = trim($_GET['search'] ?? '');

$sql = "SELECT l.*, p.name AS product_name, p.barcode, u.username
        FROM inventory_log l
        JOIN products p ON l.product_id = p.id
        LEFT JOIN users u ON l.user_id = u.id
        WHERE l.branch_id = ?";
$params = [$branch_id];
if ($search !== '') {
    $sql .= " AND (p.name LIKE ? OR p.barcode LIKE ? OR u.username LIKE ?)";
    $like = "%$search%";
    $params = array_merge($params, [$like, $like, $like]);
}
$sql .= ' ORDER BY l.created_at DESC LIMIT 200';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();
?>

<div class="bg-white rounded-2xl border shadow-sm overflow-hidden">
    <div class="p-4 border-b flex flex-col sm:flex-row gap-2 justify-between">
        <h1 class="font-bold">سجل حركة المخزون <span class="text-xs text-gray-400">(للقراءة فقط)</span></h1>
        <form method="GET" class="flex gap-2">
            <input name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="بحث..." class="border rounded-lg px-3 py-1.5 text-sm">
            <button class="bg-slate-700 text-white px-3 py-1.5 rounded-lg text-sm">بحث</button>
        </form>
    </div>
    <div class="overflow-x-auto table-scroll">
        <table class="w-full text-sm text-right">
            <thead class="bg-gray-100 font-bold">
                <tr>
                    <th class="p-3">الموظف</th>
                    <th class="p-3">المنتج</th>
                    <th class="p-3">النوع</th>
                    <th class="p-3 text-center">قبل</th>
                    <th class="p-3 text-center">بعد</th>
                    <th class="p-3">السبب</th>
                    <th class="p-3">الوقت</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                <?php foreach ($logs as $l): ?>
                <tr class="hover:bg-gray-50">
                    <td class="p-3"><?php echo htmlspecialchars($l['username'] ?? '—'); ?></td>
                    <td class="p-3"><span class="font-bold"><?php echo htmlspecialchars($l['product_name']); ?></span><br><span class="text-xs font-mono text-gray-400"><?php echo $l['barcode']; ?></span></td>
                    <td class="p-3"><span class="px-2 py-0.5 rounded text-xs bg-blue-50 text-blue-800"><?php echo $l['action_type']; ?></span></td>
                    <td class="p-3 text-center"><?php echo $l['qty_before']; ?></td>
                    <td class="p-3 text-center font-bold"><?php echo $l['qty_after']; ?></td>
                    <td class="p-3 text-xs text-gray-500"><?php echo htmlspecialchars($l['reason'] ?? ''); ?></td>
                    <td class="p-3 text-xs"><?php echo $l['created_at']; ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($logs)): ?>
                <tr><td colspan="7" class="p-8 text-center text-gray-400">لا توجد حركات بعد</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>
