<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/basket.php';
require_once __DIR__ . '/includes/product_card.php';

$pdo = get_db();

$featuredStmt = $pdo->query(
    'SELECT p.*, c.slug AS category_slug, c.name AS category_name
     FROM sanpham p
     INNER JOIN danhmuc c ON c.id = p.category_id
     WHERE p.is_featured = 1
     ORDER BY p.id ASC'
);
$featuredProducts = $featuredStmt->fetchAll();

$vouchers = $pdo->query('SELECT * FROM vouchers ORDER BY id ASC')->fetchAll();
$summary = calculate_basket_summary($pdo);
$rawBasket = get_raw_basket();
$savedVouchers = $summary['saved_vouchers'];

$pageTitle = 'FreshMart — Siêu thị mini';
$activeNav = 'home';
$basketCount = $summary['total_count'];
$useBasketDrawer = true;

require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/header.php';
?>
    <!-- Main Content -->
    <main class="flex-1 max-w-[1280px] w-full mx-auto px-page-margin py-gutter-md flex flex-col gap-gutter-lg">
      <!-- Hero Promo Mosaic (8-col Main Carousel + 4-col Stacked Promos) -->
      <section aria-label="Promotional highlights" class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-md items-stretch">
        <!-- Left 8-col Main Promo Banner -->
        <div class="lg:col-span-8 relative rounded-md overflow-hidden border border-outline-variant bg-primary-container min-h-[300px] lg:min-h-[360px] flex items-end">
          <img src="assets/images/hero-fresh-produce.png" alt="FreshMart holiday fresh produce and grocery basket promotion" class="absolute inset-0 w-full h-full object-cover">
          <div class="relative z-10 w-full bg-primary/95 text-on-primary p-gutter-lg flex flex-wrap items-center justify-between gap-gutter-md">
            <div class="flex flex-col gap-gutter-xs max-w-md">
              <span class="inline-flex self-start items-center px-gutter-sm py-gutter-xs rounded-full bg-secondary-container text-on-secondary-container">
                <span class="font-body text-label-md">10.12 – 23.12 · Chợ lễ hội</span>
              </span>
              <h1 class="font-headline text-headline-md text-on-primary text-balance">
                Mua 1 gói rau tươi, nhận ngay Voucher giảm 20.000₫
              </h1>
              <p class="font-body text-body-md text-on-primary">
                Áp dụng toàn quốc cho thành viên WinX tại FreshMart.
              </p>
            </div>
            <a href="catalog.php" class="inline-flex items-center justify-center bg-surface-container-lowest text-primary-container hover:bg-surface-variant px-gutter-lg py-gutter-sm rounded font-body transition-colors duration-state-change">
              <span class="font-body text-label-lg">Mua ngay</span>
            </a>
          </div>
        </div>

        <!-- Right 4-col Stacked Promo Cards -->
        <div class="lg:col-span-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 lg:grid-rows-2 gap-gutter-md">
          <!-- Top Promo Card -->
          <a href="catalog.php?cat=pantry" class="bg-surface-container-lowest border border-outline-variant rounded-md p-gutter-md flex items-center justify-between gap-gutter-sm hover:border-primary transition-colors duration-state-change">
            <div class="flex flex-col gap-gutter-xs">
              <span class="inline-flex self-start px-gutter-sm py-gutter-xs rounded-full bg-surface-variant text-on-surface-variant">
                <span class="font-body text-label-md">Tuần lễ thương hiệu</span>
              </span>
              <h2 class="font-body text-title-lg text-primary-container">Cà phê rang &amp; Tạp hóa</h2>
              <p class="font-body text-body-md text-on-surface-variant">Giảm đến 25% cho thành viên</p>
            </div>
            <img src="assets/images/promo-coffee.png" alt="Roasted Viet Coffee" class="w-24 h-24 object-contain shrink-0 rounded">
          </a>

          <!-- Bottom Member Promo Card -->
          <a href="<?= current_user() ? 'orders.php' : 'register.php' ?>" class="bg-secondary text-on-secondary rounded-md p-gutter-md flex items-center justify-between gap-gutter-sm hover:bg-secondary/90 transition-colors duration-state-change">
            <div class="flex flex-col gap-gutter-xs">
              <span class="inline-flex self-start px-gutter-sm py-gutter-xs rounded-full bg-secondary-container text-on-secondary-container">
                <span class="font-body text-label-md">Đặc quyền thành viên WinX</span>
              </span>
              <h2 class="font-body text-title-lg text-on-secondary">Tiết kiệm 20% cho 500+ mặt hàng</h2>
              <p class="font-body text-body-md text-secondary-container">
                <?= current_user() ? 'Xem đơn hàng &amp; điểm WinX của bạn' : 'Đăng ký miễn phí bằng số điện thoại' ?>
              </p>
            </div>
            <span class="material-symbols-outlined text-[40px] text-secondary-container shrink-0" aria-hidden="true">card_membership</span>
          </a>
        </div>
      </section>

      <!-- Voucher Strip -->
      <section aria-labelledby="vouchers-heading" class="flex flex-col gap-gutter-sm">
        <h2 id="vouchers-heading" class="font-body text-title-lg text-on-surface">Mã giảm giá hiện có</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-gutter-md items-stretch">
          <?php foreach ($vouchers as $v): ?>
            <?php
              $iconBoxCls = match ($v['badge_style']) {
                  'secondary' => 'bg-secondary-container text-on-secondary-container',
                  'tertiary'  => 'bg-surface-variant text-tertiary',
                  default     => 'bg-surface-variant text-primary-container',
              };
              $isSaved = in_array($v['code'], $savedVouchers, true);
            ?>
            <div class="bg-surface-container-lowest border border-outline-variant rounded-md p-gutter-md flex items-center justify-between gap-gutter-sm">
              <div class="flex items-center gap-gutter-sm">
                <div class="w-12 h-12 rounded flex items-center justify-center shrink-0 <?= $iconBoxCls ?>">
                  <span class="material-symbols-outlined text-[24px]" aria-hidden="true"><?= h($v['icon_name']) ?></span>
                </div>
                <div class="flex flex-col">
                  <span class="font-body text-title-md text-on-surface"><?= h($v['title']) ?></span>
                  <span class="font-body text-body-md text-on-surface-variant"><?= h($v['description']) ?></span>
                </div>
              </div>
              <button type="button"
                      onclick="saveVoucher('<?= h($v['code']) ?>', this)"
                      <?= $isSaved ? 'disabled' : '' ?>
                      class="px-gutter-md py-gutter-xs rounded bg-primary-container text-on-primary font-body text-label-md hover:bg-primary transition-colors duration-state-change <?= $isSaved ? 'opacity-80 cursor-default' : '' ?>">
                <?= $isSaved ? 'Đã lưu' : 'Lưu' ?>
              </button>
            </div>
          <?php endforeach; ?>
        </div>
      </section>

      <!-- Fresh Picks Grid -->
      <section aria-labelledby="v2-picks-heading" class="flex flex-col gap-gutter-md">
        <div class="flex items-baseline justify-between gap-gutter-md">
          <h2 id="v2-picks-heading" class="font-headline text-headline-md text-on-surface">Sản phẩm tươi ngon &amp; Ưu đãi hôm nay</h2>
          <a href="catalog.php" class="text-primary hover:underline">
            <span class="font-body text-label-lg">Xem tất cả sản phẩm</span>
          </a>
        </div>
        <div id="v2-product-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-gutter-md items-stretch">
          <?php foreach ($featuredProducts as $product): ?>
            <?= render_product_card(
                $product,
                (int)($rawBasket[$product['slug']] ?? 0),
                'bg-primary-container text-on-primary hover:bg-primary'
            ) ?>
          <?php endforeach; ?>
        </div>
      </section>
    </main>

    <!-- Slide-out Shopping Basket Drawer (closed by default, opens on Basket click) -->
    <aside id="basket-drawer" aria-label="Shopping Basket" class="fixed top-[60px] right-0 bottom-0 w-full max-w-[380px] bg-surface-container-lowest border-l border-outline-variant shadow-xl z-40 flex flex-col transition-transform duration-surface-enter ease-surface-enter translate-x-full">
      <div class="px-gutter-lg py-gutter-md border-b border-outline-variant flex items-center justify-between">
        <div class="flex items-center gap-gutter-sm">
          <span class="material-symbols-outlined text-primary text-[22px]" aria-hidden="true">shopping_basket</span>
          <h2 class="font-body text-title-lg text-on-surface">Giỏ hàng</h2>
        </div>
        <button type="button" onclick="toggleBasketDrawer(false)" aria-label="Đóng giỏ hàng" class="inline-flex items-center justify-center w-9 h-9 rounded-full text-on-surface-variant hover:bg-surface-container-high">
          <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
        </button>
      </div>
      <div id="drawer-items" class="flex-1 overflow-y-auto px-gutter-lg py-gutter-md flex flex-col gap-gutter-md">
        <?php if (empty($summary['items'])): ?>
          <p class="font-body text-body-md text-on-surface-variant text-center py-gutter-lg">Giỏ hàng của bạn đang trống. Hãy thêm sản phẩm tươi ngon!</p>
        <?php else: ?>
          <?php foreach ($summary['items'] as $entry): $p = $entry['product']; ?>
            <div class="flex items-center justify-between gap-gutter-sm pb-gutter-sm border-b border-outline-variant/60">
              <div class="flex items-center gap-gutter-sm min-w-0">
                <img src="<?= h($p['image_url']) ?>" alt="<?= h($p['name']) ?>" class="w-12 h-12 rounded border border-outline-variant object-contain p-1 shrink-0">
                <div class="min-w-0">
                  <p class="font-body text-title-md text-on-surface truncate"><?= h($p['name']) ?></p>
                  <p class="font-body text-body-md text-on-surface-variant"><?= (int)$entry['qty'] ?> × <?= format_money((float)$p['price']) ?></p>
                </div>
              </div>
              <span class="font-body text-title-md text-primary tabular-nums"><?= format_money($entry['line_total']) ?></span>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
      <div class="px-gutter-lg py-gutter-md border-t border-outline-variant bg-surface-container-low flex flex-col gap-gutter-sm">
        <div class="flex items-center justify-between">
          <span class="font-body text-body-md text-on-surface-variant">Tạm tính</span>
          <span id="drawer-subtotal" class="font-body text-title-lg text-primary tabular-nums"><?= format_money($summary['subtotal']) ?></span>
        </div>
        <a href="basket.php" class="w-full inline-flex items-center justify-center bg-primary-container text-on-primary hover:bg-primary px-gutter-md py-gutter-sm rounded font-body">
          <span class="font-body text-label-lg">Xem chi tiết giỏ hàng</span>
        </a>
      </div>
    </aside>

    <script>
      document.body.dataset.cardBtnClass = 'bg-primary-container text-on-primary hover:bg-primary';
      function toggleBasketDrawer(open) {
        const d = document.getElementById('basket-drawer');
        if (open) d.classList.remove('translate-x-full');
        else d.classList.add('translate-x-full');
      }
      window.onBasketUpdated = function (summary) {
        const drawerItems = document.getElementById('drawer-items');
        const drawerSubtotal = document.getElementById('drawer-subtotal');
        if (!drawerItems || !drawerSubtotal) return;
        drawerSubtotal.textContent = formatVnd(summary.subtotal);
        if (summary.items.length === 0) {
          drawerItems.innerHTML = '<p class="font-body text-body-md text-on-surface-variant text-center py-gutter-lg">Giỏ hàng của bạn đang trống. Hãy thêm sản phẩm tươi ngon!</p>';
          return;
        }
        drawerItems.innerHTML = summary.items.map((item) => `
          <div class="flex items-center justify-between gap-gutter-sm pb-gutter-sm border-b border-outline-variant/60">
            <div class="flex items-center gap-gutter-sm min-w-0">
              <img src="${escapeHtml(item.image_url)}" alt="${escapeHtml(item.name)}" class="w-12 h-12 rounded border border-outline-variant object-contain p-1 shrink-0" />
              <div class="min-w-0">
                <p class="font-body text-title-md text-on-surface truncate">${escapeHtml(item.name)}</p>
                <p class="font-body text-body-md text-on-surface-variant">${item.qty} × ${formatVnd(item.price)}</p>
              </div>
            </div>
            <span class="font-body text-title-md text-primary tabular-nums">${formatVnd(item.line_total)}</span>
          </div>
        `).join('');
      };
    </script>
    <script src="assets/js/basket.js"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
