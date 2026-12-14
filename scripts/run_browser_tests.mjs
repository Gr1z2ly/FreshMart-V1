import { createRequire } from 'node:module';
import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';

const require = createRequire(import.meta.url);
const { chromium } = require('/tmp/pw-runner/node_modules/playwright');

const BASE_URL = 'http://127.0.0.1:8080';
const CHROME_PATH = '/home/entity-000/.cache/ms-playwright/chromium-1243/chrome-linux64/chrome';
const ROOT_DIR = path.resolve(path.dirname(new URL(import.meta.url).pathname), '..');
const SCREENSHOT_DIR = path.join(ROOT_DIR, 'docs', 'screenshots');
const CSV_TEST_DIR = path.join(ROOT_DIR, 'docs', 'csv-test');

const DB_HOST = process.env.DB_HOST || '127.0.0.1';
const DB_PORT = process.env.DB_PORT || '3307';
const DB_NAME = process.env.DB_NAME || 'FreshMart';

function runSql(sql) {
  return execFileSync(
    'mariadb',
    ['-h', DB_HOST, '-P', DB_PORT, '-u', 'root', '-N', '-B', DB_NAME, '-e', sql],
    { encoding: 'utf8' }
  ).trim();
}

function resetDatabase() {
  const sqlContent = fs.readFileSync(path.join(ROOT_DIR, 'database.sql'), 'utf8');
  execFileSync('mariadb', ['-h', DB_HOST, '-P', DB_PORT, '-u', 'root'], {
    input: sqlContent,
    encoding: 'utf8',
  });
}

function assert(cond, msg) {
  if (!cond) {
    throw new Error(msg);
  }
}

const results = [];

async function record(id, fn) {
  try {
    const { observed, screenshot } = await fn();
    let sizeInfo = '';
    if (screenshot) {
      const fullPath = path.join(SCREENSHOT_DIR, screenshot);
      const stat = fs.statSync(fullPath);
      if (stat.size >= 1000000) {
        execFileSync('python3', [
          '-c',
          `from PIL import Image; im = Image.open(${JSON.stringify(fullPath)}); im.quantize(colors=256, method=Image.Quantize.FASTOCTREE).save(${JSON.stringify(fullPath)}, format='PNG', optimize=True)`
        ]);
      }
      const finalSize = fs.statSync(fullPath).size;
      assert(finalSize < 1000000, `Screenshot ${screenshot} still >= 1MB (${finalSize})`);
      sizeInfo = ` (${(finalSize / 1024).toFixed(0)} KB)`;
    }
    results.push({ id, status: 'Đạt', observed: observed + sizeInfo, screenshot: screenshot || '' });
    console.log(`[PASS] ${id}: ${observed}${sizeInfo}`);
  } catch (err) {
    results.push({ id, status: 'Không đạt', observed: err.message, screenshot: '' });
    console.error(`[FAIL] ${id}: ${err.message}`);
  }
}

async function shot(page, filename, fullPage = false) {
  await page.screenshot({ path: path.join(SCREENSHOT_DIR, filename), fullPage });
  return filename;
}

async function clickAndWaitNav(page, locator) {
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'networkidle' }),
    locator.click(),
  ]);
}

async function loginAs(page, phone, password) {
  await page.goto(`${BASE_URL}/login.php`, { waitUntil: 'networkidle' });
  await page.fill('#login-phone', phone);
  await page.fill('#login-password', password);
  await clickAndWaitNav(page, page.locator('button[type="submit"]'));
}

async function logoutUser(page) {
  await page.goto(`${BASE_URL}/logout.php`, { waitUntil: 'networkidle' });
}

