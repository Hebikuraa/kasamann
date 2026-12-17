<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (current_user()) {
    header('Location: index.php');
    exit;
}

$error = '';
$old = ['name' => '', 'email' => '', 'monthly_income' => '5000000', 'current_balance' => '2500000', 'income_mode' => 'fixed'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['name'] = (string) ($_POST['name'] ?? '');
    $old['email'] = (string) ($_POST['email'] ?? '');
    $old['monthly_income'] = (string) ($_POST['monthly_income'] ?? '0');
    $old['current_balance'] = (string) ($_POST['current_balance'] ?? '0');
    $old['income_mode'] = (string) ($_POST['income_mode'] ?? 'fixed');

    if (!verify_csrf()) {
        $error = 'Sesi formulir habis atau tidak valid. Muat ulang halaman lalu coba lagi.';
    } elseif (($_POST['password'] ?? '') !== ($_POST['confirm_password'] ?? '')) {
        $error = 'Konfirmasi kata sandi belum sama. Pastikan kedua kolom kata sandi identik.';
    } else {
        $res = register_user(
            $old['name'],
            $old['email'],
            (string) ($_POST['password'] ?? ''),
            (float) $old['monthly_income'],
            (float) $old['current_balance'],
            $old['income_mode']
        );
        if ($res['ok']) {
            set_flash('success', 'Akun berhasil dibuat. Selamat datang di KasAman!');
            header('Location: index.php');
            exit;
        }
        $error = $res['error'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0f766e">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <title>Daftar Akun | <?= e(APP_NAME) ?></title>
    <link rel="manifest" href="manifest.webmanifest">
    <link rel="icon" type="image/svg+xml" href="assets/icon.svg">
    <link rel="apple-touch-icon" href="assets/icon.svg">
    <script>(function(){try{var t=localStorage.getItem('kasaman_theme');if(t==='dark'||(t===null&&window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches)){document.documentElement.setAttribute('data-theme','dark');}}catch(e){}})();</script>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="auth-body">
    <button type="button" class="btn btn-outline btn-sm theme-float-btn" id="themeToggle" aria-pressed="false">
        <span id="themeLabel">Mode Gelap</span>
    </button>
    <div class="auth-card auth-card-wide">
        <div class="auth-brand">
            <div class="brand-mark" aria-hidden="true">K</div>
            <div>
                <h1>Buat Akun <?= e(APP_NAME) ?></h1>
                <p>Isi data awal singkat agar dashboard langsung menghitung Uang Aman Dipakai.</p>
            </div>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="register.php" class="form-stack">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="form-row-2">
                <div class="form-group">
                    <label for="regName">Nama Lengkap</label>
                    <input type="text" id="regName" name="name" value="<?= e($old['name']) ?>" placeholder="Nama kamu" autocomplete="name" required>
                </div>
                <div class="form-group">
                    <label for="regEmail">Email</label>
                    <input type="email" id="regEmail" name="email" value="<?= e($old['email']) ?>" placeholder="nama@email.com" autocomplete="email" required>
                </div>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="regPass">Kata Sandi (min. 6 karakter)</label>
                    <div class="password-wrap">
                        <input type="password" id="regPass" name="password" minlength="6" autocomplete="new-password" required>
                        <button type="button" class="pw-toggle" data-toggle-pw="regPass" aria-label="Tampilkan kata sandi">Lihat</button>
                    </div>
                </div>
                <div class="form-group">
                    <label for="regConfirm">Ulangi Kata Sandi</label>
                    <div class="password-wrap">
                        <input type="password" id="regConfirm" name="confirm_password" minlength="6" autocomplete="new-password" required>
                        <button type="button" class="pw-toggle" data-toggle-pw="regConfirm" aria-label="Tampilkan konfirmasi kata sandi">Lihat</button>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label for="regIncomeMode">Tipe Penghasilan</label>
                <select id="regIncomeMode" name="income_mode">
                    <option value="fixed" <?= $old['income_mode'] === 'fixed' ? 'selected' : '' ?>>Gaji Tetap Bulanan</option>
                    <option value="freelance" <?= $old['income_mode'] === 'freelance' ? 'selected' : '' ?>>Freelance / Tidak Tetap</option>
                </select>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="regIncome">Rata-rata Pemasukan Bulanan (Rp)</label>
                    <input type="number" id="regIncome" name="monthly_income" min="0" step="50000" value="<?= e($old['monthly_income']) ?>" data-money-input required>
                </div>
                <div class="form-group">
                    <label for="regBalance">Saldo Kas Saat Ini (Rp)</label>
                    <input type="number" id="regBalance" name="current_balance" min="0" step="50000" value="<?= e($old['current_balance']) ?>" data-money-input required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Daftar &amp; Mulai Kelola Kas</button>
        </form>

        <p class="auth-switch">
            Sudah punya akun? <a href="login.php">Masuk di sini</a>
        </p>
    </div>
    <script src="assets/app.js"></script>
</body>
</html>
