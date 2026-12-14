<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/basket.php';

$adminUser = require_admin();
$pdo = get_db();

/**
 * Validate product input fields and return normalized data + errors.
 */
function validate_product_input(PDO $pdo, array $input, ?int $editingId = null): array
{
    $errors = [];

    $slug = strtolower(trim((string)($input['slug'] ?? '')));
    $categoryId = (int)($input['category_id'] ?? 0);
    $name = trim((string)($input['name'] ?? ''));
    $brand = trim((string)($input['brand'] ?? ''));
    $unit = trim((string)($input['unit'] ?? ''));
    $priceRaw = trim((string)($input['price'] ?? ''));
    $oldPriceRaw = trim((string)($input['old_price'] ?? ''));
    $badge = trim((string)($input['badge'] ?? ''));
    $badgeType = ($input['badge_type'] ?? 'success') === 'warning' ? 'warning' : 'success';
    $imageUrl = trim((string)($input['image_url'] ?? ''));
    $isFeatured = !empty($input['is_featured']) ? 1 : 0;
    $stockRaw = trim((string)($input['stock_qty'] ?? ''));

    if ($slug === '' || !preg_match('/^[a-z0-9-]+$/', $slug)) {
        $errors[] = 'Slug chỉ được chứa chữ thường (a-z), số (0-9) và dấu gạch ngang (-).';
    }
    if ($name === '') {
        $errors[] = 'Tên sản phẩm không được để trống.';
    }
    if ($brand === '') {
        $errors[] = 'Thương hiệu không được để trống.';
    }
    if ($unit === '') {
        $errors[] = 'Đơn vị tính không được để trống.';
    }

    $catStmt = $pdo->prepare('SELECT id FROM danhmuc WHERE id = ? LIMIT 1');
    $catStmt->execute([$categoryId]);
    if (!$catStmt->fetch()) {
        $errors[] = 'Danh mục sản phẩm không hợp lệ.';
    }

    if ($priceRaw === '' || !is_numeric($priceRaw) || (float)$priceRaw <= 0) {
        $errors[] = 'Giá bán phải là số lớn hơn 0.';
    }
    $oldPrice = null;
    if ($oldPriceRaw !== '') {
        if (!is_numeric($oldPriceRaw) || (float)$oldPriceRaw < 0) {
            $errors[] = 'Giá cũ phải là số không âm.';
        } else {
            $oldPrice = (float)$oldPriceRaw;
        }
    }

    if ($stockRaw === '' || filter_var($stockRaw, FILTER_VALIDATE_INT) === false || (int)$stockRaw < 0) {
        $errors[] = 'Số lượng tồn kho phải là số nguyên >= 0.';
    }

    if (empty($errors)) {
        $dupStmt = $editingId !== null
            ? $pdo->prepare('SELECT id FROM sanpham WHERE slug = ? AND id <> ? LIMIT 1')
            : $pdo->prepare('SELECT id FROM sanpham WHERE slug = ? LIMIT 1');
        $dupStmt->execute($editingId !== null ? [$slug, $editingId] : [$slug]);
        if ($dupStmt->fetch()) {
            $errors[] = "Slug '{$slug}' đã tồn tại trong hệ thống.";
        }
    }

    return [
        'errors' => $errors,
        'data' => [
            'slug' => $slug,
            'category_id' => $categoryId,
            'name' => $name,
            'brand' => $brand,
            'unit' => $unit,
            'price' => (float)($priceRaw !== '' ? $priceRaw : 0),
            'old_price' => $oldPrice,
            'badge' => $badge !== '' ? $badge : null,
            'badge_type' => $badgeType,
            'image_url' => $imageUrl !== '' ? $imageUrl : 'assets/images/promo-coffee.png',
            'is_featured' => $isFeatured,
            'stock_qty' => (int)($stockRaw !== '' ? $stockRaw : 0),
        ],
    ];
}

/**
 * Stream all products as a UTF-8 CSV file (with BOM for Excel compatibility).
 */
