<?php
/**
 * PosUltra1 — واجهة الأرشيف والتقارير
 */
require_once 'includes/header.php';
if (!user_can('view_dashboard')) {
    echo '<div class="p-20 text-center font-sans" dir="rtl">
        <h1 class="text-red-600 text-xl font-bold">غير مصرح</h1>
        <p class="text-gray-600 mt-2">ليس لديك صلاحية لعرض الأرشيف.</p>
    </div>';
    exit;
}
require_once 'config/db.php';
require_once 'includes/archive_helper.php';
try {
    check_and_generate_archives($pdo);
} catch (Exception $e) {}
$branches = $pdo->query('SELECT id, name FROM branches')->fetchAll();
?>

<div class="space-y-6" id="archive-page-content">
    <!-- رأس الصفحة والتحكم العام -->
    <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-box-archive text-blue-600"></i> أرشيف المبيعات والتقارير المغلقة
            </h1>
            <p class="text-sm text-gray-500 mt-1">تتبع المبيعات اليومية، الشهرية، والسنوية الفريضة مع تحليلات السلع والأداء المالي للأفرع</p>
        </div>
        
        <!-- التبديل بين التبويبات -->
        <div class="flex gap-1 bg-gray-100 p-1 rounded-xl w-full lg:w-auto overflow-x-auto">
            <button onclick="switchTab('records')" id="tab-records" class="tab-btn px-4 py-2 text-sm font-bold rounded-lg transition duration-200 bg-white text-blue-600 shadow-sm shrink-0">سجلات المبيعات</button>
            <button onclick="switchTab('daily')" id="tab-daily" class="tab-btn px-4 py-2 text-sm font-bold rounded-lg transition duration-200 text-gray-600 hover:text-slate-800 shrink-0">الأرشيف اليومي</button>
            <button onclick="switchTab('monthly')" id="tab-monthly" class="tab-btn px-4 py-2 text-sm font-bold rounded-lg transition duration-200 text-gray-600 hover:text-slate-800 shrink-0">الأرشيف الشهري</button>
            <button onclick="switchTab('annual')" id="tab-annual" class="tab-btn px-4 py-2 text-sm font-bold rounded-lg transition duration-200 text-gray-600 hover:text-slate-800 shrink-0">الأرشيف السنوي</button>
        </div>
    </div>

    <!-- لوحة التصفية والبحث (Filters Panel) -->
    <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-100" id="filter-box">
        <h3 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-3">فلترة وتصفية التقارير</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            
            <!-- فلتر نطاق التاريخ -->
            <div class="col-span-1 md:col-span-2 grid grid-cols-2 gap-2" id="filter-date-range">
                <div>
                    <label class="block text-xs font-bold text-gray-500 mb-1">من تاريخ:</label>
                    <input type="date" id="filter-start" onchange="loadArchiveData()" class="w-full p-2 border rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-500 mb-1">إلى تاريخ:</label>
                    <input type="date" id="filter-end" onchange="loadArchiveData()" class="w-full p-2 border rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            <!-- فلتر الفرع (يظهر للسجلات فقط) -->
            <div id="filter-branch-box">
                <label class="block text-xs font-bold text-gray-500 mb-1">الفرع:</label>
                <select id="filter-branch" onchange="loadArchiveData()" class="w-full p-2 border rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">— جميع الفروع —</option>
                    <?php foreach ($branches as $b): ?>
                        <option value="<?php echo htmlspecialchars($b['name']); ?>"><?php echo htmlspecialchars($b['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- فلتر المنتج (يظهر للسجلات فقط) -->
            <div id="filter-product-box">
                <label class="block text-xs font-bold text-gray-500 mb-1">اسم المنتج:</label>
                <input type="text" id="filter-product" onkeyup="loadArchiveData()" placeholder="ابحث باسم السلعة..." class="w-full p-2 border rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <!-- محدد الشهر (يظهر فقط في التبويب الشهري) -->
            <div id="filter-month-box" class="hidden">
                <label class="block text-xs font-bold text-gray-500 mb-1">اختر الشهر:</label>
                <input type="month" id="filter-month" value="<?php echo date('Y-m'); ?>" onchange="loadArchiveData()" class="w-full p-2 border rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <!-- محدد السنة (يظهر فقط في التبويب السنوي) -->
            <div id="filter-year-box" class="hidden">
                <label class="block text-xs font-bold text-gray-500 mb-1">اختر السنة:</label>
                <select id="filter-year" onchange="loadArchiveData()" class="w-full p-2 border rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <?php 
                    $curr_year = (int)date('Y');
                    for ($y = $curr_year; $y >= $curr_year - 5; $y--):
                    ?>
                        <option value="<?php echo $y; ?>"><?php echo $y; ?></option>
                    <?php endfor; ?>
                </select>
            </div>

        </div>

        <!-- أزرار التصدير -->
        <div class="flex justify-end gap-2 mt-4 pt-4 border-t">
            <button onclick="exportToExcel()" class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-xl text-xs font-bold flex items-center gap-1.5 transition">
                <i class="fa-solid fa-file-excel"></i> تصدير Excel
            </button>
            <button onclick="exportToPDF()" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-xl text-xs font-bold flex items-center gap-1.5 transition">
                <i class="fa-solid fa-file-pdf"></i> تصدير PDF
            </button>
        </div>
    </div>

    <!-- لوحة عرض تقارير المحتوى (أرشيف السجلات اليومية) -->
    <div id="archive-output-panel" class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto table-scroll" id="table-container">
            <!-- جدول البيانات سيظهر ديناميكياً هنا -->
            <div class="p-12 text-center text-gray-400">
                <i class="fa-solid fa-spinner fa-spin text-4xl mb-2"></i>
                <p>جاري تحميل بيانات الأرشيف...</p>
            </div>
        </div>
    </div>

    <!-- لوحة التقارير التحليلية والرسوم البيانية (تظهر في الشهري والسنوي) -->
    <div id="analytics-panel" class="grid grid-cols-1 lg:grid-cols-3 gap-6 hidden">
        <!-- الكرت التحليلي التفصيلي (يسار) -->
        <div class="lg:col-span-1 bg-white p-6 rounded-2xl shadow-sm border border-gray-100 space-y-4" id="analytic-cards">
            <!-- سيتم تعبئتها ديناميكياً -->
        </div>

        <!-- الرسم البياني (يمين) -->
        <div class="lg:col-span-2 bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex flex-col justify-between">
            <h3 class="font-bold text-gray-800 mb-4 flex items-center gap-1.5">
                <i class="fa-solid fa-chart-column text-blue-600"></i> الرسم البياني لأعلى السلع مبيعاً
            </h3>
            <div class="flex-1 min-h-[280px] relative">
                <canvas id="topProductsChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- تحميل مكتبات الرسوم والـ PDF -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<script>
let currentTab = 'records';
let chartInstance = null;
let currentArchiveData = []; // لحفظ البيانات المعروضة حالياً وتسهيل تصديرها

function switchTab(tab) {
    currentTab = tab;
    
    // تعديل أزرار التبويبات النشطة
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('bg-white', 'text-blue-600', 'shadow-sm');
        btn.classList.add('text-gray-600', 'hover:text-slate-800');
    });
    
    const activeBtn = document.getElementById(`tab-${tab}`);
    activeBtn.classList.remove('text-gray-600', 'hover:text-slate-800');
    activeBtn.classList.add('bg-white', 'text-blue-600', 'shadow-sm');
    
    // إخفاء/إظهار حقول الفلترة بحسب التبويب المختار
    const dateRangeBox = document.getElementById('filter-date-range');
    const branchBox = document.getElementById('filter-branch-box');
    const productBox = document.getElementById('filter-product-box');
    const monthBox = document.getElementById('filter-month-box');
    const yearBox = document.getElementById('filter-year-box');
    const analyticsPanel = document.getElementById('analytics-panel');
    
    // استعادة القيم الافتراضية للفلاتر
    if (tab === 'records' || tab === 'daily') {
        dateRangeBox.classList.remove('hidden');
        monthBox.classList.add('hidden');
        yearBox.classList.add('hidden');
        analyticsPanel.classList.add('hidden');
        
        if (tab === 'records') {
            branchBox.classList.remove('hidden');
            productBox.classList.remove('hidden');
        } else {
            branchBox.classList.add('hidden');
            productBox.classList.add('hidden');
        }
    } else if (tab === 'monthly') {
        dateRangeBox.classList.add('hidden');
        branchBox.classList.add('hidden');
        productBox.classList.add('hidden');
        monthBox.classList.remove('hidden');
        yearBox.classList.add('hidden');
    } else if (tab === 'annual') {
        dateRangeBox.classList.add('hidden');
        branchBox.classList.add('hidden');
        productBox.classList.add('hidden');
        monthBox.classList.add('hidden');
        yearBox.classList.remove('hidden');
    }
    
    loadArchiveData();
}

