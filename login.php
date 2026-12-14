<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    redirect('index.php');
}

$pdo = get_db();
$error = null;
$flash = consume_flash();
$phone = trim((string)($_POST['phone'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $password = (string)($_POST['password'] ?? '');

    if ($phone === '' || $password === '') {
        $error = 'Vui lòng nhập đầy đủ số điện thoại và mật khẩu.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM taikhoan WHERE phone = ? LIMIT 1');
        $stmt->execute([$phone]);
        $userRow = $stmt->fetch();

        if (!$userRow || !password_verify($password, $userRow['password_hash'])) {
            $error = 'Số điện thoại hoặc mật khẩu không đúng.';
        } else {
            login_user($userRow);
            set_flash('success', 'Chào mừng trở lại, ' . $userRow['full_name'] . '!');
            redirect('index.php');
        }
    }
}

$pageTitle = 'Đăng nhập — FreshMart';
require __DIR__ . '/includes/head.php';
?>
<body class="bg-surface-container-low text-on-surface font-body antialiased">
  <div class="min-h-screen flex justify-center overflow-x-hidden">
    <main class="w-full max-w-[440px] min-h-screen bg-surface-container-lowest px-gutter-xl py-gutter-xl flex flex-col gap-gutter-lg border-x border-outline-variant/40">
      <!-- Top Auth Header -->
      <header class="flex items-center justify-between gap-gutter-md">
        <a href="index.php" aria-label="Go back to storefront" class="inline-flex items-center justify-center w-9 h-9 rounded-full text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-colors duration-state-change">
          <span class="material-symbols-outlined text-[22px]" aria-hidden="true">arrow_back</span>
        </a>

        <a href="index.php" class="flex items-center gap-gutter-xs">
          <span class="material-symbols-outlined text-primary-container text-[24px]" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">shopping_basket</span>
          <span class="font-headline text-headline-md text-primary-container">FreshMart</span>
        </a>

        <a href="index.php" aria-label="Go to home" class="inline-flex items-center justify-center w-9 h-9 rounded-full text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-colors duration-state-change">
          <span class="material-symbols-outlined text-[22px]" aria-hidden="true">home</span>
        </a>
      </header>

      <!-- Title & Subtitle -->
      <div class="flex flex-col items-center text-center gap-gutter-sm pt-gutter-sm">
        <h1 class="font-headline text-headline-md text-on-surface">Đăng nhập</h1>
        <p class="font-body text-body-md text-on-surface-variant">
          Vui lòng đăng nhập để tiếp tục mua sắm.
        </p>
      </div>

      <?php if ($flash && !$error): ?>
        <?php
          $flashCls = $flash['type'] === 'error'
              ? 'bg-error-container text-on-error-container border-error/30'
              : 'bg-secondary-container text-on-secondary-container border-secondary/30';
        ?>
        <div class="border rounded px-gutter-md py-gutter-sm font-body text-body-md <?= $flashCls ?>">
          <?= h($flash['message']) ?>
        </div>
      <?php endif; ?>

      <?php if ($error): ?>
        <div class="bg-error-container text-on-error-container border border-error/30 rounded px-gutter-md py-gutter-sm font-body text-body-md">
          <?= h($error) ?>
        </div>
      <?php endif; ?>

      <!-- Login Form -->
      <form method="post" action="login.php" class="flex flex-col gap-gutter-md">
        <?= csrf_field() ?>
        <div class="relative">
          <label for="login-phone" class="sr-only">Số điện thoại</label>
          <input id="login-phone" name="phone" type="tel" required value="<?= h($phone) ?>" placeholder="Số điện thoại *" class="w-full rounded border border-outline-variant bg-surface-container-lowest px-gutter-md py-gutter-sm font-body text-body-md text-on-surface placeholder:text-on-surface-variant focus:border-primary focus:ring-1 focus:ring-primary">
        </div>

        <div class="relative flex items-center">
          <label for="login-password" class="sr-only">Mật khẩu</label>
          <input id="login-password" name="password" type="password" required placeholder="Mật khẩu *" class="w-full rounded border border-outline-variant bg-surface-container-lowest pl-gutter-md pr-10 py-gutter-sm font-body text-body-md text-on-surface placeholder:text-on-surface-variant focus:border-primary focus:ring-1 focus:ring-primary">
          <button type="button" onclick="togglePassword('login-password', 'login-eye')" aria-label="Hiện/ẩn mật khẩu" class="absolute right-3 text-on-surface-variant hover:text-on-surface">
            <span id="login-eye" class="material-symbols-outlined text-[20px]" aria-hidden="true">visibility</span>
          </button>
        </div>

        <button type="submit" class="w-full inline-flex items-center justify-center bg-primary-container hover:bg-primary text-on-primary px-gutter-lg py-gutter-sm rounded font-body transition-colors duration-state-change focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
          <span class="font-body text-label-lg">Đăng nhập</span>
        </button>

        <div class="flex justify-center pt-gutter-xs">
          <span class="font-body text-label-md text-on-surface-variant">
            Tài khoản mẫu: <code class="font-mono text-on-surface">0909999999</code> / <code class="font-mono text-on-surface">password123</code>
          </span>
        </div>

        <div class="flex items-center gap-gutter-md py-gutter-xs">
          <div class="flex-1 h-px bg-outline-variant"></div>
          <span class="font-body text-label-md text-on-surface-variant">Hoặc</span>
          <div class="flex-1 h-px bg-outline-variant"></div>
        </div>

        <a href="register.php" class="w-full inline-flex items-center justify-center bg-surface-container-lowest text-primary-container border border-primary-container hover:bg-surface-variant/30 px-gutter-lg py-gutter-sm rounded font-body transition-colors duration-state-change">
          <span class="font-body text-label-lg">Đăng ký thành viên</span>
        </a>
      </form>
    </main>
  </div>

  <script>
    function togglePassword(inputId, iconId) {
      const input = document.getElementById(inputId);
      const icon = document.getElementById(iconId);
      if (input.type === 'password') {
        input.type = 'text';
        icon.textContent = 'visibility_off';
      } else {
        input.type = 'password';
        icon.textContent = 'visibility';
      }
    }
  </script>
</body>
</html>
