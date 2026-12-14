/**
 * Shared client-side helper that syncs basket actions with api/basket.php.
 */
function formatVnd(amount) {
  return `${Math.round(Number(amount || 0)).toLocaleString('vi-VN')}₫`;
}

async function callBasketApi(payload) {
  const csrfMeta = document.querySelector('meta[name="csrf-token"]');
  const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';
  const res = await fetch('api/basket.php', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-Token': csrfToken,
    },
    body: JSON.stringify(payload),
  });
  const data = await res.json();
  if (!res.ok || !data.ok) {
    throw new Error(data.error || 'Có lỗi xảy ra khi cập nhật giỏ hàng');
  }
  return data.summary;
}

function escapeHtml(str) {
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function renderCardActionHtml(slug, name, qty, btnClass) {
  if (qty <= 0) {
    return `<button type="button" onclick="basketUpdate('${escapeHtml(slug)}', 1)" class="w-full inline-flex items-center justify-center gap-gutter-xs ${btnClass} px-gutter-md py-gutter-sm rounded font-body transition-colors duration-state-change">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add_shopping_cart</span>
      <span class="font-body text-label-lg">Thêm vào giỏ</span>
    </button>`;
  }
  return `<div role="group" aria-label="Số lượng cho ${escapeHtml(name)}" class="w-full flex items-center justify-between border border-primary rounded bg-surface-container-lowest overflow-hidden">
    <button type="button" onclick="basketUpdate('${escapeHtml(slug)}', -1)" aria-label="Giảm số lượng" class="w-10 h-9 inline-flex items-center justify-center text-primary hover:bg-surface-variant/40">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">remove</span>
    </button>
    <span class="font-body text-label-lg text-on-surface tabular-nums">${qty} trong giỏ</span>
    <button type="button" onclick="basketUpdate('${escapeHtml(slug)}', 1)" aria-label="Tăng số lượng" class="w-10 h-9 inline-flex items-center justify-center text-primary hover:bg-surface-variant/40">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
    </button>
  </div>`;
}

function syncSharedUi(summary) {
  const headerCount = document.getElementById('header-basket-count');
  if (headerCount) headerCount.textContent = summary.total_count;

  const sidebarCount = document.getElementById('sidebar-basket-count');
  if (sidebarCount) {
    sidebarCount.textContent = `${summary.total_count} sản phẩm`;
  }

  const sidebarTotal = document.getElementById('sidebar-basket-total');
  if (sidebarTotal) sidebarTotal.textContent = formatVnd(summary.subtotal);

  const qtyMap = {};
  for (const item of summary.items) {
    qtyMap[item.slug] = item.qty;
  }

  const btnClass = document.body.dataset.cardBtnClass || 'bg-primary text-on-primary hover:bg-primary-container';
  document.querySelectorAll('[data-product-action]').forEach((el) => {
    const slug = el.getAttribute('data-product-action');
    const card = el.closest('[data-product-slug]');
    const titleEl = card ? card.querySelector('h3') : null;
    const name = titleEl ? titleEl.textContent : slug;
    el.innerHTML = renderCardActionHtml(slug, name, qtyMap[slug] || 0, btnClass);
  });

  if (typeof window.onBasketUpdated === 'function') {
    window.onBasketUpdated(summary);
  }
}

async function basketUpdate(slug, delta) {
  try {
    const summary = await callBasketApi({ action: 'update', slug, delta });
    syncSharedUi(summary);
  } catch (err) {
    alert(err.message);
  }
}

async function basketClear() {
  try {
    const summary = await callBasketApi({ action: 'clear' });
    syncSharedUi(summary);
  } catch (err) {
    alert(err.message);
  }
}

async function basketDemoFill() {
  try {
    const summary = await callBasketApi({ action: 'demo_fill' });
    syncSharedUi(summary);
  } catch (err) {
    alert(err.message);
  }
}

async function saveVoucher(code, btnEl) {
  try {
    await callBasketApi({ action: 'save_voucher', code });
    if (btnEl) {
      btnEl.textContent = 'Đã lưu';
      btnEl.disabled = true;
      btnEl.classList.add('opacity-80', 'cursor-default');
    }
  } catch (err) {
    alert(err.message);
  }
}