function loadArchiveData() {
    const container = document.getElementById('table-container');
    container.innerHTML = `
        <div class="p-12 text-center text-gray-400">
            <i class="fa-solid fa-spinner fa-spin text-4xl mb-2 text-blue-600"></i>
            <p>جاري تحميل وتحديث سجلات الأرشيف...</p>
        </div>`;
        
    let url = `api/get_archive.php?view=${currentTab}`;
    
    if (currentTab === 'records' || currentTab === 'daily') {
        const start = document.getElementById('filter-start').value;
        const end = document.getElementById('filter-end').value;
        if (start) url += `&start_date=${start}`;
        if (end) url += `&end_date=${end}`;
        
        if (currentTab === 'records') {
            const br = document.getElementById('filter-branch').value;
            const pr = document.getElementById('filter-product').value;
            if (br) url += `&branch=${encodeURIComponent(br)}`;
            if (pr) url += `&product=${encodeURIComponent(pr)}`;
        }
    } else if (currentTab === 'monthly') {
        const m = document.getElementById('filter-month').value;
        if (m) url += `&month=${m}`;
    } else if (currentTab === 'annual') {
        const y = document.getElementById('filter-year').value;
        if (y) url += `&year=${y}`;
    }
    
    fetch(url)
    .then(r => r.json())
    .then(res => {
        if (!res.success) {
            container.innerHTML = `<div class="p-8 text-center text-red-500">${res.message || 'فشل تحميل البيانات'}</div>`;
            return;
        }
        
        currentArchiveData = res.data;
        
        if (currentTab === 'records') {
            renderRecordsTable(res.data);
        } else if (currentTab === 'daily') {
            renderDailyTable(res.data);
        } else if (currentTab === 'monthly') {
            renderMonthlyView(res.data);
        } else if (currentTab === 'annual') {
            renderAnnualView(res.data);
        }
    })
    .catch(() => {
        container.innerHTML = `<div class="p-8 text-center text-red-500">حدث خطأ أثناء الاتصال بالسيرفر.</div>`;
    });
}

