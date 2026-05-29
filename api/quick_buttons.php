<?php
header('Content-Type: application/json; charset=utf-8');
session_start();
require_once __DIR__ . '/../config/db.php';

$branch_id = (int)($_GET['branch_id'] ?? $_POST['branch_id'] ?? $_SESSION['branch_id'] ?? 1);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->prepare('SELECT * FROM quick_sale_buttons WHERE branch_id = ? ORDER BY sort_order, id');
    $stmt->execute([$branch_id]);
    echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
    exit;
}

require_once __DIR__ . '/../config/permissions.php';
require_permission('manage_quick_buttons');

$body = json_decode(file_get_contents('php://input'), true);
$action = $body['action'] ?? '';

if ($action === 'save') {
    $id = (int)($body['id'] ?? 0);
    $label = trim($body['label'] ?? '');
    $product_id = !empty($body['product_id']) ? (int)$body['product_id'] : null;
    $barcode = trim($body['barcode'] ?? '');
    $color = $body['color'] ?? '#2563eb';
    $sort = (int)($body['sort_order'] ?? 0);
    if ($barcode && !$product_id) {
        $fp = $pdo->prepare('SELECT id FROM products WHERE barcode = ?');
        $fp->execute([$barcode]);
        $product_id = $fp->fetchColumn() ?: null;
    }
    if ($id > 0) {
        $pdo->prepare('UPDATE quick_sale_buttons SET label=?, product_id=?, barcode=?, color=?, sort_order=? WHERE id=? AND branch_id=?')
            ->execute([$label, $product_id, $barcode, $color, $sort, $id, $branch_id]);
    } else {
        $pdo->prepare('INSERT INTO quick_sale_buttons (branch_id, label, product_id, barcode, color, sort_order) VALUES (?,?,?,?,?,?)')
            ->execute([$branch_id, $label, $product_id, $barcode, $color, $sort]);
    }
    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'delete') {
    $pdo->prepare('DELETE FROM quick_sale_buttons WHERE id = ? AND branch_id = ?')->execute([(int)$body['id'], $branch_id]);
    echo json_encode(['success' => true]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'إجراء غير معروف']);
