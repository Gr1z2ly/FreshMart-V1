<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/basket.php';

$pdo = get_db();
$user = current_user();
$summary = calculate_basket_summary($pdo);

$orders = [];
$recentCodes = $_SESSION['recent_orders'] ?? [];
$isAdmin = $user !== null && ($user['role'] ?? '') === 'admin';

$statusLabels = [
    'confirmed'  => 'Đã xác nhận',
    'packing'    => 'Đang đóng gói',
    'delivering' => 'Đang giao',
    'completed'  => 'Hoàn tất',
    'cancelled'  => 'Đã hủy',
];

/**
 * Trả lại số lượng đã mua vào kho (dùng khi hủy đơn).
 */
function restore_order_stock(PDO $pdo, int $orderId): void
{
    $stmt = $pdo->prepare('SELECT product_id, quantity FROM chitietdonhang WHERE order_id = ?');
    $stmt->execute([$orderId]);
    $update = $pdo->prepare('UPDATE sanpham SET stock_qty = stock_qty + ? WHERE id = ?');
    foreach ($stmt->fetchAll() as $row) {
        $update->execute([(int)$row['quantity'], (int)$row['product_id']]);
    }
}

/**
 * Trừ lại kho khi mở lại một đơn đã hủy.
 */
function deduct_order_stock(PDO $pdo, int $orderId): void
{
    $stmt = $pdo->prepare('SELECT product_id, quantity FROM chitietdonhang WHERE order_id = ?');
    $stmt->execute([$orderId]);
    $update = $pdo->prepare('UPDATE sanpham SET stock_qty = GREATEST(0, stock_qty - ?) WHERE id = ?');
    foreach ($stmt->fetchAll() as $row) {
        $update->execute([(int)$row['quantity'], (int)$row['product_id']]);
    }
}

/**
 * Điểm WinX của đơn hàng: mỗi 1.000₫ được 1 điểm.
 * $direction = -1 khi hủy đơn, +1 khi mở lại đơn.
 */
function adjust_order_points(PDO $pdo, $userId, float $totalAmount, int $direction): int
{
    if ($userId === null || $userId === '') {
        return 0;
    }
    $points = (int)floor($totalAmount / 1000);
    if ($points <= 0) {
        return 0;
    }
    $stmt = $pdo->prepare(
        $direction < 0
            ? 'UPDATE taikhoan SET points = GREATEST(0, points - ?) WHERE id = ?'
            : 'UPDATE taikhoan SET points = points + ? WHERE id = ?'
    );
    $stmt->execute([$points, (int)$userId]);
    return $points;
}

// Quản trị viên đổi trạng thái đơn hàng.
if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    require_csrf();
    $orderId = (int)($_POST['order_id'] ?? 0);
    $newStatus = (string)($_POST['status'] ?? '');

    if ($orderId <= 0 || !array_key_exists($newStatus, $statusLabels)) {
        set_flash('error', 'Trạng thái đơn hàng không hợp lệ.');
        redirect('orders.php');
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT id, status, user_id, total_amount FROM donhang WHERE id = ? FOR UPDATE');
        $stmt->execute([$orderId]);
        $current = $stmt->fetch();

        if (!$current) {
            $pdo->rollBack();
            set_flash('error', 'Không tìm thấy đơn hàng cần cập nhật.');
        } elseif ($current['status'] === $newStatus) {
            $pdo->rollBack();
            set_flash('error', sprintf('Đơn #%d đang ở trạng thái "%s".', $orderId, $statusLabels[$newStatus]));
        } else {
            $note = '';

            if ($newStatus === 'cancelled') {
                restore_order_stock($pdo, $orderId);
                $points = adjust_order_points($pdo, $current['user_id'], (float)$current['total_amount'], -1);
                $note = ' Đã hoàn lại tồn kho' . ($points > 0 ? " và trừ {$points} điểm WinX." : '.');
            } elseif ($current['status'] === 'cancelled') {
                deduct_order_stock($pdo, $orderId);
                $points = adjust_order_points($pdo, $current['user_id'], (float)$current['total_amount'], 1);
                $note = ' Đã trừ lại tồn kho' . ($points > 0 ? " và cộng lại {$points} điểm WinX." : '.');
            }

            $update = $pdo->prepare('UPDATE donhang SET status = ? WHERE id = ?');
            $update->execute([$newStatus, $orderId]);
            $pdo->commit();

            set_flash('success', sprintf('Đã cập nhật đơn #%d sang "%s".', $orderId, $statusLabels[$newStatus]) . $note);
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('error', 'Không thể cập nhật trạng thái đơn hàng lúc này. Vui lòng thử lại.');
    }

    redirect('orders.php');
}

