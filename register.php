<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    redirect('index.php');
}

$pdo = get_db();
$error = null;

$phone = trim((string)($_POST['phone'] ?? ''));
$fullName = trim((string)($_POST['full_name'] ?? ''));
$dob = trim((string)($_POST['date_of_birth'] ?? ''));
$gender = ($_POST['gender'] ?? 'male') === 'female' ? 'female' : 'male';
$referralCode = trim((string)($_POST['referral_code'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $password = (string)($_POST['password'] ?? '');

    if ($phone === '' || $password === '' || $fullName === '' || $dob === '') {
        $error = 'Vui lòng điền đầy đủ các trường bắt buộc có dấu *.';
    } elseif (strlen($password) < 6) {
        $error = 'Mật khẩu phải có ít nhất 6 ký tự.';
    } else {
        $checkStmt = $pdo->prepare('SELECT id FROM taikhoan WHERE phone = ? LIMIT 1');
        $checkStmt->execute([$phone]);
        if ($checkStmt->fetch()) {
            $error = 'Số điện thoại này đã được đăng ký. Vui lòng đăng nhập.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $insertStmt = $pdo->prepare(
                'INSERT INTO taikhoan (phone, password_hash, full_name, date_of_birth, gender, role, referral_code, points)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 50)'
            );
            $insertStmt->execute([
                $phone,
                $hash,
                $fullName,
                $dob,
                $gender,
                'customer',
                $referralCode !== '' ? $referralCode : null,
            ]);

            $newId = (int)$pdo->lastInsertId();
            login_user([
                'id' => $newId,
                'phone' => $phone,
                'full_name' => $fullName,
                'gender' => $gender,
                'role' => 'customer',
                'points' => 50,
            ]);

            set_flash('success', "Chào mừng đến với FreshMart, {$fullName}! Bạn nhận được 50 điểm thưởng WinX.");
            redirect('index.php');
        }
    }
}

$pageTitle = 'Đăng ký thành viên — FreshMart';
require __DIR__ . '/includes/head.php';
?>
<body class="bg-surface-container-low text-on-surface font-body antialiased">
  <div class="min-h-screen flex justify-center overflow-x-hidden">
    <main class="w-full max-w-[440px] min-h-screen bg-surface-container-lowest px-gutter-xl py-gutter-xl flex flex-col gap-gutter-lg border-x border-outline-variant/40">
      <!-- Top Auth Header -->
      <header class="flex items-center justify-between gap-gutter-md">
        <a href="login.php" aria-label="Go back to sign in" class="inline-flex items-center justify-center w-9 h-9 rounded-full text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-colors duration-state-change">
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

      <!-- Title -->
      <div class="pt-gutter-xs">
        <h1 class="font-headline text-headline-md text-on-surface">Đăng ký thành viên</h1>
      </div>

      <?php if ($error): ?>
        <div class="bg-error-container text-on-error-container border border-error/30 rounded px-gutter-md py-gutter-sm font-body text-body-md">
          <?= h($error) ?>
        </div>
      <?php endif; ?>

      <!-- Registration Form -->
      <form method="post" action="register.php" class="flex flex-col gap-gutter-md">
        <?= csrf_field() ?>
        <div>
          <label for="reg-phone" class="sr-only">Số điện thoại</label>
          <input id="reg-phone" name="phone" type="tel" required value="<?= h($phone) ?>" placeholder="Số điện thoại *" class="w-full rounded border border-outline-variant bg-surface-container-lowest px-gutter-md py-gutter-sm font-body text-body-md text-on-surface placeholder:text-on-surface-variant focus:border-primary focus:ring-1 focus:ring-primary">
        </div>

        <div class="relative flex items-center">
          <label for="reg-password" class="sr-only">Mật khẩu</label>
          <input id="reg-password" name="password" type="password" required minlength="6" placeholder="Mật khẩu * (tối thiểu 6 ký tự)" class="w-full rounded border border-outline-variant bg-surface-container-lowest pl-gutter-md pr-10 py-gutter-sm font-body text-body-md text-on-surface placeholder:text-on-surface-variant focus:border-primary focus:ring-1 focus:ring-primary">
          <button type="button" onclick="togglePassword('reg-password', 'reg-eye')" aria-label="Hiện/ẩn mật khẩu" class="absolute right-3 text-on-surface-variant hover:text-on-surface">
            <span id="reg-eye" class="material-symbols-outlined text-[20px]" aria-hidden="true">visibility</span>
          </button>
        </div>

        <div>
          <label for="reg-name" class="sr-only">Họ và tên</label>
          <input id="reg-name" name="full_name" type="text" required value="<?= h($fullName) ?>" placeholder="Họ và tên *" class="w-full rounded border border-outline-variant bg-surface-container-lowest px-gutter-md py-gutter-sm font-body text-body-md text-on-surface placeholder:text-on-surface-variant focus:border-primary focus:ring-1 focus:ring-primary">
        </div>

        <div>
          <label for="reg-dob" class="sr-only">Ngày sinh</label>
          <input id="reg-dob" name="date_of_birth" type="<?= $dob !== '' ? 'date' : 'text' ?>" value="<?= h($dob) ?>" onfocus="(this.type='date')" onblur="if(!this.value)this.type='text'" required placeholder="Ngày sinh *" class="w-full rounded border border-outline-variant bg-surface-container-lowest px-gutter-md py-gutter-sm font-body text-body-md text-on-surface placeholder:text-on-surface-variant focus:border-primary focus:ring-1 focus:ring-primary">
        </div>

        <!-- Gender Selection -->
        <fieldset class="flex items-center gap-gutter-lg py-gutter-xs">
          <legend class="sr-only">Giới tính</legend>
          <label class="inline-flex items-center gap-gutter-sm cursor-pointer">
            <input type="radio" name="gender" value="male" <?= $gender === 'male' ? 'checked' : '' ?> class="text-on-surface focus:ring-primary border-outline-variant">
            <span class="font-body text-body-md text-on-surface">Nam</span>
          </label>
          <label class="inline-flex items-center gap-gutter-sm cursor-pointer">
            <input type="radio" name="gender" value="female" <?= $gender === 'female' ? 'checked' : '' ?> class="text-on-surface focus:ring-primary border-outline-variant">
            <span class="font-body text-body-md text-on-surface">Nữ</span>
          </label>
        </fieldset>

        <div>
          <label for="reg-referral" class="sr-only">Mã giới thiệu</label>
          <input id="reg-referral" name="referral_code" type="text" value="<?= h($referralCode) ?>" placeholder="Mã giới thiệu (không bắt buộc)" class="w-full rounded border border-outline-variant bg-surface-container-lowest px-gutter-md py-gutter-sm font-body text-body-md text-on-surface placeholder:text-on-surface-variant focus:border-primary focus:ring-1 focus:ring-primary">
        </div>

        <p class="font-body text-body-md text-on-surface-variant text-center text-pretty">
          Bằng việc nhấn Tiếp tục, bạn đồng ý với <a href="#terms" class="text-primary hover:underline">Điều khoản &amp; Điều kiện</a> của FreshMart và trở thành Thành viên WinX.
        </p>

        <button type="submit" class="w-full inline-flex items-center justify-center bg-primary-container hover:bg-primary text-on-primary px-gutter-lg py-gutter-sm rounded font-body transition-colors duration-state-change focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
          <span class="font-body text-label-lg uppercase tracking-wide">Tiếp tục</span>
        </button>

        <div class="flex items-center justify-center gap-gutter-xs pt-gutter-xs">
          <span class="font-body text-body-md text-on-surface-variant">Đã là thành viên?</span>
          <a href="login.php" class="text-primary hover:underline">
            <span class="font-body text-label-lg">Đăng nhập</span>
          </a>
        </div>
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
