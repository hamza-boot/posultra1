<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/security.php';
init_secure_session();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/permissions.php';
require_once __DIR__ . '/../includes/inventory_log.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'يجب تسجيل الدخول']);
    exit;
}
require_permission('use_pos');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'طريقة غير مسموحة']);
    exit;
}
verify_csrf();

$raw = file_get_contents('php://input');
$data = $GLOBALS['offline_sync_payload'] ?? json_decode($raw, true);
if (!$data && $raw) {
    $data = json_decode($raw, true);
}

if (!$data || empty($data['items'])) {
    echo json_encode(['status' => 'error', 'message' => 'بيانات الفاتورة غير مكتملة']);
    exit;
}

$branch_id = resolve_branch_id((int)($data['branch_id'] ?? 0));
$user_id = (int)$_SESSION['user_id'];
$client_id = $data['client_id'] ?? null;
$payment_method = $data['payment_method'] ?? 'نقد';
$paid_amount = round((float)($data['paid_amount'] ?? 0), 2);
$discount_type = ($data['discount_type'] ?? 'fixed') === 'percent' ? 'percent' : 'fixed';
$discount_value = round((float)($data['discount_value'] ?? $data['discount'] ?? 0), 2);

try {
    if ($client_id) {
        $dup = $pdo->prepare("SELECT id FROM offline_sync_queue WHERE client_id = ? AND status = 'done'");
        $dup->execute([$client_id]);
        if ($dup->fetch()) {
            echo json_encode(['status' => 'success', 'message' => 'مزامنة مسبقة']);
            exit;
        }
    }

    $pdo->beginTransaction();

    $subtotal = 0.0;
    $processed = [];

    foreach ($data['items'] as $item) {
        $product_id = (int)$item['id'];
        $qty = (int)$item['quantity'];
        $price = round((float)$item['price'], 2);
        $line_disc = round((float)($item['line_discount'] ?? 0), 2);
        $line_total = round($price * $qty - $line_disc, 2);
        if ($line_total < 0) $line_total = 0;

        $stmt_stock = $pdo->prepare('SELECT quantity, cost_price FROM branch_inventory WHERE product_id = ? AND branch_id = ? FOR UPDATE');
        $stmt_stock->execute([$product_id, $branch_id]);
        $stock = $stmt_stock->fetch();
        if (!$stock) throw new Exception("المنتج غير متوفر في الفرع");
        if ((int)$stock['quantity'] < $qty) {
            throw new Exception('كمية غير كافية في المخزن');
        }

        $subtotal += $line_total;
        $processed[] = [
            'product_id' => $product_id,
            'quantity' => $qty,
            'selling_price' => $price,
            'line_discount' => $line_disc,
            'cost_price' => (float)$stock['cost_price'],
            'qty_before' => (int)$stock['quantity'],
        ];
    }

    $invoice_discount = $discount_type === 'percent'
        ? round($subtotal * min($discount_value, 100) / 100, 2)
        : min($discount_value, $subtotal);
    $net_amount = round($subtotal - $invoice_discount, 2);
    $total_cost = 0.0;
    foreach ($processed as $p) {
        $total_cost += $p['cost_price'] * $p['quantity'];
    }
    $profit = round($net_amount - $total_cost, 2);

    $invoice_number = 'INV-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

    $pdo->prepare(
        'INSERT INTO sales_invoices (invoice_number, branch_id, user_id, total_amount, discount, discount_type, net_amount, profit, payment_method, paid_amount)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    )->execute([$invoice_number, $branch_id, $user_id, $subtotal, $invoice_discount, $discount_type, $net_amount, $profit, $payment_method, $paid_amount]);

    $invoice_id = (int)$pdo->lastInsertId();

    $ins_item = $pdo->prepare(
        'INSERT INTO sales_invoice_items (invoice_id, product_id, quantity, selling_price, line_discount, cost_price) VALUES (?,?,?,?,?,?)'
    );
    $deduct = $pdo->prepare('UPDATE branch_inventory SET quantity = quantity - ? WHERE product_id = ? AND branch_id = ?');

    foreach ($processed as $p) {
        $ins_item->execute([$invoice_id, $p['product_id'], $p['quantity'], $p['selling_price'], $p['line_discount'], $p['cost_price']]);
        $deduct->execute([$p['quantity'], $p['product_id'], $branch_id]);
        $after = $p['qty_before'] - $p['quantity'];
        log_inventory_movement($pdo, $p['product_id'], $branch_id, $user_id, 'بيع', $p['qty_before'], $after, 'بيع فاتورة', 'sale', $invoice_id);
    }

    if ($client_id) {
        $pdo->prepare(
            "INSERT INTO offline_sync_queue (client_id, user_id, branch_id, payload, status, synced_at) VALUES (?,?,?,?,'done',NOW())
             ON DUPLICATE KEY UPDATE status='done', synced_at=NOW()"
        )->execute([$client_id, $user_id, $branch_id, json_encode($data, JSON_UNESCAPED_UNICODE)]);
    }

    $pdo->commit();

    // تحديث الأرشيف تلقائياً بعد كل بيع
    try {
        require_once __DIR__ . '/../includes/archive_helper.php';
        add_to_archive_records($pdo, $invoice_id);
        $st_date = $pdo->prepare('SELECT created_at FROM sales_invoices WHERE id = ?');
        $st_date->execute([$invoice_id]);
        $created_at = $st_date->fetchColumn();
        if ($created_at) {
            trigger_archive_update($pdo, $created_at);
        }
        check_and_generate_archives($pdo);
    } catch (Exception $arch_err) {
        if (getenv('POS_DEBUG')) {
            error_log('Archive Error: ' . $arch_err->getMessage());
        }
    }

    echo json_encode([
        'status' => 'success',
        'invoice_id' => $invoice_id,
        'invoice_number' => $invoice_number,
        'net_amount' => $net_amount,
    ]);
} catch (RuntimeException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
