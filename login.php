<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (current_user()) {
    header('Location: index.php');
    exit;
}

get_db();

$error = '';
$emailVal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Sesi formulir habis atau tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        $emailVal = (string) ($_POST['email'] ?? '');
        $res = attempt_login($emailVal, (string) ($_POST['password'] ?? ''));
        if ($res['ok']) {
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
    <title>Masuk | <?= e(APP_NAME) ?></title>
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
    <div class="auth-card">
        <div class="auth-brand">
            <div class="brand-mark" aria-hidden="true">K</div>
            <div>
                <h1><?= e(APP_NAME) ?></h1>
                <p><?= e(APP_TAGLINE) ?></p>
            </div>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="login.php" class="form-stack">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= e($emailVal) ?>" placeholder="nama@email.com" autocomplete="email" required autofocus>
            </div>

            <div class="form-group">
                <label for="password">Kata Sandi</label>
                <div class="password-wrap">
                    <input type="password" id="password" name="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required>
                    <button type="button" class="pw-toggle" data-toggle-pw="password" aria-label="Tampilkan kata sandi">Lihat</button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Masuk ke Dashboard</button>
        </form>

        <div class="demo-box">
            <div class="demo-info">
                <strong>Akun Demo Siap Pakai</strong><br>
                Email: <code>demo@kasaman.id</code> &middot; Sandi: <code>demo1234</code>
            </div>
            <button type="button" class="btn btn-outline btn-sm" onclick="fillDemo()">Isi Otomatis</button>
        </div>

        <p class="auth-switch">
            Belum punya akun? <a href="register.php">Daftar akun baru</a>
        </p>
    </div>

    <script src="assets/app.js"></script>
    <script>
        function fillDemo() {
            document.getElementById('email').value = 'demo@kasaman.id';
            document.getElementById('password').value = 'demo1234';
        }
    </script>
</body>
</html>
