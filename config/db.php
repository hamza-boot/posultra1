<?php
// config/db.php

$host     = 'localhost';     // السيرفر المحلي (أو اسم سيرفر الاستضافة أونلاين لاحقاً)
$db       = 'posultra';     // تأكد أن هذا هو نفس اسم قاعدة البيانات التي أنشأتها
$user     = 'root';          // اسم المستخدم الافتراضي لـ MySQL في السيرفر المحلي
$password = '';              // الرقم السري الافتراضي (غالباً فارغ في XAMPP)
$charset  = 'utf8mb4';       // لضمان قراءة وكتابة اللغة العربية بشكل صحيح وبدون رموز غريبة

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // لإظهار الأخطاء البرمجية أثناء التطوير لحلها فوراً
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // لجلب البيانات على شكل مصفوفات مرتبة ومفهومة
    PDO::ATTR_EMULATE_PREPARES   => false,                  // تفعيل الحماية الحقيقية لمنع ثغرات اختراق البيانات (SQL Injection)
];

try {
    $pdo = new PDO($dsn, $user, $password, $options);
    require_once __DIR__ . '/upgrade.php';
} catch (\PDOException $e) {
    error_log('PosUltra DB: ' . $e->getMessage());
    die('فشل الاتصال بقاعدة البيانات. تواصل مع مدير النظام.');
}
?>