function renderRecordsTable(data) {
    const container = document.getElementById('table-container');
    document.getElementById('analytics-panel').classList.add('hidden');
    
    if (!data.length) {
        container.innerHTML = `<div class="p-12 text-center text-gray-400"><i class="fa-solid fa-folder-open text-4xl mb-2 block"></i>لا توجد سجلات مطابقة للبحث</div>`;
        return;
    }
    
    let html = `
        <table class="w-full text-right border-collapse text-sm">
            <thead>
                <tr class="bg-gray-100 text-gray-600 font-bold border-b">
                    <th class="p-4">التاريخ</th>
                    <th class="p-4">الفرع</th>
                    <th class="p-4">رقم الفاتورة</th>
                    <th class="p-4">المنتج</th>
                    <th class="p-4 text-center">الكمية</th>
                    <th class="p-4 text-center">سعر الشراء</th>
                    <th class="p-4 text-center">سعر البيع</th>
                    <th class="p-4 text-center">الربح الصافي</th>
                    <th class="p-4 text-center">الدفع</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">`;
            
    data.forEach(r => {
        const profitVal = parseFloat(r.profit_per_transaction);
        const profitClass = profitVal >= 0 ? 'text-green-600 font-bold' : 'text-red-600 font-bold';
        
        html += `
            <tr class="hover:bg-gray-50 transition">
                <td class="p-4 text-gray-500">${r.date}</td>
                <td class="p-4 font-bold text-gray-800">${r.branch_name}</td>
                <td class="p-4 font-mono font-bold">${r.invoice_number}</td>
                <td class="p-4 font-bold text-gray-700">${r.product_name}</td>
                <td class="p-4 text-center font-black">${r.quantity}</td>
                <td class="p-4 text-center text-gray-400">${parseFloat(r.purchase_price).toFixed(2)} د.م</td>
                <td class="p-4 text-center">${parseFloat(r.selling_price).toFixed(2)} د.م</td>
                <td class="p-4 text-center ${profitClass}">${profitVal >= 0 ? '+' : ''}${profitVal.toFixed(2)} د.م</td>
                <td class="p-4 text-center"><span class="px-2 py-0.5 rounded text-xs bg-slate-100 text-slate-700 font-bold">${r.payment_method}</span></td>
            </tr>`;
    });
    
    html += `</tbody></table>`;
    container.innerHTML = html;
}

