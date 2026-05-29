<?php
/**
 * PosUltra1 — مساعد وحدة الأرشيف
 * التكامل مع sales_invoices دون تعديل المنطق الأساسي للبيع.
 */

if (!function_exists('archive_line_profit')) {
    function archive_line_profit(float $sell, int $qty, float $cost, float $lineDiscount = 0): float {
        return round(($sell * $qty) - ($cost * $qty) - $lineDiscount, 2);
    }
}

if (!function_exists('get_branch_sales_map')) {
    /** مبيعات الفروع الثلاثة الأولى حسب الاسم الفعلي في جدول branches */
    function get_branch_sales_map(PDO $pdo, string $whereSql, array $params): array {
        $branches = $pdo->query('SELECT id, name FROM branches ORDER BY id LIMIT 3')->fetchAll(PDO::FETCH_ASSOC);
        $out = ['sales_branch_1' => 0.0, 'sales_branch_2' => 0.0, 'sales_branch_3' => 0.0];
        foreach ($branches as $i => $b) {
            $key = 'sales_branch_' . ($i + 1);
            $stmt = $pdo->prepare(
                "SELECT COALESCE(SUM(selling_price * quantity), 0)
                 FROM archive_records WHERE {$whereSql} AND branch_name = ?"
            );
            $stmt->execute(array_merge($params, [$b['name']]));
            $out[$key] = round((float)$stmt->fetchColumn(), 2);
        }
        return $out;
    }
}

