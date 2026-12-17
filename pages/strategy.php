<?php
$extraDebtBudget = isset($_GET['extra_budget']) ? max(0.0, (float) $_GET['extra_budget']) : 300000.0;
$snowball = simulate_debt_payoff($snap['active_hutang'], $extraDebtBudget, 'snowball');
$avalanche = simulate_debt_payoff($snap['active_hutang'], $extraDebtBudget, 'avalanche');
$interestDiff = $snowball['total_interest'] - $avalanche['total_interest'];
$hasCapped = $snowball['capped'] || $avalanche['capped'];
?>

<section class="card">
    <div class="card-header">
        <div>
            <h2>Kalkulator Alokasi Pemasukan Otomatis</h2>
            <p class="muted">Cocok untuk gaji tetap maupun pemasukan tidak tetap (freelance). Setiap dana masuk langsung tahu harus dibagi ke mana.</p>
        </div>
    </div>

    <div class="strategy-controls">
        <div class="form-group">
            <label for="allocIncome">Nominal Pemasukan yang Diterima (Rp)</label>
            <input type="number" id="allocIncome" min="0" step="50000" value="<?= (int) $user['monthly_income'] ?>" oninput="renderAllocation()" data-money-input>
        </div>
        <div class="form-group">
            <label for="allocMethod">Pilih Strategi Pembagian</label>
            <select id="allocMethod" onchange="renderAllocation()">
                <option value="50_30_20" <?= $user['income_mode'] === 'fixed' ? 'selected' : '' ?>>Metode 50 / 30 / 20 (Seimbang)</option>
                <option value="60_20_20">Metode 60 / 20 / 20 (Biaya Hidup Tinggi)</option>
                <option value="freelance" <?= $user['income_mode'] === 'freelance' ? 'selected' : '' ?>>Mode Freelance (45% Wajib, 20% Bulan Sepi, 20% Tabungan, 15% Bebas)</option>
                <option value="debt_focus">Mode Fokus Bebas Utang (50% Wajib, 35% Utang &amp; Darurat, 15% Bebas)</option>
            </select>
        </div>
    </div>

    <div class="alloc-results" id="allocResults"></div>
</section>

