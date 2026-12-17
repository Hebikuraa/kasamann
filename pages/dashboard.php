<?php
$safeClass = $snap['safe_to_spend'] >= 0 ? 'hero-positive' : 'hero-negative';
$score = (int) $snap['health_score'];
$ringCircumference = 163.36;
$ringOffset = round($ringCircumference * (1 - ($score / 100)), 2);

$bal = max(0.0, (float) $user['current_balance']);
$billsUnpaid = (float) $snap['unpaid_bills_monthly'];
$debtDue = (float) $snap['monthly_debt'];
$saveTarget = (float) $snap['monthly_saving_target'];
$safeRemain = max(0.0, (float) $snap['safe_to_spend']);
$barTotal = max(1.0, $bal, $billsUnpaid + $debtDue + $saveTarget);
$pctBills = round(($billsUnpaid / $barTotal) * 100, 1);
$pctDebt = round(($debtDue / $barTotal) * 100, 1);
$pctSave = round(($saveTarget / $barTotal) * 100, 1);
$pctSafe = $bal > 0 ? max(0.0, round(($safeRemain / $barTotal) * 100, 1)) : 0.0;

$trend = $snap['monthly_trend'];
$maxTrend = 1000000.0;
foreach ($trend as $m) {
    $maxTrend = max($maxTrend, (float) $m['income'], (float) $m['expense']);
}
$latestTx = array_slice($snap['transactions'], 0, 5);
?>

<section class="hero-card <?= $safeClass ?>">
    <div class="hero-main">
        <div class="hero-label">Uang Aman Dipakai Bulan Ini</div>
        <div class="hero-amount"><?= money_span($snap['safe_to_spend']) ?></div>
        <p class="hero-formula">
            Saldo saat ini (<?= money_span((float) $user['current_balance']) ?>) dikurangi sisa tagihan belum lunas (<?= money_span($snap['unpaid_bills_monthly']) ?>), cicilan bulan ini (<?= money_span($snap['monthly_debt']) ?>), dan target tabungan (<?= money_span($snap['monthly_saving_target']) ?>).
        </p>

        <?php if ($bal > 0 || ($billsUnpaid + $debtDue + $saveTarget) > 0): ?>
            <div class="allocation-strip" aria-label="Proporsi alokasi saldo bulan ini">
                <div class="allocation-bar">
                    <?php if ($pctBills > 0): ?>
                        <span class="alloc-seg seg-bill" style="width: <?= $pctBills ?>%" title="Tagihan belum lunas"></span>
                    <?php endif; ?>
                    <?php if ($pctDebt > 0): ?>
                        <span class="alloc-seg seg-debt" style="width: <?= $pctDebt ?>%" title="Cicilan utang"></span>
                    <?php endif; ?>
                    <?php if ($pctSave > 0): ?>
                        <span class="alloc-seg seg-save" style="width: <?= $pctSave ?>%" title="Target tabungan"></span>
                    <?php endif; ?>
                    <?php if ($pctSafe > 0): ?>
                        <span class="alloc-seg seg-safe" style="width: <?= $pctSafe ?>%" title="Uang aman dipakai"></span>
                    <?php endif; ?>
                </div>
                <div class="allocation-legend">
                    <span><i class="legend-dot seg-bill"></i> Tagihan <?= $pctBills ?>%</span>
                    <span><i class="legend-dot seg-debt"></i> Cicilan <?= $pctDebt ?>%</span>
                    <span><i class="legend-dot seg-save"></i> Tabungan <?= $pctSave ?>%</span>
                    <span><i class="legend-dot seg-safe"></i> Uang Aman <?= $pctSafe ?>%</span>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="hero-score">
        <div class="score-ring-wrap">
            <svg class="score-svg" viewBox="0 0 64 64" width="70" height="70" aria-hidden="true">
                <circle class="score-track" cx="32" cy="32" r="26"></circle>
                <circle class="score-arc" cx="32" cy="32" r="26"
                        stroke-dasharray="<?= $ringCircumference ?>"
                        stroke-dashoffset="<?= $ringOffset ?>"></circle>
            </svg>
            <div class="score-center">
                <span class="score-number"><?= $score ?></span>
                <span class="score-max">/100</span>
            </div>
        </div>
        <div class="score-meta">
            <div class="score-title">Skor Kesehatan Kas</div>
            <span class="badge <?= e($snap['health_class']) ?>"><?= e($snap['health_label']) ?></span>
            <div class="score-mini">Dana darurat: <?= number_format($snap['emergency_months'], 1, ',', '.') ?> bulan</div>
            <div class="score-breakdown">
                <span>Utang <?= (int) $snap['score_debt'] ?>/35</span>
                <span>Tabungan <?= (int) $snap['score_saving'] ?>/35</span>
                <span>Darurat <?= (int) $snap['score_emergency'] ?>/30</span>
            </div>
        </div>
    </div>
