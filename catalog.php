<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/basket.php';
require_once __DIR__ . '/includes/product_card.php';

$pdo = get_db();

$activeCat = trim((string)($_GET['cat'] ?? 'all'));
$searchQuery = trim((string)($_GET['q'] ?? ''));
$sort = trim((string)($_GET['sort'] ?? 'featured'));

// Fetch categories with total product counts
$categories = $pdo->query(
    'SELECT c.id, c.slug, c.name, COUNT(p.id) AS product_count
     FROM danhmuc c
     LEFT JOIN sanpham p ON p.category_id = c.id
     GROUP BY c.id, c.slug, c.name
     ORDER BY c.sort_order ASC'
)->fetchAll();

$totalAllCount = (int)$pdo->query('SELECT COUNT(*) FROM sanpham')->fetchColumn();

// Build filtered product query
$where = [];
$params = [];
$activeCategoryName = 'Tất cả sản phẩm';

if ($activeCat !== '' && $activeCat !== 'all') {
    $where[] = 'c.slug = :cat';
    $params[':cat'] = $activeCat;
    foreach ($categories as $catRow) {
        if ($catRow['slug'] === $activeCat) {
            $activeCategoryName = $catRow['name'];
            break;
        }
    }
}

if ($searchQuery !== '') {
    $where[] = '(p.name LIKE :q_name OR p.brand LIKE :q_brand)';
    $params[':q_name'] = '%' . $searchQuery . '%';
    $params[':q_brand'] = '%' . $searchQuery . '%';
}

$orderSql = match ($sort) {
    'price-asc'  => 'p.price ASC, p.id ASC',
    'price-desc' => 'p.price DESC, p.id ASC',
    default      => 'p.is_featured DESC, p.id ASC',
};

$sql = 'SELECT p.*, c.slug AS category_slug, c.name AS category_name
        FROM sanpham p
        INNER JOIN danhmuc c ON c.id = p.category_id';
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY ' . $orderSql;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$summary = calculate_basket_summary($pdo);
$rawBasket = get_raw_basket();

$pageTitle = 'FreshMart — Danh mục sản phẩm';
$activeNav = 'catalog';
$basketCount = $summary['total_count'];