function handle_export_csv(PDO $pdo): never
{
    $stmt = $pdo->query(
        'SELECT p.slug, c.slug AS category_slug, p.name, p.brand, p.unit,
                p.price, p.old_price, p.badge, p.badge_type, p.image_url,
                p.is_featured, p.stock_qty
         FROM sanpham p
         INNER JOIN danhmuc c ON c.id = p.category_id
         ORDER BY p.id ASC'
    );
    $rows = $stmt->fetchAll();

    $filename = 'freshmart_products_' . date('Ymd_His') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $out = fopen('php://output', 'wb');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, [
        'slug', 'category_slug', 'name', 'brand', 'unit',
        'price', 'old_price', 'badge', 'badge_type', 'image_url',
        'is_featured', 'stock_qty',
    ]);

    foreach ($rows as $row) {
        fputcsv($out, [
            $row['slug'],
            $row['category_slug'],
            $row['name'],
            $row['brand'],
            $row['unit'],
            $row['price'],
            $row['old_price'] ?? '',
            $row['badge'] ?? '',
            $row['badge_type'],
            $row['image_url'],
            $row['is_featured'],
            $row['stock_qty'],
        ]);
    }
    fclose($out);
    exit;
}

/**
 * Import products from an uploaded UTF-8 CSV file with row-level validation.
 */
function handle_import_csv(PDO $pdo, array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'message' => 'Vui lòng chọn file CSV hợp lệ để tải lên.', 'inserted' => 0, 'failed' => 0, 'row_errors' => []];
    }

    $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
    if ($ext !== 'csv') {
        return ['ok' => false, 'message' => 'Chỉ chấp nhận tệp có phần mở rộng .csv.', 'inserted' => 0, 'failed' => 0, 'row_errors' => []];
    }

    $raw = file_get_contents((string)$file['tmp_name']);
    if ($raw === false || trim($raw) === '') {
        return ['ok' => false, 'message' => 'File CSV đang trống.', 'inserted' => 0, 'failed' => 0, 'row_errors' => []];
    }

    // Strip UTF-8 BOM if present and verify UTF-8 encoding
    $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
    if (!mb_check_encoding($raw, 'UTF-8')) {
        return ['ok' => false, 'message' => 'File CSV phải được mã hóa theo chuẩn UTF-8.', 'inserted' => 0, 'failed' => 0, 'row_errors' => []];
    }

    $stream = fopen('php://memory', 'r+b');
    fwrite($stream, $raw);
    rewind($stream);

    $headers = fgetcsv($stream);
    if (!is_array($headers)) {
        fclose($stream);
        return ['ok' => false, 'message' => 'Không đọc được dòng tiêu đề của file CSV.', 'inserted' => 0, 'failed' => 0, 'row_errors' => []];
    }

    $headers = array_map(static fn($h): string => strtolower(trim((string)$h)), $headers);
    $requiredCols = ['slug', 'category_slug', 'name', 'brand', 'unit', 'price', 'stock_qty'];
    $missingCols = array_diff($requiredCols, $headers);
    if (!empty($missingCols)) {
        fclose($stream);
        return [
            'ok' => false,
            'message' => 'File CSV thiếu cột bắt buộc: ' . implode(', ', $missingCols),
            'inserted' => 0,
            'failed' => 0,
            'row_errors' => [],
        ];
    }

    $categoriesBySlug = [];
    foreach ($pdo->query('SELECT id, slug FROM danhmuc')->fetchAll() as $cat) {
        $categoriesBySlug[$cat['slug']] = (int)$cat['id'];
    }

    $existingSlugs = [];
    foreach ($pdo->query('SELECT slug FROM sanpham')->fetchAll() as $p) {
        $existingSlugs[$p['slug']] = true;
    }

    $insertStmt = $pdo->prepare(
        'INSERT INTO sanpham (slug, category_id, name, brand, unit, price, old_price, badge, badge_type, image_url, is_featured, stock_qty)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );

    $inserted = 0;
    $failed = 0;
    $rowErrors = [];
    $seenInFile = [];
    $lineNum = 1;

    while (($cols = fgetcsv($stream)) !== false) {
        $lineNum++;
        if (count($cols) === 1 && trim((string)$cols[0]) === '') {
            continue;
        }

        $row = [];
        foreach ($headers as $idx => $colName) {
            $row[$colName] = trim((string)($cols[$idx] ?? ''));
        }

        $slug = strtolower($row['slug'] ?? '');
        $catSlug = strtolower($row['category_slug'] ?? '');
        $name = $row['name'] ?? '';
        $brand = $row['brand'] ?? '';
        $unit = $row['unit'] ?? '';
        $priceRaw = $row['price'] ?? '';
        $oldPriceRaw = $row['old_price'] ?? '';
        $badge = $row['badge'] ?? '';
        $badgeType = strtolower($row['badge_type'] ?? 'success');
        $imageUrl = $row['image_url'] ?? '';
        $isFeaturedRaw = $row['is_featured'] ?? '0';
        $stockRaw = $row['stock_qty'] ?? '';

        $reasons = [];
        if ($slug === '' || !preg_match('/^[a-z0-9-]+$/', $slug)) {
            $reasons[] = 'slug không hợp lệ';
        } elseif (isset($seenInFile[$slug])) {
            $reasons[] = "slug '{$slug}' bị trùng trong file CSV";
        } elseif (isset($existingSlugs[$slug])) {
            $reasons[] = "slug '{$slug}' đã tồn tại trong CSDL";
        }

        if ($catSlug === '' || !isset($categoriesBySlug[$catSlug])) {
            $reasons[] = "category_slug '{$catSlug}' không tồn tại";
        }
        if ($name === '') {
            $reasons[] = 'thiếu name';
        }
        if ($brand === '') {
            $reasons[] = 'thiếu brand';
        }
        if ($unit === '') {
            $reasons[] = 'thiếu unit';
        }
        if ($priceRaw === '' || !is_numeric($priceRaw) || (float)$priceRaw <= 0) {
            $reasons[] = 'price phải > 0';
        }
        if ($oldPriceRaw !== '' && (!is_numeric($oldPriceRaw) || (float)$oldPriceRaw < 0)) {
            $reasons[] = 'old_price không hợp lệ';
        }
        if ($stockRaw === '' || filter_var($stockRaw, FILTER_VALIDATE_INT) === false || (int)$stockRaw < 0) {
            $reasons[] = 'stock_qty phải là số nguyên >= 0';
        }
        if (!in_array($badgeType, ['success', 'warning'], true)) {
            $reasons[] = 'badge_type phải là success hoặc warning';
        }
        if (!in_array($isFeaturedRaw, ['0', '1', ''], true)) {
            $reasons[] = 'is_featured phải là 0 hoặc 1';
        }

        if (!empty($reasons)) {
            $failed++;
            $rowErrors[] = "Dòng {$lineNum}: " . implode('; ', $reasons);
            continue;
        }

        $insertStmt->execute([
            $slug,
            $categoriesBySlug[$catSlug],
            $name,
            $brand,
            $unit,
            (float)$priceRaw,
            $oldPriceRaw !== '' ? (float)$oldPriceRaw : null,
            $badge !== '' ? $badge : null,
            $badgeType,
            $imageUrl !== '' ? $imageUrl : 'assets/images/promo-coffee.png',
            $isFeaturedRaw === '1' ? 1 : 0,
            (int)$stockRaw,
        ]);

        $existingSlugs[$slug] = true;
        $seenInFile[$slug] = true;
        $inserted++;
    }

    fclose($stream);

    return [
        'ok' => true,
        'message' => "Hoàn tất nhập CSV: {$inserted} sản phẩm thành công, {$failed} dòng lỗi.",
        'inserted' => $inserted,
        'failed' => $failed,
        'row_errors' => $rowErrors,
    ];
}

