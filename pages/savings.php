<?php /* Halaman Tabungan Bulanan (Goal Pockets) */
$savingCategories = [
    'Keamanan' => 'Keamanan / Darurat',
    'Cadangan' => 'Dana Penyangga Bulan Sepi',
    'Produktif' => 'Alat Kerja / Pendidikan',
    'Gaya Hidup' => 'Liburan / Wishlist',
    'Investasi' => 'Modal / Investasi',
];
?>
<section class="stats-grid stats-grid-3">
    <div class="stat-card">
        <div class="stat-head"><span>Total Tabungan Terkumpul</span></div>
        <div class="stat-value"><?= money_span($snap['total_saved']) ?></div>
        <div class="stat-sub">Dari <?= count($snap['savings']) ?> kantong tujuan</div>
    </div>

    <div class="stat-card">
        <div class="stat-head"><span>Khusus Dana Darurat &amp; Cadangan</span></div>
        <div class="stat-value"><?= money_span($snap['emergency_saved']) ?></div>
        <div class="stat-sub">Ketahanan sekitar <?= number_format($snap['emergency_months'], 1, ',', '.') ?> bulan kebutuhan wajib</div>
    </div>

    <div class="stat-card">
        <div class="stat-head"><span>Target Setoran Bulan Ini</span></div>
        <div class="stat-value"><?= money_span($snap['monthly_saving_target']) ?></div>
        <div class="stat-sub"><?= number_format($snap['saving_ratio'], 1, ',', '.') ?>% dari pemasukan bulanan</div>
    </div>
</section>

