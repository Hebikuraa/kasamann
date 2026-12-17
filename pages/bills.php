<?php
$paidCount = 0;
foreach ($snap['bills'] as $b) {
    if ((int) $b['is_paid'] === 1) {
        $paidCount++;
    }
}
$categories = ['Hunian', 'Utilitas', 'Langganan', 'Transportasi', 'Asuransi', 'Lainnya'];
?>

<section class="stats-grid stats-grid-3">
    <div class="stat-card">
        <div class="stat-head"><span>Total Tagihan Bulanan</span></div>
        <div class="stat-value"><?= money_span($snap['total_bills_monthly']) ?></div>
        <div class="stat-sub"><?= $paidCount ?> dari <?= count($snap['bills']) ?> tagihan sudah lunas</div>
    </div>

    <div class="stat-card">
        <div class="stat-head"><span>Belum Dibayar Bulan Ini</span></div>
        <div class="stat-value"><?= money_span($snap['unpaid_bills_monthly']) ?></div>
        <div class="stat-sub">Otomatis dipotong dari Uang Aman Dipakai</div>
    </div>

    <div class="stat-card">
        <div class="stat-head"><span>Biaya Langganan per Tahun</span></div>
        <div class="stat-value"><?= money_span($snap['annual_subscriptions']) ?></div>
        <div class="stat-sub">Deteksi pengeluaran rutin dari layanan berlangganan</div>
    </div>
</section>

