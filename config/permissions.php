<?php
// تعريف صلاحيات النظام (مربعات اختيار مستقلة لكل موظف)

const PERMISSION_LABELS = [
    'view_inventory'           => 'عرض المخزون',
    'add_products'             => 'إضافة منتجات',
    'edit_inventory'           => 'تعديل المخزون',
    'delete_products'          => 'حذف المنتجات',
    'use_pos'                  => 'استخدام الكاشير',
    'view_sales_invoices'      => 'عرض فواتير المبيعات',
    'view_purchase_invoices'   => 'عرض فواتير الشراء',
    'create_purchase_invoices' => 'إنشاء فواتير شراء',
    'process_returns'          => 'تنفيذ الإرجاع',
    'view_dashboard'           => 'عرض التقارير',
    'manage_employees'       => 'إدارة الموظفين',
    'manage_quick_buttons'     => 'أزرار البيع السريع',
];

function all_permission_keys(): array {
    return array_keys(PERMISSION_LABELS);
}

/** صلاحيات افتراضية عند الترقية من نظام الأدوار القديم */
function default_permissions_for_role(string $role): array {
    $all = all_permission_keys();
    return match ($role) {
        'admin' => $all,
        'manager' => array_values(array_diff($all, ['manage_employees'])),
        default => ['use_pos'],
    };
}

function load_user_permissions(PDO $pdo, int $userId): array {
    $stmt = $pdo->prepare('SELECT permission_key FROM employee_permissions WHERE user_id = ?');
    $stmt->execute([$userId]);
    $perms = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (!empty($perms)) {
        return $perms;
    }
    $u = $pdo->prepare('SELECT role FROM users WHERE id = ?');
    $u->execute([$userId]);
    $role = $u->fetchColumn() ?: 'cashier';
    return default_permissions_for_role($role);
}

function user_can(string $permission): bool {
    if (empty($_SESSION['permissions'])) {
        return false;
    }
    return in_array($permission, $_SESSION['permissions'], true);
}

function require_permission(string $permission): void {
    if (!user_can($permission)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'غير مصرح']);
        exit;
    }
}