if ($user !== null) {
    $ptsStmt = $pdo->prepare('SELECT points FROM taikhoan WHERE id = ? LIMIT 1');
    $ptsStmt->execute([(int)$user['id']]);
    $latestPoints = $ptsStmt->fetchColumn();
    if ($latestPoints !== false) {
        $user['points'] = (int)$latestPoints;
        $_SESSION['user']['points'] = (int)$latestPoints;
    }
}

if ($isAdmin) {
    // Quản trị viên xem toàn bộ đơn hàng của cửa hàng.
    $stmt = $pdo->query(
        'SELECT d.*, t.full_name AS account_name, t.phone AS account_phone
         FROM donhang d
         LEFT JOIN taikhoan t ON t.id = d.user_id
         ORDER BY d.created_at DESC, d.id DESC'
    );
    $orders = $stmt->fetchAll();
} elseif ($user) {
    $stmt = $pdo->prepare('SELECT * FROM donhang WHERE user_id = ? ORDER BY created_at DESC, id DESC');
    $stmt->execute([$user['id']]);
    $orders = $stmt->fetchAll();
} elseif (!empty($recentCodes)) {
    $placeholders = implode(',', array_fill(0, count($recentCodes), '?'));
    $stmt = $pdo->prepare("SELECT * FROM donhang WHERE order_code IN ($placeholders) ORDER BY created_at DESC, id DESC");
    $stmt->execute($recentCodes);
    $orders = $stmt->fetchAll();
}

$orderItemsByOrder = [];
if (!empty($orders)) {
    $orderIds = array_column($orders, 'id');
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
    $itemStmt = $pdo->prepare("SELECT * FROM chitietdonhang WHERE order_id IN ($placeholders) ORDER BY id ASC");
    $itemStmt->execute($orderIds);
    foreach ($itemStmt->fetchAll() as $row) {
        $orderItemsByOrder[(int)$row['order_id']][] = $row;
    }
}

$pageTitle = 'Đơn hàng — FreshMart';
$activeNav = 'orders';
$basketCount = $summary['total_count'];