function renderDailyTable(data) {
    const container = document.getElementById('table-container');
    document.getElementById('analytics-panel').classList.add('hidden');
    
    if (!data.length) {
        container.innerHTML = `<div class="p-12 text-center text-gray-400"><i class="fa-solid fa-folder-open text-4xl mb-2 block"></i>لا توجد تقارير يومية سابقة</div>`;
        return;
    }
    
    let html = `
        <table class="w-full text-right border-collapse text-sm">
            <thead>
                <tr class="bg-gray-100 text-gray-600 font-bold border-b">
                    <th class="p-4">التاريخ اليومي</th>
                    <th class="p-4 text-center">إجمالي المبيعات</th>
                    <th class="p-4 text-center">عدد الفواتير</th>
                    <th class="p-4 text-center">معدل الفاتورة</th>
                    <th class="p-4 text-center">الربح الصافي</th>
                    <th class="p-4 text-center">فرع 1</th>
                    <th class="p-4 text-center">فرع 2</th>
                    <th class="p-4 text-center">فرع 3</th>
                    <th class="p-4">السلع المباعة (الكميات)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">`;
            
    data.forEach(r => {
        const prodItems = (r.products_sold || []).map(p => {
            const n = p.product || p.name || '';
            const q = p.qty ?? p.quantity ?? 0;
            return `<span class="inline-block bg-blue-50 text-blue-800 text-xs px-2 py-0.5 rounded font-bold mb-1 ml-1">${n} (${q})</span>`;
        }).join('');
        const profitVal = parseFloat(r.net_profit);
        
        html += `
            <tr class="hover:bg-gray-50 transition">
                <td class="p-4 text-slate-900 font-black">${r.archive_date}</td>
                <td class="p-4 text-center font-bold text-blue-600">${parseFloat(r.total_sales).toFixed(2)} د.م</td>
                <td class="p-4 text-center font-bold">${r.invoice_count}</td>
                <td class="p-4 text-center text-gray-500">${parseFloat(r.average_invoice_value).toFixed(2)} د.م</td>
                <td class="p-4 text-center font-bold text-green-600">+${profitVal.toFixed(2)} د.م</td>
                <td class="p-4 text-center text-xs text-gray-600">${parseFloat(r.sales_branch_1).toFixed(2)}</td>
                <td class="p-4 text-center text-xs text-gray-600">${parseFloat(r.sales_branch_2).toFixed(2)}</td>
                <td class="p-4 text-center text-xs text-gray-600">${parseFloat(r.sales_branch_3).toFixed(2)}</td>
                <td class="p-4 max-w-xs truncate" title="${(r.products_sold || []).map(p => `${p.product || p.name} (${p.qty ?? p.quantity})`).join(', ')}">${prodItems || '—'}</td>
            </tr>`;
    });
    
    html += `</tbody></table>`;
    container.innerHTML = html;
}

