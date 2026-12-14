<?php
declare(strict_types=1);
?>
    <!-- Footer -->
    <footer class="bg-surface-container-low border-t border-outline-variant mt-auto">
      <div class="max-w-[1280px] mx-auto px-page-margin py-gutter-lg flex flex-col gap-gutter-md md:flex-row md:items-center md:justify-between">
        <div class="flex items-start gap-gutter-sm">
          <span class="material-symbols-outlined text-primary text-[22px] mt-0.5" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">shopping_basket</span>
          <div class="flex flex-col">
            <span class="font-body text-title-md text-on-surface">FreshMart</span>
            <span class="font-body text-body-md text-on-surface-variant">A9 Mini Mart · <span class="hidden sm:inline">Mở cửa hàng ngày </span><span class="whitespace-nowrap">7:00 – 22:00</span></span>
          </div>
        </div>

        <nav aria-label="Liên kết chân trang" class="grid grid-cols-2 gap-x-gutter-md gap-y-gutter-xs sm:flex sm:items-center sm:gap-gutter-lg text-on-surface-variant">
          <a href="index.php" class="inline-flex items-center min-h-[44px] whitespace-nowrap hover:text-primary"><span class="font-body text-body-md">Trang chủ</span></a>
          <a href="catalog.php" class="inline-flex items-center min-h-[44px] whitespace-nowrap hover:text-primary"><span class="font-body text-body-md">Tất cả sản phẩm</span></a>
          <a href="basket.php" class="inline-flex items-center min-h-[44px] whitespace-nowrap hover:text-primary"><span class="font-body text-body-md">Giỏ hàng</span></a>
          <?php if (current_user()): ?>
            <a href="orders.php" class="inline-flex items-center min-h-[44px] whitespace-nowrap hover:text-primary"><span class="font-body text-body-md">Đơn hàng của tôi</span></a>
          <?php else: ?>
            <a href="login.php" class="inline-flex items-center min-h-[44px] whitespace-nowrap hover:text-primary"><span class="font-body text-body-md">Đăng nhập thành viên</span></a>
          <?php endif; ?>
        </nav>
      </div>
    </footer>
  </div>
</body>
</html>