if (!function_exists('add_to_archive_records')) {
    /**
     * إدراج سجل flat لكل بند في الفاتورة (يتجنب التكرار لنفس رقم الفاتورة).
     */
    function add_to_archive_records(PDO $pdo, int $invoiceId): void {
        $inv = $pdo->prepare(
            'SELECT i.id, i.invoice_number, i.payment_method, i.branch_id, i.created_at, b.name AS branch_name
             FROM sales_invoices i
             LEFT JOIN branches b ON i.branch_id = b.id
             WHERE i.id = ?'
        );
        $inv->execute([$invoiceId]);
        $invoice = $inv->fetch(PDO::FETCH_ASSOC);
        if (!$invoice) {
            return;
        }

        // منع التكرار عند إعادة المزامنة
        $dup = $pdo->prepare('SELECT COUNT(*) FROM archive_records WHERE invoice_number = ?');
        $dup->execute([$invoice['invoice_number']]);
        if ((int)$dup->fetchColumn() > 0) {
            return;
        }

        $items = $pdo->prepare(
            'SELECT si.quantity, si.selling_price, si.line_discount, si.cost_price, p.name AS product_name
             FROM sales_invoice_items si
             JOIN products p ON si.product_id = p.id
             WHERE si.invoice_id = ?'
        );
        $items->execute([$invoiceId]);
        $rows = $items->fetchAll(PDO::FETCH_ASSOC);
        if (!$rows) {
            return;
        }

        $date = substr($invoice['created_at'], 0, 10);
        $branchName = $invoice['branch_name'] ?: ('فرع ' . $invoice['branch_id']);
        $payment = $invoice['payment_method'] ?: 'نقد';

        $insert = $pdo->prepare(
            'INSERT INTO archive_records
             (date, branch_name, invoice_number, product_name, quantity, purchase_price, selling_price, profit_per_transaction, payment_method)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        foreach ($rows as $it) {
            $qty = (int)$it['quantity'];
            $sell = (float)$it['selling_price'];
            $cost = (float)$it['cost_price'];
            $disc = (float)($it['line_discount'] ?? 0);
            $insert->execute([
                $date,
                $branchName,
                $invoice['invoice_number'],
                $it['product_name'],
                $qty,
                $cost,
                $sell,
                archive_line_profit($sell, $qty, $cost, $disc),
                $payment,
            ]);
        }
    }
}

if (!function_exists('update_daily_archive')) {
    function update_daily_archive(PDO $pdo, string $date): void {
        $date = substr($date, 0, 10);

        $agg = $pdo->prepare(
            'SELECT COALESCE(SUM(selling_price * quantity), 0) AS total_sales,
                    COUNT(DISTINCT invoice_number) AS invoice_count,
                    COALESCE(SUM(profit_per_transaction), 0) AS net_profit
             FROM archive_records WHERE date = ?'
        );
        $agg->execute([$date]);
        $row = $agg->fetch(PDO::FETCH_ASSOC);
        if (!$row || (int)$row['invoice_count'] === 0) {
            return;
        }

        $invoiceCount = (int)$row['invoice_count'];
        $totalSales = round((float)$row['total_sales'], 2);
        $avg = $invoiceCount > 0 ? round($totalSales / $invoiceCount, 2) : 0;
        $branchSales = get_branch_sales_map($pdo, 'date = ?', [$date]);

        $prodStmt = $pdo->prepare(
            'SELECT product_name, SUM(quantity) AS qty, AVG(selling_price) AS price
             FROM archive_records WHERE date = ? GROUP BY product_name'
        );
        $prodStmt->execute([$date]);
        $productsSold = [];
        foreach ($prodStmt->fetchAll(PDO::FETCH_ASSOC) as $p) {
            $productsSold[] = [
                'product' => $p['product_name'],
                'qty' => (int)$p['qty'],
                'price' => round((float)$p['price'], 2),
            ];
        }

        $pdo->prepare(
            'INSERT INTO daily_archives
             (archive_date, total_sales, invoice_count, average_invoice_value, net_profit, sales_branch_1, sales_branch_2, sales_branch_3, products_sold_json)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
             total_sales = VALUES(total_sales), invoice_count = VALUES(invoice_count),
             average_invoice_value = VALUES(average_invoice_value), net_profit = VALUES(net_profit),
             sales_branch_1 = VALUES(sales_branch_1), sales_branch_2 = VALUES(sales_branch_2),
             sales_branch_3 = VALUES(sales_branch_3), products_sold_json = VALUES(products_sold_json)'
        )->execute([
            $date,
            $totalSales,
            $invoiceCount,
            $avg,
            round((float)$row['net_profit'], 2),
            $branchSales['sales_branch_1'],
            $branchSales['sales_branch_2'],
            $branchSales['sales_branch_3'],
            json_encode($productsSold, JSON_UNESCAPED_UNICODE),
        ]);
    }
}

if (!function_exists('update_monthly_archive')) {
    function update_monthly_archive(PDO $pdo, string $month): void {
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            return;
        }

        $agg = $pdo->prepare(
            "SELECT COALESCE(SUM(selling_price * quantity), 0) AS total_sales,
                    COALESCE(SUM(profit_per_transaction), 0) AS net_profit
             FROM archive_records WHERE DATE_FORMAT(date, '%Y-%m') = ?"
        );
        $agg->execute([$month]);
        $row = $agg->fetch(PDO::FETCH_ASSOC);
        if (!$row || (float)$row['total_sales'] <= 0) {
            return;
        }

        $totalSales = round((float)$row['total_sales'], 2);
        $netProfit = round((float)$row['net_profit'], 2);

        $prevMonth = date('Y-m', strtotime($month . '-01 -1 month'));
        $prevStmt = $pdo->prepare('SELECT total_sales FROM monthly_archives WHERE archive_month = ?');
        $prevStmt->execute([$prevMonth]);
        $prevSales = (float)$prevStmt->fetchColumn();
        $growth = $prevSales > 0 ? round((($totalSales - $prevSales) / $prevSales) * 100, 2) : 0.0;

        $prodStmt = $pdo->prepare(
            "SELECT product_name, SUM(quantity) AS qty, SUM(selling_price * quantity) AS rev
             FROM archive_records WHERE DATE_FORMAT(date, '%Y-%m') = ? GROUP BY product_name"
        );
        $prodStmt->execute([$month]);
        $byQty = [];
        $byRev = [];
        foreach ($prodStmt->fetchAll(PDO::FETCH_ASSOC) as $p) {
            $byQty[$p['product_name']] = (int)$p['qty'];
            $byRev[$p['product_name']] = round((float)$p['rev'], 2);
        }
        arsort($byQty);
        arsort($byRev);
        $topQty = array_slice($byQty, 0, 10, true);
        $topRev = array_slice($byRev, 0, 10, true);
        $worst = array_slice($byQty, -5, 5, true);

        $daysInMonth = (int)date('t', strtotime($month . '-01'));
        $dailyAvg = round($totalSales / max($daysInMonth, 1), 2);

        // أفضل فرع في الشهر
        $bestBranchStmt = $pdo->prepare(
            "SELECT branch_name, SUM(selling_price * quantity) AS rev
             FROM archive_records WHERE DATE_FORMAT(date, '%Y-%m') = ?
             GROUP BY branch_name ORDER BY rev DESC LIMIT 1"
        );
        $bestBranchStmt->execute([$month]);
        $bestBranch = $bestBranchStmt->fetchColumn() ?: '—';

        $pdo->prepare(
            'INSERT INTO monthly_archives
             (archive_month, total_sales, net_profit, growth_rate_percent, top_products_qty_json, top_products_rev_json, worst_products_json, daily_average, best_branch_name)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
             total_sales = VALUES(total_sales), net_profit = VALUES(net_profit),
             growth_rate_percent = VALUES(growth_rate_percent),
             top_products_qty_json = VALUES(top_products_qty_json),
             top_products_rev_json = VALUES(top_products_rev_json),
             worst_products_json = VALUES(worst_products_json),
             daily_average = VALUES(daily_average), best_branch_name = VALUES(best_branch_name)'
        )->execute([
            $month,
            $totalSales,
            $netProfit,
            $growth,
            json_encode($topQty, JSON_UNESCAPED_UNICODE),
            json_encode($topRev, JSON_UNESCAPED_UNICODE),
            json_encode($worst, JSON_UNESCAPED_UNICODE),
            $dailyAvg,
            $bestBranch,
        ]);
    }
}

