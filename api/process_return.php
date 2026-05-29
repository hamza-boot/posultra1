<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/security.php';
init_secure_session();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/permissions.php';
require_once __DIR__ . '/../includes/inventory_log.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'غير مسجل']);
    exit;
}
require_permission('process_returns');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'طريقة غير مسموحة']);
    exit;
}
verify_csrf();

$data = json_decode(file_get_contents('php://input'), true);
$invoice_id = (int)($data['invoice_id'] ?? 0);
$items = $data['items'] ?? [];
$user_id = (int)$_SESSION['user_id'];

if (!$invoice_id || empty($items)) {
    echo json_encode(['success' => false, 'message' => 'بيانات الإرجاع ناقصة']);
    exit;
}

try {
    $branch_id = resolve_branch_id((int)($data['branch_id'] ?? 0));
    $pdo->beginTransaction();
    $return_number = 'RET-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
    $total_refund = 0.0;

    foreach ($items as $it) {
        $pid = (int)$it['product_id'];
        $qty = (int)$it['quantity'];
        $price = round((float)$it['unit_price'], 2);
        if ($qty <= 0) continue;

        $sold = $pdo->prepare(
            'SELECT COALESCE(SUM(quantity),0) FROM sales_invoice_items WHERE invoice_id = ? AND product_id = ?'
        );
        $sold->execute([$invoice_id, $pid]);
        $max_qty = (int)$sold->fetchColumn();

        $returned = $pdo->prepare(
            'SELECT COALESCE(SUM(ri.quantity),0) FROM return_items ri JOIN returns r ON ri.return_id = r.id
             WHERE r.original_invoice_id = ? AND ri.product_id = ?'
        );
        $returned->execute([$invoice_id, $pid]);
        $already = (int)$returned->fetchColumn();

        if ($qty > $max_qty - $already) {
            throw new Exception('كمية الإرجاع تتجاوز المباع');
        }
        $total_refund += $qty * $price;
    }

    $pdo->prepare(
        'INSERT INTO returns (return_number, original_invoice_id, branch_id, user_id, total_refund) VALUES (?,?,?,?,?)'
    )->execute([$return_number, $invoice_id, $branch_id, $user_id, round($total_refund, 2)]);
    $return_id = (int)$pdo->lastInsertId();

    $ins = $pdo->prepare('INSERT INTO return_items (return_id, product_id, quantity, unit_price) VALUES (?,?,?,?)');
    $add = $pdo->prepare(
        'INSERT INTO branch_inventory (product_id, branch_id, quantity, cost_price) VALUES (?,?,?,?)
         ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)'
    );

    foreach ($items as $it) {
        $pid = (int)$it['product_id'];
        $qty = (int)$it['quantity'];
        $price = round((float)$it['unit_price'], 2);
        if ($qty <= 0) continue;

        $ins->execute([$return_id, $pid, $qty, $price]);

        $st = $pdo->prepare('SELECT quantity, cost_price FROM branch_inventory WHERE product_id = ? AND branch_id = ?');
        $st->execute([$pid, $branch_id]);
        $row = $st->fetch();
        $before = $row ? (int)$row['quantity'] : 0;
        $cost = $row ? (float)$row['cost_price'] : $price;

        if ($row) {
            $pdo->prepare('UPDATE branch_inventory SET quantity = quantity + ? WHERE product_id = ? AND branch_id = ?')
                ->execute([$qty, $pid, $branch_id]);
        } else {
            $add->execute([$pid, $branch_id, $qty, $cost]);
        }
        log_inventory_movement($pdo, $pid, $branch_id, $user_id, 'إرجاع', $before, $before + $qty, 'إرجاع فاتورة', 'return', $return_id);
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'return_number' => $return_number, 'total_refund' => round($total_refund, 2)]);
} catch (RuntimeException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
