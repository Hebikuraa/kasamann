<?php
/**
 * Konfigurasi Aplikasi KasAman
 * Pusat Kendali Arus Kas Pribadi
 *
 * Mendukung file .env maupun Environment Variables dari layanan hosting (Railway, Render, cPanel, dll).
 * Secara default menggunakan SQLite agar langsung jalan di XAMPP tanpa setup.
 */

function kasaman_load_env(string $path): void
{
    if (!is_file($path) || !is_readable($path)) {
        return;
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        $pos = strpos($line, '=');
        if ($pos === false) {
            continue;
        }
        $key = trim(substr($line, 0, $pos));
        $val = trim(substr($line, $pos + 1));
        if ($key === '') {
            continue;
        }
        if ((str_starts_with($val, '"') && str_ends_with($val, '"')) ||
            (str_starts_with($val, "'") && str_ends_with($val, "'"))) {
            $val = substr($val, 1, -1);
        }
        if (getenv($key) === false && !isset($_ENV[$key])) {
            putenv($key . '=' . $val);
            $_ENV[$key] = $val;
        }
    }
}

function kasaman_env(string $key, string $default = ''): string
{
    $val = getenv($key);
    if ($val !== false && $val !== '') {
        return (string) $val;
    }
    if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
        return (string) $_ENV[$key];
    }
    return $default;
}

kasaman_load_env(__DIR__ . '/.env');

define('APP_NAME', 'KasAman');
define('APP_TAGLINE', 'Pusat Kendali Arus Kas Pribadi');

// Dukungan connection URL (mis. MYSQL_URL / DATABASE_URL dari hosting cloud)
$dbUrl = kasaman_env('MYSQL_URL', kasaman_env('DATABASE_URL', ''));
$parsedHost = '';
$parsedPort = '';
$parsedDb   = '';
$parsedUser = '';
$parsedPass = '';
if ($dbUrl !== '' && str_starts_with($dbUrl, 'mysql')) {
    $parts = parse_url($dbUrl);
    if (is_array($parts)) {
        $parsedHost = (string) ($parts['host'] ?? '');
        $parsedPort = isset($parts['port']) ? (string) $parts['port'] : '';
        $parsedDb   = ltrim((string) ($parts['path'] ?? ''), '/');
        $parsedUser = isset($parts['user']) ? urldecode((string) $parts['user']) : '';
        $parsedPass = isset($parts['pass']) ? urldecode((string) $parts['pass']) : '';
    }
}

$envHost = kasaman_env('MYSQL_HOST', $parsedHost);
$defaultDriver = ($envHost !== '' || $parsedHost !== '') ? 'mysql' : 'sqlite';
define('DB_DRIVER', strtolower(kasaman_env('DB_DRIVER', $defaultDriver)));

// Pengaturan SQLite (aktif jika DB_DRIVER === 'sqlite')
define('SQLITE_PATH', kasaman_env('SQLITE_PATH', __DIR__ . '/data/kasaman.sqlite'));

// Pengaturan MySQL / MariaDB (aktif jika DB_DRIVER === 'mysql')
define('MYSQL_HOST', $envHost !== '' ? $envHost : '127.0.0.1');
define('MYSQL_PORT', kasaman_env('MYSQL_PORT', $parsedPort !== '' ? $parsedPort : '3306'));
define('MYSQL_DB',   kasaman_env('MYSQL_DB',   $parsedDb   !== '' ? $parsedDb   : 'kasaman_db'));
define('MYSQL_USER', kasaman_env('MYSQL_USER', $parsedUser !== '' ? $parsedUser : 'root'));
define('MYSQL_PASS', kasaman_env('MYSQL_PASS', $parsedPass));
define('MYSQL_SSL',  in_array(strtolower(kasaman_env('MYSQL_SSL', 'false')), ['1', 'true', 'yes'], true));
define('MYSQL_SSL_CA', kasaman_env('MYSQL_SSL_CA', ''));

// Zona waktu Indonesia
date_default_timezone_set(kasaman_env('APP_TIMEZONE', 'Asia/Jakarta'));

// Pengaturan sesi yang aman & tahan tutup-buka browser di HP (default 7 hari)
if (session_status() === PHP_SESSION_NONE) {
    $sessionLifetime = max(3600, (int) kasaman_env('SESSION_LIFETIME', '604800'));
    ini_set('session.use_strict_mode', '1');
    ini_set('session.gc_maxlifetime', (string) $sessionLifetime);
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime' => $sessionLifetime,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
