<?php
declare(strict_types=1);

/**
 * Render a WinMart-style product card with Add-to-Basket or quantity stepper.
 */
function render_product_card(array $product, int $qty, string $buttonBg = 'bg-primary text-on-primary hover:bg-primary-container'): string
{
    $slug = h($product['slug']);
    $name = h($product['name']);
    $brand = h($product['brand']);
    $unit = h($product['unit']);
    $img = h($product['image_url']);
    $badge = $product['badge'] !== null ? h($product['badge']) : '';
    $badgeCls = ($product['badge_type'] ?? 'success') === 'success'
        ? 'bg-secondary-container text-on-secondary-container'
        : 'bg-tertiary text-on-tertiary';

    $priceHtml = '<span class="font-body text-title-lg text-primary tabular-nums">' . format_money((float)$product['price']) . '</span>';
    if ($product['old_price'] !== null) {
        $priceHtml .= '<span class="font-body text-body-md text-on-surface-variant line-through tabular-nums">' . format_money((float)$product['old_price']) . '</span>';
    }

    $badgeHtml = $badge !== ''
        ? '<span class="absolute top-2 left-2 inline-flex items-center px-gutter-sm py-gutter-xs rounded-full ' . $badgeCls . '"><span class="font-body text-label-md">' . $badge . '</span></span>'
        : '';

    if ($qty <= 0) {
        $actionHtml = '<button type="button" onclick="basketUpdate(\'' . $slug . '\', 1)" class="w-full inline-flex items-center justify-center gap-gutter-xs ' . $buttonBg . ' px-gutter-md py-gutter-sm rounded font-body transition-colors duration-state-change">'
            . '<span class="material-symbols-outlined text-[18px]" aria-hidden="true">add_shopping_cart</span>'
            . '<span class="font-body text-label-lg">Thêm vào giỏ</span>'
            . '</button>';
    } else {
        $actionHtml = '<div role="group" aria-label="Số lượng cho ' . $name . '" class="w-full flex items-center justify-between border border-primary rounded bg-surface-container-lowest overflow-hidden">'
            . '<button type="button" onclick="basketUpdate(\'' . $slug . '\', -1)" aria-label="Giảm số lượng" class="w-10 h-9 inline-flex items-center justify-center text-primary hover:bg-surface-variant/40"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">remove</span></button>'
            . '<span class="font-body text-label-lg text-on-surface tabular-nums">' . $qty . ' trong giỏ</span>'
            . '<button type="button" onclick="basketUpdate(\'' . $slug . '\', 1)" aria-label="Tăng số lượng" class="w-10 h-9 inline-flex items-center justify-center text-primary hover:bg-surface-variant/40"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span></button>'
            . '</div>';
    }

    return <<<HTML
<article data-product-slug="{$slug}" class="h-full bg-surface-container-lowest border border-outline-variant rounded-md p-gutter-md flex flex-col justify-between gap-gutter-sm hover:border-primary transition-colors duration-state-change">
  <div class="flex flex-col gap-gutter-sm">
    <div class="relative aspect-square rounded bg-surface-container-lowest overflow-hidden border border-outline-variant/50">
      <img src="{$img}" alt="{$name}" class="w-full h-full object-contain p-gutter-sm" loading="lazy">
      {$badgeHtml}
    </div>
    <header class="flex flex-col gap-gutter-xs">
      <span class="font-body text-label-md text-secondary">{$brand}</span>
      <h3 class="font-body text-title-md text-on-surface">{$name}</h3>
      <p class="font-body text-body-md text-on-surface-variant">{$unit}</p>
    </header>
  </div>
  <div class="flex flex-col gap-gutter-sm">
    <div class="flex items-baseline gap-gutter-sm">{$priceHtml}</div>
    <footer data-product-action="{$slug}">{$actionHtml}</footer>
  </div>
</article>
HTML;
}
