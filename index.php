<?php

require_once __DIR__.'/includes/auth.php';

require_login();

$module = $_GET['module'] ?? 'dashboard';
$action = $_GET['action'] ?? 'list';
$allowedModules = ['dashboard', 'kasir', 'member', 'menu', 'transaksi', 'laporan', 'users'];

if (!in_array($module, $allowedModules, true)) {
    $module = 'dashboard';
}

if (in_array($module, ['laporan', 'users', 'kasir', 'member', 'menu'], true) && $_SESSION['user']['role'] !== 'admin' && $module !== 'transaksi') {
    if ($module === 'laporan' || $module === 'users' || $module === 'kasir' || $module === 'member' || $module === 'menu') {
        redirect('403.php');
    }
}

$moduleFile = __DIR__."/modules/{$module}/{$action}.php";

if (!file_exists($moduleFile)) {
    if ($module === 'dashboard') {
        $moduleFile = __DIR__.'/modules/dashboard/index.php';
    } else {
        $moduleFile = __DIR__."/modules/{$module}/list.php";
    }
}

if (!file_exists($moduleFile)) {
    redirect('403.php');
}

require $moduleFile;