// Handle GET CSV Downloads
$getAction = (string)($_GET['action'] ?? '');
if ($getAction === 'export_csv') {
    handle_export_csv($pdo);
}
if ($getAction === 'sample_csv') {
    $samplePath = __DIR__ . '/samples/products_sample.csv';
    if (!is_file($samplePath)) {
        http_response_code(404);
        exit('Không tìm thấy file CSV mẫu.');
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="products_sample.csv"');
    echo "\xEF\xBB\xBF" . file_get_contents($samplePath);
    exit;
}

$formErrors = [];
$importReport = null;
$editingProduct = null;

// Handle POST Actions (Create, Update, Delete, Import CSV)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $postAction = (string)($_POST['action'] ?? '');

    if ($postAction === 'create') {
        $result = validate_product_input($pdo, $_POST, null);
        if (!empty($result['errors'])) {
            $formErrors = $result['errors'];
        } else {
            $d = $result['data'];
            $stmt = $pdo->prepare(
                'INSERT INTO sanpham (slug, category_id, name, brand, unit, price, old_price, badge, badge_type, image_url, is_featured, stock_qty)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $d['slug'], $d['category_id'], $d['name'], $d['brand'], $d['unit'],
                $d['price'], $d['old_price'], $d['badge'], $d['badge_type'],
                $d['image_url'], $d['is_featured'], $d['stock_qty'],
            ]);
            set_flash('success', "Đã thêm sản phẩm '{$d['name']}' thành công.");
            redirect('admin_products.php');
        }
    } elseif ($postAction === 'update') {
        $editId = (int)($_POST['id'] ?? 0);
        $result = validate_product_input($pdo, $_POST, $editId);
        if ($editId <= 0) {
            $formErrors[] = 'ID sản phẩm cần cập nhật không hợp lệ.';
        } elseif (!empty($result['errors'])) {
            $formErrors = $result['errors'];
            $editingProduct = array_merge(['id' => $editId], $result['data']);
        } else {
            $d = $result['data'];
            $stmt = $pdo->prepare(
                'UPDATE sanpham
                 SET slug = ?, category_id = ?, name = ?, brand = ?, unit = ?,
                     price = ?, old_price = ?, badge = ?, badge_type = ?,
                     image_url = ?, is_featured = ?, stock_qty = ?
                 WHERE id = ?'
            );
            $stmt->execute([
                $d['slug'], $d['category_id'], $d['name'], $d['brand'], $d['unit'],
                $d['price'], $d['old_price'], $d['badge'], $d['badge_type'],
                $d['image_url'], $d['is_featured'], $d['stock_qty'], $editId,
            ]);
            set_flash('success', "Đã cập nhật sản phẩm '{$d['name']}'.");
            redirect('admin_products.php');
        }
    } elseif ($postAction === 'delete') {
        $delId = (int)($_POST['id'] ?? 0);
        if ($delId <= 0) {
            set_flash('error', 'ID sản phẩm không hợp lệ.');
            redirect('admin_products.php');
        }
        try {
            $delStmt = $pdo->prepare('DELETE FROM sanpham WHERE id = ?');
            $delStmt->execute([$delId]);
            set_flash('success', 'Đã xóa sản phẩm thành công.');
        } catch (PDOException $e) {
            set_flash('error', 'Không thể xóa sản phẩm này vì đã có trong lịch sử đơn hàng.');
        }
        redirect('admin_products.php');
    } elseif ($postAction === 'import_csv') {
        $importReport = handle_import_csv($pdo, $_FILES['csv_file'] ?? []);
    }
}

