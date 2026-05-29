<?php
/** ترقية قاعدة البيانات — تُشغَّل تلقائياً من config/db.php */

function column_exists(PDO $pdo, string $table, string $column): bool {
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.COLUMNS 
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?"
    );
    $stmt->execute([$table, $column]);
    return (int)$stmt->fetchColumn() > 0;
}

function table_exists(PDO $pdo, string $table): bool {
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.TABLES 
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?"
    );
    $stmt->execute([$table]);
    return (int)$stmt->fetchColumn() > 0;
}

function run_upgrade(PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS shop_settings (
            id INT PRIMARY KEY DEFAULT 1,
            shop_name VARCHAR(150) NOT NULL DEFAULT 'PosUltra1',
            logo_path VARCHAR(255) NULL,
            address VARCHAR(255) NULL,
            phone VARCHAR(30) NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    $pdo->exec("INSERT IGNORE INTO shop_settings (id, shop_name) VALUES (1, 'PosUltra1')");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS employee_permissions (
            user_id INT NOT NULL,
            permission_key VARCHAR(50) NOT NULL,
            PRIMARY KEY (user_id, permission_key),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS inventory_log (
            id INT AUTO_INCREMENT PRIMARY KEY,
            product_id INT NOT NULL,
            branch_id INT NOT NULL DEFAULT 1,
            user_id INT NULL,
            action_type ENUM('بيع','شراء','إرجاع','تعديل يدوي') NOT NULL,
            qty_before INT NOT NULL,
            qty_after INT NOT NULL,
            reason VARCHAR(255) NULL,
            reference_type VARCHAR(30) NULL,
            reference_id INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_log_product (product_id),
            INDEX idx_log_date (created_at),
            FOREIGN KEY (product_id) REFERENCES products(id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS returns (
            id INT AUTO_INCREMENT PRIMARY KEY,
            return_number VARCHAR(50) NOT NULL UNIQUE,
            original_invoice_id INT NOT NULL,
            branch_id INT NOT NULL,
            user_id INT NOT NULL,
            total_refund DECIMAL(10,2) NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (original_invoice_id) REFERENCES sales_invoices(id),
            FOREIGN KEY (user_id) REFERENCES users(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS return_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            return_id INT NOT NULL,
            product_id INT NOT NULL,
            quantity INT NOT NULL,
            unit_price DECIMAL(10,2) NOT NULL,
            FOREIGN KEY (return_id) REFERENCES returns(id) ON DELETE CASCADE,
            FOREIGN KEY (product_id) REFERENCES products(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS quick_sale_buttons (
            id INT AUTO_INCREMENT PRIMARY KEY,
            branch_id INT NOT NULL DEFAULT 1,
            label VARCHAR(80) NOT NULL,
            product_id INT NULL,
            barcode VARCHAR(50) NULL,
            color VARCHAR(20) DEFAULT '#2563eb',
            sort_order INT DEFAULT 0,
            FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS offline_sync_queue (
            id INT AUTO_INCREMENT PRIMARY KEY,
            client_id VARCHAR(64) NOT NULL UNIQUE,
            user_id INT NOT NULL,
            branch_id INT NOT NULL,
            payload JSON NOT NULL,
            status ENUM('pending','done','failed') DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            synced_at TIMESTAMP NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS archive_records (
            id INT AUTO_INCREMENT PRIMARY KEY,
            date DATE NOT NULL,
            branch_name VARCHAR(100) NOT NULL,
            invoice_number VARCHAR(50) NOT NULL,
            product_name VARCHAR(255) NOT NULL,
            quantity INT NOT NULL,
            purchase_price DECIMAL(10,2) NOT NULL,
            selling_price DECIMAL(10,2) NOT NULL,
            profit_per_transaction DECIMAL(10,2) NOT NULL,
            payment_method VARCHAR(50) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_archive_date (date),
            INDEX idx_archive_product (product_name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS daily_archives (
            id INT AUTO_INCREMENT PRIMARY KEY,
            archive_date DATE NOT NULL UNIQUE,
            total_sales DECIMAL(12,2) NOT NULL,
            invoice_count INT NOT NULL,
            average_invoice_value DECIMAL(10,2) NOT NULL,
            net_profit DECIMAL(12,2) NOT NULL,
            sales_branch_1 DECIMAL(12,2) DEFAULT 0,
            sales_branch_2 DECIMAL(12,2) DEFAULT 0,
            sales_branch_3 DECIMAL(12,2) DEFAULT 0,
            products_sold_json JSON NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS monthly_archives (
            id INT AUTO_INCREMENT PRIMARY KEY,
            archive_month VARCHAR(7) NOT NULL UNIQUE,
            total_sales DECIMAL(12,2) NOT NULL,
            net_profit DECIMAL(12,2) NOT NULL,
            growth_rate_percent DECIMAL(6,2) NOT NULL,
            top_products_qty_json JSON NOT NULL,
            top_products_rev_json JSON NOT NULL,
            worst_products_json JSON NOT NULL,
            daily_average DECIMAL(10,2) NOT NULL,
            best_branch_name VARCHAR(100) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS annual_archives (
            id INT AUTO_INCREMENT PRIMARY KEY,
            archive_year INT NOT NULL UNIQUE,
            total_sales DECIMAL(12,2) NOT NULL,
            net_profit DECIMAL(12,2) NOT NULL,
            growth_rate_percent DECIMAL(6,2) NOT NULL,
            best_month VARCHAR(7) NOT NULL,
            worst_month VARCHAR(7) NOT NULL,
            top_products_json JSON NOT NULL,
            sales_branch_1 DECIMAL(12,2) DEFAULT 0,
            sales_branch_2 DECIMAL(12,2) DEFAULT 0,
            sales_branch_3 DECIMAL(12,2) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    if (!column_exists($pdo, 'sales_invoices', 'payment_method')) {
        $pdo->exec("ALTER TABLE sales_invoices ADD COLUMN payment_method VARCHAR(30) NOT NULL DEFAULT 'نقد' AFTER profit");
    }
    if (!column_exists($pdo, 'sales_invoices', 'discount_type')) {
        $pdo->exec("ALTER TABLE sales_invoices ADD COLUMN discount_type ENUM('fixed','percent') NOT NULL DEFAULT 'fixed' AFTER discount");
    }
    if (!column_exists($pdo, 'sales_invoices', 'paid_amount')) {
        $pdo->exec("ALTER TABLE sales_invoices ADD COLUMN paid_amount DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER payment_method");
    }
    if (!column_exists($pdo, 'sales_invoice_items', 'line_discount')) {
        $pdo->exec("ALTER TABLE sales_invoice_items ADD COLUMN line_discount DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER selling_price");
    }

    // ترحيل صلاحيات من الأدوار إن لم تُسجَّل بعد
    $count = (int)$pdo->query('SELECT COUNT(*) FROM employee_permissions')->fetchColumn();
    if ($count === 0) {
        require_once __DIR__ . '/permissions.php';
        $users = $pdo->query('SELECT id, role FROM users')->fetchAll();
        $ins = $pdo->prepare('INSERT INTO employee_permissions (user_id, permission_key) VALUES (?, ?)');
        foreach ($users as $u) {
            foreach (default_permissions_for_role($u['role']) as $pk) {
                $ins->execute([(int)$u['id'], $pk]);
            }
        }
    }

    require_once __DIR__ . '/../includes/security.php';
    migrate_password_hashes($pdo);
}

try {
    run_upgrade($pdo);
} catch (Throwable $e) {
    // لا توقف التطبيق — سجّل فقط في بيئة التطوير
    if (getenv('POS_DEBUG')) {
        error_log('Upgrade: ' . $e->getMessage());
    }
}
