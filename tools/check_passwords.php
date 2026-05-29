<?php
require __DIR__ . '/../config/db.php';
foreach ($pdo->query('SELECT username, password FROM users')->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $type = str_starts_with($r['password'], '$2y$') ? 'bcrypt' : 'plain';
    echo $r['username'] . ' => ' . $type . PHP_EOL;
}