function renderMonthlyView(data) {
    const container = document.getElementById('table-container');
    const analyticsPanel = document.getElementById('analytics-panel');
    const cards = document.getElementById('analytic-cards');
    
    if (!data) {
        container.innerHTML = `<div class="p-12 text-center text-gray-400"><i class="fa-solid fa-circle-info text-4xl mb-2 block"></i>لا توجد مبيعات مؤرشفة للشهر المختار بعد</div>`;
        analyticsPanel.classList.add('hidden');
        return;
    }
    
    analyticsPanel.classList.remove('hidden');
    container.innerHTML = `
        <div class="p-6 bg-slate-900 text-white rounded-t-2xl">
            <h3 class="font-black text-lg"><i class="fa-solid fa-receipt ml-2 text-blue-400"></i>تقرير ملخص شهر: ${data.archive_month}</h3>
        </div>
        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <h4 class="font-bold text-gray-800 mb-3 border-b pb-2"><i class="fa-solid fa-list-ol text-blue-600 ml-1"></i>أعلى 10 منتجات مبيعاً بالكمية</h4>
                <ul class="space-y-1.5 text-sm">
                    ${(data.top_qty || []).map((p, idx) => `
                        <li class="flex justify-between p-2 rounded hover:bg-gray-50 border-b">
                            <span><strong class="text-blue-600 ml-2 font-mono">${idx+1}.</strong>${p.name}</span>
                            <span class="font-black text-slate-800">${p.qty} وحدة</span>
                        </li>`).join('') || '<li class="text-gray-400 text-xs">لا يوجد سجلات</li>'}
                </ul>
            </div>
            <div>
                <h4 class="font-bold text-gray-800 mb-3 border-b pb-2"><i class="fa-solid fa-hand-holding-dollar text-emerald-600 ml-1"></i>أعلى 10 منتجات مبيعاً بالعائدات</h4>
                <ul class="space-y-1.5 text-sm">
                    ${(data.top_rev || []).map((p, idx) => `
                        <li class="flex justify-between p-2 rounded hover:bg-gray-50 border-b">
                            <span><strong class="text-emerald-600 ml-2 font-mono">${idx+1}.</strong>${p.name}</span>
                            <span class="font-bold text-blue-600">${p.revenue.toFixed(2)} د.م</span>
                        </li>`).join('') || '<li class="text-gray-400 text-xs">لا يوجد سجلات</li>'}
                </ul>
            </div>
        </div>`;
        
    // تحديث كروت التحليل
    const growth = parseFloat(data.growth_rate_percent);
    const growthClass = growth >= 0 ? 'text-green-600 font-bold bg-green-50' : 'text-red-600 font-bold bg-red-50';
    const growthSign = growth >= 0 ? '+' : '';
    
    cards.innerHTML = `
        <div>
            <span class="text-xs text-gray-400 font-bold uppercase tracking-wider block">إجمالي مبيعات الشهر</span>
            <span class="text-2xl font-black text-slate-800 block">${parseFloat(data.total_sales).toFixed(2)} د.م</span>
        </div>
        <hr>
        <div>
            <span class="text-xs text-gray-400 font-bold uppercase tracking-wider block">الربح الصافي للشهر</span>
            <span class="text-2xl font-black text-green-600 block">+${parseFloat(data.net_profit).toFixed(2)} د.م</span>
            <span class="inline-block mt-2 text-xs px-2.5 py-1 rounded-full ${growthClass}">
                معدل النمو الشهري: ${growthSign}${growth.toFixed(2)}%
            </span>
        </div>
        <hr>
        <div class="grid grid-cols-2 gap-2">
            <div>
                <span class="text-xs text-gray-400 font-medium block">المعدل اليومي:</span>
                <span class="text-sm font-bold text-slate-800">${parseFloat(data.daily_average).toFixed(2)} د.م</span>
            </div>
            <div>
                <span class="text-xs text-gray-400 font-medium block">الفرع الأفضل:</span>
                <span class="text-sm font-bold text-blue-600">${data.best_branch_name}</span>
            </div>
        </div>
        <hr>
        <div>
            <h4 class="text-xs font-bold text-red-500 uppercase tracking-wider mb-2"><i class="fa-solid fa-circle-down ml-1"></i>أسوأ 5 منتجات مبيعاً</h4>
            <div class="space-y-1">
                ${(data.worst || []).map(p => `
                    <div class="flex justify-between text-xs py-1 hover:bg-gray-50 border-b">
                        <span class="text-gray-700">${p.name}</span>
                        <span class="font-bold text-red-600">${p.qty} مباع فقط</span>
                    </div>`).join('') || '<div class="text-gray-400">لا يوجد سجلات</div>'}
            </div>
        </div>
    `;
    
    renderChartData(data.top_qty || []);
}

