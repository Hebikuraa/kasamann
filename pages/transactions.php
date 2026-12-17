<?php
$txCategories = [
    'Makan & Minum',
    'Transportasi',
    'Belanja',
    'Tagihan',
    'Kesehatan',
    'Hiburan',
    'Gaji',
    'Bonus / Proyek',
    'Utang / Piutang',
    'Tabungan',
    'Lainnya',
];
$cf = $snap['month_cashflow'];
?>

<section class="stats-grid stats-grid-3">
    <div class="stat-card">
        <div class="stat-head">
            <span>Pemasukan Bulan Ini</span>
            <span class="dot dot-success"></span>
        </div>
        <div class="stat-value"><?= money_span($cf['income']) ?></div>
        <div class="stat-sub">Dari transaksi tercatat bulan <?= e(date('M Y')) ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-head">
            <span>Pengeluaran Bulan Ini</span>
            <span class="dot dot-danger"></span>
        </div>
        <div class="stat-value"><?= money_span($cf['expense']) ?></div>
        <div class="stat-sub"><?= (int) $cf['count'] ?> transaksi masuk &amp; keluar bulan ini</div>
    </div>

    <div class="stat-card">
        <div class="stat-head">
            <span>Selisih Arus Kas Bulan Ini</span>
            <span class="dot <?= $cf['net'] >= 0 ? 'dot-primary' : 'dot-danger' ?>"></span>
        </div>
        <div class="stat-value"><?= money_span($cf['net']) ?></div>
        <div class="stat-sub">Saldo kas saat ini: <?= money_span((float) $user['current_balance']) ?></div>
    </div>
</section>