<section class="two-col">
    <div class="card">
        <div class="card-header">
            <div>
                <h2>Tambah Tagihan Rutin</h2>
                <p class="muted">Catat listrik, internet, kos, cicilan tetap, atau langganan aplikasi.</p>
            </div>
        </div>
        <form method="post" action="index.php?page=bills" class="form-stack">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="add_bill">

            <div class="form-group">
                <label for="billName">Nama Tagihan</label>
                <input type="text" id="billName" name="name" placeholder="Contoh: Internet WiFi / Token Listrik" required>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="billCat">Kategori</label>
                    <select id="billCat" name="category">
                        <option value="Hunian">Hunian (Kos/KPR)</option>
                        <option value="Utilitas">Utilitas (Listrik/Air/WiFi)</option>
                        <option value="Langganan">Langganan Aplikasi</option>
                        <option value="Transportasi">Transportasi</option>
                        <option value="Asuransi">Asuransi / BPJS</option>
                        <option value="Lainnya">Lainnya</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="billDue">Tanggal Jatuh Tempo (1–31)</label>
                    <input type="number" id="billDue" name="due_day" min="1" max="31" value="10" required>
                </div>
            </div>

            <div class="form-group">
                <label for="billAmount">Nominal Bulanan (Rp)</label>
                <input type="number" id="billAmount" name="amount" min="1000" step="1000" placeholder="250000" data-money-input required>
            </div>

            <div class="form-group">
                <label for="billNotes">Catatan (opsional)</label>
                <input type="text" id="billNotes" name="notes" placeholder="Contoh: Auto-debit atau ID pelanggan">
            </div>

            <label class="checkbox-row">
                <input type="checkbox" name="is_subscription" value="1">
                <span>Tandai sebagai langganan berulang (dihitung dalam biaya tahunan)</span>
            </label>

            <button type="submit" class="btn btn-primary">Tambah Tagihan</button>
        </form>
    </div>

    <div class="card">
        <div class="card-header card-header-split">
            <div>
                <h2>Daftar Tagihan Bulan Ini</h2>
                <p class="muted">Diurutkan dari yang belum bayar dan tanggal jatuh tempo terdekat. Otomatis tereset tiap awal bulan.</p>
            </div>
            <?php if (!empty($snap['bills'])): ?>
                <form method="post" action="index.php?page=bills"
                      data-confirm-title="Reset Siklus Tagihan"
                      data-confirm-message="Reset semua tagihan menjadi Belum Bayar untuk siklus bulan baru?"
                      data-confirm-btn="Reset Semua"
                      data-confirm-tone="primary">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="reset_bills">
                    <button type="submit" class="btn btn-outline btn-sm">Reset Bulan Baru</button>
                </form>
            <?php endif; ?>
        </div>

        <?php if (!empty($snap['bills'])): ?>
            <div class="toolbar-controls toolbar-spaced">
                <div class="filter-tabs" data-filter-group="billsList">
                    <button type="button" class="filter-btn active" data-filter="all">Semua</button>
                    <button type="button" class="filter-btn" data-filter="belum">Belum Bayar</button>
                    <button type="button" class="filter-btn" data-filter="lunas">Lunas</button>
                    <button type="button" class="filter-btn" data-filter="langganan">Langganan</button>
                </div>
            </div>
        <?php endif; ?>

        <?php if (empty($snap['bills'])): ?>
            <div class="empty-state">
                <p>Belum ada tagihan bulanan. Catat tagihan rutin seperti listrik, WiFi, atau sewa tempat tinggal lewat formulir Tambah Tagihan Rutin.</p>
                <div class="empty-actions">
                    <button type="button" class="btn btn-outline btn-sm" onclick="focusTarget('billName')">Tambah Tagihan</button>
                </div>
            </div>
        <?php else: ?>
            <div class="list-stack" id="billsList">
                <?php foreach ($snap['bills'] as $b):
                    $st = bill_status_info($b);
                    $statusTags = ((int) $b['is_paid'] === 1 ? 'lunas' : 'belum')
                        . ((int) $b['is_subscription'] === 1 ? ' langganan' : '');
                    $editPayload = json_encode([
                        'id' => (int) $b['id'],
                        'name' => $b['name'],
                        'category' => $b['category'],
                        'amount' => (float) $b['amount'],
                        'due_day' => (int) $b['due_day'],
                        'is_subscription' => (int) $b['is_subscription'],
                        'notes' => $b['notes'] ?? '',
                    ], JSON_UNESCAPED_UNICODE);
                ?>
                    <div class="list-row <?= (int) $b['is_paid'] === 1 ? 'row-muted' : '' ?>"
                         data-item
                         data-status="<?= e($statusTags) ?>">
                        <div>
                            <div class="row-title">
                                <?= e($b['name']) ?>
                                <?php if ((int) $b['is_subscription'] === 1): ?>
                                    <span class="mini-tag">Langganan</span>
                                <?php endif; ?>
                            </div>
                            <div class="row-sub">
                                <span class="badge <?= e($st['badge']) ?>"><?= e($st['label']) ?></span>
                                <span><?= e($b['category']) ?> &middot; Setiap tgl <?= (int) $b['due_day'] ?></span>
                            </div>
                            <?php if (!empty($b['notes'])): ?>
                                <div class="row-note"><?= e($b['notes']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="row-right">
                            <div class="row-amount"><?= money_span((float) $b['amount']) ?></div>
                            <div class="row-actions">
                                <form method="post" action="index.php?page=bills">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="toggle_bill">
                                    <input type="hidden" name="bill_id" value="<?= (int) $b['id'] ?>">
                                    <button type="submit" class="btn btn-sm <?= (int) $b['is_paid'] === 1 ? 'btn-outline' : 'btn-success' ?>">
                                        <?= (int) $b['is_paid'] === 1 ? 'Batal Lunas' : 'Tandai Lunas' ?>
                                    </button>
                                </form>
                                <button type="button" class="btn btn-outline btn-sm" data-bill="<?= e($editPayload) ?>" onclick="openEditBillModal(this)">Ubah</button>
                                <form method="post" action="index.php?page=bills"
                                      data-confirm-title="Hapus Tagihan"
                                      data-confirm-message="Hapus tagihan &quot;<?= e($b['name']) ?>&quot;? Perhitungan Uang Aman Dipakai akan ikut menyesuaikan."
                                      data-confirm-btn="Hapus Tagihan">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="delete_bill">
                                    <input type="hidden" name="bill_id" value="<?= (int) $b['id'] ?>">
                                    <button type="submit" class="btn btn-ghost-danger btn-sm">Hapus</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                <div class="empty-state filter-empty" hidden>Tidak ada tagihan di kategori status ini.</div>
            </div>
        <?php endif; ?>
    </div>
</section>

<div class="modal-overlay" id="editBillModal" role="dialog" aria-modal="true" aria-labelledby="editBillModalTitle" hidden>
    <div class="modal-box">
        <div class="modal-header">
            <h3 id="editBillModalTitle">Ubah Tagihan Rutin</h3>
            <button type="button" class="icon-btn" onclick="closeModal('editBillModal')" aria-label="Tutup">&times;</button>
        </div>
        <form method="post" action="index.php?page=bills" class="form-stack">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="edit_bill">
            <input type="hidden" name="bill_id" id="editBillId">

            <div class="form-group">
                <label for="editBillName">Nama Tagihan</label>
                <input type="text" id="editBillName" name="name" required>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="editBillCategory">Kategori</label>
                    <select id="editBillCategory" name="category">
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="editBillDueDay">Tanggal Jatuh Tempo (1–31)</label>
                    <input type="number" id="editBillDueDay" name="due_day" min="1" max="31" required>
                </div>
            </div>

            <div class="form-group">
                <label for="editBillAmount">Nominal Bulanan (Rp)</label>
                <input type="number" id="editBillAmount" name="amount" min="1000" step="1000" data-money-input required>
            </div>

            <div class="form-group">
                <label for="editBillNotes">Catatan (opsional)</label>
                <input type="text" id="editBillNotes" name="notes">
            </div>

            <label class="checkbox-row">
                <input type="checkbox" id="editBillSub" name="is_subscription" value="1">
                <span>Tandai sebagai langganan berulang</span>
            </label>

            <div class="modal-footer-actions">
                <button type="button" class="btn btn-outline" onclick="closeModal('editBillModal')">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