function renderAnnualView(data) {
    const container = document.getElementById('table-container');
    const analyticsPanel = document.getElementById('analytics-panel');
    const cards = document.getElementById('analytic-cards');
    
    if (!data) {
        container.innerHTML = `<div class="p-12 text-center text-gray-400"><i class="fa-solid fa-circle-info text-4xl mb-2 block"></i>لا توجد مبيعات مؤرشفة للسنة المختارة بعد</div>`;
        analyticsPanel.classList.add('hidden');
        return;
    }
    
    analyticsPanel.classList.remove('hidden');
    container.innerHTML = `
        <div class="p-6 bg-slate-900 text-white rounded-t-2xl">
            <h3 class="font-black text-lg"><i class="fa-solid fa-calendar-check ml-2 text-indigo-400"></i>تقرير ملخص سنة: ${data.archive_year}</h3>
        </div>
        <div class="p-6">
            <h4 class="font-bold text-gray-800 mb-3 border-b pb-2"><i class="fa-solid fa-fire text-amber-500 ml-1"></i>أعلى السلع مبيعاً في السنة</h4>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                ${(data.top_products || []).map((p, idx) => `
                    <div class="flex justify-between p-2.5 rounded hover:bg-gray-50 border-b">
                        <span><strong class="text-amber-600 ml-2 font-mono">${idx+1}.</strong>${p.name}</span>
                        <span class="font-black text-slate-800">${p.qty} وحدة</span>
                    </div>`).join('') || '<div class="text-gray-400">لا يوجد سجلات</div>'}
            </div>
        </div>`;
        
    // تحديث كروت التحليل
    const growth = parseFloat(data.growth_rate_percent);
    const growthClass = growth >= 0 ? 'text-green-600 font-bold bg-green-50' : 'text-red-600 font-bold bg-red-50';
    const growthSign = growth >= 0 ? '+' : '';
    
    // حساب توزيع مبيعات الفروع
    const b1 = parseFloat(data.sales_branch_1);
    const b2 = parseFloat(data.sales_branch_2);
    const b3 = parseFloat(data.sales_branch_3);
    const bTotal = b1 + b2 + b3;
    const b1pct = bTotal > 0 ? (b1 / bTotal * 100).toFixed(0) : 0;
    const b2pct = bTotal > 0 ? (b2 / bTotal * 100).toFixed(0) : 0;
    const b3pct = bTotal > 0 ? (b3 / bTotal * 100).toFixed(0) : 0;
    
    cards.innerHTML = `
        <div>
            <span class="text-xs text-gray-400 font-bold uppercase tracking-wider block">إجمالي مبيعات السنة</span>
            <span class="text-2xl font-black text-slate-800 block">${parseFloat(data.total_sales).toFixed(2)} د.م</span>
        </div>
        <hr>
        <div>
            <span class="text-xs text-gray-400 font-bold uppercase tracking-wider block">الربح الصافي للسنة</span>
            <span class="text-2xl font-black text-indigo-600 block">+${parseFloat(data.net_profit).toFixed(2)} د.م</span>
            <span class="inline-block mt-2 text-xs px-2.5 py-1 rounded-full ${growthClass}">
                نسبة النمو السنوي: ${growthSign}${growth.toFixed(2)}%
            </span>
        </div>
        <hr>
        <div class="grid grid-cols-2 gap-2">
            <div>
                <span class="text-xs text-gray-400 font-medium block">أفضل شهر:</span>
                <span class="text-sm font-bold text-green-600">${data.best_month}</span>
            </div>
            <div>
                <span class="text-xs text-gray-400 font-medium block">أسوأ شهر:</span>
                <span class="text-sm font-bold text-red-600">${data.worst_month}</span>
            </div>
        </div>
        <hr>
        <div>
            <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-2"><i class="fa-solid fa-code-fork ml-1"></i>توزيع مبيعات الفروع</h4>
            <div class="space-y-2 text-xs">
                <div>
                    <div class="flex justify-between mb-0.5"><span>فرع 1</span><span class="font-bold">${b1.toFixed(2)} (${b1pct}%)</span></div>
                    <div class="w-full bg-gray-200 h-2 rounded-full overflow-hidden"><div class="bg-blue-600 h-full" style="width: ${b1pct}%"></div></div>
                </div>
                <div>
                    <div class="flex justify-between mb-0.5"><span>فرع 2</span><span class="font-bold">${b2.toFixed(2)} (${b2pct}%)</span></div>
                    <div class="w-full bg-gray-200 h-2 rounded-full overflow-hidden"><div class="bg-indigo-600 h-full" style="width: ${b2pct}%"></div></div>
                </div>
                <div>
                    <div class="flex justify-between mb-0.5"><span>فرع 3</span><span class="font-bold">${b3.toFixed(2)} (${b3pct}%)</span></div>
                    <div class="w-full bg-gray-200 h-2 rounded-full overflow-hidden"><div class="bg-purple-600 h-full" style="width: ${b3pct}%"></div></div>
                </div>
            </div>
        </div>
    `;
    
    // رسم الرسم البياني السنوي لتوزيع مبيعات الأفرع
    renderAnnualChart(b1, b2, b3);
}

