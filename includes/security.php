<?php
/**
 * PosUltra1 — أمان الجلسات، CSRF، وتقييد الفروع
 */

if (!function_exists('init_secure_session')) {
    function init_secure_session(): void {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.use_strict_mode', '1');
            ini_set('session.cookie_httponly', '1');
            ini_set('session.cookie_samesite', 'Strict');
            if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
                ini_set('session.cookie_secure', '1');
            }
            session_start();
        }
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string {
        init_secure_session();
        return $_SESSION['csrf_token'] ?? '';
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string {
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
    }
}

if (!function_exists('verify_csrf')) {
    function verify_csrf(): void {
        init_secure_session();
        $expected = $_SESSION['csrf_token'] ?? '';
        $sent = $_SERVER['HTTP_X_CSRF_TOKEN']
            ?? $_POST['csrf_token']
            ?? '';
        if ($expected === '' || !hash_equals($expected, (string)$sent)) {
            http_response_code(403);
            if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
                || str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')
                || !empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'status' => 'error', 'message' => 'انتهت صلاحية الجلسة — أعد تحميل الصفحة']);
            } else {
                echo 'طلب غير صالح (CSRF). أعد تحميل الصفحة.';
            }
            exit;
        }
    }
}

if (!function_exists('require_csrf_for_post')) {
    function require_csrf_for_post(): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
        }
    }
}

if (!function_exists('is_admin_user')) {
    function is_admin_user(): bool {
        return ($_SESSION['role'] ?? '') === 'admin' || empty($_SESSION['branch_id']);
    }
}

if (!function_exists('resolve_branch_id')) {
    /** يقيّد الكاشير على فرعه؛ المدير يمكنه اختيار أي فرع */
    function resolve_branch_id(?int $requested = null): int {
        $sessionBranch = (int)($_SESSION['branch_id'] ?? 0);
        if ($requested === null || $requested <= 0) {
            return $sessionBranch > 0 ? $sessionBranch : 1;
        }
        if (is_admin_user()) {
            return $requested;
        }
        if ($sessionBranch <= 0) {
            return $requested;
        }
        if ($requested !== $sessionBranch) {
            throw new RuntimeException('غير مصرح لهذا الفرع');
        }
        return $sessionBranch;
    }
}

if (!function_exists('user_can_access_branch')) {
    function user_can_access_branch(int $branchId): bool {
        if (is_admin_user()) {
            return true;
        }
        $sessionBranch = (int)($_SESSION['branch_id'] ?? 0);
        return $sessionBranch <= 0 || $sessionBranch === $branchId;
    }
}

if (!function_exists('login_rate_limit_ok')) {
    function login_rate_limit_ok(): bool {
        init_secure_session();
        $blockUntil = (int)($_SESSION['login_block_until'] ?? 0);
        if ($blockUntil > time()) {
            return false;
        }
        if ($blockUntil > 0 && $blockUntil <= time()) {
            unset($_SESSION['login_attempts'], $_SESSION['login_block_until']);
        }
        return (int)($_SESSION['login_attempts'] ?? 0) < 8;
    }
}

if (!function_exists('login_record_failure')) {
    function login_record_failure(): void {
        init_secure_session();
        $_SESSION['login_attempts'] = (int)($_SESSION['login_attempts'] ?? 0) + 1;
        if ($_SESSION['login_attempts'] >= 8) {
            $_SESSION['login_block_until'] = time() + 300;
        }
    }
}

if (!function_exists('login_clear_attempts')) {
    function login_clear_attempts(): void {
        unset($_SESSION['login_attempts'], $_SESSION['login_block_until']);
    }
}

if (!function_exists('migrate_password_hashes')) {
    /** تحويل كلمات المرور النصية إلى bcrypt */
    function migrate_password_hashes(PDO $pdo): void {
        $rows = $pdo->query('SELECT id, password FROM users')->fetchAll(PDO::FETCH_ASSOC);
        $upd = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
        foreach ($rows as $row) {
            $pw = (string)$row['password'];
            if ($pw === '' || str_starts_with($pw, '$2y$') || str_starts_with($pw, '$argon2')) {
                continue;
            }
            $upd->execute([password_hash($pw, PASSWORD_DEFAULT), (int)$row['id']]);
        }
    }
}
