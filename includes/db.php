<?php
require_once __DIR__ . '/../config.php';

function get_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    try {
        $justAddedTx = false;
        if (DB_DRIVER === 'sqlite') {
            if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
                throw new RuntimeException(
                    'Ekstensi PHP pdo_sqlite belum aktif. Aktifkan extension=pdo_sqlite di php.ini atau ubah DB_DRIVER ke "mysql" di config.php.'
                );
            }
            $dataDir = dirname(SQLITE_PATH);
            if (!is_dir($dataDir)) {
                mkdir($dataDir, 0775, true);
            }
            $pdo = new PDO('sqlite:' . SQLITE_PATH);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $pdo->exec('PRAGMA foreign_keys = ON;');
            $justAddedTx = init_sqlite_schema($pdo);
        } else {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                MYSQL_HOST,
                MYSQL_PORT,
                MYSQL_DB
            );
            $pdoOptions = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ];
            if (defined('MYSQL_SSL') && MYSQL_SSL) {
                if (defined('MYSQL_SSL_CA') && MYSQL_SSL_CA !== '' && is_file(MYSQL_SSL_CA) && defined('PDO::MYSQL_ATTR_SSL_CA')) {
                    $pdoOptions[PDO::MYSQL_ATTR_SSL_CA] = MYSQL_SSL_CA;
                }
                if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
                    $pdoOptions[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
                }
            }
            $pdo = new PDO($dsn, MYSQL_USER, MYSQL_PASS, $pdoOptions);
            $justAddedTx = init_mysql_schema($pdo);
        }

        seed_demo_account($pdo, $justAddedTx);
        return $pdo;
    } catch (Throwable $e) {
        http_response_code(500);
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Gagal Koneksi Database</title>';
        echo '<style>body{font-family:system-ui,sans-serif;background:#f8fafc;color:#1e293b;padding:2rem;}';
        echo '.box{max-width:640px;margin:3rem auto;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:1.75rem;}';
        echo 'code{background:#f1f5f9;padding:2px 6px;border-radius:4px;}</style></head><body>';
        echo '<div class="box"><h2>Koneksi Database Bermasalah</h2>';
        echo '<p>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>';
        echo '<p>Periksa pengaturan pada file <code>config.php</code> atau lihat panduan di <code>README.md</code>.</p></div></body></html>';
        exit;
    }
}

