<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/security.php';
init_secure_session();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/permissions.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'غير مسجل']);
    exit;
}
require_permission('manage_employees');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    if ($action === 'list') {
        $users = $pdo->query(
            "SELECT u.id, u.username, u.role, u.branch_id, u.created_at, b.name AS branch_name
             FROM users u LEFT JOIN branches b ON u.branch_id = b.id ORDER BY u.id"
        )->fetchAll();
        foreach ($users as &$u) {
            $st = $pdo->prepare('SELECT permission_key FROM employee_permissions WHERE user_id = ?');
            $st->execute([$u['id']]);
            $u['permissions'] = $st->fetchAll(PDO::FETCH_COLUMN);
        }
        echo json_encode(['success' => true, 'data' => $users, 'labels' => PERMISSION_LABELS]);
        exit;
    }

    if ($action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        require_csrf_for_post();
        $id = (int)($_POST['id'] ?? 0);
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $branch_id = $_POST['branch_id'] !== '' ? (int)$_POST['branch_id'] : null;
        $perms = json_decode($_POST['permissions'] ?? '[]', true) ?: [];

        if ($username === '') throw new Exception('اسم المستخدم مطلوب');

        $role = in_array('manage_employees', $perms, true) ? 'admin'
            : (count(array_intersect($perms, ['view_inventory','create_purchase_invoices'])) > 1 ? 'manager' : 'cashier');

        if ($id > 0) {
            if ($password !== '') {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $pdo->prepare('UPDATE users SET username=?, password=?, role=?, branch_id=? WHERE id=?')
                    ->execute([$username, $hashed, $role, $branch_id, $id]);
            } else {
                $pdo->prepare('UPDATE users SET username=?, role=?, branch_id=? WHERE id=?')
                    ->execute([$username, $role, $branch_id, $id]);
            }
            $uid = $id;
        } else {
            if ($password === '') throw new Exception('كلمة المرور مطلوبة');
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $pdo->prepare('INSERT INTO users (username, password, role, branch_id) VALUES (?,?,?,?)')
                ->execute([$username, $hashed, $role, $branch_id]);
            $uid = (int)$pdo->lastInsertId();
        }

        $pdo->prepare('DELETE FROM employee_permissions WHERE user_id = ?')->execute([$uid]);
        $ins = $pdo->prepare('INSERT INTO employee_permissions (user_id, permission_key) VALUES (?,?)');
        foreach ($perms as $pk) {
            if (isset(PERMISSION_LABELS[$pk])) {
                $ins->execute([$uid, $pk]);
            }
        }

        echo json_encode(['success' => true, 'message' => 'تم الحفظ']);
        exit;
    }

    if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        require_csrf_for_post();
        $id = (int)($_POST['id'] ?? 0);
        if ($id === (int)$_SESSION['user_id']) throw new Exception('لا يمكن حذف حسابك');
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
        echo json_encode(['success' => true]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'إجراء غير معروف']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
