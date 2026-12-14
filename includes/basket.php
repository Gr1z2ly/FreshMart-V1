<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['basket']) || !is_array($_SESSION['basket'])) {
    $_SESSION['basket'] = [];
}
if (!isset($_SESSION['saved_vouchers']) || !is_array($_SESSION['saved_vouchers'])) {
    $_SESSION['saved_vouchers'] = [];
}
if (!isset($_SESSION['applied_voucher'])) {
    $_SESSION['applied_voucher'] = null;
}

/**
 * Fetch all active products keyed by product slug.
 */
function get_all_products_indexed(PDO $pdo): array
{
    $stmt = $pdo->query(
        'SELECT p.*, c.slug AS category_slug, c.name AS category_name
         FROM sanpham p
         INNER JOIN danhmuc c ON c.id = p.category_id
         ORDER BY p.is_featured DESC, p.id ASC'
    );

    $indexed = [];
    foreach ($stmt->fetchAll() as $row) {
        $row['id'] = (int)$row['id'];
        $row['category_id'] = (int)$row['category_id'];
        $row['price'] = (float)$row['price'];
        $row['old_price'] = $row['old_price'] !== null ? (float)$row['old_price'] : null;
        $row['is_featured'] = (int)$row['is_featured'];
        $indexed[$row['slug']] = $row;
    }
    return $indexed;
}

function get_raw_basket(): array
{
    return $_SESSION['basket'] ?? [];
}

function update_basket_qty(PDO $pdo, string $slug, int $delta): void
{
    $products = get_all_products_indexed($pdo);
    if (!isset($products[$slug])) {
        return;
    }
    $current = (int)($_SESSION['basket'][$slug] ?? 0);
    $next = max(0, $current + $delta);
    if ($next === 0) {
        unset($_SESSION['basket'][$slug]);
    } else {
        $_SESSION['basket'][$slug] = min($next, (int)$products[$slug]['stock_qty']);
    }
}

function set_basket_qty(PDO $pdo, string $slug, int $qty): void
{
    $products = get_all_products_indexed($pdo);
    if (!isset($products[$slug])) {
        return;
    }
    if ($qty <= 0) {
        unset($_SESSION['basket'][$slug]);
    } else {
        $_SESSION['basket'][$slug] = min($qty, (int)$products[$slug]['stock_qty']);
    }
}

function clear_basket(): void
{
    $_SESSION['basket'] = [];
    $_SESSION['applied_voucher'] = null;
}

function save_voucher_code(PDO $pdo, string $code): bool
{
    $stmt = $pdo->prepare('SELECT code FROM vouchers WHERE code = ?');
    $stmt->execute([$code]);
    $row = $stmt->fetch();
    if (!$row) {
        return false;
    }
    if (!in_array($code, $_SESSION['saved_vouchers'], true)) {
        $_SESSION['saved_vouchers'][] = $code;
    }
    return true;
}

function apply_voucher_code(PDO $pdo, ?string $code): ?string
{
    if ($code === null || $code === '') {
        $_SESSION['applied_voucher'] = null;
        return null;
    }
    $stmt = $pdo->prepare('SELECT * FROM vouchers WHERE code = ?');
    $stmt->execute([strtoupper(trim($code))]);
    $voucher = $stmt->fetch();
    if (!$voucher) {
        return 'Mã giảm giá không tồn tại.';
    }
    $_SESSION['applied_voucher'] = $voucher['code'];
    if (!in_array($voucher['code'], $_SESSION['saved_vouchers'], true)) {
        $_SESSION['saved_vouchers'][] = $voucher['code'];
    }
    return null;
}

/**
 * Calculate live basket line items, savings, voucher discount, delivery fee, and total.
 */
function calculate_basket_summary(PDO $pdo): array
{
    $products = get_all_products_indexed($pdo);
    $rawBasket = get_raw_basket();

    $items = [];
    $totalCount = 0;
    $subtotal = 0.0;
    $dealSavings = 0.0;
    $categorySubtotals = [];

    foreach ($rawBasket as $slug => $qty) {
        $qty = (int)$qty;
        if ($qty <= 0 || !isset($products[$slug])) {
            continue;
        }
        $product = $products[$slug];
        $lineTotal = round($product['price'] * $qty, 2);
        $lineSavings = $product['old_price'] !== null
            ? round(($product['old_price'] - $product['price']) * $qty, 2)
            : 0.0;

        $totalCount += $qty;
        $subtotal += $lineTotal;
        $dealSavings += $lineSavings;

        $catSlug = $product['category_slug'];
        $categorySubtotals[$catSlug] = ($categorySubtotals[$catSlug] ?? 0.0) + $lineTotal;

        $items[] = [
            'product' => $product,
            'qty' => $qty,
            'line_total' => $lineTotal,
            'line_savings' => $lineSavings,
        ];
    }

    $subtotal = round($subtotal, 2);
    $dealSavings = round($dealSavings, 2);

    $appliedVoucher = null;
    $voucherDiscount = 0.0;
    $voucherNote = null;
    $forceFreeDelivery = false;

    $appliedCode = $_SESSION['applied_voucher'] ?? null;
    if ($appliedCode && $subtotal > 0) {
        $stmt = $pdo->prepare('SELECT * FROM vouchers WHERE code = ?');
        $stmt->execute([$appliedCode]);
        $voucher = $stmt->fetch();
        if ($voucher) {
            $appliedVoucher = $voucher;
            $minSub = (float)$voucher['min_subtotal'];
            $targetCat = $voucher['target_category_slug'];

            if ($subtotal < $minSub) {
                $voucherNote = sprintf('Áp dụng cho đơn tối thiểu %s.', format_money($minSub));
            } elseif ($targetCat !== null && empty($categorySubtotals[$targetCat])) {
                $voucherNote = 'Cần ít nhất 1 sản phẩm thuộc danh mục áp dụng.';
            } else {
                if ($voucher['discount_type'] === 'fixed') {
                    $voucherDiscount = min($subtotal, (float)$voucher['discount_value']);
                } elseif ($voucher['discount_type'] === 'percent_category' && $targetCat !== null) {
                    $catAmount = $categorySubtotals[$targetCat] ?? 0.0;
                    $voucherDiscount = round($catAmount * ((float)$voucher['discount_value'] / 100.0));
                } elseif ($voucher['discount_type'] === 'free_delivery') {
                    $forceFreeDelivery = true;
                    $voucherNote = 'Đã miễn phí giao hàng nhanh cho đơn này.';
                }
            }
        }
    }

    $deliveryFee = ($subtotal == 0.0 || $subtotal >= 300000.0 || $forceFreeDelivery) ? 0.0 : 20000.0;
    $total = round(max(0.0, $subtotal - $voucherDiscount) + $deliveryFee);

    return [
        'items' => $items,
        'total_count' => $totalCount,
        'subtotal' => $subtotal,
        'deal_savings' => $dealSavings,
        'voucher' => $appliedVoucher,
        'voucher_discount' => round($voucherDiscount, 2),
        'voucher_note' => $voucherNote,
        'delivery_fee' => $deliveryFee,
        'total' => $total,
        'saved_vouchers' => $_SESSION['saved_vouchers'] ?? [],
    ];
}