if (!function_exists('update_annual_archive')) {
    function update_annual_archive(PDO $pdo, int $year): void {
        $agg = $pdo->prepare(
            'SELECT COALESCE(SUM(selling_price * quantity), 0) AS total_sales,
                    COALESCE(SUM(profit_per_transaction), 0) AS net_profit
             FROM archive_records WHERE YEAR(date) = ?'
        );
        $agg->execute([$year]);
        $row = $agg->fetch(PDO::FETCH_ASSOC);
        if (!$row || (float)$row['total_sales'] <= 0) {
            return;
        }

        $totalSales = round((float)$row['total_sales'], 2);
        $netProfit = round((float)$row['net_profit'], 2);
        $branchSales = get_branch_sales_map($pdo, 'YEAR(date) = ?', [$year]);

        $prevStmt = $pdo->prepare('SELECT total_sales FROM annual_archives WHERE archive_year = ?');
        $prevStmt->execute([$year - 1]);
        $prevSales = (float)$prevStmt->fetchColumn();
        $growth = $prevSales > 0 ? round((($totalSales - $prevSales) / $prevSales) * 100, 2) : 0.0;

        $bestMonthStmt = $pdo->prepare(
            'SELECT archive_month FROM monthly_archives WHERE archive_month LIKE ? ORDER BY total_sales DESC LIMIT 1'
        );
        $bestMonthStmt->execute([$year . '-%']);
        $bestMonth = $bestMonthStmt->fetchColumn() ?: $year . '-01';

        $worstMonthStmt = $pdo->prepare(
            'SELECT archive_month FROM monthly_archives WHERE archive_month LIKE ? ORDER BY total_sales ASC LIMIT 1'
        );
        $worstMonthStmt->execute([$year . '-%']);
        $worstMonth = $worstMonthStmt->fetchColumn() ?: $year . '-01';

        $prodStmt = $pdo->prepare(
            'SELECT product_name, SUM(quantity) AS qty FROM archive_records WHERE YEAR(date) = ? GROUP BY product_name ORDER BY qty DESC LIMIT 10'
        );
        $prodStmt->execute([$year]);
        $topYear = [];
        foreach ($prodStmt->fetchAll(PDO::FETCH_ASSOC) as $p) {
            $topYear[$p['product_name']] = (int)$p['qty'];
        }

        $pdo->prepare(
            'INSERT INTO annual_archives
             (archive_year, total_sales, net_profit, growth_rate_percent, best_month, worst_month, top_products_json, sales_branch_1, sales_branch_2, sales_branch_3)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
             total_sales = VALUES(total_sales), net_profit = VALUES(net_profit),
             growth_rate_percent = VALUES(growth_rate_percent),
             best_month = VALUES(best_month), worst_month = VALUES(worst_month),
             top_products_json = VALUES(top_products_json),
             sales_branch_1 = VALUES(sales_branch_1), sales_branch_2 = VALUES(sales_branch_2), sales_branch_3 = VALUES(sales_branch_3)'
        )->execute([
            $year,
            $totalSales,
            $netProfit,
            $growth,
            $bestMonth,
            $worstMonth,
            json_encode($topYear, JSON_UNESCAPED_UNICODE),
            $branchSales['sales_branch_1'],
            $branchSales['sales_branch_2'],
            $branchSales['sales_branch_3'],
        ]);
    }
}

if (!function_exists('trigger_archive_update')) {
    /** تحديث يوم/شهر/سنة الفاتورة الحالية */
    function trigger_archive_update(PDO $pdo, string $date): void {
        $date = substr($date, 0, 10);
        update_daily_archive($pdo, $date);
        update_monthly_archive($pdo, substr($date, 0, 7));
        update_annual_archive($pdo, (int)substr($date, 0, 4));
    }
}

if (!function_exists('check_and_generate_archives')) {
    /**
     * يولّد/يحدّث الأرشيف المغلق لكل الفترات الموجودة في archive_records.
     * يُستدعى بعد كل بيع وعند فتح صفحة الأرشيف.
     */
    function check_and_generate_archives(PDO $pdo): void {
        $dates = $pdo->query('SELECT DISTINCT date FROM archive_records ORDER BY date')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($dates as $d) {
            update_daily_archive($pdo, $d);
        }

        $months = $pdo->query("SELECT DISTINCT DATE_FORMAT(date, '%Y-%m') AS m FROM archive_records ORDER BY m")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($months as $m) {
            update_monthly_archive($pdo, $m);
        }

        $years = $pdo->query('SELECT DISTINCT YEAR(date) AS y FROM archive_records ORDER BY y')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($years as $y) {
            update_annual_archive($pdo, (int)$y);
        }
    }
}

if (!function_exists('retroactive_archive_all')) {
    /** أرشفة رجعية لكل فواتير المبيعات القديمة */
    function retroactive_archive_all(PDO $pdo): void {
        $ids = $pdo->query('SELECT id FROM sales_invoices ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($ids as $id) {
            add_to_archive_records($pdo, (int)$id);
        }
        check_and_generate_archives($pdo);
    }
}
