<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/security.php';
init_secure_session();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/permissions.php';
require_permission('view_dashboard');

$branch_id = (int)($_GET['branch_id'] ?? $_SESSION['branch_id'] ?? 1);
$level = $_GET['level'] ?? 'year';
$year = $_GET['year'] ?? null;
$month = $_GET['month'] ?? null;
$day = $_GET['day'] ?? null;

function agg_sales(PDO $pdo, int $branch_id, string $where, array $params): array {
    $sql = "SELECT COALESCE(SUM(net_amount),0) AS sales, COALESCE(SUM(profit),0) AS profit, COUNT(*) AS invoices
            FROM sales_invoices WHERE branch_id = ? AND $where";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_merge([$branch_id], $params));
    return $stmt->fetch() ?: ['sales' => 0, 'profit' => 0, 'invoices' => 0];
}

function agg_returns(PDO $pdo, int $branch_id, string $where, array $params): int {
    $sql = "SELECT COUNT(*) FROM returns WHERE branch_id = ? AND $where";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_merge([$branch_id], $params));
    return (int)$stmt->fetchColumn();
}

try {
    // أيام الشهر الحالي
    if ($level === 'month_days') {
        $year = (int)date('Y');
        $month = (int)date('m');
        $rows = $pdo->prepare(
            "SELECT DATE(created_at) AS sale_date,
                    COALESCE(SUM(net_amount),0) AS total_sales,
                    COALESCE(SUM(profit),0) AS net_profit,
                    COUNT(*) AS invoice_count
             FROM sales_invoices WHERE branch_id = ? AND YEAR(created_at)=? AND MONTH(created_at)=?
             GROUP BY DATE(created_at) ORDER BY sale_date DESC"
        );
        $rows->execute([$branch_id, $year, $month]);
        $data = [];
        foreach ($rows->fetchAll() as $r) {
            $ret = $pdo->prepare('SELECT COUNT(*) FROM returns WHERE branch_id = ? AND DATE(created_at) = ?');
            $ret->execute([$branch_id, $r['sale_date']]);
            $data[] = [
                'label' => $r['sale_date'],
                'sale_date' => $r['sale_date'],
                'total_sales' => round((float)$r['total_sales'], 2),
                'net_profit' => round((float)$r['net_profit'], 2),
                'invoice_count' => (int)$r['invoice_count'],
                'return_count' => (int)$ret->fetchColumn(),
            ];
        }
        echo json_encode(['success' => true, 'level' => 'month_days', 'title' => date('Y-m'), 'data' => $data]);
        exit;
    }

    // أشهر السنة الحالية
    if ($level === 'year_months') {
        $year = (int)date('Y');
        $rows = $pdo->prepare(
            "SELECT MONTH(created_at) AS m,
                    COALESCE(SUM(net_amount),0) AS total_sales,
                    COALESCE(SUM(profit),0) AS net_profit,
                    COUNT(*) AS invoice_count
             FROM sales_invoices WHERE branch_id = ? AND YEAR(created_at) = ?
             GROUP BY MONTH(created_at) ORDER BY m DESC"
        );
        $rows->execute([$branch_id, $year]);
        $data = [];
        foreach ($rows->fetchAll() as $r) {
            $ret = $pdo->prepare('SELECT COUNT(*) FROM returns WHERE branch_id = ? AND YEAR(created_at)=? AND MONTH(created_at)=?');
            $ret->execute([$branch_id, $year, $r['m']]);
            $data[] = [
                'label' => sprintf('%04d-%02d', $year, $r['m']),
                'year' => $year,
                'month' => (int)$r['m'],
                'total_sales' => round((float)$r['total_sales'], 2),
                'net_profit' => round((float)$r['net_profit'], 2),
                'invoice_count' => (int)$r['invoice_count'],
                'return_count' => (int)$ret->fetchColumn(),
            ];
        }
        echo json_encode(['success' => true, 'level' => 'year_months', 'title' => (string)$year, 'data' => $data]);
        exit;
    }

    // ملخص اليوم فقط
    if ($level === 'today') {
        $today = date('Y-m-d');
        $agg = $pdo->prepare(
            "SELECT COALESCE(SUM(net_amount),0) AS total_sales, COALESCE(SUM(profit),0) AS net_profit, COUNT(*) AS invoice_count
             FROM sales_invoices WHERE branch_id = ? AND DATE(created_at) = ?"
        );
        $agg->execute([$branch_id, $today]);
        $r = $agg->fetch();
        $ret = $pdo->prepare('SELECT COUNT(*) FROM returns WHERE branch_id = ? AND DATE(created_at) = ?');
        $ret->execute([$branch_id, $today]);
        echo json_encode([
            'success' => true,
            'level' => 'today',
            'title' => $today,
            'data' => [[
                'label' => $today,
                'sale_date' => $today,
                'total_sales' => round((float)$r['total_sales'], 2),
                'net_profit' => round((float)$r['net_profit'], 2),
                'invoice_count' => (int)$r['invoice_count'],
                'return_count' => (int)$ret->fetchColumn(),
            ]],
        ]);
        exit;
    }

    // أيام شهر محدد (عند الضغط على شهر من جدول السنة)
    if ($level === 'month' && $year && $month) {
        $rows = $pdo->prepare(
            "SELECT DATE(created_at) AS sale_date,
                    COALESCE(SUM(net_amount),0) AS total_sales,
                    COALESCE(SUM(profit),0) AS net_profit,
                    COUNT(*) AS invoice_count
             FROM sales_invoices WHERE branch_id = ? AND YEAR(created_at)=? AND MONTH(created_at)=?
             GROUP BY DATE(created_at) ORDER BY sale_date DESC"
        );
        $rows->execute([$branch_id, $year, $month]);
        $data = [];
        foreach ($rows->fetchAll() as $r) {
            $ret = $pdo->prepare('SELECT COUNT(*) FROM returns WHERE branch_id = ? AND DATE(created_at) = ?');
            $ret->execute([$branch_id, $r['sale_date']]);
            $data[] = [
                'label' => $r['sale_date'],
                'sale_date' => $r['sale_date'],
                'total_sales' => round((float)$r['total_sales'], 2),
                'net_profit' => round((float)$r['net_profit'], 2),
                'invoice_count' => (int)$r['invoice_count'],
                'return_count' => (int)$ret->fetchColumn(),
            ];
        }
        echo json_encode(['success' => true, 'level' => 'month', 'year' => $year, 'month' => $month, 'data' => $data]);
        exit;
    }

    if ($level === 'year') {
        $rows = $pdo->prepare(
            "SELECT YEAR(created_at) AS y,
                    COALESCE(SUM(net_amount),0) AS total_sales,
                    COALESCE(SUM(profit),0) AS net_profit,
                    COUNT(*) AS invoice_count
             FROM sales_invoices WHERE branch_id = ? GROUP BY YEAR(created_at) ORDER BY y DESC"
        );
        $rows->execute([$branch_id]);
        $data = [];
        foreach ($rows->fetchAll() as $r) {
            $ret = $pdo->prepare('SELECT COUNT(*) FROM returns WHERE branch_id = ? AND YEAR(created_at) = ?');
            $ret->execute([$branch_id, $r['y']]);
            $data[] = [
                'label' => $r['y'],
                'year' => $r['y'],
                'total_sales' => round((float)$r['total_sales'], 2),
                'net_profit' => round((float)$r['net_profit'], 2),
                'invoice_count' => (int)$r['invoice_count'],
                'return_count' => (int)$ret->fetchColumn(),
            ];
        }
        echo json_encode(['success' => true, 'level' => 'year', 'data' => $data]);
        exit;
    }

    if ($level === 'month' && $year) {
        $rows = $pdo->prepare(
            "SELECT MONTH(created_at) AS m,
                    COALESCE(SUM(net_amount),0) AS total_sales,
                    COALESCE(SUM(profit),0) AS net_profit,
                    COUNT(*) AS invoice_count
             FROM sales_invoices WHERE branch_id = ? AND YEAR(created_at) = ?
             GROUP BY MONTH(created_at) ORDER BY m DESC"
        );
        $rows->execute([$branch_id, $year]);
        $data = [];
        foreach ($rows->fetchAll() as $r) {
            $ret = $pdo->prepare('SELECT COUNT(*) FROM returns WHERE branch_id = ? AND YEAR(created_at)=? AND MONTH(created_at)=?');
            $ret->execute([$branch_id, $year, $r['m']]);
            $data[] = [
                'label' => sprintf('%04d-%02d', $year, $r['m']),
                'year' => $year, 'month' => $r['m'],
                'total_sales' => round((float)$r['total_sales'], 2),
                'net_profit' => round((float)$r['net_profit'], 2),
                'invoice_count' => (int)$r['invoice_count'],
                'return_count' => (int)$ret->fetchColumn(),
            ];
        }
        echo json_encode(['success' => true, 'level' => 'month', 'year' => $year, 'data' => $data]);
        exit;
    }

    if ($level === 'operations' && $day) {
        $ops = $pdo->prepare(
            "SELECT si.id, si.invoice_number, si.net_amount, si.profit, si.payment_method, si.created_at, u.username
             FROM sales_invoices si JOIN users u ON si.user_id = u.id
             WHERE si.branch_id = ? AND DATE(si.created_at) = ? ORDER BY si.created_at DESC"
        );
        $ops->execute([$branch_id, $day]);
        echo json_encode(['success' => true, 'level' => 'operations', 'data' => $ops->fetchAll()]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'مستوى غير صالح']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