</section>

<?php if (!empty($snap['warnings'])): ?>
    <section class="warning-stack">
        <?php foreach ($snap['warnings'] as $w): ?>
            <div class="notice notice-<?= e($w['level']) ?>">
                <strong><?= $w['level'] === 'info' ? 'Info:' : 'Perhatian:' ?></strong> <?= e($w['text']) ?>
            </div>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<section class="stats-grid">
    <div class="stat-card">
        <div class="stat-head">
            <span>Sisa Utang Aktif</span>
            <span class="dot dot-danger"></span>
        </div>
        <div class="stat-value"><?= money_span($snap['total_hutang']) ?></div>
        <div class="stat-sub">Cicilan bulan ini: <?= money_span($snap['monthly_debt']) ?> (<?= number_format($snap['debt_ratio'], 1, ',', '.') ?>% pemasukan)</div>
    </div>

    <div class="stat-card">
        <div class="stat-head">
            <span>Piutang di Orang Lain</span>
            <span class="dot dot-success"></span>
        </div>
        <div class="stat-value"><?= money_span($snap['total_piutang']) ?></div>
        <div class="stat-sub"><a href="index.php?page=debts#piutang-section">Kelola &amp; kirim pengingat WA</a></div>
    </div>

    <div class="stat-card">
        <div class="stat-head">
            <span>Sisa Tagihan Bulanan</span>
            <span class="dot dot-warning"></span>
        </div>
        <div class="stat-value"><?= money_span($snap['unpaid_bills_monthly']) ?></div>
        <div class="stat-sub">Total rutin: <?= money_span($snap['total_bills_monthly']) ?> / bulan &middot; <a href="index.php?page=bills">Buka tagihan</a></div>
    </div>

    <div class="stat-card">
        <div class="stat-head">
            <span>Total Tabungan Terkumpul</span>
            <span class="dot dot-primary"></span>
        </div>
        <div class="stat-value"><?= money_span($snap['total_saved']) ?></div>
        <div class="stat-sub">Target setor: <?= money_span($snap['monthly_saving_target']) ?> / bulan</div>
    </div>
</section>

