<?php
declare(strict_types=1);
$basketBtnClass = 'inline-flex items-center gap-1.5 rounded-full bg-surface-container-lowest text-primary px-3 py-1.5 text-label-md font-body transition-colors duration-state-change hover:bg-surface-container hover:text-primary focus-visible:outline focus-visible:outline-2 focus-visible:outline-on-primary';
$basketCountCls = 'inline-flex items-center justify-center min-w-[20px] h-5 px-1 rounded-full bg-primary-container text-on-primary text-label-md';
/**
 * Shared WinMart-style Crimson Header + White Sub-header Bar.
 * Optional variables:
 *   $activeNav ('home' | 'catalog' | 'basket' | 'orders')
 *   $searchQuery (string)
 *   $basketCount (int)
 *   $useBasketDrawer (bool) - true on storefront index.php
 */
$activeNav = $activeNav ?? 'home';
$searchQuery = $searchQuery ?? '';
$basketCount = $basketCount ?? 0;
$useBasketDrawer = $useBasketDrawer ?? false;
$user = current_user();
$flash = consume_flash();
?>
<body class="bg-surface text-on-surface font-body antialiased">
  <div class="min-h-screen flex flex-col overflow-x-hidden">
    <!-- Top Crimson Header (WinMart Layout) -->
    <header class="bg-primary-container text-on-primary md:sticky md:top-0 z-30 shadow-sm">
      <div class="max-w-[1280px] mx-auto px-page-margin py-gutter-sm flex flex-wrap items-center justify-between gap-gutter-sm md:gap-gutter-md">
        <!-- Brand Mark -->
        <a href="index.php" class="order-1 flex items-center gap-gutter-sm shrink-0 focus-visible:outline focus-visible:outline-2 focus-visible:outline-on-primary rounded">
          <span class="material-symbols-outlined text-on-primary text-[28px]" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">shopping_basket</span>
          <span class="font-headline text-headline-md text-on-primary tracking-tight">FreshMart</span>
        </a>

        <!-- Pill Searchbar -->
        <form action="catalog.php" method="get" role="search" class="order-3 lg:order-2 flex items-center w-full lg:w-auto lg:flex-1 min-w-0 max-w-md bg-surface-container-lowest rounded-full overflow-hidden px-gutter-md py-gutter-xs focus-within:ring-2 focus-within:ring-on-primary">
          <span class="material-symbols-outlined text-on-surface-variant text-[20px] mr-gutter-sm" aria-hidden="true">search</span>
          <input id="global-search-input" name="q" type="search" value="<?= h($searchQuery) ?>" aria-label="Tìm kiếm sản phẩm" placeholder="Tích 20% điểm cho WinEco &amp; MeatDeli" class="flex-1 border-0 bg-transparent p-0 font-body text-body-md text-on-surface placeholder:text-on-surface-variant focus:ring-0">
        </form>

        <!-- Delivery Pill + Basket + Member -->
        <div class="order-2 lg:order-3 ml-auto flex items-center gap-gutter-sm md:gap-gutter-md whitespace-nowrap">
          <span class="hidden xl:inline-flex items-center gap-gutter-xs bg-surface-container-lowest text-primary-container rounded-full px-gutter-md py-gutter-xs">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">location_on</span>
            <span class="font-body text-label-lg">Giao hàng · Quận 1</span>
          </span>

          <?php if ($useBasketDrawer): ?>
            <button id="header-basket-btn" type="button" onclick="toggleBasketDrawer(true)" class="<?= $basketBtnClass ?>">
              <span class="material-symbols-outlined text-[19px]" aria-hidden="true">add_shopping_cart</span>
              <span class="font-body text-label-lg tabular-nums whitespace-nowrap flex items-center gap-1">
                <span class="sr-only lg:not-sr-only">Giỏ hàng (</span>
                <span id="header-basket-count" class="<?= $basketCountCls ?>"><?= (int)$basketCount ?></span>
                <span class="sr-only lg:not-sr-only">)</span>
              </span>
            </button>
          <?php else: ?>
            <a href="basket.php" class="<?= $basketBtnClass ?>">
              <span class="material-symbols-outlined text-[19px]" aria-hidden="true">add_shopping_cart</span>
              <span class="font-body text-label-lg tabular-nums whitespace-nowrap flex items-center gap-1">
                <span class="sr-only lg:not-sr-only">Giỏ hàng (</span>
                <span id="header-basket-count" class="<?= $basketCountCls ?>"><?= (int)$basketCount ?></span>
                <span class="sr-only lg:not-sr-only">)</span>
              </span>
            </a>
          <?php endif; ?>

          <?php if ($user): ?>
            <div class="inline-flex items-center gap-1.5">
              <a href="orders.php" class="inline-flex items-center gap-1.5 rounded-full bg-surface-container-lowest text-primary px-3 py-1.5 hover:bg-surface-container hover:text-primary transition-colors duration-state-change focus-visible:outline focus-visible:outline-2 focus-visible:outline-on-primary" title="Xem đơn hàng">
                <span class="material-symbols-outlined text-[19px]" aria-hidden="true">account_circle</span>
                <span class="font-body text-label-lg hidden lg:inline max-w-[120px] truncate"><?= h($user['full_name']) ?></span>
                <?php if (is_admin()): ?>
                  <span class="hidden lg:inline-block px-1.5 py-0.5 rounded-full bg-secondary-container text-on-secondary-container font-body text-label-sm">Admin</span>
                <?php endif; ?>
              </a>
              <a href="logout.php" aria-label="Đăng xuất" class="inline-flex items-center gap-1.5 rounded-full bg-primary/25 ring-1 ring-white/30 hover:bg-primary text-on-primary text-label-md px-2.5 py-1.5 transition-colors duration-state-change focus-visible:outline focus-visible:outline-2 focus-visible:outline-on-primary">
                <span class="material-symbols-outlined text-[17px] lg:hidden" aria-hidden="true">logout</span>
                <span class="hidden lg:inline">Đăng xuất</span>
              </a>
            </div>
          <?php else: ?>
            <a href="login.php" class="inline-flex items-center gap-1.5 rounded-full bg-surface-container-lowest text-primary px-3 py-1.5 text-label-md hover:bg-surface-container hover:text-primary transition-colors duration-state-change focus-visible:outline focus-visible:outline-2 focus-visible:outline-on-primary">
              <span class="material-symbols-outlined text-[19px]" aria-hidden="true">account_circle</span>
              <span class="font-body text-label-lg">Thành viên</span>
            </a>
          <?php endif; ?>
        </div>
      </div>

      <!-- White Sub-header Bar -->
      <nav aria-label="Primary store links" class="bg-surface-container-lowest text-on-surface border-b border-outline-variant">
        <div class="max-w-[1280px] mx-auto px-page-margin py-gutter-xs flex items-center justify-between gap-gutter-sm md:gap-gutter-md">
          <a href="catalog.php" class="inline-flex items-center gap-gutter-sm py-gutter-xs transition-colors duration-state-change <?= $activeNav === 'catalog' ? 'text-primary' : 'text-on-surface hover:text-primary' ?>">
            <span class="material-symbols-outlined text-[20px] hidden sm:inline" aria-hidden="true">menu</span>
            <span class="font-body text-label-lg whitespace-nowrap">Danh mục<span class="hidden sm:inline"> sản phẩm</span></span>
          </a>

          <div class="flex items-center gap-gutter-sm md:gap-gutter-lg">
            <a href="index.php" class="hidden sm:inline-flex items-center gap-gutter-xs transition-colors duration-state-change <?= $activeNav === 'home' ? 'text-primary' : 'text-on-surface-variant hover:text-primary' ?>">
              <span class="material-symbols-outlined text-[18px] hidden sm:inline" aria-hidden="true">home</span>
              <span class="font-body text-body-md whitespace-nowrap">Trang chủ</span>
            </a>
            <a href="basket.php" class="inline-flex items-center gap-gutter-xs transition-colors duration-state-change <?= $activeNav === 'basket' ? 'text-primary' : 'text-on-surface-variant hover:text-primary' ?>">
              <span class="material-symbols-outlined text-[18px] hidden sm:inline" aria-hidden="true">shopping_basket</span>
              <span class="font-body text-body-md whitespace-nowrap">Giỏ hàng</span>
            </a>
            <a href="orders.php" class="hidden sm:inline-flex items-center gap-gutter-xs transition-colors duration-state-change <?= $activeNav === 'orders' ? 'text-primary' : 'text-on-surface-variant hover:text-primary' ?>">
              <span class="material-symbols-outlined text-[18px] hidden sm:inline" aria-hidden="true">receipt_long</span>
              <span class="font-body text-body-md whitespace-nowrap">Đơn hàng</span>
            </a>
            <?php if (is_admin()): ?>
              <a href="admin_products.php" class="inline-flex items-center gap-gutter-xs transition-colors duration-state-change <?= $activeNav === 'admin' ? 'text-primary font-semibold' : 'text-on-surface-variant hover:text-primary' ?>">
                <span class="material-symbols-outlined text-[18px] hidden sm:inline" aria-hidden="true">inventory_2</span>
                <span class="font-body text-body-md whitespace-nowrap">Quản lý SP</span>
              </a>
            <?php endif; ?>
          </div>
        </div>
      </nav>
    </header>

    <?php if ($flash): ?>
      <?php
        $flashCls = match ($flash['type']) {
            'success' => 'bg-secondary-container text-on-secondary-container border-secondary/30',
            'error'   => 'bg-error-container text-on-error-container border-error/30',
            default   => 'bg-surface-container text-on-surface border-outline-variant',
        };
      ?>
      <div class="max-w-[1280px] w-full mx-auto px-page-margin pt-gutter-md">
        <div class="border rounded-md px-gutter-md py-gutter-sm flex items-center justify-between gap-gutter-md <?= $flashCls ?>">
          <span class="font-body text-body-md"><?= h($flash['message']) ?></span>
          <button type="button" onclick="this.parentElement.parentElement.remove()" class="text-current opacity-70 hover:opacity-100" aria-label="Dismiss notification">
            <span class="material-symbols-outlined text-[18px]">close</span>
          </button>
        </div>
      </div>
    <?php endif; ?>
