<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__.'/../config/database.php';

function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: '.$url);
    exit;
}

function set_flash(string $key, string $message): void
{
    $_SESSION['flash'][$key] = $message;
}

function get_flash(string $key): ?string
{
    if (!isset($_SESSION['flash'][$key])) {
        return null;
    }

    $message = $_SESSION['flash'][$key];
    unset($_SESSION['flash'][$key]);

    return $message;
}

function old(string $key, string $default = ''): string
{
    return isset($_POST[$key]) ? trim((string) $_POST[$key]) : $default;
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return isset($_SESSION['user']['id']);
}

function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('error', 'Silakan login terlebih dahulu.');
        redirect('login.php');
    }
}

function require_role(string $role): void
{
    require_login();

    if (($_SESSION['user']['role'] ?? '') !== $role) {
        redirect('403.php');
    }
}

function login_user(array $user): void
{
    $_SESSION['user'] = [
        'id' => $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role'],
    ];
}

function logout_user(): void
{
    $_SESSION = [];
    session_destroy();
}

function format_currency(float $amount): string
{
    return 'Rp '.number_format($amount, 0, ',', '.');
}

function format_datetime(?string $datetime): string
{
    if (empty($datetime)) {
        return '-';
    }

    return date('d/m/Y H:i', strtotime($datetime));
}

function generate_no_bon(): string
{
    $today = date('Y-m-d');
    $prefix = 'TRX-'.date('Ymd').'-';
    $stmt = db_prepare_and_execute(
        'SELECT no_bon FROM transaksi WHERE DATE(tanggal_waktu) = ? ORDER BY no_bon DESC LIMIT 1',
        's',
        [$today]
    );
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $lastNumber = $row ? (int) substr($row['no_bon'], -4) : 0;

    return $prefix.str_pad((string) ($lastNumber + 1), 4, '0', STR_PAD_LEFT);
}

function active_menu(string $module): bool
{
    return ($_GET['module'] ?? 'dashboard') === $module;
}