function renderChartData(topQtyData) {
    const ctx = document.getElementById('topProductsChart').getContext('2d');
    if (chartInstance) chartInstance.destroy();
    
    const labels = topQtyData.map(p => p.name);
    const qty = topQtyData.map(p => p.qty);
    
    chartInstance = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'الكمية المباعة',
                data: qty,
                backgroundColor: 'rgba(37, 99, 235, 0.85)',
                borderColor: 'rgba(37, 99, 235, 1)',
                borderWidth: 1,
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: { beginAtZero: true, grid: { color: '#f3f4f6' } },
                x: { grid: { display: false } }
            }
        }
    });
}

function renderAnnualChart(b1, b2, b3) {
    const ctx = document.getElementById('topProductsChart').getContext('2d');
    if (chartInstance) chartInstance.destroy();
    
    chartInstance = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['فرع 1', 'فرع 2', 'فرع 3'],
            datasets: [{
                data: [b1, b2, b3],
                backgroundColor: ['#2563eb', '#4f46e5', '#9333ea'],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'right', labels: { boxWidth: 15, font: { family: 'Segoe UI' } } }
            }
        }
    });
}

// تصدير البيانات إلى ملف Excel بصيغة CSV متوافقة مع ترميز Excel العربي
function exportToExcel() {
    if (!currentArchiveData || (!currentArchiveData.length && typeof currentArchiveData !== 'object')) {
        alert('لا توجد بيانات لتصديرها');
        return;
    }
    
    let csvContent = "\ufeff"; // BOM لدعم اللغة العربية في Excel
    let filename = `archive_${currentTab}_${new Date().toISOString().slice(0,10)}.csv`;
    
    if (currentTab === 'records') {
        csvContent += "التاريخ,الفرع,رقم الفاتورة,المنتج,الكمية,سعر الشراء,سعر البيع,الربح الصافي,طريقة الدفع\n";
        currentArchiveData.forEach(r => {
            csvContent += `"${r.date}","${r.branch_name}","${r.invoice_number}","${r.product_name}",${r.quantity},${r.purchase_price},${r.selling_price},${r.profit_per_transaction},"${r.payment_method}"\n`;
        });
    } else if (currentTab === 'daily') {
        csvContent += "التاريخ,إجمالي المبيعات,عدد الفواتير,معدل الفاتورة,الربح الصافي,مبيعات فرع 1,مبيعات فرع 2,مبيعات فرع 3\n";
        currentArchiveData.forEach(r => {
            csvContent += `"${r.archive_date}",${r.total_sales},${r.invoice_count},${r.average_invoice_value},${r.net_profit},${r.sales_branch_1},${r.sales_branch_2},${r.sales_branch_3}\n`;
        });
    } else if (currentTab === 'monthly') {
        const d = currentArchiveData;
        csvContent += `تقرير ملخص شهر,${d.archive_month}\n`;
        csvContent += `إجمالي المبيعات,${d.total_sales} د.م\n`;
        csvContent += `الربح الصافي,${d.net_profit} د.م\n`;
        csvContent += `معدل النمو الشهري,${d.growth_rate_percent}%\n`;
        csvContent += `المعدل اليومي للمبيعات,${d.daily_average} د.م\n`;
        csvContent += `الفرع الأفضل,${d.best_branch_name}\n\n`;
        
        csvContent += "أعلى 10 منتجات مبيعاً بالكمية\nالمنتج,الكمية\n";
        (d.top_qty || []).forEach(p => csvContent += `"${p.name}",${p.qty}\n`);
    } else if (currentTab === 'annual') {
        const d = currentArchiveData;
        csvContent += `تقرير ملخص سنة,${d.archive_year}\n`;
        csvContent += `إجمالي المبيعات,${d.total_sales} د.م\n`;
        csvContent += `الربح الصافي,${d.net_profit} د.م\n`;
        csvContent += `معدل النمو السنوي,${d.growth_rate_percent}%\n`;
        csvContent += `أفضل شهر,${d.best_month}\n`;
        csvContent += `أسوأ شهر,${d.worst_month}\n\n`;
        
        csvContent += "مبيعات الفروع\nالفرع,المبيعات\n";
        csvContent += `فرع 1,${d.sales_branch_1}\n`;
        csvContent += `فرع 2,${d.sales_branch_2}\n`;
        csvContent += `فرع 3,${d.sales_branch_3}\n`;
    }
    
    // إنشاء رابط التنزيل
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement("a");
    link.href = URL.createObjectURL(blob);
    link.setAttribute("download", filename);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

// تصدير التقارير إلى ملف PDF منسق
function exportToPDF() {
    const filterBox = document.getElementById('filter-box');
    const sideNav = document.querySelector('.sidebar-desktop');
    const header = document.querySelector('header');
    
    // إعدادات تصدير PDF
    const opt = {
        margin:       [10, 10, 10, 10],
        filename:     `report_${currentTab}_${new Date().toISOString().slice(0,10)}.pdf`,
        image:        { type: 'jpeg', quality: 0.98 },
        html2canvas:  { scale: 2, useCORS: true },
        jsPDF:        { unit: 'mm', format: 'a4', orientation: 'landscape' }
    };
    
    // تحديد العناصر المطلوب توليدها
    const element = document.createElement('div');
    element.dir = "rtl";
    element.style.padding = "10px";
    element.style.fontFamily = "Tahoma, Arial, sans-serif";
    
    const titleBlock = `
        <div style="text-align:center; margin-bottom:20px; border-bottom:2px solid #ccc; padding-bottom:10px;">
            <h2>تقرير أرشيف المبيعات - PosUltra1</h2>
            <p>نوع الأرشيف: ${currentTab === 'records' ? 'سجلات المبيعات التفصيلية' : currentTab === 'daily' ? 'الأرشيف اليومي' : currentTab === 'monthly' ? 'التقرير الشهري التحليلي' : 'التقرير السنوي التحليلي'}</p>
            <p>تاريخ التصدير: ${new Date().toLocaleString('ar-EG')}</p>
        </div>
    `;
    element.innerHTML = titleBlock + document.getElementById('archive-output-panel').innerHTML;
    
    if (currentTab === 'monthly' || currentTab === 'annual') {
        // إضافة عناصر التحليل والغراف في صفحة منفصلة أو تالية
        element.innerHTML += '<div style="page-break-before: always;"></div>' + document.getElementById('analytics-panel').innerHTML;
    }
    
    // تشغيل التوليد والتحميل
    html2pdf().from(element).set(opt).save();
}

// التحميل التلقائي عند التحميل الأول
document.addEventListener('DOMContentLoaded', () => {
    switchTab('records');
});
</script>

<?php require_once 'includes/footer.php'; ?>