<section class="two-col">
    <div class="card">
        <div class="card-header card-header-split">
            <div>
                <h2>Tren Arus Kas 6 Bulan</h2>
                <p class="muted">Perbandingan pemasukan dan pengeluaran dari transaksi harianmu.</p>
            </div>
            <div class="chart-legend">
                <span><i class="legend-dot legend-in"></i> Masuk</span>
                <span><i class="legend-dot legend-out"></i> Keluar</span>
            </div>
        </div>

        <div class="trend-chart-wrap">
            <svg viewBox="0 0 560 185" class="trend-svg" role="img" aria-label="Grafik tren pemasukan dan pengeluaran 6 bulan terakhir">
                <?php for ($g = 0; $g <= 3; $g++):
                    $gy = 18 + ($g * 42);
                ?>
                    <line x1="12" y1="<?= $gy ?>" x2="548" y2="<?= $gy ?>" class="chart-grid-line"></line>
                <?php endfor; ?>

                <?php
                $colWidth = 536 / max(1, count($trend));
                $chartBottom = 144;
                $chartHeight = 124;
                foreach ($trend as $idx => $m):
                    $cx = 12 + ($idx * $colWidth) + ($colWidth / 2);
                    $hIn = $m['income'] > 0 ? max(4, round(($m['income'] / $maxTrend) * $chartHeight)) : 0;
                    $hOut = $m['expense'] > 0 ? max(4, round(($m['expense'] / $maxTrend) * $chartHeight)) : 0;
                ?>
                    <g class="chart-col"
                       tabindex="0"
                       data-month="<?= e($m['label']) ?>"
                       data-in="<?= e(rupiah((float) $m['income'])) ?>"
                       data-out="<?= e(rupiah((float) $m['expense'])) ?>"
                       data-net="<?= e(rupiah((float) $m['net'])) ?>">
                        <rect x="<?= round($cx - 18, 1) ?>" y="<?= $chartBottom - $hIn ?>" width="16" height="<?= $hIn ?>" rx="4" class="bar-in">
                            <title><?= e($m['label']) ?> Pemasukan: <?= e(rupiah((float) $m['income'])) ?></title>
                        </rect>
                        <rect x="<?= round($cx + 2, 1) ?>" y="<?= $chartBottom - $hOut ?>" width="16" height="<?= $hOut ?>" rx="4" class="bar-out">
                            <title><?= e($m['label']) ?> Pengeluaran: <?= e(rupiah((float) $m['expense'])) ?></title>
                        </rect>
                        <text x="<?= round($cx, 1) ?>" y="168" text-anchor="middle" class="chart-x-label"><?= e($m['label']) ?></text>
                    </g>
                <?php endforeach; ?>
            </svg>
            <div class="chart-readout" id="chartReadout">
                Bulan ini: Masuk <strong class="money-val"><?= e(rupiah($snap['month_cashflow']['income'])) ?></strong> &middot; Keluar <strong class="money-val"><?= e(rupiah($snap['month_cashflow']['expense'])) ?></strong>
            </div>
        </div>

        <div class="divider"></div>
        <div class="card-header card-header-split" style="margin-bottom: 0.65rem;">
            <h3>Transaksi Terbaru</h3>
            <a href="index.php?page=transactions" class="btn btn-outline btn-sm">Lihat Semua</a>
        </div>
        <?php if (empty($latestTx)): ?>
            <div class="empty-state">Belum ada transaksi harian. Catat lewat formulir cepat di samping.</div>
        <?php else: ?>
            <div class="list-stack">
                <?php foreach ($latestTx as $tx):
                    $isIn = $tx['type'] === 'pemasukan';
                ?>
                    <div class="list-row list-row-compact">
                        <div>
                            <div class="row-title"><?= e($tx['title']) ?></div>
                            <div class="row-sub"><?= e($tx['category']) ?> &middot; <?= e(format_date_id($tx['tx_date'])) ?></div>
                        </div>
                        <div class="row-amount <?= $isIn ? 'text-success' : 'text-danger' ?>">
                            <?= $isIn ? '+' : '-' ?><?= money_span((float) $tx['amount']) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h2>Catat Transaksi Cepat</h2>
                <p class="muted">Rekam pemasukan atau pengeluaran harian tanpa pindah halaman.</p>
            </div>
        </div>
        <form method="post" action="index.php?page=dashboard" class="form-stack">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="add_transaction">
            <input type="hidden" name="redirect_page" value="dashboard">
            <input type="hidden" name="tx_date" value="<?= date('Y-m-d') ?>">

            <div class="form-row-2">
                <div class="form-group">
                    <label for="dashTxType">Jenis</label>
                    <select id="dashTxType" name="type">
                        <option value="pengeluaran">Pengeluaran</option>
                        <option value="pemasukan">Pemasukan</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="dashTxCat">Kategori</label>
                    <select id="dashTxCat" name="category">
                        <option value="Makan & Minum">Makan &amp; Minum</option>
                        <option value="Transportasi">Transportasi</option>
                        <option value="Belanja">Belanja</option>
                        <option value="Tagihan">Tagihan</option>
                        <option value="Hiburan">Hiburan</option>
                        <option value="Bonus / Proyek">Bonus / Proyek</option>
                        <option value="Gaji">Gaji</option>
                        <option value="Lainnya">Lainnya</option>
                    </select>
                </div>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="dashTxTitle">Keterangan</label>
                    <input type="text" id="dashTxTitle" name="title" placeholder="Contoh: Kopi / Makan Siang" required>
                </div>
                <div class="form-group">
                    <label for="dashTxAmount">Nominal (Rp)</label>
                    <input type="number" id="dashTxAmount" name="amount" min="500" step="500" placeholder="35000" data-money-input required>
                </div>
            </div>

            <label class="checkbox-row">
                <input type="checkbox" name="sync_balance" value="1" checked>
                <span>Sesuaikan Saldo Kas Saat Ini otomatis</span>
            </label>

            <button type="submit" class="btn btn-primary">Catat Transaksi</button>
        </form>

        <div class="divider"></div>
        <div class="card-header" style="margin-bottom: 0.75rem;">
            <div>
                <h2>Perbarui Saldo &amp; Pemasukan</h2>
                <p class="muted">Sesuaikan saldo kas riil agar angka Uang Aman Dipakai selalu akurat.</p>
            </div>
        </div>
        <form method="post" action="index.php?page=dashboard" class="form-stack">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="quick_balance">

            <div class="form-row-2">
                <div class="form-group">
                    <label for="current_balance">Saldo Kas Saat Ini (Rp)</label>
                    <input type="number" id="current_balance" name="current_balance" min="0" step="1000" value="<?= (int) $user['current_balance'] ?>" data-money-input required>
                </div>

                <div class="form-group">
                    <label for="monthly_income">Pemasukan Bulanan (Rp)</label>
                    <input type="number" id="monthly_income" name="monthly_income" min="0" step="1000" value="<?= (int) $user['monthly_income'] ?>" data-money-input required>
                </div>
            </div>

            <button type="submit" class="btn btn-outline">Simpan Perubahan Saldo</button>
        </form>

        <div class="divider"></div>
        <div class="quick-links">
            <a href="index.php?page=strategy#impulse-check" class="btn btn-outline btn-sm">Cek "Boleh Beli Nggak?"</a>
            <a href="index.php?page=debts" class="btn btn-outline btn-sm">Catat Utang / Piutang</a>
            <a href="index.php?page=savings" class="btn btn-outline btn-sm">Setor Tabungan</a>
        </div>
    </div>
