<?php
/** مزامنة مبيعات محفوظة محلياً عند عودة الاتصال */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/security.php';
init_secure_session();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/permissions.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'غير مسجل']);
    exit;
}
require_permission('use_pos');

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!$data) {
    echo json_encode(['status' => 'error', 'message' => 'بيانات فارغة']);
    exit;
}

$client_id = $data['client_id'] ?? null;
if ($client_id) {
    $chk = $pdo->prepare("SELECT id FROM offline_sync_queue WHERE client_id = ? AND status = 'done'");
    $chk->execute([$client_id]);
    if ($chk->fetch()) {
        echo json_encode(['status' => 'success', 'message' => 'تمت مزامنتها مسبقاً', 'duplicate' => true]);
        exit;
    }
}

$_SERVER['REQUEST_METHOD'] = 'POST';
$GLOBALS['offline_sync_payload'] = $data;
require __DIR__ . '/create_invoice.php';