<section class="card" id="debt-simulator">
    <div class="card-header card-header-split">
        <div>
            <h2>Simulator Pelunasan Utang: Snowball vs Avalanche</h2>
            <p class="muted">Memakai data utang aktifmu saat ini untuk membandingkan waktu lunas dan total bunga.</p>
        </div>
        <div class="sim-form-wrap">
            <form method="get" action="index.php#debt-simulator" class="inline-pay-form">
                <input type="hidden" name="page" value="strategy">
                <label class="inline-label" for="extraBudgetInput">Tambahan dana/bln:</label>
                <input type="number" id="extraBudgetInput" name="extra_budget" min="0" step="50000" value="<?= (int) $extraDebtBudget ?>" data-money-input>
                <button type="submit" class="btn btn-primary btn-sm">Hitung Ulang</button>
            </form>
            <div class="preset-chips">
                <?php foreach ([0 => 'Rp 0', 300000 => 'Rp 300 rb', 500000 => 'Rp 500 rb', 1000000 => 'Rp 1 jt'] as $val => $lbl): ?>
                    <a href="index.php?page=strategy&amp;extra_budget=<?= $val ?>#debt-simulator"
                       class="preset-chip <?= (int) $extraDebtBudget === $val ? 'active' : '' ?>"><?= e($lbl) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <?php if (empty($snap['active_hutang'])): ?>
        <div class="empty-state">
            <p>Kamu belum memiliki catatan utang aktif saat ini. Simulator akan otomatis membandingkan strategi pelunasan setelah ada utang aktif.</p>
            <div class="empty-actions">
                <a href="index.php?page=debts" class="btn btn-outline btn-sm">Buka Utang &amp; Piutang</a>
            </div>
        </div>
    <?php else: ?>
        <div class="two-col">
            <div class="compare-box">
                <div class="compare-head">
                    <h3>Metode Snowball</h3>
                    <span class="badge badge-info">Nominal Terkecil Dulu</span>
                </div>
                <p class="muted">Melunasi utang dengan sisa terkecil lebih dulu agar terasa cepat selesai dan menjaga motivasi.</p>
                <div class="compare-metrics">
                    <div>
                        <div class="metric-lbl">Estimasi Lunas</div>
                        <div class="metric-val"><?= $snowball['capped'] ? '> 240 bulan' : (int) $snowball['months'] . ' bulan' ?></div>
                    </div>
                    <div>
                        <div class="metric-lbl">Estimasi Total Bunga</div>
                        <div class="metric-val"><?= money_span($snowball['total_interest']) ?></div>
                    </div>
                </div>
                <div class="order-title">Urutan Pelunasan:</div>
                <ol class="order-list">
                    <?php foreach ($snowball['order'] as $ord): ?>
                        <li><?= e($ord) ?></li>
                    <?php endforeach; ?>
                </ol>
            </div>

            <div class="compare-box">
                <div class="compare-head">
                    <h3>Metode Avalanche</h3>
                    <span class="badge badge-success">Bunga Tertinggi Dulu</span>
                </div>
                <p class="muted">Melunasi utang dengan bunga tertinggi lebih dulu agar total bunga yang dibayar paling hemat.</p>
                <div class="compare-metrics">
                    <div>
                        <div class="metric-lbl">Estimasi Lunas</div>
                        <div class="metric-val"><?= $avalanche['capped'] ? '> 240 bulan' : (int) $avalanche['months'] . ' bulan' ?></div>
                    </div>
                    <div>
                        <div class="metric-lbl">Estimasi Total Bunga</div>
                        <div class="metric-val"><?= money_span($avalanche['total_interest']) ?></div>
                    </div>
                </div>
                <div class="order-title">Urutan Pelunasan:</div>
                <ol class="order-list">
                    <?php foreach ($avalanche['order'] as $ord): ?>
                        <li><?= e($ord) ?></li>
                    <?php endforeach; ?>
                </ol>
            </div>
        </div>

        <?php if ($hasCapped): ?>
            <div class="notice notice-danger" style="margin-top: 1rem;">
                <strong>Peringatan Simulasi:</strong> Dengan cicilan dan tambahan dana saat ini, utang belum lunas dalam batas simulasi 20 tahun (240 bulan) karena bunga bulanan mendekati atau melebihi cicilan. Naikkan tambahan dana bulanan atau negosiasikan ulang bunga.
            </div>
        <?php else: ?>
            <div class="notice notice-info" style="margin-top: 1rem;">
                <?php if ($interestDiff > 0): ?>
                    <strong>Rekomendasi:</strong> Metode Avalanche berpotensi menghemat bunga sekitar <strong><?= money_span($interestDiff) ?></strong> dibanding Snowball. Pilih Snowball jika kamu butuh dorongan motivasi melihat daftar utang cepat berkurang.
                <?php else: ?>
                    <strong>Rekomendasi:</strong> Kedua metode menghasilkan total bunga yang hampir sama. Metode Snowball bisa dipilih agar jumlah pos utang lebih cepat berkurang.
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($snowball['has_zero_installment']): ?>
            <p class="muted" style="margin-top: 0.65rem;">
                Catatan simulasi: utang yang cicilan bulanannya masih Rp 0 diasumsikan dibayar minimal 10% dari sisa pokok (atau minimal Rp 100.000/bulan).
            </p>
        <?php endif; ?>
    <?php endif; ?>
</section>

<section class="card" id="impulse-check">
    <div class="card-header">
        <div>
            <h2>Simulator "Boleh Beli Nggak?"</h2>
            <p class="muted">Uji dulu dampak pembelian barang atau cicilan baru terhadap Uang Aman Dipakai dan target tabunganmu.</p>
        </div>
    </div>

    <div class="form-grid"
         id="impulseForm"
         data-safe="<?= (float) $snap['safe_to_spend'] ?>"
         data-income="<?= (float) $user['monthly_income'] ?>"
         data-debt="<?= (float) $snap['monthly_debt'] ?>"
         data-saving="<?= (float) $snap['monthly_saving_target'] ?>">

        <div class="form-group">
            <label for="impName">Nama Barang / Rencana Beli</label>
            <input type="text" id="impName" placeholder="Contoh: Monitor Baru / Sepatu Lari" oninput="runImpulseCheck()">
        </div>
        <div class="form-group">
            <label for="impPrice">Harga Total (Rp)</label>
            <input type="number" id="impPrice" min="10000" step="50000" placeholder="1500000" oninput="runImpulseCheck()" data-money-input>
        </div>
        <div class="form-group">
            <label for="impTenor">Cara Bayar</label>
            <select id="impTenor" onchange="runImpulseCheck()">
                <option value="1">Bayar Tunai (Sekali Bayar)</option>
                <option value="3">Cicilan 3 Bulan</option>
                <option value="6">Cicilan 6 Bulan</option>
                <option value="12">Cicilan 12 Bulan</option>
                <option value="24">Cicilan 24 Bulan</option>
            </select>
        </div>
        <div class="form-group">
            <label for="impRate">Bunga Cicilan / Paylater (% per bulan)</label>
            <input type="number" id="impRate" min="0" max="30" step="0.1" value="0" oninput="runImpulseCheck()" disabled>
        </div>
    </div>

    <div id="impulseResult" class="impulse-box">
        Masukkan harga barang di atas untuk melihat analisis dampaknya terhadap kondisi keuanganmu bulan ini.
    </div>
</section>