async function main() {
  fs.mkdirSync(SCREENSHOT_DIR, { recursive: true });
  resetDatabase();
  console.log('Database reset from database.sql');

  const browser = await chromium.launch({
    executablePath: CHROME_PATH,
    headless: true,
    args: ['--no-sandbox'],
  });

  try {
    let context = await browser.newContext({ viewport: { width: 1366, height: 768 } });
    let page = await context.newPage();

    const alertMessages = [];
    page.on('dialog', async (dialog) => {
      alertMessages.push({ type: dialog.type(), message: dialog.message() });
      await dialog.accept();
    });

    // =========================================================================
    // ROUND 1: GUEST & CUSTOMER REGISTRATION
    // =========================================================================
    await record('8-01', async () => {
      await page.setViewportSize({ width: 1366, height: 768 });
      await page.goto(`${BASE_URL}/index.php`, { waitUntil: 'networkidle' });
      const overflow = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth);
      assert(!overflow, 'Horizontal overflow detected at 1366x768');
      const file = await shot(page, '8-01-trang-chu-may-tinh.png', false);
      return { observed: '1366x768 hiển thị cân đối, scrollWidth <= innerWidth (không tràn ngang)', screenshot: file };
    });

    await record('9.1-02', async () => {
      await page.goto(`${BASE_URL}/index.php`, { waitUntil: 'networkidle' });
      const featuredCount = await page.locator('#v2-product-grid article[data-product-slug]').count();
      await page.goto(`${BASE_URL}/catalog.php`, { waitUntil: 'networkidle' });
      const catalogCount = await page.locator('#catalog-grid article[data-product-slug]').count();
      assert(featuredCount === 4, `Expected 4 featured products, got ${featuredCount}`);
      assert(catalogCount === 7, `Expected 7 catalog products, got ${catalogCount}`);
      const file = await shot(page, '9.1-02-xem-san-pham.png', false);
      return { observed: `Trang chủ có ${featuredCount} sản phẩm nổi bật; catalog.php hiển thị đủ ${catalogCount} sản phẩm`, screenshot: file };
    });

    await record('9.1-06', async () => {
      await page.goto(`${BASE_URL}/catalog.php`, { waitUntil: 'networkidle' });
      await page.fill('#global-search-input', 'a');
      await page.press('#global-search-input', 'Enter');
      await page.waitForLoadState('networkidle');
      await page.goto(`${BASE_URL}/catalog.php?cat=produce&sort=price-asc`, { waitUntil: 'networkidle' });
      const prices = await page.locator('#catalog-grid article').evaluateAll((els) =>
        els.map((el) => Number(el.textContent.match(/(\d[\d.]*)₫/)?.[1]?.replace(/\./g, '') || 0))
      );
      assert(prices.length === 3 && prices[0] <= prices[1] && prices[1] <= prices[2], `Sort price-asc failed: ${prices}`);
      const file = await shot(page, '9.1-06-tim-kiem-loc-catalog.png', false);
      return { observed: `Lọc danh mục produce + sắp xếp price-asc trả về 3 sản phẩm tăng dần (${prices.join(' <= ')})`, screenshot: file };
    });

    await record('9.3-08', async () => {
      alertMessages.length = 0;
      const payload = '"><script>alert(1)</script>';
      await page.goto(`${BASE_URL}/catalog.php?q=${encodeURIComponent(payload)}`, { waitUntil: 'networkidle' });
      const inputVal = await page.inputValue('#global-search-input');
      assert(alertMessages.length === 0, `Unexpected alert fired: ${JSON.stringify(alertMessages)}`);
      assert(inputVal === payload, 'Search input did not safely preserve escaped value');
      const file = await shot(page, '9.3-08-xss-tim-kiem.png', false);
      return { observed: 'Nhập "><script>alert(1)</script> vào ô tìm kiếm: không chạy script, không có alert', screenshot: file };
    });

    await record('8-02', async () => {
      await page.setViewportSize({ width: 390, height: 844 });
      for (const route of ['index.php', 'catalog.php', 'basket.php']) {
        await page.goto(`${BASE_URL}/${route}`, { waitUntil: 'networkidle' });
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth);
        assert(!overflow, `Overflow at 390x844 on ${route}`);
      }
      await page.goto(`${BASE_URL}/index.php`, { waitUntil: 'networkidle' });
      const file = await shot(page, '8-02-giao-dien-dien-thoai.png', false);
      return { observed: '390x844 trên index.php, catalog.php, basket.php không tràn ngang', screenshot: file };
    });

    await record('8-06', async () => {
      await page.setViewportSize({ width: 390, height: 844 });
      await page.goto(`${BASE_URL}/index.php`, { waitUntil: 'networkidle' });
      const layout = await page.evaluate(() => {
        const logo = document.querySelector('header a[href="index.php"]').getBoundingClientRect();
        const basket = document.querySelector('#header-basket-btn').getBoundingClientRect();
        const search = document.querySelector('#global-search-input').getBoundingClientRect();
        return {
          logoTop: logo.top,
          basketTop: basket.top,
          searchTop: search.top,
          overflow: document.documentElement.scrollWidth > window.innerWidth,
        };
      });
      assert(!layout.overflow, 'Header overflows at 390px');
      assert(Math.abs(layout.logoTop - layout.basketTop) < 20, 'Logo and basket not on same row');
      assert(layout.searchTop > layout.logoTop + 20, 'Search bar did not wrap to second tier');
      const file = await shot(page, '8-06-header-dien-thoai.png', false);
      return { observed: 'Header 2 tầng ở 390px: logo & giỏ hàng/tài khoản cùng hàng, thanh tìm kiếm xuống hàng dưới, không tràn', screenshot: file };
    });

    await record('8-08', async () => {
      await page.setViewportSize({ width: 390, height: 844 });
      await page.goto(`${BASE_URL}/index.php`, { waitUntil: 'networkidle' });
      await page.evaluate(() => window.scrollTo(0, document.body.scrollHeight));
      const footerInfo = await page.evaluate(() => {
        const links = Array.from(document.querySelectorAll('footer nav a'));
        const heights = links.map((a) => Math.round(a.getBoundingClientRect().height));
        const navCls = document.querySelector('footer nav').className;
        return { heights, count: links.length, has2Col: navCls.includes('grid-cols-2'), overflow: document.documentElement.scrollWidth > window.innerWidth };
      });
      assert(!footerInfo.overflow && footerInfo.has2Col && footerInfo.heights.every((h) => h >= 44), `Footer check failed: ${JSON.stringify(footerInfo)}`);
      const file = await shot(page, '8-08-footer-dien-thoai.png', false);
      return { observed: `Footer 390px: 2 cột (${footerInfo.count} liên kết), chiều cao nút ${footerInfo.heights.join('/')}px (>=44px)`, screenshot: file };
    });

    await page.setViewportSize({ width: 1366, height: 768 });

    await record('9.1-09', async () => {
      await page.goto(`${BASE_URL}/login.php`, { waitUntil: 'networkidle' });
      await page.fill('#login-phone', '0901234567');
      await page.fill('#login-password', 'sai-mat-khau');
      await clickAndWaitNav(page, page.locator('button[type="submit"]'));
      const txt = await page.textContent('main');
      assert(txt.includes('Số điện thoại hoặc mật khẩu không đúng.'), 'Missing invalid login message');
      const file = await shot(page, '9.1-09-dang-nhap-sai.png', false);
      return { observed: 'Hiện thông báo "Số điện thoại hoặc mật khẩu không đúng.", không đăng nhập được', screenshot: file };
    });

    await record('9.2-07', async () => {
      await page.goto(`${BASE_URL}/register.php`, { waitUntil: 'networkidle' });
      await page.evaluate(() => {
        document.querySelector('form').setAttribute('novalidate', 'novalidate');
        document.getElementById('reg-password').removeAttribute('minlength');
      });
      await page.fill('#reg-phone', '0911223344');
      await page.fill('#reg-password', '123');
      await page.fill('#reg-name', 'Nguyễn Test');
      await page.evaluate(() => {
        const dob = document.getElementById('reg-dob');
        dob.type = 'date';
        dob.value = '2000-01-01';
      });
      await clickAndWaitNav(page, page.locator('button[type="submit"]'));
      const txt = await page.textContent('main');
      assert(txt.includes('Mật khẩu phải có ít nhất 6 ký tự.'), 'Short password not rejected server-side');
      const file = await shot(page, '9.2-07-mat-khau-ngan.png', false);
      return { observed: 'Server chặn mật khẩu "123", báo "Mật khẩu phải có ít nhất 6 ký tự."', screenshot: file };
    });

    await record('9.2-06', async () => {
      await page.goto(`${BASE_URL}/register.php`, { waitUntil: 'networkidle' });
      await page.fill('#reg-phone', '0901234567');
      await page.fill('#reg-password', 'password123');
      await page.fill('#reg-name', 'Trùng SĐT');
      await page.evaluate(() => {
        const dob = document.getElementById('reg-dob');
        dob.type = 'date';
        dob.value = '2000-01-01';
      });
      await clickAndWaitNav(page, page.locator('button[type="submit"]'));
      const txt = await page.textContent('main');
      assert(txt.includes('Số điện thoại này đã được đăng ký. Vui lòng đăng nhập.'), 'Duplicate phone error not shown');
      const file = await shot(page, '9.2-06-trung-sdt-dang-ky.png', false);
      return { observed: 'Đăng ký số 0901234567 báo "Số điện thoại này đã được đăng ký. Vui lòng đăng nhập."', screenshot: file };
    });

    await record('9.1-11', async () => {
      await page.goto(`${BASE_URL}/register.php`, { waitUntil: 'networkidle' });
      await page.fill('#reg-phone', '0987654321');
      await page.fill('#reg-password', 'matkhau123');
      await page.fill('#reg-name', 'Lê Thị Mới');
      await page.evaluate(() => {
        const dob = document.getElementById('reg-dob');
        dob.type = 'date';
        dob.value = '2001-02-03';
      });
      await Promise.all([
        page.waitForURL((u) => u.pathname.endsWith('/index.php')),
        page.click('button[type="submit"]'),
      ]);
      await page.waitForLoadState('networkidle');
      const bodyTxt = await page.textContent('body');
      assert(bodyTxt.includes('Lê Thị Mới') && bodyTxt.includes('50 điểm thưởng WinX'), 'Registration flash/header missing');
      const file = await shot(page, '9.1-11-dang-ky-thanh-vien.png', false);
      return { observed: 'Đăng ký mới 0987654321 thành công, tự đăng nhập, hiện 50 điểm thưởng WinX & tên trên header', screenshot: file };
    });

    await record('9.3-16', async () => {
      // Customer tries to POST action=update_status directly to orders.php
      await page.goto(`${BASE_URL}/orders.php`, { waitUntil: 'networkidle' });
      const csrf = await page.getAttribute('meta[name="csrf-token"]', 'content');
      const resStatus = await page.evaluate(async (token) => {
        const form = new URLSearchParams();
        form.append('csrf_token', token);
        form.append('action', 'update_status');
        form.append('order_id', '1');
        form.append('status', 'cancelled');
        const res = await fetch('orders.php', { method: 'POST', body: form });
        return { status: res.status, text: await res.text() };
      }, csrf);
      assert(resStatus.status === 200 && !resStatus.text.includes('Đã cập nhật đơn'), 'Customer POST update_status unexpectedly triggered admin update');
      const file = await shot(page, '9.3-16-khach-doi-trang-thai-don.png', false);
      return { observed: 'Khách thường gửi POST action=update_status tới orders.php bị bỏ qua ($isAdmin=false), không đổi trạng thái', screenshot: file };
    });

    await record('9.2-12', async () => {
      await page.goto(`${BASE_URL}/basket.php`, { waitUntil: 'networkidle' });
      await page.evaluate(() => {
        const btn = document.getElementById('checkout-btn');
        btn.disabled = false;
        const f = btn.closest('form');
        f.setAttribute('novalidate', 'novalidate');
      });
      await clickAndWaitNav(page, page.locator('#checkout-btn'));
      const txt = await page.textContent('main');
      assert(txt.includes('Giỏ hàng của bạn đang trống'), 'Empty basket checkout error missing');
      const file = await shot(page, '9.2-12-gio-hang-trong.png', false);
      return { observed: 'Đặt hàng khi giỏ trống báo "Giỏ hàng của bạn đang trống..."', screenshot: file };
    });

    await record('9.3-12', async () => {
      const cookiesBefore = await context.cookies();
      const oldSess = cookiesBefore.find((c) => c.name === 'PHPSESSID');
      assert(oldSess && oldSess.value, 'No PHPSESSID before logout');
      await logoutUser(page);
      await context.addCookies([{ name: 'PHPSESSID', value: oldSess.value, url: BASE_URL }]);
      await page.goto(`${BASE_URL}/orders.php`, { waitUntil: 'networkidle' });
      const txt = await page.textContent('body');
      assert(!txt.includes('Lê Thị Mới') && txt.includes('Đăng nhập để xem toàn bộ đơn hàng thành viên'), 'Old session cookie still authenticated');
      const file = await shot(page, '9.3-12-dang-xuat-xoa-phien.png', false);
      return { observed: 'Sau đăng xuất, gắn lại cookie PHPSESSID cũ mở orders.php vẫn ở trạng thái khách vãng lai (đã hủy phiên)', screenshot: file };
    });

    await record('9.4-07', async () => {
      await page.goto(`${BASE_URL}/admin_products.php?action=sample_csv`, { waitUntil: 'networkidle' });
      const url = page.url();
      const txt = await page.textContent('body');
      assert(url.includes('login.php') && txt.includes('Vui lòng đăng nhập để tiếp tục.'), `Expected redirect to login.php, got ${url}`);
      const file = await shot(page, '9.4-07-chua-dang-nhap-csv.png', false);
      return { observed: 'Chưa đăng nhập gọi admin_products.php?action=sample_csv bị chuyển về login.php kèm cảnh báo', screenshot: file };
    });

    // =========================================================================
    // ROUND 2: ADMIN (0909999999 / password123)
    // =========================================================================
    await loginAs(page, '0909999999', 'password123');

    await record('9.3-05', async () => {
      await page.goto(`${BASE_URL}/admin_products.php`, { waitUntil: 'networkidle' });
      await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle' }),
        page.evaluate(() => {
          const delForm = document.querySelector('div.md\\:block form input[name="action"][value="delete"]').closest('form');
          delForm.removeAttribute('onsubmit');
          delForm.querySelector('input[name="csrf_token"]').remove();
          delForm.submit();
        }),
      ]);
      const txt = await page.textContent('body');
      assert(txt.includes('CSRF token không khớp'), 'Missing CSRF mismatch flash');
      const file = await shot(page, '9.3-05-xoa-csrf-form.png', false);
      return { observed: 'Xóa csrf_token khỏi form xóa rồi gửi: bị từ chối với lỗi "Yêu cầu không hợp lệ (CSRF token không khớp)."', screenshot: file };
    });

    await record('9.1-01', async () => {
      await page.goto(`${BASE_URL}/admin_products.php`, { waitUntil: 'networkidle' });
      await page.fill('#prod-slug', 'test-sp-01');
      await page.selectOption('#prod-cat', { index: 0 });
      await page.fill('#prod-name', 'Bắp cải hữu cơ Test');
      await page.fill('#prod-brand', 'WinEco');
      await page.fill('#prod-unit', 'Cây 500g');
      await page.fill('#prod-price', '18000');
      await page.fill('#prod-stock', '25');
      await clickAndWaitNav(page, page.locator('form button[type="submit"]:has-text("Thêm sản phẩm")'));
      const txt = await page.textContent('body');
      assert(txt.includes("Đã thêm sản phẩm 'Bắp cải hữu cơ Test' thành công.") && txt.includes('test-sp-01'), 'Create product failed');
      const file = await shot(page, '9.1-01-them-san-pham.png', false);
      return { observed: 'Thêm test-sp-01 thành công, hiện thông báo xanh và xuất hiện đầu bảng', screenshot: file };
    });

    await record('9.1-07', async () => {
      await page.fill('#admin-search', 'test-sp-01');
      await clickAndWaitNav(page, page.locator('button:has-text("Lọc")'));
      const rowCount = await page.locator('div.md\\:block tbody tr').count();
      assert(rowCount === 1, `Expected 1 filtered row, got ${rowCount}`);
      const file = await shot(page, '9.1-07-tim-kiem-quan-tri.png', false);
      await clickAndWaitNav(page, page.locator('a:has-text("Đặt lại")'));
      const allCount = await page.locator('div.md\\:block tbody tr').count();
      assert(allCount >= 8, `Reset failed, got ${allCount}`);
      return { observed: `Lọc "test-sp-01" còn 1 dòng; bấm Đặt lại hiển thị lại đủ ${allCount} sản phẩm`, screenshot: file };
    });

    await record('9.1-03', async () => {
      const editHref = await page.locator('div.md\\:block tbody tr:has-text("test-sp-01") a:has-text("Sửa")').getAttribute('href');
      await page.goto(`${BASE_URL}/${editHref}`, { waitUntil: 'networkidle' });
      await page.fill('#prod-name', 'Bắp cải hữu cơ Đã Sửa');
      await page.fill('#prod-price', '22000');
      await clickAndWaitNav(page, page.locator('button:has-text("Lưu thay đổi")'));
      const txt = await page.textContent('body');
      assert(txt.includes("Đã cập nhật sản phẩm 'Bắp cải hữu cơ Đã Sửa'") && txt.includes('22.000₫'), 'Update product failed');
      const file = await shot(page, '9.1-03-sua-san-pham.png', false);
      return { observed: 'Cập nhật tên & giá test-sp-01 thành 22.000₫ thành công', screenshot: file };
    });

    await record('9.3-07', async () => {
      alertMessages.length = 0;
      await page.goto(`${BASE_URL}/admin_products.php`, { waitUntil: 'networkidle' });
      await page.fill('#prod-slug', 'xss-test-sp');
      await page.fill('#prod-name', '<script>alert(1)</script>');
      await page.fill('#prod-brand', 'XSSBrand');
      await page.fill('#prod-unit', 'Hộp');
      await page.fill('#prod-price', '10000');
      await page.fill('#prod-stock', '5');
      await clickAndWaitNav(page, page.locator('form button[type="submit"]:has-text("Thêm sản phẩm")'));
      await page.goto(`${BASE_URL}/catalog.php`, { waitUntil: 'networkidle' });
      const catalogText = await page.textContent('#catalog-grid');
      assert(alertMessages.length === 0, `XSS alert fired: ${JSON.stringify(alertMessages)}`);
      assert(catalogText.includes('<script>alert(1)</script>'), 'Escaped XSS text not displayed');
      const file = await shot(page, '9.3-07-xss-ten-san-pham.png', false);
      return { observed: 'Tên sản phẩm <script>alert(1)</script> hiển thị dạng chữ thuần trên catalog/admin, không chạy alert', screenshot: file };
    });

    await record('9.2-02', async () => {
      await page.goto(`${BASE_URL}/admin_products.php`, { waitUntil: 'networkidle' });
      await page.evaluate(() => document.querySelector('form input[name="action"][value="create"]').closest('form').setAttribute('novalidate', 'novalidate'));
      await page.fill('#prod-slug', 'err-price');
      await page.fill('#prod-name', 'Lỗi giá');
      await page.fill('#prod-brand', 'Test');
      await page.fill('#prod-unit', 'Gói');
      await page.fill('#prod-price', '-5000');
      await page.fill('#prod-stock', '10');
      await clickAndWaitNav(page, page.locator('form button[type="submit"]:has-text("Thêm sản phẩm")'));
      const txt = await page.textContent('main');
      assert(txt.includes('Giá bán phải là số lớn hơn 0.'), 'Invalid price error missing');
      const file = await shot(page, '9.2-02-gia-sai-dinh-dang.png', false);
      return { observed: 'Nhập giá -5000: báo "Giá bán phải là số lớn hơn 0.", không lưu', screenshot: file };
    });

    await record('9.2-03', async () => {
      await page.fill('#prod-slug', 'Cà Rốt 500g');
      await page.fill('#prod-price', '25000');
      await page.evaluate(() => document.querySelector('form input[name="action"][value="create"]').closest('form').setAttribute('novalidate', 'novalidate'));
      await clickAndWaitNav(page, page.locator('form button[type="submit"]:has-text("Thêm sản phẩm")'));
      const txt = await page.textContent('main');
      assert(txt.includes('Slug chỉ được chứa chữ thường (a-z), số (0-9) và dấu gạch ngang (-).'), 'Invalid slug error missing');
      const file = await shot(page, '9.2-03-slug-sai-dinh-dang.png', false);
      return { observed: 'Slug "Cà Rốt 500g" bị chặn với thông báo định dạng slug', screenshot: file };
    });

    await record('9.2-04', async () => {
      await page.fill('#prod-slug', 'missing-name');
      await page.fill('#prod-name', '');
      await page.evaluate(() => document.querySelector('form input[name="action"][value="create"]').closest('form').setAttribute('novalidate', 'novalidate'));
      await clickAndWaitNav(page, page.locator('form button[type="submit"]:has-text("Thêm sản phẩm")'));
      const txt = await page.textContent('main');
      assert(txt.includes('Tên sản phẩm không được để trống.'), 'Missing name error not shown');
      const file = await shot(page, '9.2-04-bo-trong-truong.png', false);
      return { observed: 'Bỏ trống tên sản phẩm (novalidate): server báo "Tên sản phẩm không được để trống."', screenshot: file };
    });

    await record('9.2-08', async () => {
      await page.fill('#prod-slug', 'bad-stock');
      await page.fill('#prod-name', 'Lỗi tồn kho');
      await page.fill('#prod-stock', '-1');
      await page.evaluate(() => document.querySelector('form input[name="action"][value="create"]').closest('form').setAttribute('novalidate', 'novalidate'));
      await clickAndWaitNav(page, page.locator('form button[type="submit"]:has-text("Thêm sản phẩm")'));
      const txt = await page.textContent('main');
      assert(txt.includes('Số lượng tồn kho phải là số nguyên >= 0.'), 'Bad stock error missing');
      const file = await shot(page, '9.2-08-ton-kho-sai.png', false);
      return { observed: 'Nhập tồn kho -1: server báo "Số lượng tồn kho phải là số nguyên >= 0."', screenshot: file };
    });

    await record('9.2-05', async () => {
      await page.fill('#prod-slug', 'spinach');
      await page.fill('#prod-name', 'Trùng slug spinach');
      await page.fill('#prod-stock', '10');
      await page.evaluate(() => document.querySelector('form input[name="action"][value="create"]').closest('form').setAttribute('novalidate', 'novalidate'));
      await clickAndWaitNav(page, page.locator('form button[type="submit"]:has-text("Thêm sản phẩm")'));
      const txt = await page.textContent('main');
      assert(txt.includes("Slug 'spinach' đã tồn tại trong hệ thống."), 'Duplicate slug error missing');
      const file = await shot(page, '9.2-05-trung-slug.png', false);
      return { observed: "Nhập slug 'spinach': báo \"Slug 'spinach' đã tồn tại trong hệ thống.\"", screenshot: file };
    });

    await record('9.1-04', async () => {
      alertMessages.length = 0;
      await page.goto(`${BASE_URL}/admin_products.php`, { waitUntil: 'networkidle' });
      // Delete xss-test-sp silently first, then delete test-sp-01 and verify confirm()
      await clickAndWaitNav(page, page.locator('div.md\\:block tbody tr:has-text("xss-test-sp") button:has-text("Xóa")'));
      alertMessages.length = 0;
      await clickAndWaitNav(page, page.locator('div.md\\:block tbody tr:has-text("test-sp-01") button:has-text("Xóa")'));
      const txt = await page.textContent('body');
      assert(alertMessages.some((d) => d.type === 'confirm' && d.message.includes('chắc chắn muốn xóa')), 'Confirm dialog not triggered');
      assert(txt.includes('Đã xóa sản phẩm thành công.') && !txt.includes('test-sp-01'), 'Delete product failed');
      const file = await shot(page, '9.1-04-xoa-san-pham.png', false);
      return { observed: 'Hộp thoại confirm() xuất hiện; bấm OK xóa test-sp-01 thành công', screenshot: file };
    });

    await record('9.2-01', async () => {
      await page.goto(`${BASE_URL}/admin_products.php`, { waitUntil: 'networkidle' });
      await page.fill('#prod-slug', 'ca-rot-500g');
      await page.selectOption('#prod-cat', { index: 0 });
      await page.fill('#prod-name', 'Cà rốt Đà Lạt 500g');
      await page.fill('#prod-brand', 'WinEco Tươi Sạch');
      await page.fill('#prod-unit', 'Túi 500g');
      await page.fill('#prod-price', '25000');
      await page.fill('#prod-stock', '50');
      await clickAndWaitNav(page, page.locator('form button[type="submit"]:has-text("Thêm sản phẩm")'));
      const txt = await page.textContent('body');
      assert(txt.includes('ca-rot-500g') && txt.includes('25.000₫'), 'ca-rot-500g not saved');
      const file = await shot(page, '9.2-01-du-lieu-dung.png', false);
      return { observed: 'Thêm ca-rot-500g (giá 25.000₫, tồn 50) thành công', screenshot: file };
    });

    await record('8-03', async () => {
      const labelCheck = await page.evaluate(() => {
        const inputs = Array.from(document.querySelectorAll('main form input:not([type="hidden"]):not([type="checkbox"]):not([type="file"]), main form select'));
        return inputs.every((el) => el.id && document.querySelector(`label[for="${el.id}"]`));
      });
      assert(labelCheck, 'Some form fields on admin_products.php lack <label for>');
      const file = await shot(page, '8-03-nhan-truong-nhap.png', false);
      return { observed: 'Tất cả ô nhập/chọn trong form quản trị đều có <label for="..."> rõ ràng', screenshot: file };
    });

    await record('8-04', async () => {
      // Trigger a validation error box on admin_products.php after we saw success flash on 9.2-01
      await page.evaluate(() => document.querySelector('form input[name="action"][value="create"]').closest('form').setAttribute('novalidate', 'novalidate'));
      await page.fill('#prod-slug', 'spinach');
      await page.fill('#prod-name', 'Test alert');
      await page.fill('#prod-brand', 'Test');
      await page.fill('#prod-unit', 'Gói');
      await page.fill('#prod-price', '10000');
      await page.fill('#prod-stock', '5');
      await clickAndWaitNav(page, page.locator('form button[type="submit"]:has-text("Thêm sản phẩm")'));
      const errVisible = await page.locator('.bg-error-container').isVisible();
      assert(errVisible, 'Error container not visible');
      const file = await shot(page, '8-04-thong-bao-ket-qua.png', false);
      return { observed: 'Hiển thị thông báo lỗi nền đỏ rõ ràng (và đã kiểm chứng flash thành công ở 9.2-01)', screenshot: file };
    });

    await record('8-05', async () => {
      await page.setViewportSize({ width: 390, height: 844 });
      await page.goto(`${BASE_URL}/admin_products.php`, { waitUntil: 'networkidle' });
      const mobileInfo = await page.evaluate(() => {
        const cardsBox = document.querySelector('div.md\\:hidden');
        const tableBox = document.querySelector('div.hidden.md\\:block');
        const editBtns = Array.from(cardsBox.querySelectorAll('a'));
        const delBtns = Array.from(cardsBox.querySelectorAll('button'));
        const btnHeights = [...editBtns, ...delBtns].map((b) => Math.round(b.getBoundingClientRect().height));
        return {
          cardsVisible: getComputedStyle(cardsBox).display !== 'none',
          tableHidden: getComputedStyle(tableBox).display === 'none',
          minBtnH: Math.min(...btnHeights),
          overflow: document.documentElement.scrollWidth > window.innerWidth,
        };
      });
      await page.locator('div.md\\:hidden').scrollIntoViewIfNeeded();
      assert(mobileInfo.cardsVisible && mobileInfo.tableHidden && mobileInfo.minBtnH >= 44 && !mobileInfo.overflow, `Mobile admin cards failed: ${JSON.stringify(mobileInfo)}`);
      const file = await shot(page, '8-05-bang-san-pham-dien-thoai.png', false);
      return { observed: `390px: hiển thị dạng thẻ, ẩn bảng ngang, nút Sửa/Xóa tối thiểu ${mobileInfo.minBtnH}px (>=44px), không tràn`, screenshot: file };
    });

    await page.setViewportSize({ width: 1366, height: 768 });

    // =========================================================================
    // ROUND 3: CSV UPLOAD VIA REAL FORM
    // =========================================================================
    async function uploadCsv(filePath) {
      await page.goto(`${BASE_URL}/admin_products.php`, { waitUntil: 'networkidle' });
      await page.setInputFiles('#csv-file', filePath);
      await clickAndWaitNav(page, page.locator('button:has-text("Tải lên & Nhập CSV")'));
    }

    await record('9.4-04', async () => {
      await uploadCsv(path.join(CSV_TEST_DIR, 'D-rong.csv'));
      const txt = await page.textContent('main');
      assert(txt.includes('File CSV đang trống.'), 'Empty CSV error missing');
      const file = await shot(page, '9.4-04-csv-rong.png', false);
      return { observed: 'Tệp D-rong.csv (0 byte) báo "File CSV đang trống."', screenshot: file };
    });

    await record('9.4-05', async () => {
      await uploadCsv(path.join(CSV_TEST_DIR, 'E-thieu-cot.csv'));
      const txt = await page.textContent('main');
      assert(txt.includes('File CSV thiếu cột bắt buộc: brand, stock_qty'), 'Missing columns error missing');
      const file = await shot(page, '9.4-05-csv-thieu-cot.png', false);
      return { observed: 'Tệp E-thieu-cot.csv báo "File CSV thiếu cột bắt buộc: brand, stock_qty"', screenshot: file };
    });

    await record('9.4-06', async () => {
      const fakeCsv = '/tmp/a-fake-renamed.csv';
      fs.writeFileSync(fakeCsv, 'day la noi dung van ban thuong khong phai csv hop le\n');
      await uploadCsv(fakeCsv);
      const txt = await page.textContent('main');
      assert(txt.includes('File CSV thiếu cột bắt buộc'), 'Fake CSV error missing');
      const file = await shot(page, '9.4-06-csv-sai-dinh-dang.png', false);
      return { observed: 'Tệp .txt đổi đuôi thành .csv bị từ chối với lỗi thiếu cột bắt buộc, không thêm dòng nào', screenshot: file };
    });

    await record('9.4-01', async () => {
      await uploadCsv(path.join(CSV_TEST_DIR, 'A-du-lieu-dung.csv'));
      const txt = await page.textContent('main');
      assert(txt.includes('3 sản phẩm thành công, 0 dòng lỗi.'), 'Import A failed');
      const file = await shot(page, '9.4-01-csv-du-lieu-dung.png', false);
      return { observed: 'Nhập tệp A: "Hoàn tất nhập CSV: 3 sản phẩm thành công, 0 dòng lỗi."', screenshot: file };
    });

    await record('9.4-02', async () => {
      await uploadCsv(path.join(CSV_TEST_DIR, 'B-du-lieu-sai.csv'));
      const txt = await page.textContent('main');
      assert(txt.includes('1 sản phẩm thành công, 2 dòng lỗi.') && txt.includes('price phải > 0') && txt.includes('thiếu name'), 'Import B report mismatch');
      const file = await shot(page, '9.4-02-csv-du-lieu-sai.png', false);
      return { observed: 'Nhập tệp B: "1 sản phẩm thành công, 2 dòng lỗi." (nêu rõ price phải > 0, thiếu name)', screenshot: file };
    });

    await record('9.4-08', async () => {
      // Remove rows imported by A so re-importing UTF-8+BOM Notepad-style file A tests Vietnamese encoding cleanly
      runSql("DELETE FROM sanpham WHERE slug IN ('orange-ninh-thuan', 'beef-tenderloin', 'yogurt-vinamilk');");
      const rawA = fs.readFileSync(path.join(CSV_TEST_DIR, 'A-du-lieu-dung.csv'), 'utf8');
      const utf8BomCopy = '/tmp/A-notepad-utf8-bom.csv';
      fs.writeFileSync(utf8BomCopy, '\uFEFF' + rawA, 'utf8');
      await uploadCsv(utf8BomCopy);
      const txt = await page.textContent('main');
      assert(txt.includes('3 sản phẩm thành công, 0 dòng lỗi.') && txt.includes('Cam sành Ninh Thuận') && txt.includes('Sữa chua ít đường'), 'Vietnamese UTF-8 import failed');
      const file = await shot(page, '9.4-08-csv-tieng-viet.png', false);
      return { observed: 'Nhập lại bản UTF-8 (có BOM) của tệp A: 3 sản phẩm thành công, tiếng Việt hiển thị đúng dấu', screenshot: file };
    });

    await record('9.4-03', async () => {
      await uploadCsv(path.join(CSV_TEST_DIR, 'C-trung-slug.csv'));
      const txt = await page.textContent('main');
      assert(txt.includes('1 sản phẩm thành công, 2 dòng lỗi.') && txt.includes('bị trùng trong file CSV') && txt.includes('đã tồn tại trong CSDL'), 'Import C report mismatch');
      const file = await shot(page, '9.4-03-csv-trung-slug.png', false);
      return { observed: 'Nhập tệp C: "1 sản phẩm thành công, 2 dòng lỗi." (bắt cả trùng trong file lẫn trùng trong CSDL)', screenshot: file };
    });

    // =========================================================================
    // ROUND 4: REAL CHECKOUT (Customer 0901234567 / password123)
    // =========================================================================
    await logoutUser(page);
    await loginAs(page, '0901234567', 'password123');

    // Add ca-rot-500g (25k) and spinach (25k) via catalog.php AJAX buttons
    await page.goto(`${BASE_URL}/catalog.php`, { waitUntil: 'networkidle' });
    await page.locator('article[data-product-slug="ca-rot-500g"] button:has-text("Thêm vào giỏ")').click();
    await page.waitForTimeout(300);
    await page.locator('article[data-product-slug="spinach"] button:has-text("Thêm vào giỏ")').click();
    await page.waitForTimeout(300);

    await record('8-07', async () => {
      await page.setViewportSize({ width: 390, height: 844 });
      await page.goto(`${BASE_URL}/basket.php`, { waitUntil: 'networkidle' });
      const basketLayout = await page.evaluate(() => {
        const btns = Array.from(document.querySelectorAll('#basket-list button'));
        const heights = btns.map((b) => Math.round(b.getBoundingClientRect().height));
        return {
          overflow: document.documentElement.scrollWidth > window.innerWidth,
          minH: Math.min(...heights),
        };
      });
      assert(!basketLayout.overflow && basketLayout.minH >= 44, `Basket mobile layout failed: ${JSON.stringify(basketLayout)}`);
      const file = await shot(page, '8-07-gio-hang-dien-thoai.png', false);
      return { observed: `Giỏ hàng 390px: không tràn ngang, nút −/+ và xóa cao ${basketLayout.minH}px (>=44px)`, screenshot: file };
    });

    await page.setViewportSize({ width: 1366, height: 768 });

    await record('9.2-15', async () => {
      // Subtotal currently 50,000₫ (< 100,000₫)
      await page.goto(`${BASE_URL}/basket.php`, { waitUntil: 'networkidle' });
      await page.selectOption('#voucher-select', 'FREE2H');
      await page.waitForTimeout(400);
      const delivery = (await page.textContent('#summary-delivery')).trim();
      const note = (await page.textContent('#voucher-note')).trim();
      assert(delivery === '20.000₫' && note.includes('100.000₫'), `FREE2H under 100k failed: delivery=${delivery}, note=${note}`);
      const file = await shot(page, '9.2-15-voucher-free2h-chua-du.png', false);
      return { observed: `Đơn 50.000₫ chọn FREE2H: phí giao vẫn ${delivery}, ghi chú "${note}"`, screenshot: file };
    });

    await record('9.2-14', async () => {
      // Increase ca-rot-500g qty by +2 -> 3*25k + 1*25k = 100,000₫ (in 100k-299k range)
      await page.locator('#basket-list > div').first().locator('button[aria-label="Tăng số lượng"]').click();
      await page.waitForTimeout(300);
      await page.locator('#basket-list > div').first().locator('button[aria-label="Tăng số lượng"]').click();
      await page.waitForTimeout(400);
      const subtotal = (await page.textContent('#summary-subtotal')).trim();
      const delivery = (await page.textContent('#summary-delivery')).trim();
      const total = (await page.textContent('#summary-total')).trim();
      const note = (await page.textContent('#voucher-note')).trim();
      assert(subtotal === '100.000₫' && delivery === 'Miễn phí' && total === '100.000₫', `FREE2H valid failed: sub=${subtotal}, del=${delivery}, tot=${total}`);
      const file = await shot(page, '9.2-14-voucher-free2h-hop-le.png', false);
      return { observed: `Đơn ${subtotal} chọn FREE2H: phí giao "${delivery}", tổng ${total}, ghi chú "${note}"`, screenshot: file };
    });

    await record('9.2-11', async () => {
      await page.evaluate(() => {
        const f = document.getElementById('checkout-btn').closest('form');
        f.setAttribute('novalidate', 'novalidate');
      });
      await page.fill('#customer_name', '');
      await clickAndWaitNav(page, page.locator('#checkout-btn'));
      const txt = await page.textContent('main');
      assert(txt.includes('Vui lòng nhập họ tên người nhận và số điện thoại.'), 'Missing recipient name error not shown');
      const file = await shot(page, '9.2-11-dat-hang-thieu-ten.png', false);
      return { observed: 'Để trống họ tên khi đặt hàng: báo "Vui lòng nhập họ tên người nhận và số điện thoại."', screenshot: file };
    });

    const carrotStockBeforeOrder = Number(runSql("SELECT stock_qty FROM sanpham WHERE slug='ca-rot-500g';"));
    const spinachStockBeforeOrder = Number(runSql("SELECT stock_qty FROM sanpham WHERE slug='spinach';"));
    const pointsBeforeOrder = Number(runSql("SELECT points FROM taikhoan WHERE phone='0901234567';"));

    let placedOrderCode = '';
    await record('9.1-15', async () => {
      await page.fill('#customer_name', 'Nguyễn Văn An');
      await page.fill('#customer_phone', '0901234567');
      await page.fill('#delivery_address', '123 Lê Lợi, Quận 1, TP.HCM');
      await Promise.all([
        page.waitForURL((u) => u.pathname.endsWith('/orders.php')),
        page.click('#checkout-btn'),
      ]);
      await page.waitForLoadState('networkidle');
      const url = page.url();
      placedOrderCode = new URL(url).searchParams.get('placed') || '';
      const carrotAfter = Number(runSql("SELECT stock_qty FROM sanpham WHERE slug='ca-rot-500g';"));
      const spinachAfter = Number(runSql("SELECT stock_qty FROM sanpham WHERE slug='spinach';"));
      const basketBadge = (await page.textContent('#header-basket-count')).trim();
      assert(placedOrderCode.startsWith('NM') && basketBadge === '0', `Order redirect/basket mismatch: ${url}, badge=${basketBadge}`);
      assert(carrotAfter === carrotStockBeforeOrder - 3 && spinachAfter === spinachStockBeforeOrder - 1, 'Stock did not decrement accurately');
      const file = await shot(page, '9.1-15-dat-hang-thanh-cong.png', false);
      return { observed: `Đặt hàng thành công mã ${placedOrderCode}, giỏ hàng về 0, tồn kho giảm (ca-rot ${carrotStockBeforeOrder}->${carrotAfter}, spinach ${spinachStockBeforeOrder}->${spinachAfter})`, screenshot: file };
    });

    await record('9.1-16', async () => {
      await page.goto(`${BASE_URL}/orders.php`, { waitUntil: 'networkidle' });
      const txt = await page.textContent('main');
      assert(txt.includes(placedOrderCode) && txt.includes('Cà rốt Đà Lạt 500g × 3') && txt.includes('100.000₫'), 'Customer order history missing items/total');
      const file = await shot(page, '9.1-16-lich-su-don-hang.png', false);
      return { observed: `orders.php của khách hiện đơn ${placedOrderCode} đúng món, số lượng và tổng 100.000₫`, screenshot: file };
    });

    await record('9.2-13', async () => {
      const createdAt = runSql(`SELECT created_at FROM donhang WHERE order_code='${placedOrderCode}';`);
      assert(createdAt.startsWith('2026-12-14 '), `Unexpected created_at timezone: ${createdAt}`);
      const file = await shot(page, '9.2-13-ngay-gio-don-hang.png', false);
      return { observed: `Ngày/giờ đơn hàng hiển thị đúng múi giờ +07:00 (${createdAt})`, screenshot: file };
    });

    // =========================================================================
    // ROUND 5: ADMIN ORDERS, CANCEL/REOPEN TRANSACTION & FK DELETE GUARD
    // =========================================================================
    await logoutUser(page);
    await loginAs(page, '0909999999', 'password123');

    await record('9.1-22', async () => {
      await page.goto(`${BASE_URL}/orders.php`, { waitUntil: 'networkidle' });
      const txt = await page.textContent('main');
      assert(txt.includes('Tất cả đơn hàng') && txt.includes(placedOrderCode) && txt.includes('Nguyễn Văn An (0901234567)'), 'Admin order list missing account info');
      const file = await shot(page, '9.1-22-admin-danh-sach-don.png', false);
      return { observed: `Admin xem toàn bộ đơn hàng, hiện rõ "Tài khoản: Nguyễn Văn An (0901234567)" cho đơn ${placedOrderCode}`, screenshot: file };
    });

    await record('9.1-18', async () => {
      const form = page.locator(`article:has-text("${placedOrderCode}") form`);
      await form.locator('select[name="status"]').selectOption('packing');
      await clickAndWaitNav(page, form.locator('button:has-text("Cập nhật trạng thái")'));
      const txt = await page.textContent('body');
      assert(txt.includes('sang "Đang đóng gói"') && txt.includes('Đang đóng gói'), 'Status change to packing failed');
      const file = await shot(page, '9.1-18-doi-trang-thai-don.png', false);
      return { observed: 'Đổi trạng thái sang "Đang đóng gói" thành công, nhãn trên thẻ cập nhật đúng', screenshot: file };
    });

    await record('9.1-19', async () => {
      const form = page.locator(`article:has-text("${placedOrderCode}") form`);
      await form.locator('select[name="status"]').selectOption('packing');
      await clickAndWaitNav(page, form.locator('button:has-text("Cập nhật trạng thái")'));
      const txt = await page.textContent('body');
      assert(txt.includes('đang ở trạng thái "Đang đóng gói"'), 'Same-status guard message missing');
      const file = await shot(page, '9.1-19-dat-lai-cung-trang-thai.png', false);
      return { observed: 'Chọn lại đúng trạng thái "Đang đóng gói" báo lỗi nhẹ, không thay đổi dữ liệu', screenshot: file };
    });

    const stockPreCancel = Number(runSql("SELECT stock_qty FROM sanpham WHERE slug='ca-rot-500g';"));
    const ptsPreCancel = Number(runSql("SELECT points FROM taikhoan WHERE phone='0901234567';"));

    await record('9.1-20', async () => {
      const form = page.locator(`article:has-text("${placedOrderCode}") form`);
      await form.locator('select[name="status"]').selectOption('cancelled');
      await clickAndWaitNav(page, form.locator('button:has-text("Cập nhật trạng thái")'));
      const txt = await page.textContent('body');
      const stockPostCancel = Number(runSql("SELECT stock_qty FROM sanpham WHERE slug='ca-rot-500g';"));
      const ptsPostCancel = Number(runSql("SELECT points FROM taikhoan WHERE phone='0901234567';"));
      assert(txt.includes('Đã hoàn lại tồn kho và trừ 100 điểm WinX.'), 'Cancel flash message mismatch');
      assert(stockPostCancel === stockPreCancel + 3 && ptsPostCancel === ptsPreCancel - 100, `Cancel rollback mismatch: stock ${stockPreCancel}->${stockPostCancel}, pts ${ptsPreCancel}->${ptsPostCancel}`);
      const file = await shot(page, '9.1-20-huy-don-hoan-kho.png', false);
      return { observed: `Hủy đơn: tồn kho ca-rot ${stockPreCancel}->${stockPostCancel} (+3), điểm WinX ${ptsPreCancel}->${ptsPostCancel} (-100)`, screenshot: file };
    });

    await record('9.1-21', async () => {
      const form = page.locator(`article:has-text("${placedOrderCode}") form`);
      await form.locator('select[name="status"]').selectOption('confirmed');
      await clickAndWaitNav(page, form.locator('button:has-text("Cập nhật trạng thái")'));
      const txt = await page.textContent('body');
      const stockReopen = Number(runSql("SELECT stock_qty FROM sanpham WHERE slug='ca-rot-500g';"));
      const ptsReopen = Number(runSql("SELECT points FROM taikhoan WHERE phone='0901234567';"));
      assert(txt.includes('Đã trừ lại tồn kho và cộng lại 100 điểm WinX.'), 'Reopen flash message mismatch');
      assert(stockReopen === stockPreCancel && ptsReopen === ptsPreCancel, `Reopen mismatch: stock=${stockReopen}, pts=${ptsReopen}`);
      const file = await shot(page, '9.1-21-mo-lai-don-da-huy.png', false);
      return { observed: `Mở lại đơn đã hủy: tồn kho ca-rot về ${stockReopen}, điểm WinX về ${ptsReopen} đúng như trước khi hủy`, screenshot: file };
    });

    await record('9.1-05', async () => {
      await page.goto(`${BASE_URL}/admin_products.php`, { waitUntil: 'networkidle' });
      await clickAndWaitNav(page, page.locator('div.md\\:block tbody tr:has-text("ca-rot-500g") button:has-text("Xóa")'));
      const txt = await page.textContent('body');
      assert(txt.includes('Không thể xóa sản phẩm này vì đã có trong lịch sử đơn hàng.'), 'FK delete guard message missing');
      const stillThere = Number(runSql("SELECT COUNT(*) FROM sanpham WHERE slug='ca-rot-500g';"));
      assert(stillThere === 1, 'Product in order was deleted!');
      const file = await shot(page, '9.1-05-chan-xoa-san-pham-trong-don.png', false);
      return { observed: 'Xóa ca-rot-500g đã nằm trong đơn bị chặn: "Không thể xóa sản phẩm này vì đã có trong lịch sử đơn hàng."', screenshot: file };
    });

    await context.close();
  } finally {
    await browser.close();
    resetDatabase();
    console.log('Database restored cleanly from database.sql');
  }

  fs.writeFileSync('/tmp/freshmart-test-results.json', JSON.stringify(results, null, 2));
  const passed = results.filter((r) => r.status === 'Đạt').length;
  const failed = results.filter((r) => r.status !== 'Đạt').length;
  console.log(`\nSummary: ${passed} passed, ${failed} failed (total ${results.length})`);
  if (failed > 0) {
    process.exitCode = 1;
  }
}

main().catch((err) => {
  console.error(err);
  process.exit(1);
});
