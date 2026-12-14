<?php
declare(strict_types=1);

define('API_JSON_MODE', true);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/basket.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

$rawBody = file_get_contents('php://input');
$data = json_decode($rawBody ?: '', true);
if (!is_array($data)) {
    $data = $_POST;
}

$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($data['csrf_token'] ?? null);
require_csrf(is_string($csrfToken) ? $csrfToken : null);

$pdo = get_db();
$action = (string)($data['action'] ?? '');
$message = null;

switch ($action) {
    case 'update':
        $slug = trim((string)($data['slug'] ?? ''));
        $delta = (int)($data['delta'] ?? 0);
        update_basket_qty($pdo, $slug, $delta);
        break;

    case 'set':
        $slug = trim((string)($data['slug'] ?? ''));
        $qty = (int)($data['qty'] ?? 0);
        set_basket_qty($pdo, $slug, $qty);
        break;

    case 'clear':
        clear_basket();
        break;

    case 'demo_fill':
        $products = get_all_products_indexed($pdo);
        $demoItems = [
            'spinach' => 2,
            'pork' => 1,
            'milk' => 1,
            'apples' => 1,
        ];
        $nextBasket = [];
        foreach ($demoItems as $slug => $qty) {
            if (isset($products[$slug])) {
                $clamped = min($qty, max(0, (int)$products[$slug]['stock_qty']));
                if ($clamped > 0) {
                    $nextBasket[$slug] = $clamped;
                }
            }
        }
        $_SESSION['basket'] = $nextBasket;
        break;

    case 'save_voucher':
        $code = strtoupper(trim((string)($data['code'] ?? '')));
        if (!save_voucher_code($pdo, $code)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Mã giảm giá không hợp lệ.']);
            exit;
        }
        $message = 'Đã lưu mã giảm giá vào giỏ hàng.';
        break;

    case 'apply_voucher':
        $code = isset($data['code']) && $data['code'] !== null ? strtoupper(trim((string)$data['code'])) : null;
        $err = apply_voucher_code($pdo, $code);
        if ($err !== null) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => $err]);
            exit;
        }
        break;

    default:
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Unknown action.']);
        exit;
}

$summary = calculate_basket_summary($pdo);
$serializedItems = array_map(static function (array $entry): array {
    $p = $entry['product'];
    return [
        'slug' => $p['slug'],
        'name' => $p['name'],
        'brand' => $p['brand'],
        'unit' => $p['unit'],
        'price' => $p['price'],
        'old_price' => $p['old_price'],
        'image_url' => $p['image_url'],
        'qty' => $entry['qty'],
        'line_total' => $entry['line_total'],
        'line_savings' => $entry['line_savings'],
    ];
}, $summary['items']);

echo json_encode([
    'ok' => true,
    'message' => $message,
    'summary' => [
        'items' => $serializedItems,
        'total_count' => $summary['total_count'],
        'subtotal' => $summary['subtotal'],
        'deal_savings' => $summary['deal_savings'],
        'voucher' => $summary['voucher'],
        'voucher_discount' => $summary['voucher_discount'],
        'voucher_note' => $summary['voucher_note'],
        'delivery_fee' => $summary['delivery_fee'],
        'total' => $summary['total'],
        'saved_vouchers' => $summary['saved_vouchers'],
    ],
]);