// Load editing record if ?edit=<id>
if ($editingProduct === null && isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    if ($editId > 0) {
        $stmt = $pdo->prepare('SELECT * FROM sanpham WHERE id = ? LIMIT 1');
        $stmt->execute([$editId]);
        $editingProduct = $stmt->fetch() ?: null;
    }
}

$categories = $pdo->query('SELECT id, slug, name FROM danhmuc ORDER BY sort_order ASC')->fetchAll();

// Search & Filter for Admin Product Table
$searchQ = trim((string)($_GET['q'] ?? ''));
$filterCat = trim((string)($_GET['cat'] ?? 'all'));
$where = [];
$params = [];
if ($filterCat !== '' && $filterCat !== 'all') {
    $where[] = 'c.slug = :cat';
    $params[':cat'] = $filterCat;
}
if ($searchQ !== '') {
    $where[] = '(p.name LIKE :q1 OR p.brand LIKE :q2 OR p.slug LIKE :q3)';
    $params[':q1'] = '%' . $searchQ . '%';
    $params[':q2'] = '%' . $searchQ . '%';
    $params[':q3'] = '%' . $searchQ . '%';
}

$sql = 'SELECT p.*, c.name AS category_name, c.slug AS category_slug
        FROM sanpham p
        INNER JOIN danhmuc c ON c.id = p.category_id';
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY p.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$summary = calculate_basket_summary($pdo);
$pageTitle = 'Quản lý sản phẩm — FreshMart Admin';
$activeNav = 'admin';
$basketCount = $summary['total_count'];

