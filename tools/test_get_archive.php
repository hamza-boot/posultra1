<?php
session_start();
$_SESSION['user_id'] = 1;
$_SESSION['permissions'] = ['view_dashboard'];
$_GET['view'] = 'monthly';
$_GET['month'] = date('Y-m');
include __DIR__ . '/../api/get_archive.php';
