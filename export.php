<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user = require_login();
$pdo = get_db();
$snap = get_financial_snapshot($pdo, $user);

/**
 * Mencegah CSV Formula Injection pada Excel/Spreadsheet saat sel diawali =, +, -, @, tab, atau CR.
 */
function csv_safe($value): string
{
    $str = (string) $value;
    if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str) === 1) {
        return "'" . $str;
    }
    return $str;
}

$filename = 'laporan-kasaman-' . date('Y-m-d') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'w');
fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

fputcsv($out, ['LAPORAN ARUS KAS PRIBADI - KASAMAN']);
fputcsv($out, ['Nama Akun', csv_safe($user['name'])]);
fputcsv($out, ['Tanggal Ekspor', date('Y-m-d H:i')]);
fputcsv($out, []);

fputcsv($out, ['RINGKASAN UTAMA', 'NOMINAL (Rp)']);
fputcsv($out, ['Saldo Saat Ini', $user['current_balance']]);
fputcsv($out, ['Pemasukan Bulanan (Profil)', $user['monthly_income']]);
fputcsv($out, ['Pemasukan Tercatat Bulan Ini', $snap['month_cashflow']['income']]);
fputcsv($out, ['Pengeluaran Tercatat Bulan Ini', $snap['month_cashflow']['expense']]);
fputcsv($out, ['Uang Aman Dipakai', $snap['safe_to_spend']]);
fputcsv($out, ['Total Sisa Utang', $snap['total_hutang']]);
fputcsv($out, ['Total Sisa Piutang', $snap['total_piutang']]);
fputcsv($out, ['Tagihan Belum Lunas', $snap['unpaid_bills_monthly']]);
fputcsv($out, ['Total Tabungan Terkumpul', $snap['total_saved']]);
fputcsv($out, ['Skor Kesehatan Finansial', $snap['health_score'] . '/100 (' . $snap['health_label'] . ')']);
fputcsv($out, []);

fputcsv($out, ['ARUS KAS HARIAN (100 TRANSAKSI TERBARU)']);
fputcsv($out, ['Tanggal', 'Jenis', 'Kategori', 'Keterangan', 'Nominal', 'Catatan']);
foreach ($snap['transactions'] as $tx) {
    fputcsv($out, [
        csv_safe($tx['tx_date']),
        $tx['type'],
        csv_safe($tx['category']),
        csv_safe($tx['title']),
        $tx['amount'],
        csv_safe($tx['notes']),
    ]);
}
fputcsv($out, []);

fputcsv($out, ['UTANG & PIUTANG']);
fputcsv($out, ['Jenis', 'Pihak', 'Judul', 'Total', 'Terbayar', 'Sisa', 'Cicilan/Bln', 'Bunga %', 'Jatuh Tempo', 'Status']);
foreach ($snap['debts'] as $d) {
    $rem = max(0, (float) $d['total_amount'] - (float) $d['paid_amount']);
    $typeLabel = $d['type'] === 'hutang' ? 'utang' : 'piutang';
    fputcsv($out, [
        $typeLabel,
        csv_safe($d['person_name']),
        csv_safe($d['title']),
        $d['total_amount'],
        $d['paid_amount'],
        $rem,
        $d['monthly_installment'],
        $d['interest_rate'],
        csv_safe($d['due_date']),
        $d['status'],
    ]);
}
fputcsv($out, []);

fputcsv($out, ['TAGIHAN BULANAN']);
fputcsv($out, ['Nama Tagihan', 'Kategori', 'Nominal', 'Tanggal Tempo', 'Langganan', 'Status']);
foreach ($snap['bills'] as $b) {
    fputcsv($out, [
        csv_safe($b['name']),
        csv_safe($b['category']),
        $b['amount'],
        'Tgl ' . $b['due_day'],
        $b['is_subscription'] ? 'Ya' : 'Tidak',
        $b['is_paid'] ? 'Lunas' : 'Belum Bayar',
    ]);
}
fputcsv($out, []);

fputcsv($out, ['TABUNGAN (GOAL POCKETS)']);
fputcsv($out, ['Tujuan', 'Kategori', 'Target', 'Terkumpul', 'Target/Bulan', 'Dana Darurat']);
foreach ($snap['savings'] as $s) {
    fputcsv($out, [
        csv_safe($s['goal_name']),
        csv_safe($s['category']),
        $s['target_amount'],
        $s['current_amount'],
        $s['monthly_target'],
        $s['is_emergency'] ? 'Ya' : 'Tidak',
    ]);
}

fclose($out);
exit;
