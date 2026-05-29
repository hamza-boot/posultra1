<?php
header('Content-Type: application/json; charset=utf-8');
session_start();
require_once __DIR__ . '/../config/db.php';
$id = (int)($_GET['invoice_id'] ?? 0);
$stmt = $pdo->prepare(
    'SELECT sii.product_id, p.name, p.barcode, sii.quantity, sii.selling_price
     FROM sales_invoice_items sii JOIN products p ON sii.product_id = p.id WHERE sii.invoice_id = ?'
);
$stmt->execute([$id]);
echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