<section class="two-col">
    <div class="card">
        <div class="card-header">
            <div>
                <h2>Catat Transaksi Harian</h2>
                <p class="muted">Rekam pemasukan atau pengeluaran harian agar riwayat dan tren bulananmu terbaca jelas.</p>
            </div>
        </div>

        <form method="post" action="index.php?page=transactions" class="form-stack">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="add_transaction">

            <div class="form-row-2">
                <div class="form-group">
                    <label for="txType">Jenis Transaksi</label>
                    <select id="txType" name="type" required>
                        <option value="pengeluaran">Pengeluaran (Uang Keluar)</option>
                        <option value="pemasukan">Pemasukan (Uang Masuk)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="txCategory">Kategori</label>
                    <select id="txCategory" name="category">
                        <?php foreach ($txCategories as $cat): ?>
                            <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="txTitle">Keterangan Transaksi</label>
                <input type="text" id="txTitle" name="title" placeholder="Contoh: Makan Siang / Isi Bensin / Proyek Desain" required>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="txAmount">Nominal (Rp)</label>
                    <input type="number" id="txAmount" name="amount" min="500" step="500" placeholder="50000" data-money-input data-rupiah-hint required>
                </div>
                <div class="form-group">
                    <label for="txDate">Tanggal Transaksi</label>
                    <input type="date" id="txDate" name="tx_date" value="<?= date('Y-m-d') ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label for="txNotes">Catatan (opsional)</label>
                <input type="text" id="txNotes" name="notes" placeholder="Contoh: QRIS BCA / patungan teman">
            </div>

            <label class="checkbox-row">
                <input type="checkbox" name="sync_balance" value="1" checked>
                <span>Perbarui Saldo Kas Saat Ini secara otomatis</span>
            </label>

            <button type="submit" class="btn btn-primary">Simpan Transaksi</button>
        </form>

        <?php if (!empty($cf['by_category'])): ?>
            <div class="divider"></div>
            <div>
                <h3 class="sub-heading">Pengeluaran Terbesar Bulan Ini</h3>
                <div class="cat-breakdown">
                    <?php
                    $maxCat = max(1.0, (float) reset($cf['by_category']));
                    $shown = 0;
                    foreach ($cf['by_category'] as $catName => $catVal):
                        if ($shown >= 5) break;
                        $shown++;
                        $w = round(($catVal / $maxCat) * 100);
                    ?>
                        <div class="cat-bar-item">
                            <div class="cat-bar-top">
                                <span><?= e($catName) ?></span>
                                <strong><?= money_span($catVal) ?></strong>
                            </div>
                            <div class="progress-bar"><div class="progress-fill fill-danger" style="width: <?= $w ?>%"></div></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-header card-header-split">
            <div>
                <h2>Riwayat Arus Kas</h2>
                <p class="muted">Menampilkan hingga 100 transaksi terbaru.</p>
            </div>
            <?php if (!empty($snap['transactions'])): ?>
                <div class="toolbar-controls">
                    <div class="filter-tabs" data-filter-group="txList">
                        <button type="button" class="filter-btn active" data-filter="all">Semua</button>
                        <button type="button" class="filter-btn" data-filter="pemasukan">Masuk</button>
                        <button type="button" class="filter-btn" data-filter="pengeluaran">Keluar</button>
                    </div>
                    <input type="search" class="search-input" placeholder="Cari transaksi..." data-search-group="txList" aria-label="Cari transaksi">
                </div>
            <?php endif; ?>
        </div>

        <?php if (empty($snap['transactions'])): ?>
            <div class="empty-state">
                <p>Belum ada catatan arus kas harian. Catat pemasukan atau pengeluaran pertamamu lewat formulir Catat Transaksi Harian.</p>
                <div class="empty-actions">
                    <button type="button" class="btn btn-outline btn-sm" onclick="focusTarget('txTitle')">Catat Transaksi</button>
                </div>
            </div>
        <?php else: ?>
            <div class="list-stack" id="txList">
                <?php foreach ($snap['transactions'] as $tx):
                    $isIn = $tx['type'] === 'pemasukan';
                    $editPayload = json_encode([
                        'id' => (int) $tx['id'],
                        'type' => $tx['type'],
                        'category' => $tx['category'],
                        'title' => $tx['title'],
                        'amount' => (float) $tx['amount'],
                        'tx_date' => $tx['tx_date'],
                        'notes' => $tx['notes'] ?? '',
                    ], JSON_UNESCAPED_UNICODE);
                    $searchHay = strtolower($tx['title'] . ' ' . $tx['category'] . ' ' . ($tx['notes'] ?? ''));
                ?>
                    <div class="list-row" data-item data-status="<?= e($tx['type']) ?>" data-search="<?= e($searchHay) ?>">
                        <div>
                            <div class="row-title"><?= e($tx['title']) ?></div>
                            <div class="row-sub">
                                <span class="badge <?= $isIn ? 'badge-success' : 'badge-danger' ?>">
                                    <?= $isIn ? 'Pemasukan' : 'Pengeluaran' ?>
                                </span>
                                <span><?= e($tx['category']) ?> &middot; <?= e(format_date_id($tx['tx_date'])) ?></span>
                            </div>
                            <?php if (!empty($tx['notes'])): ?>
                                <div class="row-note"><?= e($tx['notes']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="row-right">
                            <div class="row-amount <?= $isIn ? 'text-success' : 'text-danger' ?>">
                                <?= $isIn ? '+' : '-' ?><?= money_span((float) $tx['amount']) ?>
                            </div>
                            <div class="row-actions">
                                <button type="button" class="btn btn-outline btn-sm" data-tx="<?= e($editPayload) ?>" onclick="openEditTxModal(this)">Ubah</button>
                                <form method="post" action="index.php?page=transactions"
                                      data-confirm-title="Hapus Transaksi"
                                      data-confirm-message="Hapus transaksi &quot;<?= e($tx['title']) ?>&quot;? Saldo kas tidak diubah otomatis agar saldo manualmu tetap aman."
                                      data-confirm-btn="Hapus">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="delete_transaction">
                                    <input type="hidden" name="tx_id" value="<?= (int) $tx['id'] ?>">
                                    <button type="submit" class="btn btn-ghost-danger btn-sm">Hapus</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                <div class="empty-state filter-empty" hidden>Tidak ada transaksi yang cocok dengan filter atau pencarianmu.</div>
            </div>
        <?php endif; ?>
    </div>
</section>

<div class="modal-overlay" id="editTxModal" role="dialog" aria-modal="true" aria-labelledby="editTxModalTitle" hidden>
    <div class="modal-box">
        <div class="modal-header">
            <h3 id="editTxModalTitle">Ubah Catatan Transaksi</h3>
            <button type="button" class="icon-btn" onclick="closeModal('editTxModal')" aria-label="Tutup">&times;</button>
        </div>
        <form method="post" action="index.php?page=transactions" class="form-stack">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="edit_transaction">
            <input type="hidden" name="tx_id" id="editTxId">

            <div class="form-row-2">
                <div class="form-group">
                    <label for="editTxType">Jenis Transaksi</label>
                    <select id="editTxType" name="type" required>
                        <option value="pengeluaran">Pengeluaran</option>
                        <option value="pemasukan">Pemasukan</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="editTxCategory">Kategori</label>
                    <select id="editTxCategory" name="category">
                        <?php foreach ($txCategories as $cat): ?>
                            <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="editTxTitle">Keterangan Transaksi</label>
                <input type="text" id="editTxTitle" name="title" required>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="editTxAmount">Nominal (Rp)</label>
                    <input type="number" id="editTxAmount" name="amount" min="500" step="500" data-money-input required>
                </div>
                <div class="form-group">
                    <label for="editTxDate">Tanggal</label>
                    <input type="date" id="editTxDate" name="tx_date" required>
                </div>
            </div>

            <div class="form-group">
                <label for="editTxNotes">Catatan (opsional)</label>
                <input type="text" id="editTxNotes" name="notes">
            </div>

            <div class="modal-footer-actions">
                <button type="button" class="btn btn-outline" onclick="closeModal('editTxModal')">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
