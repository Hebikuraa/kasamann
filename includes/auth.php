<?php
require_once __DIR__ . '/db.php';

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token) && isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $pdo = get_db();
    $stmt = $pdo->prepare('SELECT id, name, email, monthly_income, current_balance, income_mode, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        unset($_SESSION['user_id']);
        return null;
    }
    return $user;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        header('Location: login.php');
        exit;
    }
    return $user;
}

function client_ip(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
    return substr($ip, 0, 45);
}

function attempt_login(string $email, string $password): array
{
    $email = strtolower(trim($email));
    if ($email === '' || $password === '') {
        return ['ok' => false, 'error' => 'Email dan kata sandi wajib diisi.'];
    }

    $pdo = get_db();
    $ip = client_ip();
    $now = time();

    $attStmt = $pdo->prepare('SELECT id, failed_count, locked_until FROM login_attempts WHERE ip_address = ? AND email = ? LIMIT 1');
    $attStmt->execute([$ip, $email]);
    $attempt = $attStmt->fetch();

    if ($attempt && !empty($attempt['locked_until'])) {
        $lockTs = strtotime($attempt['locked_until']);
        if ($lockTs !== false && $lockTs > $now) {
            $waitMins = (int) max(1, ceil(($lockTs - $now) / 60));
            return [
                'ok' => false,
                'error' => "Terlalu banyak percobaan masuk yang gagal. Tunggu sekitar {$waitMins} menit lalu coba lagi.",
            ];
        }
    }

    $stmt = $pdo->prepare('SELECT * FROM users WHERE LOWER(email) = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        $prevFails = ($attempt && (empty($attempt['locked_until']) || strtotime($attempt['locked_until']) <= $now))
            ? (int) $attempt['failed_count']
            : 0;
        $nextFails = $prevFails + 1;
        $maxFails = 5;
        $lockedUntil = $nextFails >= $maxFails ? date('Y-m-d H:i:s', $now + 300) : null;
        $nowStr = date('Y-m-d H:i:s', $now);

        if ($attempt) {
            $upd = $pdo->prepare('UPDATE login_attempts SET failed_count = ?, locked_until = ?, updated_at = ? WHERE id = ?');
            $upd->execute([$nextFails, $lockedUntil, $nowStr, (int) $attempt['id']]);
        } else {
            $ins = $pdo->prepare('INSERT INTO login_attempts (ip_address, email, failed_count, locked_until, updated_at) VALUES (?, ?, ?, ?, ?)');
            $ins->execute([$ip, $email, $nextFails, $lockedUntil, $nowStr]);
        }

        if ($nextFails >= $maxFails) {
            return [
                'ok' => false,
                'error' => 'Terlalu banyak percobaan masuk yang gagal. Akun dikunci sementara selama 5 menit dari perangkat ini.',
            ];
        }
        $msg = 'Email atau kata sandi belum cocok. Periksa kembali penulisan email dan kata sandimu.';
        if ($nextFails >= 3) {
            $left = $maxFails - $nextFails;
            $msg .= " Sisa {$left} percobaan sebelum jeda 5 menit.";
        }
        return ['ok' => false, 'error' => $msg];
    }

    if ($attempt) {
        $del = $pdo->prepare('DELETE FROM login_attempts WHERE id = ?');
        $del->execute([(int) $attempt['id']]);
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    return ['ok' => true, 'user' => $user];
}

function register_user(string $name, string $email, string $password, float $income, float $balance, string $incomeMode): array
{
    $name = trim($name);
    $email = strtolower(trim($email));
    $incomeMode = in_array($incomeMode, ['fixed', 'freelance'], true) ? $incomeMode : 'fixed';

    if ($name === '' || mb_strlen($name, 'UTF-8') < 2) {
        return ['ok' => false, 'error' => 'Nama lengkap minimal 2 karakter.'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Format email belum lengkap. Contoh: nama@domain.com.'];
    }
    if (strlen($password) < 6) {
        return ['ok' => false, 'error' => 'Kata sandi minimal 6 karakter.'];
    }

    $pdo = get_db();
    $check = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = ? LIMIT 1');
    $check->execute([$email]);
    if ($check->fetch()) {
        return ['ok' => false, 'error' => 'Email ini sudah terdaftar. Masuk memakai akun tersebut atau gunakan email lain.'];
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare(
        'INSERT INTO users (name, email, password_hash, monthly_income, current_balance, income_mode) VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$name, $email, $hash, max(0, $income), max(0, $balance), $incomeMode]);
    $newId = (int) $pdo->lastInsertId();

    $saving = $pdo->prepare(
        'INSERT INTO savings (user_id, goal_name, category, target_amount, current_amount, monthly_target, target_months, is_emergency)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $targetEmergency = max(3000000, $income * 3);
    $monthlyEmergency = round($targetEmergency / 12);
    $saving->execute([$newId, 'Dana Darurat Awal', 'Keamanan', $targetEmergency, 0, $monthlyEmergency, 12, 1]);

    session_regenerate_id(true);
    $_SESSION['user_id'] = $newId;
    return ['ok' => true, 'user_id' => $newId];
}
