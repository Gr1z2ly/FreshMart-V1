<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Ho_Chi_Minh');

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $isHttps,
    ]);
    session_start();
}

$localConfig = __DIR__ . '/db.local.php';
if (is_file($localConfig)) {
    require_once $localConfig;
}

if (!defined('DB_HOST')) {
    define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
}
if (!defined('DB_PORT')) {
    define('DB_PORT', getenv('DB_PORT') ?: '3306');
}
if (!defined('DB_NAME')) {
    define('DB_NAME', getenv('DB_NAME') ?: 'FreshMart');
}
if (!defined('DB_USER')) {
    define('DB_USER', getenv('DB_USER') ?: 'root');
}
if (!defined('DB_PASS')) {
    define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
}

/**
 * Return a shared PDO connection for the FreshMart MySQL database.
 */
function get_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        DB_HOST,
        DB_PORT,
        DB_NAME
    );

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET time_zone = '+07:00'");
        return $pdo;
    } catch (PDOException $e) {
        if (defined('API_JSON_MODE') && API_JSON_MODE) {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok' => false,
                'error' => 'Không thể kết nối cơ sở dữ liệu. Vui lòng bật MySQL trong XAMPP và nhập file database.sql.',
            ]);
            exit;
        }

        http_response_code(500);
        echo '<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8"><title>Cần cấu hình cơ sở dữ liệu — FreshMart</title>';
        echo '<script src="https://cdn.tailwindcss.com"></script></head>';
        echo '<body class="bg-slate-50 text-slate-900 min-h-screen flex items-center justify-center p-6">';
        echo '<div class="max-w-lg w-full bg-white border border-red-200 rounded-xl p-6 shadow-sm space-y-4">';
        echo '<h1 class="text-xl font-bold text-red-700">FreshMart — Lỗi kết nối cơ sở dữ liệu</h1>';
        echo '<p class="text-sm text-slate-600">Không thể kết nối tới cơ sở dữ liệu MySQL <code>' . h(DB_NAME) . '</code>.</p>';
        echo '<ol class="list-decimal list-inside text-sm text-slate-700 space-y-1">';
        echo '<li>Khởi động <strong>Apache</strong> và <strong>MySQL</strong> trong XAMPP Control Panel.</li>';
        echo '<li>Mở <strong>phpMyAdmin</strong> và nhập file <code>database.sql</code>.</li>';
        echo '<li>Kiểm tra cấu hình tại <code>config/db.php</code> (mặc định XAMPP: user <code>root</code>, mật khẩu trống).</li>';
        echo '</ol>';
        echo '<p class="text-xs text-slate-400 break-all">Chi tiết: ' . h($e->getMessage()) . '</p>';
        echo '</div></body></html>';
        exit;
    }
}

function h(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function format_money(float $amount): string
{
    return number_format($amount, 0, ',', '.') . '₫';
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}
