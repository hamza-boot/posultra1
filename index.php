<?php
// index.php
require_once 'includes/header.php';
require_once 'config/db.php';

$branch_id = $_SESSION['branch_id'] ?? 1;

try {
    // 1. إحصائيات اليوم (عدد الفواتير، المبيعات، الأرباح)
    $stmt_today = $pdo->prepare("SELECT COUNT(id) as count, COALESCE(SUM(net_amount), 0) as sales, COALESCE(SUM(profit), 0) as profit 
                                 FROM sales_invoices 
                                 WHERE branch_id = ? AND DATE(created_at) = CURDATE()");
    $stmt_today->execute([$branch_id]);
    $today = $stmt_today->fetch();

    // 2. مبيعات الأسبوع الحالي
    $stmt_week = $pdo->prepare("SELECT COALESCE(SUM(net_amount), 0) as sales 
                                FROM sales_invoices 
                                WHERE branch_id = ? AND YEARWEEK(created_at, 1) = YEARWEEK(CURDATE(), 1)");
    $stmt_week->execute([$branch_id]);
    $week_sales = $stmt_week->fetch()['sales'];

    // 3. مبيعات الشهر الحالي
    $stmt_month = $pdo->prepare("SELECT COALESCE(SUM(net_amount), 0) as sales 
                                 FROM sales_invoices 
                                 WHERE branch_id = ? AND MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())");
    $stmt_month->execute([$branch_id]);
    $month_sales = $stmt_month->fetch()['sales'];

    // 4. إجمالي مبيعات وأرباح السنة
    $stmt_year = $pdo->prepare("SELECT COALESCE(SUM(net_amount), 0) as sales, COALESCE(SUM(profit), 0) as profit 
                                FROM sales_invoices 
                                WHERE branch_id = ? AND YEAR(created_at) = YEAR(CURDATE())");
    $stmt_year->execute([$branch_id]);
    $year = $stmt_year->fetch();

    // 5. المنتجات النافذة والتي أوشكت على النفاد
    $stmt_out = $pdo->prepare("SELECT COUNT(*) as count FROM branch_inventory WHERE branch_id = ? AND quantity = 0");
    $stmt_out->execute([$branch_id]);
    $out_of_stock_count = $stmt_out->fetch()['count'];

    $stmt_warning = $pdo->prepare("SELECT COUNT(*) as count 
                                   FROM products p 
                                   JOIN branch_inventory bi ON p.id = bi.product_id 
                                   WHERE bi.branch_id = ? AND bi.quantity <= p.safety_limit AND bi.quantity > 0");
    $stmt_warning->execute([$branch_id]);
    $warning_stock_count = $stmt_warning->fetch()['count'];

    // 6. التقرير اليومي المفصل (آخر 10 أيام)
    $stmt_daily_report = $pdo->prepare("SELECT DATE(created_at) as sale_date, COUNT(id) as count, SUM(net_amount) as sales, SUM(profit) as profit 
                                         FROM sales_invoices 
                                         WHERE branch_id = ? 
                                         GROUP BY DATE(created_at) 
                                         ORDER BY DATE(created_at) DESC 
                                         LIMIT 10");
    $stmt_daily_report->execute([$branch_id]);
    $daily_reports = $stmt_daily_report->fetchAll();

    // 7. المنتجات الأكثر مبيعاً (أعلى 5 منتجات)
    $stmt_top_selling = $pdo->prepare("SELECT p.name, SUM(sii.quantity) as qty, SUM(sii.quantity * sii.selling_price) as total_rev 
                                       FROM sales_invoice_items sii 
                                       JOIN products p ON sii.product_id = p.id 
                                       JOIN sales_invoices si ON sii.invoice_id = si.id 
                                       WHERE si.branch_id = ? 
                                       GROUP BY sii.product_id 
                                       ORDER BY qty DESC 
                                       LIMIT 5");
    $stmt_top_selling->execute([$branch_id]);
    $top_products = $stmt_top_selling->fetchAll();

} catch (\PDOException $e) {
    echo '<div class="bg-red-50 text-red-700 p-4 rounded-lg mb-6">حدث خطأ أثناء جلب التقارير: ' . $e->getMessage() . '</div>';
}
?>

<div class="space-y-6">
    <!-- كروت الإحصائيات السريعة -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        
        <!-- مبيعات وأرباح اليوم -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex items-center justify-between">
            <div>
                <span class="text-xs font-bold text-gray-400 uppercase tracking-wider block mb-1">مبيعات اليوم</span>
                <h3 class="text-2xl font-black text-slate-800"><?php echo number_format($today['sales'], 2); ?> د.م</h3>
                <span class="text-xs text-green-600 font-bold block mt-1">
                    <i class="fa-solid fa-arrow-trend-up ml-1"></i> ربح اليوم: +<?php echo number_format($today['profit'], 2); ?> د.م
                </span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl shadow-inner">
                <i class="fa-solid fa-calendar-day"></i>
            </div>
        </div>

        <!-- مبيعات الأسبوع الحالي -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex items-center justify-between">
            <div>
                <span class="text-xs font-bold text-gray-400 uppercase tracking-wider block mb-1">المبيعات الأسبوعية</span>
                <h3 class="text-2xl font-black text-slate-800"><?php echo number_format($week_sales, 2); ?> د.م</h3>
                <span class="text-xs text-slate-500 block mt-1">الأسبوع الحالي</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl shadow-inner">
                <i class="fa-solid fa-calendar-week"></i>
            </div>
        </div>

        <!-- مبيعات الشهر الحالي -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex items-center justify-between">
            <div>
                <span class="text-xs font-bold text-gray-400 uppercase tracking-wider block mb-1">المبيعات الشهرية</span>
                <h3 class="text-2xl font-black text-slate-800"><?php echo number_format($month_sales, 2); ?> د.م</h3>
                <span class="text-xs text-slate-500 block mt-1">الشهر الجاري</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-xl shadow-inner">
                <i class="fa-solid fa-calendar-days"></i>
            </div>
        </div>

        <!-- مبيعات وأرباح السنة -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex items-center justify-between">
            <div>
                <span class="text-xs font-bold text-gray-400 uppercase tracking-wider block mb-1">المبيعات السنوية</span>
                <h3 class="text-2xl font-black text-slate-800"><?php echo number_format($year['sales'], 2); ?> د.م</h3>
                <span class="text-xs text-green-600 font-bold block mt-1">
                    صافي الأرباح: +<?php echo number_format($year['profit'], 2); ?> د.م
                </span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl shadow-inner">
                <i class="fa-solid fa-coins"></i>
            </div>
        </div>

    </div>

    <!-- تنبيهات حالة المخزون -->
    <?php if ($out_of_stock_count > 0 || $warning_stock_count > 0): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <?php if ($out_of_stock_count > 0): ?>
                <div class="bg-red-50 border-r-4 border-red-500 p-4 rounded-xl flex items-center gap-3 text-red-800">
                    <i class="fa-solid fa-triangle-exclamation text-2xl"></i>
                    <div>
                        <h4 class="font-bold">تنبيه نفاد السلع!</h4>
                        <p class="text-xs mt-0.5">يوجد عدد <strong class="text-red-700 underline font-black"><?php echo $out_of_stock_count; ?> منتجات</strong> كميتها الحالية صفر بالكامل في هذا الفرع.</p>
                    </div>
                </div>
            <?php endif; ?>
            <?php if ($warning_stock_count > 0): ?>
                <div class="bg-amber-50 border-r-4 border-amber-500 p-4 rounded-xl flex items-center gap-3 text-amber-800">
                    <i class="fa-solid fa-circle-exclamation text-2xl"></i>
                    <div>
                        <h4 class="font-bold">تنبيه انخفاض المخزون!</h4>
                        <p class="text-xs mt-0.5">يوجد عدد <strong class="text-amber-700 underline font-black"><?php echo $warning_stock_count; ?> منتجات</strong> وصلت أو قاربت على الوصول لحد الأمان.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- الجداول التفصيلية -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- جدول التقرير المالي اليومي -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden lg:col-span-2 flex flex-col">
            <div class="p-5 border-b border-gray-100 flex justify-between items-center bg-gray-50/50">
                <h3 class="font-bold text-gray-800"><i class="fa-solid fa-chart-bar text-blue-600 ml-2"></i>التقرير اليومي الصادر (آخر 10 أيام)</h3>
            </div>
            <div class="flex-1 overflow-x-auto table-scroll">
                <table class="w-full text-right border-collapse text-sm">
                    <thead>
                        <tr class="bg-gray-100 text-gray-600 font-bold border-b">
                            <th class="p-4">تاريخ اليوم</th>
                            <th class="p-4 text-center">عدد الفواتير الصادرة</th>
                            <th class="p-4 text-center">إجمالي المبيعات اليومية</th>
                            <th class="p-4 text-center">صافي الأرباح اليومية</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php if (empty($daily_reports)): ?>
                            <tr>
                                <td colspan="4" class="p-10 text-center text-gray-400">
                                    <i class="fa-solid fa-folder-open text-3xl mb-2 block"></i>
                                    لا توجد مبيعات مسجلة في هذا الفرع بعد.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($daily_reports as $report): ?>
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="p-4 font-bold text-gray-700"><?php echo date('Y-m-d', strtotime($report['sale_date'])); ?></td>
                                    <td class="p-4 text-center font-bold text-slate-800"><?php echo $report['count']; ?> فاتورة</td>
                                    <td class="p-4 text-center font-black text-blue-600"><?php echo number_format($report['sales'], 2); ?> د.م</td>
                                    <td class="p-4 text-center font-black text-green-600">+<?php echo number_format($report['profit'], 2); ?> د.م</td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- جدول المنتجات الأكثر مبيعاً -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden flex flex-col">
            <div class="p-5 border-b border-gray-100 bg-gray-50/50">
                <h3 class="font-bold text-gray-800"><i class="fa-solid fa-fire text-amber-500 ml-2"></i>المنتجات الأكثر مبيعاً</h3>
            </div>
            <div class="flex-1 overflow-x-auto table-scroll">
                <table class="w-full text-right border-collapse text-sm">
                    <thead>
                        <tr class="bg-gray-100 text-gray-600 font-bold border-b">
                            <th class="p-4">المنتج</th>
                            <th class="p-4 text-center">الكمية المباعة</th>
                            <th class="p-4 text-center">العائدات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php if (empty($top_products)): ?>
                            <tr>
                                <td colspan="3" class="p-10 text-center text-gray-400">
                                    <i class="fa-solid fa-box text-3xl mb-2 block"></i>
                                    لا توجد سلع مباعة حالياً.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($top_products as $prod): ?>
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="p-4 font-bold text-gray-700"><?php echo $prod['name']; ?></td>
                                    <td class="p-4 text-center font-black text-slate-800"><?php echo $prod['qty']; ?> قطة</td>
                                    <td class="p-4 text-center font-bold text-blue-600"><?php echo number_format($prod['total_rev'], 2); ?> د.م</td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- أرشيف المبيعات -->
    <div class="bg-white rounded-2xl border shadow-sm p-5 mt-6">
        <h3 class="font-bold mb-3"><i class="fa-solid fa-archive text-blue-600 ml-2"></i>أرشيف المبيعات</h3>
        <div class="flex gap-2 mb-4 flex-wrap">
            <button type="button" id="btn-arch-today" onclick="setArchiveView('today')" class="archive-tab px-4 py-2 rounded-xl text-sm font-bold border-2 border-blue-600 bg-blue-600 text-white">اليوم</button>
            <button type="button" id="btn-arch-month" onclick="setArchiveView('month_days')" class="archive-tab px-4 py-2 rounded-xl text-sm font-bold border-2 border-gray-200 text-gray-700 hover:border-blue-400">الشهر</button>
            <button type="button" id="btn-arch-year" onclick="setArchiveView('year_months')" class="archive-tab px-4 py-2 rounded-xl text-sm font-bold border-2 border-gray-200 text-gray-700 hover:border-blue-400">السنة</button>
        </div>
        <p id="archive-title" class="text-sm text-gray-500 mb-2"></p>
        <div id="archive-table" class="overflow-x-auto table-scroll text-sm"></div>
        <div id="archive-detail" class="hidden mt-4 border-t pt-4"></div>
    </div>
</div>

<script>
const archiveBranch = <?php echo (int)$branch_id; ?>;
let archiveView = 'today';
let expandedKey = null;

function setArchiveView(view) {
    archiveView = view;
    expandedKey = null;
    document.getElementById('archive-detail').classList.add('hidden');
    document.querySelectorAll('.archive-tab').forEach(btn => {
        btn.classList.remove('border-blue-600', 'bg-blue-600', 'text-white');
        btn.classList.add('border-gray-200', 'text-gray-700');
    });
    const map = { today: 'btn-arch-today', month_days: 'btn-arch-month', year_months: 'btn-arch-year' };
    const active = document.getElementById(map[view]);
    if (active) {
        active.classList.add('border-blue-600', 'bg-blue-600', 'text-white');
        active.classList.remove('border-gray-200', 'text-gray-700');
    }
    loadArchiveMain();
}

function rowKey(row, level) {
    return `${level}-${row.label || row.sale_date}`;
}

function toggleRow(key, saleDate, extra) {
    if (expandedKey === key) {
        expandedKey = null;
        document.getElementById('archive-detail').classList.add('hidden');
        document.querySelectorAll('[data-archive-row]').forEach(tr => tr.classList.remove('bg-blue-100'));
        return;
    }
    expandedKey = key;
    document.querySelectorAll('[data-archive-row]').forEach(tr => {
        tr.classList.toggle('bg-blue-100', tr.dataset.archiveRow === key);
    });
    loadArchiveDetail(saleDate, extra);
}

function loadArchiveDetail(saleDate, extra) {
    const box = document.getElementById('archive-detail');
    box.classList.remove('hidden');
    box.innerHTML = '<p class="text-center text-gray-400 py-4"><i class="fa-solid fa-spinner fa-spin"></i> جاري تحميل التفاصيل...</p>';

    if (extra && extra.type === 'month') {
        fetch(`api/dashboard_archive.php?branch_id=${archiveBranch}&level=month&year=${extra.year}&month=${extra.month}`)
            .then(r => r.json()).then(res => {
                if (!res.success || !res.data.length) {
                    box.innerHTML = '<p class="text-gray-400 text-center py-4">لا توجد أيام في هذا الشهر</p>';
                    return;
                }
                let t = `<h4 class="font-bold mb-2">أيام ${res.year}-${String(res.month).padStart(2,'0')} — اضغط يوماً للتفاصيل</h4>
                <table class="w-full text-sm"><thead><tr class="bg-gray-100 font-bold"><th></th><th>اليوم</th><th>مبيعات</th><th>ربح</th><th>فواتير</th></tr></thead><tbody>`;
                res.data.forEach(row => {
                    t += `<tr class="border-b hover:bg-blue-50 cursor-pointer" onclick="loadArchiveDetail('${row.sale_date}', null)">
                    <td class="p-2 text-blue-600"><i class="fa-solid fa-chevron-left"></i></td>
                    <td class="p-2 font-bold">${row.label}</td><td>${row.total_sales}</td><td class="text-green-600">${row.net_profit}</td><td class="text-center">${row.invoice_count}</td></tr>`;
                });
                box.innerHTML = t + '</tbody></table>';
            });
        return;
    }

    fetch(`api/dashboard_archive.php?branch_id=${archiveBranch}&level=operations&day=${saleDate}`)
        .then(r => r.json()).then(res => {
            if (!res.success) return;
            if (!res.data.length) {
                box.innerHTML = `<h4 class="font-bold mb-2">تفاصيل ${saleDate}</h4><p class="text-gray-400">لا توجد فواتير</p>`;
                return;
            }
            box.innerHTML = `<h4 class="font-bold mb-2"><i class="fa-solid fa-receipt text-blue-600 ml-1"></i> فواتير يوم ${saleDate}</h4>
            <table class="w-full text-sm"><thead><tr class="bg-gray-100 font-bold">
            <th class="p-2">رقم الفاتورة</th><th>الموظف</th><th>الوقت</th><th>المبلغ</th><th>الربح</th><th>الدفع</th>
            </tr></thead><tbody>` +
            res.data.map(o => `<tr class="border-b hover:bg-gray-50">
                <td class="p-2 font-mono">${o.invoice_number}</td>
                <td class="p-2">${o.username}</td>
                <td class="p-2 text-xs">${o.created_at}</td>
                <td class="p-2 font-bold text-blue-700">${parseFloat(o.net_amount).toFixed(2)}</td>
                <td class="p-2 text-green-600">${parseFloat(o.profit).toFixed(2)}</td>
                <td class="p-2">${o.payment_method || 'نقد'}</td>
            </tr>`).join('') + '</tbody></table>';
        });
}

function buildMainTable(rows, mode, allowMonthExpand) {
    let html = `<table class="w-full text-right border-collapse"><thead><tr class="bg-gray-100 font-bold text-gray-600">
        <th class="p-2 w-10"></th><th class="p-2">الفترة</th><th class="p-2">المبيعات</th><th class="p-2">الربح</th><th class="p-2">فواتير</th><th class="p-2">إرجاع</th></tr></thead><tbody>`;
    rows.forEach(row => {
        const date = row.sale_date || row.label;
        const key = rowKey(row, mode);
        let clickAction = `toggleRow('${key}', '${date}', null)`;
        if (allowMonthExpand && row.year && row.month) {
            clickAction = `toggleRow('${key}', null, {type:'month', year:${row.year}, month:${row.month}})`;
        }
        html += `<tr data-archive-row="${key}" class="border-b hover:bg-blue-50 cursor-pointer" onclick="${clickAction}">
            <td class="p-2 text-center text-blue-600"><i class="fa-solid fa-chevron-down"></i></td>
            <td class="p-2 font-bold">${row.label}</td>
            <td class="p-2">${row.total_sales} د.م</td>
            <td class="p-2 text-green-600">${row.net_profit} د.م</td>
            <td class="p-2 text-center">${row.invoice_count}</td>
            <td class="p-2 text-center">${row.return_count}</td>
        </tr>`;
    });
    return html + '</tbody></table><p class="text-xs text-gray-400 mt-2">اضغط على السهم لعرض التفاصيل فقط</p>';
}

function loadArchiveMain() {
    expandedKey = null;
    document.getElementById('archive-detail').classList.add('hidden');
    const el = document.getElementById('archive-table');
    el.innerHTML = '<p class="text-center py-6 text-gray-400">جاري التحميل...</p>';
    fetch(`api/dashboard_archive.php?branch_id=${archiveBranch}&level=${archiveView}`)
        .then(r => r.json()).then(res => {
            if (!res.success) {
                el.innerHTML = '<p class="text-red-500 text-center">فشل التحميل</p>';
                return;
            }
            document.getElementById('archive-title').textContent =
                archiveView === 'today' ? 'مبيعات اليوم' :
                archiveView === 'month_days' ? 'أيام الشهر الحالي (' + (res.title || '') + ')' :
                'أشهر السنة الحالية (' + (res.title || '') + ')';
            const allowMonth = archiveView === 'year_months';
            el.innerHTML = buildMainTable(res.data, archiveView, allowMonth);
        });
}

document.addEventListener('DOMContentLoaded', () => setArchiveView('today'));
</script>

<?php require_once 'includes/footer.php'; ?>
