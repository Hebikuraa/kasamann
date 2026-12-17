<?php

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function rupiah(float $amount): string
{
    $prefix = $amount < 0 ? '-Rp ' : 'Rp ';
    return $prefix . number_format(abs($amount), 0, ',', '.');
}

function money_span(float $amount, string $extraClass = ''): string
{
    $cls = trim('money-val ' . $extraClass);
    return '<span class="' . e($cls) . '">' . e(rupiah($amount)) . '</span>';
}

function format_date_id(?string $dateStr): string
{
    if (empty($dateStr)) {
        return 'Tanpa tanggal';
    }
    $ts = strtotime($dateStr);
    if ($ts === false) {
        return $dateStr;
    }
    $months = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    return date('j', $ts) . ' ' . $months[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}

/**
 * Normalisasi nomor WhatsApp Indonesia ke format internasional 628...
 */
function normalize_whatsapp(?string $phone): string
{
    $digits = preg_replace('/[^0-9]/', '', (string) $phone);
    if ($digits === '' || $digits === null) {
        return '';
    }
    if (str_starts_with($digits, '0')) {
        return '62' . substr($digits, 1);
    }
    if (str_starts_with($digits, '8') && strlen($digits) >= 9) {
        return '62' . $digits;
    }
    return $digits;
}

/**
 * Status jatuh tempo untuk catatan utang atau piutang aktif.
 */
function debt_due_info(?string $dateStr, string $status): array
{
    if ($status === 'lunas') {
        return ['label' => 'Lunas', 'badge' => 'badge-success', 'days_left' => null];
    }
    if (empty($dateStr)) {
        return ['label' => 'Tanpa tempo', 'badge' => 'badge-neutral', 'days_left' => null];
    }
    $dueTs = strtotime($dateStr);
    if ($dueTs === false) {
        return ['label' => 'Tanpa tempo', 'badge' => 'badge-neutral', 'days_left' => null];
    }
    $todayTs = strtotime(date('Y-m-d'));
    $diff = (int) round(($dueTs - $todayTs) / 86400);

    if ($diff < 0) {
        return ['label' => 'Lewat ' . abs($diff) . ' hari', 'badge' => 'badge-danger', 'days_left' => $diff];
    }
    if ($diff === 0) {
        return ['label' => 'Tempo hari ini', 'badge' => 'badge-danger', 'days_left' => 0];
    }
    if ($diff <= 5) {
        return ['label' => $diff . ' hari lagi', 'badge' => 'badge-warning', 'days_left' => $diff];
    }
    return ['label' => format_date_id($dateStr), 'badge' => 'badge-neutral', 'days_left' => $diff];
}

function bill_status_info(array $bill): array
{
    if ((int) $bill['is_paid'] === 1) {
        return ['label' => 'Lunas', 'badge' => 'badge-success', 'days_left' => 99];
    }

    $today = (int) date('j');
    $daysInMonth = (int) date('t');
    $dueDay = min($daysInMonth, max(1, (int) $bill['due_day']));
    $diff = $dueDay - $today;

    if ($diff < 0) {
        return ['label' => 'Lewat ' . abs($diff) . ' hari', 'badge' => 'badge-danger', 'days_left' => $diff];
    }
    if ($diff === 0) {
        return ['label' => 'Tempo hari ini', 'badge' => 'badge-danger', 'days_left' => 0];
    }
    if ($diff <= 5) {
        return ['label' => $diff . ' hari lagi', 'badge' => 'badge-warning', 'days_left' => $diff];
    }
    return ['label' => 'Tgl ' . $dueDay, 'badge' => 'badge-neutral', 'days_left' => $diff];
}

/**
 * Reset otomatis tagihan yang lunas pada bulan kalender sebelumnya saat berganti bulan.
 */
function auto_rollover_bills(PDO $pdo, int $uid): int
{
    $currentMonth = date('Y-m');
    $stmt = $pdo->prepare(
        'UPDATE bills
         SET is_paid = 0, last_paid_month = NULL
         WHERE user_id = ? AND is_paid = 1 AND last_paid_month IS NOT NULL AND last_paid_month < ?'
    );
    $stmt->execute([$uid, $currentMonth]);
    return $stmt->rowCount();
}

function record_activity_log(
    PDO $pdo,
    int $uid,
    string $entityType,
    int $entityId,
    string $entityTitle,
    string $actionType,
    float $amount,
    string $note = ''
): void {
    $stmt = $pdo->prepare(
        'INSERT INTO activity_logs (user_id, entity_type, entity_id, entity_title, action_type, amount, note)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$uid, $entityType, $entityId, $entityTitle, $actionType, $amount, $note]);
}

function get_grouped_activity_logs(PDO $pdo, int $uid, string $entityType): array
{
    $stmt = $pdo->prepare(
        'SELECT * FROM activity_logs WHERE user_id = ? AND entity_type = ? ORDER BY id DESC LIMIT 120'
    );
    $stmt->execute([$uid, $entityType]);
    $grouped = [];
    foreach ($stmt->fetchAll() as $row) {
        $eid = (int) $row['entity_id'];
        if (!isset($grouped[$eid])) {
            $grouped[$eid] = [];
        }
        if (count($grouped[$eid]) < 6) {
            $grouped[$eid][] = $row;
        }
    }
    return $grouped;
}

function get_monthly_trend(PDO $pdo, int $uid, int $months = 6): array
{
    $monthNames = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    $buckets = [];
    $base = new DateTime(date('Y-m-01'));
    for ($i = $months - 1; $i >= 0; $i--) {
        $d = (clone $base)->modify("-{$i} months");
        $ym = $d->format('Y-m');
        $buckets[$ym] = [
            'ym' => $ym,
            'label' => $monthNames[(int) $d->format('n')] . ' ' . $d->format('y'),
            'income' => 0.0,
            'expense' => 0.0,
            'net' => 0.0,
        ];
    }

    $startDate = (clone $base)->modify('-' . ($months - 1) . ' months')->format('Y-m-01');
    $stmt = $pdo->prepare('SELECT type, amount, tx_date FROM transactions WHERE user_id = ? AND tx_date >= ?');
    $stmt->execute([$uid, $startDate]);
    foreach ($stmt->fetchAll() as $row) {
        $ym = substr((string) $row['tx_date'], 0, 7);
        if (!isset($buckets[$ym])) {
            continue;
        }
        $amt = (float) $row['amount'];
        if ($row['type'] === 'pemasukan') {
            $buckets[$ym]['income'] += $amt;
        } else {
            $buckets[$ym]['expense'] += $amt;
        }
    }

    foreach ($buckets as &$b) {
        $b['net'] = $b['income'] - $b['expense'];
    }
    unset($b);

    return array_values($buckets);
}

function get_current_month_cashflow(PDO $pdo, int $uid): array
{
    $curStart = date('Y-m-01');
    $curEnd = date('Y-m-t');
    $stmt = $pdo->prepare(
        'SELECT * FROM transactions WHERE user_id = ? AND tx_date BETWEEN ? AND ? ORDER BY tx_date DESC, id DESC'
    );
    $stmt->execute([$uid, $curStart, $curEnd]);
    $rows = $stmt->fetchAll();

    $income = 0.0;
    $expense = 0.0;
    $byCategory = [];

    foreach ($rows as $r) {
        $amt = (float) $r['amount'];
        if ($r['type'] === 'pemasukan') {
            $income += $amt;
        } else {
            $expense += $amt;
            $cat = $r['category'] ?: 'Lainnya';
            $byCategory[$cat] = ($byCategory[$cat] ?? 0.0) + $amt;
        }
    }
    arsort($byCategory);

    return [
        'income' => $income,
        'expense' => $expense,
        'net' => $income - $expense,
        'count' => count($rows),
        'by_category' => $byCategory,
    ];
}

function get_financial_snapshot(PDO $pdo, array $user): array
{
    $uid = (int) $user['id'];

    $debtsStmt = $pdo->prepare('SELECT * FROM debts WHERE user_id = ? ORDER BY status ASC, due_date ASC, id DESC');
    $debtsStmt->execute([$uid]);
    $debts = $debtsStmt->fetchAll();

    $billsStmt = $pdo->prepare('SELECT * FROM bills WHERE user_id = ? ORDER BY is_paid ASC, due_day ASC, id DESC');
    $billsStmt->execute([$uid]);
    $bills = $billsStmt->fetchAll();

    $savingsStmt = $pdo->prepare('SELECT * FROM savings WHERE user_id = ? ORDER BY is_emergency DESC, id DESC');
    $savingsStmt->execute([$uid]);
    $savings = $savingsStmt->fetchAll();

    $txStmt = $pdo->prepare('SELECT * FROM transactions WHERE user_id = ? ORDER BY tx_date DESC, id DESC LIMIT 100');
    $txStmt->execute([$uid]);
    $transactions = $txStmt->fetchAll();

    $totalHutangRemaining = 0.0;
    $totalPiutangRemaining = 0.0;
    $monthlyDebtObligation = 0.0;
    $debtsWithoutInstallment = 0;
    $activeHutangList = [];
    $upcomingItems = [];

    $todayTs = strtotime(date('Y-m-d'));

    foreach ($debts as $d) {
        $remaining = max(0.0, (float) $d['total_amount'] - (float) $d['paid_amount']);
        if ($d['status'] === 'aktif' && $remaining > 0) {
            if ($d['type'] === 'hutang') {
                $totalHutangRemaining += $remaining;
                $inst = (float) $d['monthly_installment'];
                if ($inst > 0) {
                    $monthlyDebtObligation += min($remaining, $inst);
                } else {
                    $debtsWithoutInstallment++;
                }
                $d['remaining'] = $remaining;
                $activeHutangList[] = $d;
            } else {
                $totalPiutangRemaining += $remaining;
            }

            if (!empty($d['due_date'])) {
                $dueTs = strtotime($d['due_date']);
                if ($dueTs !== false) {
                    $daysDiff = (int) round(($dueTs - $todayTs) / 86400);
                    if ($daysDiff <= 7) {
                        $upcomingItems[] = [
                            'kind' => $d['type'] === 'hutang' ? 'Cicilan Utang' : 'Tagih Piutang',
                            'title' => $d['title'] . ' (' . $d['person_name'] . ')',
                            'amount' => (float) $d['monthly_installment'] > 0 ? min($remaining, (float) $d['monthly_installment']) : $remaining,
                            'days_left' => $daysDiff,
                            'date_label' => format_date_id($d['due_date']),
                            'is_receivable' => $d['type'] === 'piutang',
                            'target_page' => 'debts',
                        ];
                    }
                }
            }
        }
    }

    $totalBillsMonthly = 0.0;
    $unpaidBillsMonthly = 0.0;
    $annualSubscriptionCost = 0.0;

    foreach ($bills as $b) {
        $amt = (float) $b['amount'];
        $totalBillsMonthly += $amt;
        if ((int) $b['is_subscription'] === 1) {
            $annualSubscriptionCost += ($amt * 12);
        }
        if ((int) $b['is_paid'] === 0) {
            $unpaidBillsMonthly += $amt;
            $info = bill_status_info($b);
            if ($info['days_left'] <= 7) {
                $daysInMonth = (int) date('t');
                $effectiveDay = min($daysInMonth, max(1, (int) $b['due_day']));
                $upcomingItems[] = [
                    'kind' => 'Tagihan Bulanan',
                    'title' => $b['name'],
                    'amount' => $amt,
                    'days_left' => $info['days_left'],
                    'date_label' => 'Tgl ' . $effectiveDay . ' bulan ini',
                    'is_receivable' => false,
                    'target_page' => 'bills',
                ];
            }
        }
    }

    usort($upcomingItems, static fn($a, $b) => $a['days_left'] <=> $b['days_left']);

    $totalSaved = 0.0;
    $emergencySaved = 0.0;
    $monthlySavingTarget = 0.0;

    foreach ($savings as $s) {
        $cur = (float) $s['current_amount'];
        $tgt = (float) $s['target_amount'];
        $totalSaved += $cur;
        if ((int) $s['is_emergency'] === 1) {
            $emergencySaved += $cur;
        }
        $needed = max(0.0, $tgt - $cur);
        if ($needed > 0) {
            $monthlySavingTarget += min($needed, (float) $s['monthly_target']);
        }
    }

    $income = (float) $user['monthly_income'];
    $balance = (float) $user['current_balance'];

    $safeToSpend = $balance - $unpaidBillsMonthly - $monthlyDebtObligation - $monthlySavingTarget;

    $debtRatio = $income > 0 ? ($monthlyDebtObligation / $income) * 100 : ($monthlyDebtObligation > 0 ? 100.0 : 0.0);
    $savingRatio = $income > 0 ? ($monthlySavingTarget / $income) * 100 : 0.0;
    $monthlyEssentialCost = max(1000000.0, $totalBillsMonthly + $monthlyDebtObligation);
    $emergencyMonths = $emergencySaved / $monthlyEssentialCost;

    if ($income <= 0 && $monthlyDebtObligation > 0) {
        $scoreDebt = 4;
    } else {
        $scoreDebt = $debtRatio <= 15 ? 35 : ($debtRatio <= 30 ? 25 : ($debtRatio <= 45 ? 12 : 4));
    }
    $scoreSaving = $savingRatio >= 20 ? 35 : ($savingRatio >= 10 ? 24 : ($savingRatio > 0 ? 12 : 0));
    $scoreEmergency = $emergencyMonths >= 6 ? 30 : ($emergencyMonths >= 3 ? 22 : ($emergencyMonths >= 1 ? 12 : 5));
    $healthScore = (int) min(100, round($scoreDebt + $scoreSaving + $scoreEmergency));

    if ($healthScore >= 80) {
        $healthLabel = 'Sangat Sehat';
        $healthClass = 'badge-success';
    } elseif ($healthScore >= 60) {
        $healthLabel = 'Cukup Stabil';
        $healthClass = 'badge-info';
    } elseif ($healthScore >= 40) {
        $healthLabel = 'Perlu Penyesuaian';
        $healthClass = 'badge-warning';
    } else {
        $healthLabel = 'Waspada Kas';
        $healthClass = 'badge-danger';
    }

    $warnings = [];
    if ($income <= 0) {
        $warnings[] = [
            'level' => 'warning',
            'text' => 'Pemasukan bulanan masih Rp 0. Isi rata-rata pemasukan bulanan di panel samping atau menu Pengaturan Akun agar rasio utang dan tabungan terhitung akurat.',
        ];
    }
    if ($income > 0 && $debtRatio > 30) {
        $warnings[] = [
            'level' => 'danger',
            'text' => sprintf(
                'Rasio cicilan utang mencapai %.1f%% dari pemasukan bulanan (batas aman 30%%). Prioritaskan pelunasan utang sebelum menambah komitmen baru.',
                $debtRatio
            ),
        ];
    }
    if ($safeToSpend < 0) {
        $warnings[] = [
            'level' => 'danger',
            'text' => 'Saldo saat ini belum cukup menutup seluruh tagihan belum lunas, cicilan, dan target tabungan bulan ini. Tinjau ulang target setoran tabungan sementara atau tagih piutang aktif.',
        ];
    }
    if ($debtsWithoutInstallment > 0) {
        $warnings[] = [
            'level' => 'info',
            'text' => sprintf(
                'Ada %d catatan utang aktif dengan cicilan per bulan Rp 0 sehingga belum dipotong dari Uang Aman Dipakai. Ubah catatan utang jika ingin mencadangkan cicilannya.',
                $debtsWithoutInstallment
            ),
        ];
    }
    if ($income > 0 && $savingRatio < 10) {
        $warnings[] = [
            'level' => 'warning',
            'text' => sprintf(
                'Alokasi tabungan bulanan baru %.1f%% dari pemasukan. Usahakan minimal 10%% sampai 20%% untuk memperkuat cadangan.',
                $savingRatio
            ),
        ];
    }
    if ($emergencyMonths < 3) {
        $warnings[] = [
            'level' => 'warning',
            'text' => sprintf(
                'Ketahanan dana darurat saat ini baru menutup sekitar %.1f bulan kebutuhan wajib. Target ideal minimal 3 sampai 6 bulan.',
                $emergencyMonths
            ),
        ];
    }

    return [
        'debts' => $debts,
        'active_hutang' => $activeHutangList,
        'bills' => $bills,
        'savings' => $savings,
        'transactions' => $transactions,
        'month_cashflow' => get_current_month_cashflow($pdo, $uid),
        'monthly_trend' => get_monthly_trend($pdo, $uid, 6),
        'debt_logs' => get_grouped_activity_logs($pdo, $uid, 'debt'),
        'saving_logs' => get_grouped_activity_logs($pdo, $uid, 'saving'),
        'upcoming' => $upcomingItems,
        'total_hutang' => $totalHutangRemaining,
        'total_piutang' => $totalPiutangRemaining,
        'monthly_debt' => $monthlyDebtObligation,
        'total_bills_monthly' => $totalBillsMonthly,
        'unpaid_bills_monthly' => $unpaidBillsMonthly,
        'annual_subscriptions' => $annualSubscriptionCost,
        'total_saved' => $totalSaved,
        'emergency_saved' => $emergencySaved,
        'monthly_saving_target' => $monthlySavingTarget,
        'safe_to_spend' => $safeToSpend,
        'debt_ratio' => $debtRatio,
        'saving_ratio' => $savingRatio,
        'emergency_months' => $emergencyMonths,
        'health_score' => $healthScore,
        'score_debt' => $scoreDebt,
        'score_saving' => $scoreSaving,
        'score_emergency' => $scoreEmergency,
        'health_label' => $healthLabel,
        'health_class' => $healthClass,
        'warnings' => $warnings,
    ];
}

function simulate_debt_payoff(array $activeHutang, float $extraBudget, string $method = 'snowball'): array
{
    if (empty($activeHutang)) {
        return [
            'months' => 0,
            'total_interest' => 0.0,
            'order' => [],
            'capped' => false,
            'remaining_after_cap' => 0.0,
            'has_zero_installment' => false,
        ];
    }

    $items = [];
    $hasZeroInstallment = false;
    foreach ($activeHutang as $d) {
        $rem = max(0.0, (float) $d['total_amount'] - (float) $d['paid_amount']);
        if ($rem <= 0) {
            continue;
        }
        $inst = (float) $d['monthly_installment'];
        if ($inst <= 0) {
            $hasZeroInstallment = true;
            $minPay = min($rem, max(100000.0, round($rem * 0.1)));
        } else {
            $minPay = $inst;
        }
        $items[] = [
            'title' => $d['title'],
            'person' => $d['person_name'],
            'balance' => $rem,
            'min_pay' => $minPay,
            'rate' => max(0.0, (float) $d['interest_rate']) / 100.0,
        ];
    }

    if (empty($items)) {
        return [
            'months' => 0,
            'total_interest' => 0.0,
            'order' => [],
            'capped' => false,
            'remaining_after_cap' => 0.0,
            'has_zero_installment' => false,
        ];
    }

    usort($items, static function ($a, $b) use ($method) {
        if ($method === 'avalanche') {
            if ($b['rate'] !== $a['rate']) {
                return $b['rate'] <=> $a['rate'];
            }
            return $a['balance'] <=> $b['balance'];
        }
        if ($a['balance'] !== $b['balance']) {
            return $a['balance'] <=> $b['balance'];
        }
        return $b['rate'] <=> $a['rate'];
    });

    $order = array_map(static fn($it) => $it['title'] . ' (' . rupiah($it['balance']) . ')', $items);
    $months = 0;
    $totalInterest = 0.0;
    $maxMonths = 240;
    $remainingAll = 0.0;

    while ($months < $maxMonths) {
        $remainingAll = 0.0;
        foreach ($items as $it) {
            $remainingAll += $it['balance'];
        }
        if ($remainingAll <= 1) {
            $remainingAll = 0.0;
            break;
        }

        $months++;
        $poolExtra = max(0.0, $extraBudget);

        foreach ($items as &$it) {
            if ($it['balance'] <= 0) {
                $poolExtra += $it['min_pay'];
                continue;
            }
            $interest = $it['balance'] * $it['rate'];
            $totalInterest += $interest;
            $it['balance'] += $interest;

            $pay = min($it['balance'], $it['min_pay']);
            $it['balance'] -= $pay;
            if ($it['balance'] < 1) {
                $poolExtra += ($it['min_pay'] - $pay);
                $it['balance'] = 0.0;
            }
        }
        unset($it);

        foreach ($items as &$it) {
            if ($poolExtra <= 0) {
                break;
            }
            if ($it['balance'] <= 0) {
                continue;
            }
            $extraPay = min($it['balance'], $poolExtra);
            $it['balance'] -= $extraPay;
            $poolExtra -= $extraPay;
            if ($it['balance'] < 1) {
                $it['balance'] = 0.0;
            }
        }
        unset($it);
    }

    $remainingAll = 0.0;
    foreach ($items as $it) {
        $remainingAll += $it['balance'];
    }

    return [
        'months' => $months,
        'total_interest' => round($totalInterest),
        'order' => $order,
        'capped' => $remainingAll > 1,
        'remaining_after_cap' => round($remainingAll),
        'has_zero_installment' => $hasZeroInstallment,
    ];
}