function init_sqlite_schema(PDO $pdo): bool
{
    $hadTxTable = (bool) $pdo->query("SELECT 1 FROM sqlite_master WHERE type='table' AND name='transactions' LIMIT 1")->fetchColumn();

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            monthly_income REAL NOT NULL DEFAULT 0,
            current_balance REAL NOT NULL DEFAULT 0,
            income_mode TEXT NOT NULL DEFAULT 'fixed',
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS debts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            type TEXT NOT NULL CHECK(type IN ('hutang', 'piutang')),
            person_name TEXT NOT NULL,
            whatsapp TEXT DEFAULT '',
            title TEXT NOT NULL,
            total_amount REAL NOT NULL,
            paid_amount REAL NOT NULL DEFAULT 0,
            monthly_installment REAL NOT NULL DEFAULT 0,
            interest_rate REAL NOT NULL DEFAULT 0,
            due_date TEXT DEFAULT NULL,
            status TEXT NOT NULL DEFAULT 'aktif' CHECK(status IN ('aktif', 'lunas')),
            notes TEXT DEFAULT '',
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS bills (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            name TEXT NOT NULL,
            category TEXT NOT NULL DEFAULT 'Utilitas',
            amount REAL NOT NULL,
            due_day INTEGER NOT NULL DEFAULT 1,
            is_subscription INTEGER NOT NULL DEFAULT 0,
            is_paid INTEGER NOT NULL DEFAULT 0,
            last_paid_month TEXT DEFAULT NULL,
            notes TEXT DEFAULT '',
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS savings (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            goal_name TEXT NOT NULL,
            category TEXT NOT NULL DEFAULT 'Tujuan',
            target_amount REAL NOT NULL,
            current_amount REAL NOT NULL DEFAULT 0,
            monthly_target REAL NOT NULL DEFAULT 0,
            target_months INTEGER NOT NULL DEFAULT 12,
            is_emergency INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS transactions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            type TEXT NOT NULL CHECK(type IN ('pemasukan', 'pengeluaran')),
            category TEXT NOT NULL DEFAULT 'Lainnya',
            title TEXT NOT NULL,
            amount REAL NOT NULL,
            tx_date TEXT NOT NULL,
            notes TEXT DEFAULT '',
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS activity_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            entity_type TEXT NOT NULL CHECK(entity_type IN ('debt', 'saving', 'bill')),
            entity_id INTEGER NOT NULL,
            entity_title TEXT NOT NULL,
            action_type TEXT NOT NULL,
            amount REAL NOT NULL DEFAULT 0,
            note TEXT DEFAULT '',
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS login_attempts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            ip_address TEXT NOT NULL,
            email TEXT NOT NULL,
            failed_count INTEGER NOT NULL DEFAULT 0,
            locked_until TEXT DEFAULT NULL,
            updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE(ip_address, email)
        );

        CREATE INDEX IF NOT EXISTS idx_debts_user_status ON debts(user_id, status);
        CREATE INDEX IF NOT EXISTS idx_bills_user_paid ON bills(user_id, is_paid);
        CREATE INDEX IF NOT EXISTS idx_savings_user ON savings(user_id);
        CREATE INDEX IF NOT EXISTS idx_transactions_user_date ON transactions(user_id, tx_date);
        CREATE INDEX IF NOT EXISTS idx_logs_user_entity ON activity_logs(user_id, entity_type, entity_id);
    ");

    return !$hadTxTable;
}

function init_mysql_schema(PDO $pdo): bool
{
    $hadTxTable = (bool) $pdo->query("SHOW TABLES LIKE 'transactions'")->fetchColumn();

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(160) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            monthly_income DECIMAL(15,2) NOT NULL DEFAULT 0,
            current_balance DECIMAL(15,2) NOT NULL DEFAULT 0,
            income_mode VARCHAR(20) NOT NULL DEFAULT 'fixed',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

        CREATE TABLE IF NOT EXISTS debts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            type ENUM('hutang', 'piutang') NOT NULL,
            person_name VARCHAR(120) NOT NULL,
            whatsapp VARCHAR(30) DEFAULT '',
            title VARCHAR(160) NOT NULL,
            total_amount DECIMAL(15,2) NOT NULL,
            paid_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
            monthly_installment DECIMAL(15,2) NOT NULL DEFAULT 0,
            interest_rate DECIMAL(5,2) NOT NULL DEFAULT 0,
            due_date DATE NULL,
            status ENUM('aktif', 'lunas') NOT NULL DEFAULT 'aktif',
            notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_debts_user_status (user_id, status),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

        CREATE TABLE IF NOT EXISTS bills (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            name VARCHAR(140) NOT NULL,
            category VARCHAR(60) NOT NULL DEFAULT 'Utilitas',
            amount DECIMAL(15,2) NOT NULL,
            due_day TINYINT NOT NULL DEFAULT 1,
            is_subscription TINYINT(1) NOT NULL DEFAULT 0,
            is_paid TINYINT(1) NOT NULL DEFAULT 0,
            last_paid_month VARCHAR(7) DEFAULT NULL,
            notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_bills_user_paid (user_id, is_paid),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

        CREATE TABLE IF NOT EXISTS savings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            goal_name VARCHAR(140) NOT NULL,
            category VARCHAR(60) NOT NULL DEFAULT 'Tujuan',
            target_amount DECIMAL(15,2) NOT NULL,
            current_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
            monthly_target DECIMAL(15,2) NOT NULL DEFAULT 0,
            target_months INT NOT NULL DEFAULT 12,
            is_emergency TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_savings_user (user_id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

        CREATE TABLE IF NOT EXISTS transactions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            type ENUM('pemasukan', 'pengeluaran') NOT NULL,
            category VARCHAR(60) NOT NULL DEFAULT 'Lainnya',
            title VARCHAR(160) NOT NULL,
            amount DECIMAL(15,2) NOT NULL,
            tx_date DATE NOT NULL,
            notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_transactions_user_date (user_id, tx_date),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

        CREATE TABLE IF NOT EXISTS activity_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            entity_type ENUM('debt', 'saving', 'bill') NOT NULL,
            entity_id INT NOT NULL,
            entity_title VARCHAR(160) NOT NULL,
            action_type VARCHAR(30) NOT NULL,
            amount DECIMAL(15,2) NOT NULL DEFAULT 0,
            note TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_logs_user_entity (user_id, entity_type, entity_id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

        CREATE TABLE IF NOT EXISTS login_attempts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ip_address VARCHAR(45) NOT NULL,
            email VARCHAR(160) NOT NULL,
            failed_count INT NOT NULL DEFAULT 0,
            locked_until DATETIME NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_attempt_ip_email (ip_address, email)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    return !$hadTxTable;
}

function seed_demo_cashflow(PDO $pdo, int $uid): void
{
    $txCheck = $pdo->prepare('SELECT COUNT(*) FROM transactions WHERE user_id = ?');
    $txCheck->execute([$uid]);
    if ((int) $txCheck->fetchColumn() > 0) {
        return;
    }

    $insTx = $pdo->prepare(
        'INSERT INTO transactions (user_id, type, category, title, amount, tx_date, notes) VALUES (?, ?, ?, ?, ?, ?, ?)'
    );

    // Data contoh 5 bulan untuk grafik tren bulanan + transaksi bulan ini
    $baseMonth = new DateTime(date('Y-m-01'));
    $history = [
        ['-4 months', 'pemasukan', 'Gaji', 'Gaji Bulanan', 6200000, 'Gaji pokok'],
        ['-4 months', 'pengeluaran', 'Makan & Minum', 'Belanja Dapur & Makan', 1750000, 'Kebutuhan bulanan'],
        ['-4 months', 'pengeluaran', 'Transportasi', 'BBM & Transport', 520000, 'Rutin kerja'],
        ['-3 months', 'pemasukan', 'Gaji', 'Gaji Bulanan', 6500000, ''],
        ['-3 months', 'pengeluaran', 'Makan & Minum', 'Makan & Belanja Rumah', 1850000, ''],
        ['-3 months', 'pengeluaran', 'Kesehatan', 'Periksa Gigi & Vitamin', 450000, ''],
        ['-2 months', 'pemasukan', 'Gaji', 'Gaji Bulanan', 6500000, ''],
        ['-2 months', 'pemasukan', 'Bonus / Proyek', 'Proyek Desain Akhir Pekan', 900000, 'Tambahan freelance'],
        ['-2 months', 'pengeluaran', 'Makan & Minum', 'Makan & Kopi', 1650000, ''],
        ['-2 months', 'pengeluaran', 'Belanja', 'Perlengkapan Kerja', 780000, ''],
        ['-1 month', 'pemasukan', 'Gaji', 'Gaji Bulanan', 6500000, ''],
        ['-1 month', 'pengeluaran', 'Makan & Minum', 'Belanja Bahan Masak & Makan', 1720000, ''],
        ['-1 month', 'pengeluaran', 'Transportasi', 'Transportasi & Servis Motor', 640000, ''],
        ['-1 month', 'pengeluaran', 'Hiburan', 'Nonton & Hangout', 380000, ''],
    ];

    foreach ($history as [$mod, $type, $cat, $title, $amt, $note]) {
        $d = (clone $baseMonth)->modify($mod);
        $day = $type === 'pemasukan' ? '01' : '14';
        $insTx->execute([$uid, $type, $cat, $title, $amt, $d->format('Y-m-' . $day), $note]);
    }

    // Transaksi bulan berjalan
    $curYm = date('Y-m');
    $todayDay = (int) date('j');
    $insTx->execute([$uid, 'pemasukan', 'Gaji', 'Gaji Bulan Ini', 6500000, $curYm . '-01', 'Masuk rekening utama']);
    $insTx->execute([$uid, 'pengeluaran', 'Makan & Minum', 'Belanja Mingguan & Makan Siang', 685000, date('Y-m-d', strtotime('-2 days')), 'Pasar & katering kerja']);
    $insTx->execute([$uid, 'pengeluaran', 'Transportasi', 'Isi BBM & Parkir', 165000, date('Y-m-d', strtotime('-1 days')), '']);
    if ($todayDay >= 5) {
        $insTx->execute([$uid, 'pengeluaran', 'Tagihan', 'Bayar Sewa Kos', 1200000, $curYm . '-05', 'Transfer ke ibu kos']);
    }

    // Contoh riwayat cicilan & mutasi tabungan awal
    $logStmt = $pdo->prepare(
        'INSERT INTO activity_logs (user_id, entity_type, entity_id, entity_title, action_type, amount, note) VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $debts = $pdo->prepare('SELECT id, title FROM debts WHERE user_id = ? AND paid_amount > 0 LIMIT 2');
    $debts->execute([$uid]);
    foreach ($debts->fetchAll() as $d) {
        $logStmt->execute([$uid, 'debt', (int) $d['id'], $d['title'], 'pay', 500000, 'Riwayat cicilan sebelumnya']);
    }
    $savs = $pdo->prepare('SELECT id, goal_name FROM savings WHERE user_id = ? AND current_amount > 0 LIMIT 2');
    $savs->execute([$uid]);
    foreach ($savs->fetchAll() as $s) {
        $logStmt->execute([$uid, 'saving', (int) $s['id'], $s['goal_name'], 'deposit', 750000, 'Setoran rutin bulan lalu']);
    }
}

function seed_demo_account(PDO $pdo, bool $seedNewTablesIfExisting = false): void
{
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $stmt->execute(['demo@kasaman.id']);
    $existing = $stmt->fetch();
    if ($existing) {
        if ($seedNewTablesIfExisting) {
            seed_demo_cashflow($pdo, (int) $existing['id']);
        }
        return;
    }

    $hash = password_hash('demo1234', PASSWORD_DEFAULT);
    $insertUser = $pdo->prepare(
        'INSERT INTO users (name, email, password_hash, monthly_income, current_balance, income_mode) VALUES (?, ?, ?, ?, ?, ?)'
    );
    $insertUser->execute(['Pengguna Demo', 'demo@kasaman.id', $hash, 6500000, 4850000, 'fixed']);
    $uid = (int) $pdo->lastInsertId();

    $today = new DateTime();
    $d1 = (clone $today)->modify('+4 days')->format('Y-m-d');
    $d2 = (clone $today)->modify('+12 days')->format('Y-m-d');
    $d3 = (clone $today)->modify('+3 days')->format('Y-m-d');
    $d4 = (clone $today)->modify('+15 days')->format('Y-m-d');

    $insertDebt = $pdo->prepare(
        'INSERT INTO debts (user_id, type, person_name, whatsapp, title, total_amount, paid_amount, monthly_installment, interest_rate, due_date, status, notes)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $insertDebt->execute([$uid, 'hutang', 'Bank Digital', '', 'Cicilan Laptop Kerja', 4500000, 1500000, 500000, 1.5, $d1, 'aktif', 'Tenor 9 bulan, sisa 6x cicilan']);
    $insertDebt->execute([$uid, 'hutang', 'Koperasi Kantor', '', 'Pinjaman Renovasi Kecil', 2400000, 800000, 400000, 0.8, $d2, 'aktif', 'Potong mandiri tiap tanggal 25']);
    $insertDebt->execute([$uid, 'piutang', 'Raka Pratama', '6281234567890', 'Talangan Tiket Kereta', 650000, 200000, 250000, 0, $d3, 'aktif', 'Janji lunasi setelah gajian']);
    $insertDebt->execute([$uid, 'piutang', 'Dina Sari', '6285678901234', 'Patungan Beli Alat', 350000, 0, 350000, 0, $d4, 'aktif', 'Belum dicicil']);

    $currentMonth = date('Y-m');
    $daySoon = min(28, (int) date('j') + 3);
    $dayMid  = min(28, (int) date('j') + 8);

    $insertBill = $pdo->prepare(
        'INSERT INTO bills (user_id, name, category, amount, due_day, is_subscription, is_paid, last_paid_month, notes)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $insertBill->execute([$uid, 'Sewa Kos / Tempat Tinggal', 'Hunian', 1200000, 5, 0, 1, $currentMonth, 'Transfer ke ibu kos']);
    $insertBill->execute([$uid, 'Internet WiFi Rumah', 'Utilitas', 320000, $daySoon, 1, 0, null, 'Paket 50 Mbps']);
    $insertBill->execute([$uid, 'Token Listrik', 'Utilitas', 250000, $dayMid, 0, 0, null, 'Rata-rata bulanan']);
    $insertBill->execute([$uid, 'Langganan Cloud & Musik', 'Langganan', 119000, 20, 1, 0, null, 'Auto-debit kartu debit']);

    $insertSaving = $pdo->prepare(
        'INSERT INTO savings (user_id, goal_name, category, target_amount, current_amount, monthly_target, target_months, is_emergency)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $insertSaving->execute([$uid, 'Dana Darurat (6 Bulan)', 'Keamanan', 18000000, 7200000, 750000, 15, 1]);
    $insertSaving->execute([$uid, 'Upgrade HP & Kerja', 'Produktif', 5000000, 1850000, 450000, 7, 0]);
    $insertSaving->execute([$uid, 'Dana Penyangga Bulan Sepi', 'Cadangan', 3000000, 1200000, 300000, 6, 1]);

    seed_demo_cashflow($pdo, $uid);
}
