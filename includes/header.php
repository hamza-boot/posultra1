<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/permissions.php';

if (empty($_SESSION['permissions'])) {
    $_SESSION['permissions'] = load_user_permissions($pdo, (int)$_SESSION['user_id']);
}

$current_user_name = $_SESSION['username'] ?? 'مستخدم';
$current_branch_id = (int)($_SESSION['branch_id'] ?? 1);
if (empty($_SESSION['branch_id']) && user_can('view_dashboard')) {
    $current_branch_id = 1;
}
$current_page = basename($_SERVER['PHP_SELF']);

$page_permissions = [
    'index.php' => 'view_dashboard',
    'mobile.php' => 'view_dashboard',
    'pos.php' => 'use_pos',
    'inventory.php' => 'view_inventory',
    'inventory_log.php' => 'view_inventory',
    'sales_invoices.php' => 'view_sales_invoices',
    'purchase_invoices.php' => 'view_purchase_invoices',
    'returns.php' => 'process_returns',
    'employees.php' => 'manage_employees',
    'print_invoice.php' => 'view_sales_invoices',
];

if (isset($page_permissions[$current_page]) && !user_can($page_permissions[$current_page])) {
    echo '<div class="p-20 text-center font-sans" dir="rtl">
        <h1 class="text-red-600 text-xl font-bold">غير مصرح</h1>
        <p class="text-gray-600 mt-2">ليس لديك صلاحية لهذه الصفحة.</p>
        <a href="pos.php" class="inline-block mt-4 px-4 py-2 bg-blue-600 text-white rounded-lg">الرئيسية</a>
    </div>';
    exit;
}

$nav = [
    ['href' => 'mobile.php', 'icon' => 'fa-mobile-screen', 'label' => 'جوال', 'perm' => 'view_dashboard'],
    ['href' => 'index.php', 'icon' => 'fa-chart-line', 'label' => 'التقارير', 'perm' => 'view_dashboard'],
    ['href' => 'pos.php', 'icon' => 'fa-receipt', 'label' => 'الكاشير', 'perm' => 'use_pos'],
    ['href' => 'inventory.php', 'icon' => 'fa-boxes-stacked', 'label' => 'المخزون', 'perm' => 'view_inventory'],
    ['href' => 'inventory_log.php', 'icon' => 'fa-list-ul', 'label' => 'حركة المخزون', 'perm' => 'view_inventory'],
    ['href' => 'sales_invoices.php', 'icon' => 'fa-file-invoice-dollar', 'label' => 'مبيعات', 'perm' => 'view_sales_invoices'],
    ['href' => 'purchase_invoices.php', 'icon' => 'fa-truck-ramp-box', 'label' => 'مشتريات', 'perm' => 'view_purchase_invoices'],
    ['href' => 'returns.php', 'icon' => 'fa-rotate-left', 'label' => 'إرجاع', 'perm' => 'process_returns'],
    ['href' => 'employees.php', 'icon' => 'fa-users-gear', 'label' => 'موظفين', 'perm' => 'manage_employees'],
];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#2563eb">
    <link rel="manifest" href="manifest.json">
    <title>PosUltra1</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body { font-family: 'Segoe UI', Tahoma, sans-serif; }
        .sidebar-link-active { background: #2563eb; color: #fff !important; }
        @media (max-width: 768px) {
            .sidebar-desktop { display: none; }
            .bottom-nav { display: flex; }
        }
        @media (min-width: 769px) {
            .bottom-nav { display: none; }
        }
    </style>
</head>
<body class="bg-gray-100 min-h-screen flex flex-col md:flex-row pb-16 md:pb-0">

<aside class="sidebar-desktop w-64 bg-slate-900 text-slate-300 flex flex-col shrink-0 min-h-screen">
    <div class="p-5 border-b border-slate-800 text-center">
        <i class="fa-solid fa-cash-register text-blue-500 text-2xl"></i>
        <span class="text-white font-black block mt-1">PosUltra1</span>
    </div>
    <div class="px-4 py-3 border-b border-slate-800 text-sm">
        <div class="text-white font-bold"><?php echo htmlspecialchars($current_user_name); ?></div>
        <div id="offline-status-badge" class="mt-2 inline-block text-xs px-2 py-1 rounded-full bg-green-50 text-green-700">متصل</div>
    </div>
    <nav class="flex-1 p-3 space-y-1 overflow-y-auto">
        <?php foreach ($nav as $item): if (!user_can($item['perm'])) continue; ?>
        <a href="<?php echo $item['href']; ?>" class="flex items-center gap-2 px-3 py-2.5 rounded-lg text-sm hover:bg-slate-800 <?php echo $current_page === $item['href'] ? 'sidebar-link-active' : ''; ?>">
            <i class="fa-solid <?php echo $item['icon']; ?> w-5 text-center"></i><?php echo $item['label']; ?>
        </a>
        <?php endforeach; ?>
        <hr class="border-slate-700 my-2">
        <a href="logout.php" class="flex items-center gap-2 px-3 py-2.5 rounded-lg text-sm text-red-400 hover:bg-red-950"><i class="fa-solid fa-right-from-bracket w-5"></i> خروج</a>
    </nav>
</aside>

<nav class="bottom-nav fixed bottom-0 inset-x-0 bg-slate-900 border-t border-slate-700 z-40 justify-around py-2 px-1">
    <?php
    $mobile_nav = array_filter($nav, fn($i) => user_can($i['perm']));
    $mobile_nav = array_slice($mobile_nav, 0, 5);
    foreach ($mobile_nav as $item):
    ?>
    <a href="<?php echo $item['href']; ?>" class="flex flex-col items-center text-[10px] <?php echo $current_page === $item['href'] ? 'text-blue-400' : 'text-slate-400'; ?>">
        <i class="fa-solid <?php echo $item['icon']; ?> text-lg mb-0.5"></i><?php echo explode(' ', $item['label'])[0]; ?>
    </a>
    <?php endforeach; ?>
</nav>

<main class="flex-1 flex flex-col min-w-0">
    <header class="bg-white border-b px-4 py-3 flex justify-between items-center shadow-sm">
        <h2 class="font-bold text-gray-800 text-sm md:text-base truncate"><?php
            $titles = ['index.php'=>'التقارير','mobile.php'=>'لوحة الجوال','pos.php'=>'الكاشير','inventory.php'=>'المخزون',
                'inventory_log.php'=>'حركة المخزون','sales_invoices.php'=>'فواتير المبيعات','purchase_invoices.php'=>'المشتريات',
                'returns.php'=>'الإرجاع','employees.php'=>'الموظفين'];
            echo htmlspecialchars($titles[$current_page] ?? 'PosUltra1');
        ?></h2>
        <span class="text-xs text-gray-500">فرع <?php echo $current_branch_id; ?></span>
    </header>
    <div class="flex-1 overflow-y-auto p-4 md:p-6">
