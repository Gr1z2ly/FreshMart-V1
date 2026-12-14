<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/basket.php';

$pdo = get_db();
$user = current_user();
$checkoutError = null;

// Handle Checkout POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'checkout') {
    require_csrf();
    $summary = calculate_basket_summary($pdo);
    if (empty($summary['items'])) {
        $checkoutError = 'Giỏ hàng của bạn đang trống. Vui lòng thêm ít nhất một sản phẩm trước khi thanh toán.';
    } else {
        $customerName = trim((string)($_POST['customer_name'] ?? ''));
        $customerPhone = trim((string)($_POST['customer_phone'] ?? ''));
        $deliveryAddress = trim((string)($_POST['delivery_address'] ?? 'Quận 1, TP.HCM'));
        $deliverySlot = trim((string)($_POST['delivery_slot'] ?? 'Giao nhanh 2 giờ · Hôm nay, 14:00 – 16:00'));

        if ($customerName === '' || $customerPhone === '') {
            $checkoutError = 'Vui lòng nhập họ tên người nhận và số điện thoại.';
        } else {
            try {
                $pdo->beginTransaction();

                $orderCode = 'NM' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));
                $voucherCode = $summary['voucher']['code'] ?? null;

                $orderStmt = $pdo->prepare(
                    'INSERT INTO donhang
                     (order_code, user_id, customer_name, customer_phone, delivery_address, delivery_slot,
                      voucher_code, subtotal, deal_savings, voucher_discount, delivery_fee, total_amount, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $orderStmt->execute([
                    $orderCode,
                    $user['id'] ?? null,
                    $customerName,
                    $customerPhone,
                    $deliveryAddress !== '' ? $deliveryAddress : 'Quận 1, TP.HCM',
                    $deliverySlot,
                    $voucherCode,
                    $summary['subtotal'],
                    $summary['deal_savings'],
                    $summary['voucher_discount'],
                    $summary['delivery_fee'],
                    $summary['total'],
                    'confirmed',
                ]);
                $orderId = (int)$pdo->lastInsertId();

                $itemStmt = $pdo->prepare(
                    'INSERT INTO chitietdonhang (order_id, product_id, product_name, unit_price, quantity, line_total)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stockStmt = $pdo->prepare(
                    'UPDATE sanpham SET stock_qty = GREATEST(0, stock_qty - ?) WHERE id = ?'
                );

                foreach ($summary['items'] as $entry) {
                    $p = $entry['product'];
                    $itemStmt->execute([
                        $orderId,
                        $p['id'],
                        $p['name'],
                        $p['price'],
                        $entry['qty'],
                        $entry['line_total'],
                    ]);
                    $stockStmt->execute([$entry['qty'], $p['id']]);
                }

                if ($user) {
                    $earnedPoints = (int)floor($summary['total'] / 1000);
                    if ($earnedPoints > 0) {
                        $ptsStmt = $pdo->prepare('UPDATE taikhoan SET points = points + ? WHERE id = ?');
                        $ptsStmt->execute([$earnedPoints, $user['id']]);
                        $_SESSION['user']['points'] = (int)($_SESSION['user']['points'] ?? 0) + $earnedPoints;
                    }
                }

                $pdo->commit();

                if (!isset($_SESSION['recent_orders']) || !is_array($_SESSION['recent_orders'])) {
                    $_SESSION['recent_orders'] = [];
                }
                $_SESSION['recent_orders'][] = $orderCode;

                clear_basket();
                set_flash('success', "Đặt hàng thành công ({$orderCode})! Đơn hàng đang được chuẩn bị để giao nhanh trong 2 giờ.");
                redirect('orders.php?placed=' . urlencode($orderCode));
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $checkoutError = 'Không thể hoàn tất đơn hàng lúc này. Vui lòng thử lại.';
            }
        }
    }
}

$summary = calculate_basket_summary($pdo);
$allVouchers = $pdo->query('SELECT * FROM vouchers ORDER BY id ASC')->fetchAll();

$pageTitle = 'FreshMart — Giỏ hàng & Thanh toán';
$activeNav = 'basket';
$basketCount = $summary['total_count'];

