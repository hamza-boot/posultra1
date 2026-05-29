<?php
/** تسجيل حركة المخزون — لا يُعدَّل يدوياً */
function log_inventory_movement(
    PDO $pdo,
    int $product_id,
    int $branch_id,
    ?int $user_id,
    string $action_type,
    int $qty_before,
    int $qty_after,
    ?string $reason = null,
    ?string $reference_type = null,
    ?int $reference_id = null
): void {
    $allowed = ['بيع', 'شراء', 'إرجاع', 'تعديل يدوي'];
    if (!in_array($action_type, $allowed, true)) {
        return;
    }
    $stmt = $pdo->prepare(
        'INSERT INTO inventory_log (product_id, branch_id, user_id, action_type, qty_before, qty_after, reason, reference_type, reference_id)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $product_id, $branch_id, $user_id, $action_type,
        $qty_before, $qty_after, $reason, $reference_type, $reference_id
    ]);
}

function stock_status_label(int $quantity, int $safety_limit): string {
    if ($quantity <= 0) return 'نفد';
    if ($quantity <= $safety_limit) return 'على وشك النفاد';
    return 'متوفر';
}

function money_fmt($n): string {
    return number_format((float)$n, 2, '.', '');
}
