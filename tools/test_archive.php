<?php
require 'c:/xampp/htdocs/posultra1/config/db.php';
require 'c:/xampp/htdocs/posultra1/includes/archive_helper.php';
retroactive_archive_all($pdo);
echo "records: " . $pdo->query('SELECT COUNT(*) FROM archive_records')->fetchColumn() . PHP_EOL;
echo "daily: " . $pdo->query('SELECT COUNT(*) FROM daily_archives')->fetchColumn() . PHP_EOL;
echo "monthly: " . $pdo->query('SELECT COUNT(*) FROM monthly_archives')->fetchColumn() . PHP_EOL;
echo "annual: " . $pdo->query('SELECT COUNT(*) FROM annual_archives')->fetchColumn() . PHP_EOL;