</section>

<section class="card">
    <div class="card-header card-header-split">
        <div>
            <h2>Jatuh Tempo Terdekat (7 Hari)</h2>
            <p class="muted">Tagihan rutin, cicilan utang, dan piutang yang perlu segera ditindaklanjuti.</p>
        </div>
    </div>
    <?php if (empty($snap['upcoming'])): ?>
        <div class="empty-state">
            <p>Tidak ada jatuh tempo mendesak dalam 7 hari ke depan.</p>
            <div class="empty-actions">
                <a href="index.php?page=bills" class="btn btn-outline btn-sm">Cek Tagihan</a>
                <a href="index.php?page=debts" class="btn btn-outline btn-sm">Cek Utang &amp; Piutang</a>
            </div>
        </div>
    <?php else: ?>
        <div class="list-stack">
            <?php foreach ($snap['upcoming'] as $item): ?>
                <a href="index.php?page=<?= e($item['target_page'] ?? 'dashboard') ?>" class="list-row list-row-link">
                    <div>
                        <div class="row-title"><?= e($item['title']) ?></div>
                        <div class="row-sub">
                            <span class="badge <?= $item['is_receivable'] ? 'badge-success' : ($item['days_left'] <= 0 ? 'badge-danger' : 'badge-warning') ?>">
                                <?= e($item['kind']) ?>
                            </span>
                            <span><?= e($item['date_label']) ?></span>
                        </div>
                    </div>
                    <div class="row-right">
                        <div class="row-amount"><?= money_span($item['amount']) ?></div>
                        <div class="row-sub">
                            <?php if ($item['days_left'] < 0): ?>
                                <span class="text-danger">Lewat <?= abs($item['days_left']) ?> hari</span>
                            <?php elseif ($item['days_left'] === 0): ?>
                                <span class="text-danger">Tempo hari ini</span>
                            <?php else: ?>
                                <span><?= (int) $item['days_left'] ?> hari lagi</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
