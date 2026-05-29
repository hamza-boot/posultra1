<?php
/** لوحة خفيفة للمدير على الهاتف */
require_once 'includes/header.php';
require_once 'config/db.php';
$branch_id = $current_branch_id;

$today = $pdo->prepare("SELECT COUNT(*) c, COALESCE(SUM(net_amount),0) s, COALESCE(SUM(profit),0) p FROM sales_invoices WHERE branch_id=? AND DATE(created_at)=CURDATE()");
$today->execute([$branch_id]);
$t = $today->fetch();

$week = $pdo->prepare("SELECT COALESCE(SUM(net_amount),0) FROM sales_invoices WHERE branch_id=? AND YEARWEEK(created_at,1)=YEARWEEK(CURDATE(),1)");
$week->execute([$branch_id]);
$month = $pdo->prepare("SELECT COALESCE(SUM(net_amount),0) FROM sales_invoices WHERE branch_id=? AND MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE())");
$month->execute([$branch_id]);
$year = $pdo->prepare("SELECT COALESCE(SUM(net_amount),0) FROM sales_invoices WHERE branch_id=? AND YEAR(created_at)=YEAR(CURDATE())");
$year->execute([$branch_id]);

$pending = 0;
try {
    $pending = (int)$pdo->query("SELECT COUNT(*) FROM offline_sync_queue WHERE status='pending'")->fetchColumn();
} catch (Throwable $e) {}
?>

<div class="space-y-3 max-w-lg mx-auto">
    <div class="grid grid-cols-2 gap-2">
        <div class="bg-white p-4 rounded-xl border shadow-sm">
            <div class="text-xs text-gray-500">مبيعات اليوم</div>
            <div class="text-xl font-black text-blue-700"><?php echo number_format($t['s'], 2); ?></div>
            <div class="text-xs text-green-600">ربح <?php echo number_format($t['p'], 2); ?></div>
        </div>
        <div class="bg-white p-4 rounded-xl border shadow-sm">
            <div class="text-xs text-gray-500">فواتير اليوم</div>
            <div class="text-xl font-black"><?php echo (int)$t['c']; ?></div>
        </div>
        <div class="bg-white p-3 rounded-xl border text-sm"><span class="text-gray-500">أسبوع</span> <strong><?php echo number_format($week->fetchColumn(), 0); ?></strong></div>
        <div class="bg-white p-3 rounded-xl border text-sm"><span class="text-gray-500">شهر</span> <strong><?php echo number_format($month->fetchColumn(), 0); ?></strong></div>
    </div>
    <div class="bg-slate-800 text-white p-4 rounded-xl text-center">
        <div class="text-xs opacity-80">سنوي</div>
        <div class="text-2xl font-black"><?php echo number_format($year->fetchColumn(), 2); ?> د.م</div>
    </div>
    <?php if ($pending > 0): ?>
    <div class="bg-amber-50 border border-amber-200 p-3 rounded-xl text-amber-800 text-sm text-center">
        <?php echo $pending; ?> عملية بانتظار المزامنة
    </div>
    <?php endif; ?>
    <div class="grid grid-cols-2 gap-2">
        <?php if (user_can('use_pos')): ?><a href="pos.php" class="bg-blue-600 text-white p-3 rounded-xl text-center text-sm font-bold">كاشير</a><?php endif; ?>
        <?php if (user_can('view_dashboard')): ?><a href="archive.php" class="bg-white border p-3 rounded-xl text-center text-sm font-bold">أرشيف</a><?php endif; ?>
        <?php if (user_can('view_dashboard')): ?><a href="index.php" class="bg-white border p-3 rounded-xl text-center text-sm font-bold">تقارير كاملة</a><?php endif; ?>
        <?php if (user_can('view_inventory')): ?><a href="inventory.php" class="bg-white border p-3 rounded-xl text-center text-sm font-bold">مخزون</a><?php endif; ?>
        <?php if (user_can('view_sales_invoices')): ?><a href="sales_invoices.php" class="bg-white border p-3 rounded-xl text-center text-sm font-bold">فواتير</a><?php endif; ?>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>