require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/header.php';
?>
    <main class="flex-1 max-w-[1280px] w-full mx-auto px-page-margin py-gutter-lg flex flex-col gap-gutter-lg">
      <div class="flex flex-wrap items-center justify-between gap-gutter-md">
        <div>
          <h1 class="font-headline text-headline-lg text-on-surface">Quản lý sản phẩm (Admin)</h1>
          <p class="font-body text-body-md text-on-surface-variant">
            Đăng nhập với quyền Quản trị viên: <strong><?= h($adminUser['full_name']) ?></strong>
          </p>
        </div>
        <div class="flex flex-wrap items-center gap-gutter-sm">
          <a href="admin_products.php?action=sample_csv" class="inline-flex items-center gap-gutter-xs border border-outline-variant bg-surface-container-lowest hover:bg-surface-container-low text-on-surface px-gutter-md py-gutter-sm rounded font-body text-label-lg">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">description</span>
            <span>Tải CSV mẫu</span>
          </a>
          <a href="admin_products.php?action=export_csv" class="inline-flex items-center gap-gutter-xs bg-secondary text-on-secondary hover:bg-secondary/90 px-gutter-md py-gutter-sm rounded font-body text-label-lg">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">download</span>
            <span>Xuất CSV (UTF-8)</span>
          </a>
        </div>
      </div>

      <?php if (!empty($formErrors)): ?>
        <div class="bg-error-container text-on-error-container border border-error/30 rounded-md p-gutter-md">
          <p class="font-body text-title-md mb-1">Vui lòng kiểm tra lại dữ liệu:</p>
          <ul class="list-disc list-inside font-body text-body-md space-y-0.5">
            <?php foreach ($formErrors as $err): ?>
              <li><?= h($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <?php if ($importReport !== null): ?>
        <div class="border rounded-md p-gutter-md <?= $importReport['ok'] && $importReport['failed'] === 0 ? 'bg-surface-variant/60 border-primary/30 text-on-surface' : 'bg-error-container/50 border-error/30 text-on-surface' ?>">
          <p class="font-body text-title-md"><?= h($importReport['message']) ?></p>
          <?php if (!empty($importReport['row_errors'])): ?>
            <ul class="mt-2 list-disc list-inside font-body text-body-md text-error space-y-0.5 max-h-48 overflow-y-auto">
              <?php foreach ($importReport['row_errors'] as $rErr): ?>
                <li><?= h($rErr) ?></li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-lg items-start">
        <!-- Left: Create / Edit Product Form & CSV Import -->
        <section class="lg:col-span-4 flex flex-col gap-gutter-lg">
          <div class="bg-surface-container-lowest border border-outline-variant rounded-md p-gutter-lg flex flex-col gap-gutter-md">
            <div class="flex items-center justify-between">
              <h2 class="font-headline text-headline-sm text-on-surface">
                <?= $editingProduct ? 'Cập nhật sản phẩm' : 'Thêm sản phẩm mới' ?>
              </h2>
              <?php if ($editingProduct): ?>
                <a href="admin_products.php" class="text-primary hover:underline font-body text-label-md">Hủy sửa</a>
              <?php endif; ?>
            </div>

            <form method="post" action="admin_products.php" class="flex flex-col gap-gutter-sm">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="<?= $editingProduct ? 'update' : 'create' ?>">
              <?php if ($editingProduct): ?>
                <input type="hidden" name="id" value="<?= (int)$editingProduct['id'] ?>">
              <?php endif; ?>

              <div>
                <label for="prod-slug" class="block font-body text-label-md text-on-surface-variant mb-1">Mã định danh (Slug) *</label>
                <input id="prod-slug" name="slug" type="text" required value="<?= h($editingProduct['slug'] ?? ($_POST['slug'] ?? '')) ?>" placeholder="vd: cam-sanh-ninh-thuan" class="w-full rounded border border-outline-variant bg-surface-container-lowest px-gutter-sm py-gutter-xs font-body text-body-md">
              </div>

              <div>
                <label for="prod-cat" class="block font-body text-label-md text-on-surface-variant mb-1">Danh mục *</label>
                <select id="prod-cat" name="category_id" required class="w-full rounded border border-outline-variant bg-surface-container-lowest px-gutter-sm py-gutter-xs font-body text-body-md">
                  <?php $selectedCatId = (int)($editingProduct['category_id'] ?? ($_POST['category_id'] ?? 0)); ?>
                  <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int)$cat['id'] ?>" <?= $selectedCatId === (int)$cat['id'] ? 'selected' : '' ?>>
                      <?= h($cat['name']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div>
                <label for="prod-name" class="block font-body text-label-md text-on-surface-variant mb-1">Tên sản phẩm *</label>
                <input id="prod-name" name="name" type="text" required value="<?= h($editingProduct['name'] ?? ($_POST['name'] ?? '')) ?>" class="w-full rounded border border-outline-variant bg-surface-container-lowest px-gutter-sm py-gutter-xs font-body text-body-md">
              </div>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-gutter-sm">
                <div>
                  <label for="prod-brand" class="block font-body text-label-md text-on-surface-variant mb-1">Thương hiệu *</label>
                  <input id="prod-brand" name="brand" type="text" required value="<?= h($editingProduct['brand'] ?? ($_POST['brand'] ?? '')) ?>" class="w-full rounded border border-outline-variant bg-surface-container-lowest px-gutter-sm py-gutter-xs font-body text-body-md">
                </div>
                <div>
                  <label for="prod-unit" class="block font-body text-label-md text-on-surface-variant mb-1">Đơn vị tính *</label>
                  <input id="prod-unit" name="unit" type="text" required value="<?= h($editingProduct['unit'] ?? ($_POST['unit'] ?? '')) ?>" placeholder="Gói 250g" class="w-full rounded border border-outline-variant bg-surface-container-lowest px-gutter-sm py-gutter-xs font-body text-body-md">
                </div>
              </div>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-gutter-sm">
                <div>
                  <label for="prod-price" class="block font-body text-label-md text-on-surface-variant mb-1">Giá bán (₫) *</label>
                  <input id="prod-price" name="price" type="number" min="1" step="1" required value="<?= h((string)($editingProduct['price'] ?? ($_POST['price'] ?? ''))) ?>" class="w-full rounded border border-outline-variant bg-surface-container-lowest px-gutter-sm py-gutter-xs font-body text-body-md">
                </div>
                <div>
                  <label for="prod-old-price" class="block font-body text-label-md text-on-surface-variant mb-1">Giá cũ (₫)</label>
                  <input id="prod-old-price" name="old_price" type="number" min="0" step="1" value="<?= h((string)($editingProduct['old_price'] ?? ($_POST['old_price'] ?? ''))) ?>" class="w-full rounded border border-outline-variant bg-surface-container-lowest px-gutter-sm py-gutter-xs font-body text-body-md">
                </div>
              </div>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-gutter-sm">
                <div>
                  <label for="prod-stock" class="block font-body text-label-md text-on-surface-variant mb-1">Tồn kho *</label>
                  <input id="prod-stock" name="stock_qty" type="number" min="0" step="1" required value="<?= h((string)($editingProduct['stock_qty'] ?? ($_POST['stock_qty'] ?? '100'))) ?>" class="w-full rounded border border-outline-variant bg-surface-container-lowest px-gutter-sm py-gutter-xs font-body text-body-md">
                </div>
                <div>
                  <label for="prod-badge-type" class="block font-body text-label-md text-on-surface-variant mb-1">Kiểu nhãn</label>
                  <?php $bType = $editingProduct['badge_type'] ?? ($_POST['badge_type'] ?? 'success'); ?>
                  <select id="prod-badge-type" name="badge_type" class="w-full rounded border border-outline-variant bg-surface-container-lowest px-gutter-sm py-gutter-xs font-body text-body-md">
                    <option value="success" <?= $bType === 'success' ? 'selected' : '' ?>>Success (Cam/Xanh)</option>
                    <option value="warning" <?= $bType === 'warning' ? 'selected' : '' ?>>Warning (Giảm giá)</option>
                  </select>
                </div>
              </div>

              <div>
                <label for="prod-badge" class="block font-body text-label-md text-on-surface-variant mb-1">Nhãn hiển thị (Badge)</label>
                <input id="prod-badge" name="badge" type="text" value="<?= h($editingProduct['badge'] ?? ($_POST['badge'] ?? '')) ?>" placeholder="vd: Tươi hôm nay hoặc -15%" class="w-full rounded border border-outline-variant bg-surface-container-lowest px-gutter-sm py-gutter-xs font-body text-body-md">
              </div>

              <div>
                <label for="prod-image" class="block font-body text-label-md text-on-surface-variant mb-1">URL hình ảnh</label>
                <input id="prod-image" name="image_url" type="text" value="<?= h($editingProduct['image_url'] ?? ($_POST['image_url'] ?? '')) ?>" placeholder="assets/images/promo-coffee.png" class="w-full rounded border border-outline-variant bg-surface-container-lowest px-gutter-sm py-gutter-xs font-body text-body-md">
              </div>

              <label class="inline-flex items-center gap-gutter-sm cursor-pointer pt-1">
                <input type="checkbox" name="is_featured" value="1" <?= !empty($editingProduct['is_featured']) ? 'checked' : '' ?> class="rounded border-outline-variant text-primary focus:ring-primary">
                <span class="font-body text-body-md text-on-surface">Hiển thị nổi bật trên Trang chủ</span>
              </label>

              <button type="submit" class="mt-2 w-full inline-flex items-center justify-center bg-primary text-on-primary hover:bg-primary-container px-gutter-md py-gutter-sm rounded font-body text-label-lg">
                <?= $editingProduct ? 'Lưu thay đổi' : 'Thêm sản phẩm' ?>
              </button>
            </form>
          </div>

          <!-- Import CSV Card -->
          <div class="bg-surface-container-lowest border border-outline-variant rounded-md p-gutter-lg flex flex-col gap-gutter-sm">
            <h2 class="font-headline text-headline-sm text-on-surface">Nhập sản phẩm từ CSV (UTF-8)</h2>
            <p class="font-body text-body-md text-on-surface-variant">
              Hỗ trợ file CSV chuẩn UTF-8. Hệ thống sẽ kiểm tra từng dòng và báo lỗi trùng slug hoặc sai định dạng.
            </p>
            <form method="post" action="admin_products.php" enctype="multipart/form-data" class="flex flex-col gap-gutter-sm">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="import_csv">
              <div>
                <label for="csv-file" class="block font-body text-label-md text-on-surface-variant mb-1">Chọn tệp CSV *</label>
                <input id="csv-file" name="csv_file" type="file" accept=".csv,text/csv" required class="w-full text-body-md text-on-surface file:mr-3 file:py-1.5 file:px-3 file:rounded file:border-0 file:bg-surface-variant file:text-on-surface file:font-body file:text-label-md">
              </div>
              <button type="submit" class="w-full inline-flex items-center justify-center gap-gutter-xs bg-primary-container text-on-primary hover:bg-primary px-gutter-md py-gutter-sm rounded font-body text-label-lg">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">upload_file</span>
                <span>Tải lên &amp; Nhập CSV</span>
              </button>
            </form>
          </div>
        </section>

        <!-- Right: Product Table with Search & Delete Confirmation -->
        <section class="lg:col-span-8 bg-surface-container-lowest border border-outline-variant rounded-md p-gutter-lg flex flex-col gap-gutter-md">
          <form method="get" action="admin_products.php" class="flex flex-wrap items-center gap-gutter-sm">
            <div class="flex-1 min-w-[200px]">
              <label for="admin-search" class="sr-only">Tìm kiếm sản phẩm</label>
              <input id="admin-search" name="q" type="search" value="<?= h($searchQ) ?>" placeholder="Tìm theo tên, thương hiệu hoặc slug..." class="w-full rounded border border-outline-variant bg-surface-container-lowest px-gutter-sm py-gutter-xs font-body text-body-md">
            </div>
            <div>
              <label for="admin-cat-filter" class="sr-only">Lọc theo danh mục</label>
              <select id="admin-cat-filter" name="cat" class="rounded border border-outline-variant bg-surface-container-lowest px-gutter-sm py-gutter-xs font-body text-body-md">
                <option value="all">Tất cả danh mục</option>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= h($cat['slug']) ?>" <?= $filterCat === $cat['slug'] ? 'selected' : '' ?>>
                    <?= h($cat['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <button type="submit" class="bg-primary text-on-primary hover:bg-primary-container px-gutter-md py-gutter-xs rounded font-body text-label-lg">Lọc</button>
            <?php if ($searchQ !== '' || $filterCat !== 'all'): ?>
              <a href="admin_products.php" class="text-primary hover:underline font-body text-label-md px-2">Đặt lại</a>
            <?php endif; ?>
          </form>

          <!-- Điện thoại: hiển thị dạng thẻ cho dễ đọc -->
          <div class="md:hidden flex flex-col divide-y divide-outline-variant/50">
            <?php if (empty($products)): ?>
              <p class="py-8 text-center text-on-surface-variant font-body text-body-md">Không tìm thấy sản phẩm nào.</p>
            <?php else: ?>
              <?php foreach ($products as $p): ?>
                <div class="py-gutter-sm flex flex-col gap-gutter-sm">
                  <div class="flex items-center gap-gutter-sm">
                    <img src="<?= h($p['image_url']) ?>" alt="<?= h($p['name']) ?>" class="w-12 h-12 rounded border border-outline-variant object-contain shrink-0 bg-surface-container-lowest">
                    <div class="min-w-0">
                      <p class="font-semibold text-on-surface font-body text-body-md"><?= h($p['name']) ?></p>
                      <p class="text-label-md text-on-surface-variant"><?= h($p['slug']) ?> · <?= h($p['brand']) ?></p>
                    </div>
                  </div>
                  <div class="flex items-center justify-between gap-gutter-sm font-body text-body-md">
                    <span class="text-on-surface-variant"><?= h($p['category_name']) ?></span>
                    <span class="tabular-nums text-on-surface-variant">Tồn kho: <strong class="text-on-surface"><?= (int)$p['stock_qty'] ?></strong></span>
                  </div>
                  <div class="flex items-center justify-between gap-gutter-sm">
                    <span class="font-semibold tabular-nums text-primary font-body text-body-md"><?= format_money((float)$p['price']) ?></span>
                    <div class="flex items-center gap-gutter-sm">
                      <a href="admin_products.php?edit=<?= (int)$p['id'] ?>" class="inline-flex items-center justify-center min-h-[44px] px-gutter-md rounded border border-primary text-primary hover:bg-surface-variant/40 text-label-md">
                        Sửa
                      </a>
                      <form method="post" action="admin_products.php" onsubmit="return confirm('Bạn có chắc chắn muốn xóa sản phẩm \'<?= h(addslashes($p['name'])) ?>\' không?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                        <button type="submit" class="inline-flex items-center justify-center min-h-[44px] px-gutter-md rounded border border-error text-error hover:bg-error-container/50 text-label-md">
                          Xóa
                        </button>
                      </form>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>

          <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left border-collapse">
              <thead>
                <tr class="border-b border-outline-variant text-on-surface-variant font-body text-label-md">
                  <th class="py-2 pr-3">Sản phẩm</th>
                  <th class="py-2 px-3">Danh mục</th>
                  <th class="py-2 px-3 text-right">Giá bán</th>
                  <th class="py-2 px-3 text-right">Tồn kho</th>
                  <th class="py-2 pl-3 text-right">Thao tác</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-outline-variant/50 font-body text-body-md">
                <?php if (empty($products)): ?>
                  <tr>
                    <td colspan="5" class="py-8 text-center text-on-surface-variant">Không tìm thấy sản phẩm nào.</td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($products as $p): ?>
                    <tr class="hover:bg-surface-container-low/50">
                      <td class="py-3 pr-3">
                        <div class="flex items-center gap-gutter-sm">
                          <img src="<?= h($p['image_url']) ?>" alt="<?= h($p['name']) ?>" class="w-10 h-10 rounded border border-outline-variant object-contain shrink-0 bg-surface-container-lowest">
                          <div>
                            <p class="font-semibold text-on-surface"><?= h($p['name']) ?></p>
                            <p class="text-label-md text-on-surface-variant"><?= h($p['slug']) ?> · <?= h($p['brand']) ?></p>
                          </div>
                        </div>
                      </td>
                      <td class="py-3 px-3 text-on-surface-variant"><?= h($p['category_name']) ?></td>
                      <td class="py-3 px-3 text-right tabular-nums text-primary font-semibold"><?= format_money((float)$p['price']) ?></td>
                      <td class="py-3 px-3 text-right tabular-nums"><?= (int)$p['stock_qty'] ?></td>
                      <td class="py-3 pl-3 text-right whitespace-nowrap">
                        <a href="admin_products.php?edit=<?= (int)$p['id'] ?>" class="inline-flex items-center px-2.5 py-1 rounded border border-primary text-primary hover:bg-surface-variant/40 text-label-md mr-1">
                          Sửa
                        </a>
                        <form method="post" action="admin_products.php" class="inline" onsubmit="return confirm('Bạn có chắc chắn muốn xóa sản phẩm \'<?= h(addslashes($p['name'])) ?>\' không?');">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="delete">
                          <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                          <button type="submit" class="inline-flex items-center px-2.5 py-1 rounded border border-error text-error hover:bg-error-container/50 text-label-md">
                            Xóa
                          </button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </section>
      </div>
    </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