require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/header.php';
?>
    <!-- Main Basket Content -->
    <main class="flex-1 max-w-[1280px] w-full mx-auto px-page-margin py-gutter-lg flex flex-col gap-gutter-lg">
      <div class="flex flex-wrap items-center justify-between gap-gutter-md">
        <div class="flex flex-col gap-gutter-xs sm:flex-row sm:items-baseline sm:gap-gutter-sm">
          <h1 class="font-headline text-headline-lg text-on-surface">Giỏ hàng của bạn</h1>
          <span id="page-item-count" class="font-body text-body-lg text-on-surface-variant">
            (<?= $summary['total_count'] ?> sản phẩm)
          </span>
        </div>
        <a href="catalog.php" class="text-primary hover:underline inline-flex items-center gap-gutter-xs">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
          <span class="font-body text-label-lg">Tiếp tục mua sắm</span>
        </a>
      </div>

      <?php if ($checkoutError): ?>
        <div class="bg-error-container text-on-error-container border border-error/30 rounded-md px-gutter-md py-gutter-sm font-body text-body-md">
          <?= h($checkoutError) ?>
        </div>
      <?php endif; ?>

      <div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-lg items-start">
        <!-- Left Column: Basket Items -->
        <section aria-label="Basket items" class="lg:col-span-8 flex flex-col gap-gutter-md">
          <div class="bg-surface-container-lowest border border-outline-variant rounded-md px-gutter-lg py-gutter-sm flex flex-col gap-gutter-sm sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-gutter-sm min-w-0">
              <span class="material-symbols-outlined text-secondary text-[20px]" aria-hidden="true">verified</span>
              <span class="font-body text-label-lg text-on-surface">FreshMart Mini Mart · Giao từ Quận 1</span>
            </div>
            <div class="flex items-center gap-gutter-sm whitespace-nowrap">
              <button type="button" onclick="basketDemoFill()" class="inline-flex items-center justify-center min-h-[44px] px-gutter-sm rounded text-primary hover:bg-surface-container-low font-body text-label-md">
                Tải giỏ hàng mẫu
              </button>
              <button type="button" onclick="basketClear()" class="inline-flex items-center justify-center min-h-[44px] px-gutter-sm rounded text-on-surface-variant hover:text-error hover:bg-surface-container-low font-body text-label-md">
                Xóa giỏ hàng
              </button>
            </div>
          </div>

          <div id="basket-list" class="bg-surface-container-lowest border border-outline-variant rounded-md divide-y divide-outline-variant/60">
            <?php if (empty($summary['items'])): ?>
              <div class="p-gutter-xl flex flex-col items-center text-center gap-gutter-md">
                <span class="material-symbols-outlined text-on-surface-variant text-[48px]" aria-hidden="true">shopping_basket</span>
                <h2 class="font-headline text-headline-sm text-on-surface">Giỏ hàng của bạn đang trống</h2>
                <p class="font-body text-body-md text-on-surface-variant max-w-prose">Thêm rau củ tươi, thịt mát MeatDeli hoặc nhu yếu phẩm từ cửa hàng.</p>
                <div class="flex flex-wrap items-center justify-center gap-gutter-sm">
                  <a href="catalog.php" class="inline-flex items-center justify-center bg-primary text-on-primary hover:bg-primary-container px-gutter-lg py-gutter-sm rounded font-body">
                    <span class="font-body text-label-lg">Khám phá sản phẩm tươi</span>
                  </a>
                  <button type="button" onclick="basketDemoFill()" class="inline-flex items-center justify-center border border-primary-container text-primary-container hover:bg-surface-variant/30 px-gutter-lg py-gutter-sm rounded font-body">
                    <span class="font-body text-label-lg">Tải giỏ hàng mẫu</span>
                  </button>
                </div>
              </div>
            <?php else: ?>
              <?php foreach ($summary['items'] as $entry): $item = $entry['product']; $qty = $entry['qty']; ?>
                <div class="p-gutter-lg flex flex-col gap-gutter-md sm:flex-row sm:items-center sm:justify-between">
                  <div class="flex items-start gap-gutter-md min-w-0 sm:flex-1">
                    <img src="<?= h($item['image_url']) ?>" alt="<?= h($item['name']) ?>" class="w-16 h-16 sm:w-20 sm:h-20 rounded border border-outline-variant object-contain p-1 shrink-0 bg-surface-container-lowest">
                    <div class="flex flex-col gap-gutter-xs min-w-0 flex-1">
                      <span class="font-body text-label-md text-secondary"><?= h($item['brand']) ?></span>
                      <h3 class="font-body text-title-md text-on-surface"><?= h($item['name']) ?></h3>
                      <span class="font-body text-body-md text-on-surface-variant"><?= h($item['unit']) ?> · <?= format_money((float)$item['price']) ?> / sp</span>
                    </div>
                  </div>

                  <div class="w-full sm:w-auto shrink-0 flex items-center justify-between gap-gutter-sm md:gap-gutter-lg">
                    <div role="group" aria-label="Số lượng cho <?= h($item['name']) ?>" class="inline-flex items-center border border-outline-variant rounded bg-surface-container-lowest overflow-hidden">
                      <button type="button" onclick="basketUpdate('<?= h($item['slug']) ?>', -1)" aria-label="Giảm số lượng" class="w-11 h-11 inline-flex items-center justify-center text-on-surface hover:bg-surface-container-low">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">remove</span>
                      </button>
                      <span class="w-9 text-center font-body text-label-lg text-on-surface tabular-nums"><?= $qty ?></span>
                      <button type="button" onclick="basketUpdate('<?= h($item['slug']) ?>', 1)" aria-label="Tăng số lượng" class="w-11 h-11 inline-flex items-center justify-center text-primary hover:bg-surface-variant/40">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">add</span>
                      </button>
                    </div>

                    <span class="font-body text-title-lg text-primary tabular-nums w-20 sm:w-24 text-right"><?= format_money($entry['line_total']) ?></span>

                    <button type="button" onclick="basketUpdate('<?= h($item['slug']) ?>', -<?= $qty ?>)" aria-label="Xóa <?= h($item['name']) ?>" class="w-11 h-11 inline-flex items-center justify-center text-on-surface-variant hover:text-error">
                      <span class="material-symbols-outlined text-[22px]" aria-hidden="true">delete</span>
                    </button>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </section>

        <!-- Right Column: Order Summary & Checkout Form -->
        <aside aria-label="Order summary" class="lg:col-span-4 bg-surface-container-lowest border border-outline-variant rounded-md p-gutter-lg shadow-sm flex flex-col gap-gutter-md lg:sticky lg:top-[132px]">
          <h2 class="font-headline text-headline-sm text-on-surface">Tóm tắt đơn hàng</h2>

          <!-- Store & Delivery Slot -->
          <div class="bg-surface-container-low rounded p-gutter-sm flex items-start gap-gutter-sm">
            <span class="material-symbols-outlined text-primary text-[20px] mt-0.5" aria-hidden="true">local_shipping</span>
            <div class="flex flex-col">
              <span class="font-body text-label-lg text-on-surface">Giao nhanh 2 giờ</span>
              <span class="font-body text-body-md text-on-surface-variant">Hôm nay, 14:00 – 16:00</span>
            </div>
          </div>

          <!-- Voucher Selector -->
          <div class="flex flex-col gap-gutter-xs">
            <label for="voucher-select" class="font-body text-label-md text-on-surface-variant">Áp dụng mã giảm giá</label>
            <select id="voucher-select" onchange="applyVoucher(this.value)" class="w-full rounded border border-outline-variant bg-surface-container-lowest px-gutter-sm py-gutter-xs font-body text-body-md text-on-surface focus:border-primary focus:ring-primary">
              <option value="">Không áp dụng mã</option>
              <?php foreach ($allVouchers as $v): ?>
                <option value="<?= h($v['code']) ?>" <?= ($summary['voucher']['code'] ?? '') === $v['code'] ? 'selected' : '' ?>>
                  <?= h($v['code']) ?> — <?= h($v['title']) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <p id="voucher-note" class="font-body text-label-sm text-tertiary <?= $summary['voucher_note'] ? '' : 'hidden' ?>">
              <?= h($summary['voucher_note'] ?? '') ?>
            </p>
          </div>

          <!-- Totals -->
          <div class="flex flex-col gap-gutter-sm py-gutter-sm border-y border-outline-variant/60">
            <div class="flex items-center justify-between">
              <span class="font-body text-body-md text-on-surface-variant">Tạm tính</span>
              <span id="summary-subtotal" class="font-body text-body-md text-on-surface tabular-nums"><?= format_money($summary['subtotal']) ?></span>
            </div>
            <div class="flex items-center justify-between">
              <span class="font-body text-body-md text-on-surface-variant">Tiết kiệm từ ưu đãi</span>
              <span id="summary-savings" class="font-body text-body-md text-secondary tabular-nums">-<?= format_money($summary['deal_savings']) ?></span>
            </div>
            <div id="voucher-discount-row" class="flex items-center justify-between <?= $summary['voucher_discount'] > 0 ? '' : 'hidden' ?>">
              <span class="font-body text-body-md text-on-surface-variant">Giảm giá Voucher</span>
              <span id="summary-voucher" class="font-body text-body-md text-secondary tabular-nums">-<?= format_money($summary['voucher_discount']) ?></span>
            </div>
            <div class="flex items-center justify-between">
              <span class="font-body text-body-md text-on-surface-variant">Phí giao hàng nhanh</span>
              <span id="summary-delivery" class="font-body text-body-md text-on-surface tabular-nums">
                <?= $summary['delivery_fee'] == 0.0 ? 'Miễn phí' : format_money($summary['delivery_fee']) ?>
              </span>
            </div>
          </div>

          <div class="flex flex-col gap-gutter-xs sm:flex-row sm:items-baseline sm:justify-between">
            <span class="font-body text-title-lg text-on-surface whitespace-nowrap">Tổng cộng dự kiến</span>
            <span id="summary-total" class="font-headline text-headline-md text-primary tabular-nums"><?= format_money($summary['total']) ?></span>
          </div>

          <!-- Checkout Form -->
          <form method="post" action="basket.php" class="flex flex-col gap-gutter-sm pt-gutter-xs border-t border-outline-variant/60">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="checkout">

            <div>
              <label for="customer_name" class="sr-only">Họ tên người nhận</label>
              <input id="customer_name" name="customer_name" type="text" required
                     value="<?= h($_POST['customer_name'] ?? ($user['full_name'] ?? '')) ?>"
                     placeholder="Họ tên người nhận *"
                     class="w-full rounded border border-outline-variant bg-surface-container-lowest px-gutter-sm py-gutter-xs font-body text-body-md text-on-surface placeholder:text-on-surface-variant focus:border-primary focus:ring-primary">
            </div>

            <div>
              <label for="customer_phone" class="sr-only">Số điện thoại</label>
              <input id="customer_phone" name="customer_phone" type="tel" required
                     value="<?= h($_POST['customer_phone'] ?? ($user['phone'] ?? '')) ?>"
                     placeholder="Số điện thoại *"
                     class="w-full rounded border border-outline-variant bg-surface-container-lowest px-gutter-sm py-gutter-xs font-body text-body-md text-on-surface placeholder:text-on-surface-variant focus:border-primary focus:ring-primary">
            </div>

            <div>
              <label for="delivery_address" class="sr-only">Địa chỉ giao hàng</label>
              <input id="delivery_address" name="delivery_address" type="text" required
                     value="<?= h($_POST['delivery_address'] ?? 'Quận 1, TP.HCM') ?>"
                     placeholder="Địa chỉ giao hàng *"
                     class="w-full rounded border border-outline-variant bg-surface-container-lowest px-gutter-sm py-gutter-xs font-body text-body-md text-on-surface placeholder:text-on-surface-variant focus:border-primary focus:ring-primary">
            </div>

            <button id="checkout-btn" type="submit"
                    <?= empty($summary['items']) ? 'disabled' : '' ?>
                    class="w-full inline-flex items-center justify-center gap-gutter-sm bg-primary text-on-primary hover:bg-primary-container disabled:opacity-50 disabled:cursor-not-allowed px-gutter-lg py-gutter-sm rounded font-body transition-colors duration-state-change">
              <span class="font-body text-label-lg">Tiến hành đặt hàng</span>
            </button>
          </form>

          <p class="font-body text-label-md text-on-surface-variant text-center">
            Đảm bảo tươi ngon · Miễn phí giao hàng cho đơn từ 300.000₫
          </p>
        </aside>
      </div>
    </main>

    <script>
      async function applyVoucher(code) {
        try {
          const summary = await callBasketApi({ action: 'apply_voucher', code });
          syncSharedUi(summary);
        } catch (err) {
          alert(err.message);
        }
      }

      window.onBasketUpdated = function (summary) {
        const listEl = document.getElementById('basket-list');
        const pageCountEl = document.getElementById('page-item-count');
        const checkoutBtn = document.getElementById('checkout-btn');

        pageCountEl.textContent = `(${summary.total_count} sản phẩm)`;
        if (checkoutBtn) checkoutBtn.disabled = summary.items.length === 0;

        if (summary.items.length === 0) {
          listEl.innerHTML = `
            <div class="p-gutter-xl flex flex-col items-center text-center gap-gutter-md">
              <span class="material-symbols-outlined text-on-surface-variant text-[48px]" aria-hidden="true">shopping_basket</span>
              <h2 class="font-headline text-headline-sm text-on-surface">Giỏ hàng của bạn đang trống</h2>
              <p class="font-body text-body-md text-on-surface-variant max-w-prose">Thêm rau củ tươi, thịt mát MeatDeli hoặc nhu yếu phẩm từ cửa hàng.</p>
              <div class="flex flex-wrap items-center justify-center gap-gutter-sm">
                <a href="catalog.php" class="inline-flex items-center justify-center bg-primary text-on-primary hover:bg-primary-container px-gutter-lg py-gutter-sm rounded font-body">
                  <span class="font-body text-label-lg">Khám phá sản phẩm tươi</span>
                </a>
                <button type="button" onclick="basketDemoFill()" class="inline-flex items-center justify-center border border-primary-container text-primary-container hover:bg-surface-variant/30 px-gutter-lg py-gutter-sm rounded font-body">
                  <span class="font-body text-label-lg">Tải giỏ hàng mẫu</span>
                </button>
              </div>
            </div>`;
        } else {
          listEl.innerHTML = summary.items.map((item) => `
            <div class="p-gutter-lg flex flex-col gap-gutter-md sm:flex-row sm:items-center sm:justify-between">
              <div class="flex items-start gap-gutter-md min-w-0 sm:flex-1">
                <img src="${escapeHtml(item.image_url)}" alt="${escapeHtml(item.name)}" class="w-16 h-16 sm:w-20 sm:h-20 rounded border border-outline-variant object-contain p-1 shrink-0 bg-surface-container-lowest" />
                <div class="flex flex-col gap-gutter-xs min-w-0 flex-1">
                  <span class="font-body text-label-md text-secondary">${escapeHtml(item.brand)}</span>
                  <h3 class="font-body text-title-md text-on-surface">${escapeHtml(item.name)}</h3>
                  <span class="font-body text-body-md text-on-surface-variant">${escapeHtml(item.unit)} · ${formatVnd(item.price)} / sp</span>
                </div>
              </div>
              <div class="w-full sm:w-auto shrink-0 flex items-center justify-between gap-gutter-sm md:gap-gutter-lg">
                <div role="group" aria-label="Số lượng cho ${escapeHtml(item.name)}" class="inline-flex items-center border border-outline-variant rounded bg-surface-container-lowest overflow-hidden">
                  <button type="button" onclick="basketUpdate('${escapeHtml(item.slug)}', -1)" aria-label="Giảm số lượng" class="w-11 h-11 inline-flex items-center justify-center text-on-surface hover:bg-surface-container-low">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">remove</span>
                  </button>
                  <span class="w-9 text-center font-body text-label-lg text-on-surface tabular-nums">${item.qty}</span>
                  <button type="button" onclick="basketUpdate('${escapeHtml(item.slug)}', 1)" aria-label="Tăng số lượng" class="w-11 h-11 inline-flex items-center justify-center text-primary hover:bg-surface-variant/40">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">add</span>
                  </button>
                </div>
                <span class="font-body text-title-lg text-primary tabular-nums w-20 sm:w-24 text-right">${formatVnd(item.line_total)}</span>
                <button type="button" onclick="basketUpdate('${escapeHtml(item.slug)}', -${item.qty})" aria-label="Xóa ${escapeHtml(item.name)}" class="w-11 h-11 inline-flex items-center justify-center text-on-surface-variant hover:text-error">
                  <span class="material-symbols-outlined text-[22px]" aria-hidden="true">delete</span>
                </button>
              </div>
            </div>`).join('');
        }

        document.getElementById('summary-subtotal').textContent = formatVnd(summary.subtotal);
        document.getElementById('summary-savings').textContent = `-${formatVnd(summary.deal_savings)}`;
        document.getElementById('summary-delivery').textContent = summary.delivery_fee === 0 ? 'Miễn phí' : formatVnd(summary.delivery_fee);
        document.getElementById('summary-total').textContent = formatVnd(summary.total);

        const vRow = document.getElementById('voucher-discount-row');
        const vVal = document.getElementById('summary-voucher');
        if (summary.voucher_discount > 0) {
          vRow.classList.remove('hidden');
          vVal.textContent = `-${formatVnd(summary.voucher_discount)}`;
        } else {
          vRow.classList.add('hidden');
        }

        const vNote = document.getElementById('voucher-note');
        if (summary.voucher_note) {
          vNote.textContent = summary.voucher_note;
          vNote.classList.remove('hidden');
        } else {
          vNote.classList.add('hidden');
        }
      };
    </script>
    <script src="assets/js/basket.js"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
