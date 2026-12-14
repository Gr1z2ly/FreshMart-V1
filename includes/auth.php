<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_admin(): bool
{
    $user = current_user();
    return $user !== null && ($user['role'] ?? 'customer') === 'admin';
}

function login_user(array $userRow): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int)$userRow['id'],
        'phone' => (string)$userRow['phone'],
        'full_name' => (string)$userRow['full_name'],
        'gender' => (string)$userRow['gender'],
        'role' => (string)($userRow['role'] ?? 'customer'),
        'points' => (int)($userRow['points'] ?? 0),
    ];
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();

    // Start a clean anonymous session so flash messages can still be shown after redirect
    session_start();
    session_regenerate_id(true);
}

function require_login(): array
{
    $user = current_user();
    if ($user !== null) {
        return $user;
    }

    if (defined('API_JSON_MODE') && API_JSON_MODE) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'Vui lòng đăng nhập để tiếp tục.']);
        exit;
    }

    set_flash('error', 'Vui lòng đăng nhập để tiếp tục.');
    redirect('login.php');
}

function require_admin(): array
{
    $user = require_login();
    if (($user['role'] ?? 'customer') === 'admin') {
        return $user;
    }

    if (defined('API_JSON_MODE') && API_JSON_MODE) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'Bạn không có quyền thực hiện thao tác này.']);
        exit;
    }

    http_response_code(403);
    set_flash('error', 'Bạn không có quyền truy cập khu vực quản trị.');
    redirect('index.php');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

function verify_csrf_token(?string $token): bool
{
    if ($token === null || $token === '' || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function require_csrf(?string $token = null): void
{
    $candidate = $token ?? ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
    if (verify_csrf_token(is_string($candidate) ? $candidate : null)) {
        return;
    }

    if (defined('API_JSON_MODE') && API_JSON_MODE) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'Phiên làm việc không hợp lệ hoặc đã hết hạn (CSRF). Vui lòng tải lại trang.']);
        exit;
    }

    http_response_code(403);
    set_flash('error', 'Yêu cầu không hợp lệ (CSRF token không khớp). Vui lòng thử lại.');
    redirect($_SERVER['HTTP_REFERER'] ?? 'index.php');
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function consume_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}