<section class="two-col">
    <div class="card">
        <div class="card-header">
            <div>
                <h2>Buat Kantong Tabungan Baru</h2>
                <p class="muted">Masukkan target nominal dan durasi bulan, sistem akan menghitung setoran wajib otomatis tiap bulan.</p>
            </div>
        </div>
        <form method="post" action="index.php?page=savings" class="form-stack">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="add_saving">

            <div class="form-group">
                <label for="saveGoalName">Nama Kantong Tujuan</label>
                <input type="text" id="saveGoalName" name="goal_name" placeholder="Contoh: Dana Darurat / Beli Laptop / Liburan" required>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="saveCategory">Kategori</label>
                    <select id="saveCategory" name="category">
                        <?php foreach ($savingCategories as $val => $lbl): ?>
                            <option value="<?= e($val) ?>"><?= e($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="calcMonths">Target Waktu (Bulan)</label>
                    <input type="number" id="calcMonths" name="target_months" min="1" max="120" value="12" oninput="updateSavingCalc()" required>
                </div>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="calcTarget">Target Nominal (Rp)</label>
                    <input type="number" id="calcTarget" name="target_amount" min="10000" step="10000" placeholder="6000000" oninput="updateSavingCalc()" data-money-input required>
                </div>

                <div class="form-group">
                    <label for="calcInitial">Saldo Awal di Kantong (Rp)</label>
                    <input type="number" id="calcInitial" name="current_amount" min="0" step="10000" value="0" oninput="updateSavingCalc()" data-money-input>
                </div>
            </div>

            <div class="calc-preview" id="savingCalcPreview">
                Estimasi setoran wajib: <strong class="money-val">Rp 0 / bulan</strong>
            </div>

            <label class="checkbox-row">
                <input type="checkbox" name="is_emergency" value="1">
                <span>Hitung sebagai bagian dari Dana Darurat / Penyangga</span>
            </label>

            <button type="submit" class="btn btn-primary">Buat Kantong Tabungan</button>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h2>Kantong Tabungan Aktif (Goal Pockets)</h2>
                <p class="muted">Catat setoran rutin atau penarikan dana di tiap pos tabungan.</p>
            </div>
        </div>

        <?php if (empty($snap['savings'])): ?>
            <div class="empty-state">
                <p>Belum ada kantong tabungan. Buat satu tujuan pertamamu lewat formulir Buat Kantong Tabungan Baru.</p>
                <div class="empty-actions">
                    <button type="button" class="btn btn-outline btn-sm" onclick="focusTarget('saveGoalName')">Buat Kantong Tabungan</button>
                </div>
            </div>
        <?php else: ?>
            <div class="item-cards">
                <?php foreach ($snap['savings'] as $s):
                    $targetAmt = (float) $s['target_amount'];
                    $curAmt = (float) $s['current_amount'];
                    $monthlyTgt = (float) $s['monthly_target'];
                    $pct = $targetAmt > 0 ? min(100, round(($curAmt / $targetAmt) * 100)) : 0;
                    $remainingNeeded = max(0.0, $targetAmt - $curAmt);
                    $estMonthsLeft = ($remainingNeeded > 0 && $monthlyTgt > 0) ? (int) ceil($remainingNeeded / $monthlyTgt) : 0;
                    $editPayload = json_encode([
                        'id' => (int) $s['id'],
                        'goal_name' => $s['goal_name'],
                        'category' => $s['category'],
                        'target_amount' => $targetAmt,
                        'current_amount' => $curAmt,
                        'target_months' => (int) $s['target_months'],
                        'is_emergency' => (int) $s['is_emergency'],
                    ], JSON_UNESCAPED_UNICODE);
                ?>
                    <div class="item-card <?= $pct >= 100 ? 'is-done' : '' ?>">
                        <div class="item-top">
                            <div>
                                <div class="item-title"><?= e($s['goal_name']) ?></div>
                                <div class="item-sub">
                                    <?= e($s['category']) ?> &middot; Setoran wajib: <?= money_span($monthlyTgt) ?>/bln
                                    <?php if ($estMonthsLeft > 0): ?>
                                        &middot; Est. <?= $estMonthsLeft ?> bln lagi
                                    <?php endif; ?>
                                </div>
                            </div>
                            <span class="badge <?= (int) $s['is_emergency'] === 1 ? 'badge-info' : ($pct >= 100 ? 'badge-success' : 'badge-neutral') ?>">
                                <?= $pct >= 100 ? 'Tercapai' : ((int) $s['is_emergency'] === 1 ? 'Dana Darurat' : $pct . '%') ?>
                            </span>
                        </div>

                        <div class="progress-wrap">
                            <div class="progress-meta">
                                <span>Terkumpul: <strong><?= money_span($curAmt) ?></strong></span>
                                <span>Target: <?= money_span($targetAmt) ?></span>
                            </div>
                            <div class="progress-bar"><div class="progress-fill fill-success" style="width: <?= $pct ?>%"></div></div>
                        </div>

                        <div class="item-actions">
                            <form method="post" action="index.php?page=savings" class="inline-pay-form">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="update_saving">
                                <input type="hidden" name="saving_id" value="<?= (int) $s['id'] ?>">
                                <input type="number" name="delta_amount" min="1000" step="1000"
                                       value="<?= (int) max(50000, $monthlyTgt) ?>"
                                       aria-label="Nominal setor atau tarik" data-money-input required>
                                <button type="submit" name="direction" value="deposit" class="btn btn-success btn-sm">+ Setor</button>
                                <button type="submit" name="direction" value="withdraw" class="btn btn-outline btn-sm">- Tarik</button>
                                <label class="sync-check" title="Kurangi saldo kas saat setor, atau tambah saldo kas saat tarik">
                                    <input type="checkbox" name="sync_balance" value="1">
                                    <span>Sesuaikan saldo kas</span>
                                </label>
                            </form>

                            <div class="card-btn-row">
                                <button type="button" class="btn btn-outline btn-sm" data-saving="<?= e($editPayload) ?>" onclick="openEditSavingModal(this)">Ubah</button>
                                <form method="post" action="index.php?page=savings"
                                      data-confirm-title="Hapus Kantong Tabungan"
                                      data-confirm-message="Hapus kantong &quot;<?= e($s['goal_name']) ?>&quot;? Catatan saldo terkumpul di kantong ini ikut terhapus."
                                      data-confirm-btn="Hapus Kantong">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="delete_saving">
                                    <input type="hidden" name="saving_id" value="<?= (int) $s['id'] ?>">
                                    <button type="submit" class="btn btn-ghost-danger btn-sm">Hapus</button>
                                </form>
                            </div>
                        </div>

                        <?php $savLogs = $snap['saving_logs'][(int) $s['id']] ?? []; ?>
                        <?php if (!empty($savLogs)): ?>
                            <details class="history-details">
                                <summary>Mutasi terakhir (<?= count($savLogs) ?>)</summary>
                                <div class="history-list">
                                    <?php foreach ($savLogs as $lg):
                                        $isDep = $lg['action_type'] === 'deposit';
                                    ?>
                                        <div class="history-row">
                                            <div>
                                                <span class="<?= $isDep ? 'text-success' : 'text-danger' ?>"><?= $isDep ? '+Setor' : '-Tarik' ?></span>
                                                <strong class="money-val"><?= e(rupiah((float) $lg['amount'])) ?></strong>
                                                <span class="history-meta">&middot; <?= e(format_date_id(substr((string) $lg['created_at'], 0, 10))) ?></span>
                                            </div>
                                            <form method="post" action="index.php?page=savings"
                                                  data-confirm-title="Batalkan Mutasi"
                                                  data-confirm-message="Batalkan <?= $isDep ? 'setoran' : 'penarikan' ?> <?= e(rupiah((float) $lg['amount'])) ?>? Saldo kantong tabungan akan disesuaikan kembali."
                                                  data-confirm-btn="Batalkan">
                                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                                <input type="hidden" name="action" value="undo_activity">
                                                <input type="hidden" name="log_id" value="<?= (int) $lg['id'] ?>">
                                                <button type="submit" class="btn-link-danger">Batalkan</button>
                                            </form>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </details>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<div class="modal-overlay" id="editSavingModal" role="dialog" aria-modal="true" aria-labelledby="editSavingModalTitle" hidden>
    <div class="modal-box">
        <div class="modal-header">
            <h3 id="editSavingModalTitle">Ubah Kantong Tabungan</h3>
            <button type="button" class="icon-btn" onclick="closeModal('editSavingModal')" aria-label="Tutup">&times;</button>
        </div>
        <form method="post" action="index.php?page=savings" class="form-stack">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="edit_saving">
            <input type="hidden" name="saving_id" id="editSavingId">

            <div class="form-group">
                <label for="editSavingGoal">Nama Kantong Tujuan</label>
                <input type="text" id="editSavingGoal" name="goal_name" required>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="editSavingCategory">Kategori</label>
                    <select id="editSavingCategory" name="category">
                        <?php foreach ($savingCategories as $val => $lbl): ?>
                            <option value="<?= e($val) ?>"><?= e($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="editSavingMonths">Target Waktu (Bulan)</label>
                    <input type="number" id="editSavingMonths" name="target_months" min="1" max="120" oninput="updateEditSavingCalc()" required>
                </div>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="editSavingTarget">Target Nominal (Rp)</label>
                    <input type="number" id="editSavingTarget" name="target_amount" min="10000" step="10000" oninput="updateEditSavingCalc()" data-money-input required>
                </div>
                <div class="form-group">
                    <label for="editSavingCurrent">Saldo Terkumpul (Rp)</label>
                    <input type="number" id="editSavingCurrent" name="current_amount" min="0" step="10000" oninput="updateEditSavingCalc()" data-money-input required>
                </div>
            </div>

            <div class="calc-preview" id="editSavingCalcPreview">
                Setoran wajib baru: <strong class="money-val">Rp 0 / bulan</strong>
            </div>

            <label class="checkbox-row">
                <input type="checkbox" id="editSavingEmergency" name="is_emergency" value="1">
                <span>Hitung sebagai bagian dari Dana Darurat / Penyangga</span>
            </label>

            <div class="modal-footer-actions">
                <button type="button" class="btn btn-outline" onclick="closeModal('editSavingModal')">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