require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/header.php';
?>
    <!-- Main Catalog Content -->
    <main class="flex-1 max-w-[1280px] w-full mx-auto px-page-margin py-gutter-lg grid grid-cols-1 lg:grid-cols-12 gap-gutter-lg items-start">
      <!-- Filter Sidebar -->
      <aside class="order-2 lg:order-1 lg:col-span-3 bg-surface-container-lowest border border-outline-variant rounded-md p-gutter-md flex flex-col gap-gutter-lg">
        <div class="flex items-center justify-between">
          <h2 class="font-body text-title-lg text-on-surface">Lọc theo gian hàng</h2>
          <a href="catalog.php" class="text-primary hover:underline">
            <span class="font-body text-label-md">Đặt lại</span>
          </a>
        </div>

        <div class="flex flex-col gap-gutter-sm">
          <span class="font-body text-label-md text-on-surface-variant uppercase tracking-wide">Danh mục</span>
          <div class="flex flex-col gap-gutter-xs">
            <a href="catalog.php?cat=all<?= $searchQuery !== '' ? '&amp;q=' . urlencode($searchQuery) : '' ?>&amp;sort=<?= urlencode($sort) ?>"
               class="text-left px-gutter-sm py-gutter-xs rounded hover:bg-surface-container-low <?= $activeCat === 'all' ? 'bg-surface-variant/50 text-primary font-semibold' : 'text-on-surface' ?>">
              <span class="font-body text-body-md">Tất cả sản phẩm (<?= $totalAllCount ?>)</span>
            </a>
            <?php foreach ($categories as $cat): ?>
              <a href="catalog.php?cat=<?= urlencode($cat['slug']) ?><?= $searchQuery !== '' ? '&amp;q=' . urlencode($searchQuery) : '' ?>&amp;sort=<?= urlencode($sort) ?>"
                 class="text-left px-gutter-sm py-gutter-xs rounded hover:bg-surface-container-low <?= $activeCat === $cat['slug'] ? 'bg-surface-variant/50 text-primary font-semibold' : 'text-on-surface' ?>">
                <span class="font-body text-body-md"><?= h($cat['name']) ?> (<?= (int)$cat['product_count'] ?>)</span>
              </a>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Mini Quick-Add Basket Summary -->
        <div class="pt-gutter-md border-t border-outline-variant flex flex-col gap-gutter-sm">
          <div class="flex items-center justify-between">
            <span class="font-body text-title-md text-on-surface">Giỏ hàng nhanh</span>
            <span id="sidebar-basket-count" class="font-body text-label-md text-primary tabular-nums">
              <?= $summary['total_count'] ?> sản phẩm
            </span>
          </div>
          <p id="sidebar-basket-total" class="font-headline text-headline-sm text-primary tabular-nums">
            <?= format_money($summary['subtotal']) ?>
          </p>
          <a href="basket.php" class="w-full inline-flex items-center justify-center gap-gutter-xs bg-primary text-on-primary hover:bg-primary-container px-gutter-md py-gutter-sm rounded font-body transition-colors duration-state-change">
            <span class="font-body text-label-lg">Xem giỏ hàng</span>
          </a>
        </div>
      </aside>

      <!-- Product Grid Area -->
      <section class="order-1 lg:order-2 lg:col-span-9 flex flex-col gap-gutter-md">
        <div class="bg-surface-container-lowest border border-outline-variant rounded-md px-gutter-md py-gutter-sm flex flex-wrap items-center justify-between gap-gutter-md">
          <div class="flex items-center gap-gutter-sm">
            <h1 class="font-headline text-headline-md text-on-surface"><?= h($activeCategoryName) ?></h1>
            <span class="font-body text-body-md text-on-surface-variant">
              (<?= count($products) ?> sản phẩm)
            </span>
          </div>
          <form method="get" action="catalog.php" class="flex items-center gap-gutter-sm">
            <input type="hidden" name="cat" value="<?= h($activeCat) ?>">
            <?php if ($searchQuery !== ''): ?>
              <input type="hidden" name="q" value="<?= h($searchQuery) ?>">
            <?php endif; ?>
            <label for="sort-select" class="font-body text-label-md text-on-surface-variant">Sắp xếp</label>
            <select id="sort-select" name="sort" onchange="this.form.submit()" class="border border-outline-variant rounded bg-surface-container-lowest px-gutter-sm py-gutter-xs font-body text-body-md text-on-surface focus:ring-primary focus:border-primary">
              <option value="featured" <?= $sort === 'featured' ? 'selected' : '' ?>>Nổi bật</option>
              <option value="price-asc" <?= $sort === 'price-asc' ? 'selected' : '' ?>>Giá: Thấp đến Cao</option>
              <option value="price-desc" <?= $sort === 'price-desc' ? 'selected' : '' ?>>Giá: Cao đến Thấp</option>
            </select>
          </form>
        </div>

        <?php if (empty($products)): ?>
          <div class="bg-surface-container-lowest border border-outline-variant rounded-md p-gutter-xl flex flex-col items-center text-center gap-gutter-sm">
            <span class="material-symbols-outlined text-on-surface-variant text-[40px]" aria-hidden="true">search_off</span>
            <h2 class="font-headline text-headline-sm text-on-surface">Không tìm thấy sản phẩm phù hợp</h2>
            <p class="font-body text-body-md text-on-surface-variant">Thử xóa từ khóa tìm kiếm hoặc chọn danh mục khác.</p>
            <a href="catalog.php" class="inline-flex items-center justify-center bg-primary text-on-primary hover:bg-primary-container px-gutter-lg py-gutter-sm rounded font-body">
              <span class="font-body text-label-lg">Xem tất cả sản phẩm</span>
            </a>
          </div>
        <?php else: ?>
          <div id="catalog-grid" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-gutter-md items-stretch">
            <?php foreach ($products as $product): ?>
              <?= render_product_card(
                  $product,
                  (int)($rawBasket[$product['slug']] ?? 0),
                  'bg-primary text-on-primary hover:bg-primary-container'
              ) ?>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    </main>

    <script>
      document.body.dataset.cardBtnClass = 'bg-primary text-on-primary hover:bg-primary-container';
    </script>
    <script src="assets/js/basket.js"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