require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/header.php';
?>
    <main class="flex-1 max-w-[1280px] w-full mx-auto px-page-margin py-gutter-lg flex flex-col gap-gutter-lg">
      <div class="flex flex-wrap items-center justify-between gap-gutter-md">
        <div>
          <h1 class="font-headline text-headline-lg text-on-surface"><?= $isAdmin ? 'Tất cả đơn hàng' : 'Đơn hàng của tôi' ?></h1>
          <?php if ($isAdmin): ?>
            <p class="font-body text-body-md text-on-surface-variant">
              Quản trị viên: <strong><?= h($user['full_name']) ?></strong> · Đang xem toàn bộ đơn hàng của cửa hàng (<strong class="text-primary"><?= count($orders) ?></strong> đơn)
            </p>
          <?php elseif ($user): ?>
            <p class="font-body text-body-md text-on-surface-variant">
              Đang đăng nhập: <strong><?= h($user['full_name']) ?></strong> · Điểm WinX: <strong class="text-primary"><?= (int)$user['points'] ?></strong>
            </p>
          <?php else: ?>
            <p class="font-body text-body-md text-on-surface-variant">Đang hiển thị các đơn hàng đặt trong phiên này. <a href="login.php" class="text-primary hover:underline">Đăng nhập</a> để xem toàn bộ đơn hàng thành viên.</p>
          <?php endif; ?>
        </div>
        <a href="catalog.php" class="inline-flex items-center gap-gutter-xs bg-primary text-on-primary hover:bg-primary-container px-gutter-md py-gutter-sm rounded font-body">
          <span class="font-body text-label-lg">Mua sắm ngay</span>
        </a>
      </div>

      <?php if (empty($orders)): ?>
        <div class="bg-surface-container-lowest border border-outline-variant rounded-md p-gutter-xl flex flex-col items-center text-center gap-gutter-md">
          <span class="material-symbols-outlined text-on-surface-variant text-[48px]" aria-hidden="true">receipt_long</span>
          <h2 class="font-headline text-headline-sm text-on-surface">Chưa có đơn hàng nào</h2>
          <p class="font-body text-body-md text-on-surface-variant">Hãy thêm thực phẩm tươi ngon vào giỏ hàng và tiến hành đặt hàng để theo dõi tại đây.</p>
          <a href="catalog.php" class="inline-flex items-center justify-center bg-primary text-on-primary hover:bg-primary-container px-gutter-lg py-gutter-sm rounded font-body">
            <span class="font-body text-label-lg">Xem danh mục sản phẩm</span>
          </a>
        </div>
      <?php else: ?>
        <div class="flex flex-col gap-gutter-md">
          <?php foreach ($orders as $order): ?>
            <?php $items = $orderItemsByOrder[(int)$order['id']] ?? []; ?>
            <article class="bg-surface-container-lowest border border-outline-variant rounded-md p-gutter-lg flex flex-col gap-gutter-md">
              <div class="flex flex-wrap items-center justify-between gap-gutter-md pb-gutter-sm border-b border-outline-variant/60">
                <div class="flex flex-col gap-gutter-xs">
                  <div class="flex items-center gap-gutter-sm">
                    <span class="font-mono text-title-md text-primary"><?= h($order['order_code']) ?></span>
                    <span class="inline-flex items-center px-gutter-sm py-gutter-xs rounded-full bg-secondary-container text-on-secondary-container font-body text-label-sm uppercase">
                      <?= h($statusLabels[$order['status']] ?? $order['status']) ?>
                    </span>
                  </div>
                  <span class="font-body text-body-md text-on-surface-variant">
                    <?= h($order['customer_name']) ?> · <?= h($order['customer_phone']) ?> · <?= h($order['delivery_address']) ?>
                  </span>
                  <?php if ($isAdmin): ?>
                    <span class="font-body text-label-md text-on-surface-variant">
                      Tài khoản: <?= $order['account_phone'] !== null ? h($order['account_name']) . ' (' . h($order['account_phone']) . ')' : 'Khách vãng lai' ?>
                    </span>
                  <?php endif; ?>
                </div>
                <div class="text-right">
                  <span class="font-headline text-headline-sm text-primary tabular-nums"><?= format_money((float)$order['total_amount']) ?></span>
                  <p class="font-body text-label-md text-on-surface-variant"><?= h($order['created_at']) ?></p>
                </div>
              </div>

              <div class="divide-y divide-outline-variant/40">
                <?php foreach ($items as $item): ?>
                  <div class="py-gutter-xs flex items-center justify-between font-body text-body-md">
                    <span class="text-on-surface"><?= h($item['product_name']) ?> × <?= (int)$item['quantity'] ?></span>
                    <span class="text-on-surface tabular-nums"><?= format_money((float)$item['line_total']) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>

              <?php if ($isAdmin): ?>
                <form method="post" action="orders.php" class="flex flex-wrap items-end gap-gutter-sm pt-gutter-sm border-t border-outline-variant/60">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="update_status">
                  <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                  <label class="flex flex-col gap-gutter-xs">
                    <span class="font-body text-label-md text-on-surface-variant">Trạng thái đơn</span>
                    <select name="status" class="rounded border border-outline-variant bg-surface-container-lowest px-gutter-sm py-gutter-xs font-body text-body-md text-on-surface focus:border-primary focus:ring-primary">
                      <?php foreach ($statusLabels as $value => $label): ?>
                        <option value="<?= h($value) ?>" <?= $order['status'] === $value ? 'selected' : '' ?>><?= h($label) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </label>
                  <button type="submit" class="inline-flex items-center justify-center bg-primary text-on-primary hover:bg-primary-container px-gutter-md py-gutter-xs rounded font-body">
                    <span class="font-body text-label-lg">Cập nhật trạng thái</span>
                  </button>
                </form>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
