<?php
$hutangList = array_values(array_filter($snap['debts'], static fn($d) => $d['type'] === 'hutang'));
$piutangList = array_values(array_filter($snap['debts'], static fn($d) => $d['type'] === 'piutang'));
?>

<section class="page-grid">
    <div class="card" id="debt-form-card">
        <div class="card-header">
            <div>
                <h2>Catat Utang atau Piutang</h2>
                <p class="muted">Pisahkan kewajiban yang harus kamu bayar dari uangmu yang sedang dipinjam orang lain.</p>
            </div>
        </div>

        <form method="post" action="index.php?page=debts" class="form-grid">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="add_debt">

            <div class="form-group">
                <label for="addDebtType">Jenis Catatan</label>
                <select id="addDebtType" name="type" required>
                    <option value="hutang">Utang Saya (Kewajiban)</option>
                    <option value="piutang">Piutang (Uang di Orang Lain)</option>
                </select>
            </div>

            <div class="form-group">
                <label for="addDebtPerson">Nama Pihak / Pemberi / Peminjam</label>
                <input type="text" id="addDebtPerson" name="person_name" placeholder="Contoh: Raka Pratama / Bank ABC" required>
            </div>

            <div class="form-group">
                <label for="addDebtTitle">Judul / Keterangan Singkat</label>
                <input type="text" id="addDebtTitle" name="title" placeholder="Contoh: Cicilan Laptop / Talangan Tiket" required>
            </div>

            <div class="form-group">
                <label for="addDebtWa">Nomor WhatsApp (opsional, contoh: 0812... atau 62812...)</label>
                <input type="text" id="addDebtWa" name="whatsapp" placeholder="081234567890">
            </div>

            <div class="form-group">
                <label for="addDebtTotal">Total Nominal (Rp)</label>
                <input type="number" id="addDebtTotal" name="total_amount" min="1000" step="1000" placeholder="1000000" data-money-input required>
            </div>

            <div class="form-group">
                <label for="addDebtPaid">Sudah Terbayar (Rp, opsional)</label>
                <input type="number" id="addDebtPaid" name="paid_amount" min="0" step="1000" value="0" data-money-input>
            </div>

            <div class="form-group">
                <label for="addDebtInst">Cicilan per Bulan (Rp)</label>
                <input type="number" id="addDebtInst" name="monthly_installment" min="0" step="1000" placeholder="250000" value="0" data-money-input>
            </div>

            <div class="form-group">
                <label for="addDebtRate">Bunga per Bulan (% opsional)</label>
                <input type="number" id="addDebtRate" name="interest_rate" min="0" max="100" step="0.1" value="0">
            </div>

            <div class="form-group">
                <label for="addDebtDue">Tanggal Jatuh Tempo</label>
                <input type="date" id="addDebtDue" name="due_date" value="<?= date('Y-m-d', strtotime('+14 days')) ?>">
            </div>

            <div class="form-group">
                <label for="addDebtNotes">Catatan Tambahan (opsional)</label>
                <input type="text" id="addDebtNotes" name="notes" placeholder="Contoh: Transfer ke BCA, sisa tenor 6 bulan">
            </div>

            <div class="full-span">
                <button type="submit" class="btn btn-primary">Simpan Catatan</button>
            </div>
        </form>
    </div>

    <div class="card" id="utang-section">
        <div class="card-header card-header-split">
            <div>
                <h2>Utang Saya (Kewajiban)</h2>
                <p class="muted">Total sisa utang aktif: <strong><?= money_span($snap['total_hutang']) ?></strong></p>
            </div>
            <?php if (!empty($hutangList)): ?>
                <div class="toolbar-controls">
                    <div class="filter-tabs" data-filter-group="hutangGrid">
                        <button type="button" class="filter-btn active" data-filter="all">Semua</button>
                        <button type="button" class="filter-btn" data-filter="aktif">Aktif</button>
                        <button type="button" class="filter-btn" data-filter="lunas">Lunas</button>
                    </div>
                    <input type="search" class="search-input" placeholder="Cari utang..." data-search-group="hutangGrid" aria-label="Cari catatan utang">
                </div>
            <?php endif; ?>
        </div>

        <?php if (empty($hutangList)): ?>
            <div class="empty-state">
                <p>Belum ada catatan utang. Pertahankan kondisi bebas utang, atau catat cicilanmu lewat formulir di atas.</p>
                <div class="empty-actions">
                    <button type="button" class="btn btn-outline btn-sm" onclick="focusTarget('addDebtPerson')">Catat Utang</button>
                </div>
            </div>
        <?php else: ?>
            <div class="item-cards" id="hutangGrid">
                <?php foreach ($hutangList as $d):
                    $remaining = max(0.0, (float) $d['total_amount'] - (float) $d['paid_amount']);
                    $pct = (float) $d['total_amount'] > 0 ? min(100, round(((float) $d['paid_amount'] / (float) $d['total_amount']) * 100)) : 0;
                    $dueInfo = debt_due_info($d['due_date'], $d['status']);
                    $editPayload = json_encode([
                        'id' => (int) $d['id'],
                        'type' => $d['type'],
                        'person_name' => $d['person_name'],
                        'whatsapp' => $d['whatsapp'],
                        'title' => $d['title'],
                        'total_amount' => (float) $d['total_amount'],
                        'paid_amount' => (float) $d['paid_amount'],
                        'monthly_installment' => (float) $d['monthly_installment'],
                        'interest_rate' => (float) $d['interest_rate'],
                        'due_date' => $d['due_date'] ?? '',
                        'notes' => $d['notes'] ?? '',
                    ], JSON_UNESCAPED_UNICODE);
                    $searchText = strtolower($d['title'] . ' ' . $d['person_name'] . ' ' . ($d['notes'] ?? ''));
                ?>
                    <div class="item-card <?= $d['status'] === 'lunas' ? 'is-done' : '' ?>"
                         data-item
                         data-status="<?= e($d['status']) ?>"
                         data-search="<?= e($searchText) ?>">
                        <div class="item-top">
                            <div>
                                <div class="item-title"><?= e($d['title']) ?></div>
                                <div class="item-sub">Ke: <?= e($d['person_name']) ?> &middot; Tempo: <?= e(format_date_id($d['due_date'])) ?></div>
                            </div>
                            <div class="badge-group">
                                <?php if ($d['status'] === 'aktif' && $dueInfo['days_left'] !== null && $dueInfo['days_left'] <= 5): ?>
                                    <span class="badge <?= e($dueInfo['badge']) ?>"><?= e($dueInfo['label']) ?></span>
                                <?php endif; ?>
                                <span class="badge <?= $d['status'] === 'lunas' ? 'badge-success' : 'badge-danger' ?>">
                                    <?= $d['status'] === 'lunas' ? 'Lunas' : 'Aktif' ?>
                                </span>
                            </div>
                        </div>

                        <div class="progress-wrap">
                            <div class="progress-meta">
                                <span>Terbayar: <?= money_span((float) $d['paid_amount']) ?> (<?= $pct ?>%)</span>
                                <span>Sisa: <strong><?= money_span($remaining) ?></strong></span>
                            </div>
                            <div class="progress-bar"><div class="progress-fill fill-danger" style="width: <?= $pct ?>%"></div></div>
                        </div>

                        <div class="item-meta-line">
                            <span>Total: <?= money_span((float) $d['total_amount']) ?></span>
                            <span>Cicilan/bln: <?= money_span((float) $d['monthly_installment']) ?></span>
                            <span>Bunga: <?= number_format((float) $d['interest_rate'], 1, ',', '.') ?>%/bln</span>
                        </div>
                        <?php if (!empty($d['notes'])): ?>
                            <div class="item-note"><?= e($d['notes']) ?></div>
                        <?php endif; ?>

                        <div class="item-actions">
                            <?php if ($d['status'] === 'aktif' && $remaining > 0): ?>
                                <form method="post" action="index.php?page=debts" class="inline-pay-form">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="pay_debt">
                                    <input type="hidden" name="debt_id" value="<?= (int) $d['id'] ?>">
                                    <input type="number" name="pay_amount" min="<?= (int) min(1000, max(1, ceil($remaining))) ?>" max="<?= (int) ceil($remaining) ?>" step="500"
                                           value="<?= (int) ($d['monthly_installment'] > 0 ? min($remaining, $d['monthly_installment']) : $remaining) ?>"
                                           aria-label="Nominal bayar cicilan" data-money-input required>
                                    <button type="submit" class="btn btn-primary btn-sm">Bayar Cicilan</button>
                                    <label class="sync-check" title="Kurangi Saldo Kas Saat Ini secara otomatis sebesar nominal pembayaran">
                                        <input type="checkbox" name="sync_balance" value="1">
                                        <span>Potong saldo kas</span>
                                    </label>
                                </form>
                            <?php endif; ?>

                            <div class="card-btn-row">
                                <button type="button" class="btn btn-outline btn-sm" data-debt="<?= e($editPayload) ?>" onclick="openEditDebtModal(this)">Ubah</button>
                                <form method="post" action="index.php?page=debts"
                                      data-confirm-title="Hapus Catatan Utang"
                                      data-confirm-message="Hapus catatan &quot;<?= e($d['title']) ?>&quot;? Riwayat pembayaran pada catatan ini tidak bisa dikembalikan."
                                      data-confirm-btn="Hapus Catatan">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="delete_debt">
                                    <input type="hidden" name="debt_id" value="<?= (int) $d['id'] ?>">
                                    <button type="submit" class="btn btn-ghost-danger btn-sm">Hapus</button>
                                </form>
                            </div>
                        </div>

                        <?php $itemLogs = $snap['debt_logs'][(int) $d['id']] ?? []; ?>
                        <?php if (!empty($itemLogs)): ?>
                            <details class="history-details">
                                <summary>Riwayat cicilan (<?= count($itemLogs) ?>)</summary>
                                <div class="history-list">
                                    <?php foreach ($itemLogs as $lg): ?>
                                        <div class="history-row">
                                            <div>
                                                <strong class="money-val"><?= e(rupiah((float) $lg['amount'])) ?></strong>
                                                <span class="history-meta">&middot; <?= e(format_date_id(substr((string) $lg['created_at'], 0, 10))) ?></span>
                                            </div>
                                            <form method="post" action="index.php?page=debts"
                                                  data-confirm-title="Batalkan Cicilan"
                                                  data-confirm-message="Batalkan catatan pembayaran <?= e(rupiah((float) $lg['amount'])) ?>? Total terbayar akan dikurangi kembali."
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
                <div class="empty-state filter-empty" hidden>Tidak ada catatan utang yang cocok dengan filter atau pencarianmu.</div>
            </div>
        <?php endif; ?>
    </div>

    <div class="card" id="piutang-section">
        <div class="card-header card-header-split">
            <div>
                <h2>Piutang (Uangmu di Orang Lain)</h2>
                <p class="muted">Total sisa piutang aktif: <strong><?= money_span($snap['total_piutang']) ?></strong></p>
            </div>
            <?php if (!empty($piutangList)): ?>
                <div class="toolbar-controls">
                    <div class="filter-tabs" data-filter-group="piutangGrid">
                        <button type="button" class="filter-btn active" data-filter="all">Semua</button>
                        <button type="button" class="filter-btn" data-filter="aktif">Belum Lunas</button>
                        <button type="button" class="filter-btn" data-filter="lunas">Lunas</button>
                    </div>
                    <input type="search" class="search-input" placeholder="Cari piutang..." data-search-group="piutangGrid" aria-label="Cari catatan piutang">
                </div>
            <?php endif; ?>
        </div>

        <?php if (empty($piutangList)): ?>
            <div class="empty-state">
                <p>Belum ada catatan piutang. Catat uangmu yang dipinjam orang lain agar mudah memantau dan mengirim pengingat WhatsApp.</p>
                <div class="empty-actions">
                    <button type="button" class="btn btn-outline btn-sm" onclick="focusTarget('addDebtType', 'piutang')">Catat Piutang</button>
                </div>
            </div>
        <?php else: ?>
            <div class="item-cards" id="piutangGrid">
                <?php foreach ($piutangList as $d):
                    $remaining = max(0.0, (float) $d['total_amount'] - (float) $d['paid_amount']);
                    $pct = (float) $d['total_amount'] > 0 ? min(100, round(((float) $d['paid_amount'] / (float) $d['total_amount']) * 100)) : 0;
                    $dueInfo = debt_due_info($d['due_date'], $d['status']);
                    $waPayload = json_encode([
                        'person' => $d['person_name'],
                        'phone' => normalize_whatsapp((string) $d['whatsapp']),
                        'title' => $d['title'],
                        'remaining' => rupiah($remaining),
                        'due' => format_date_id($d['due_date']),
                    ], JSON_UNESCAPED_UNICODE);
                    $editPayload = json_encode([
                        'id' => (int) $d['id'],
                        'type' => $d['type'],
                        'person_name' => $d['person_name'],
                        'whatsapp' => $d['whatsapp'],
                        'title' => $d['title'],
                        'total_amount' => (float) $d['total_amount'],
                        'paid_amount' => (float) $d['paid_amount'],
                        'monthly_installment' => (float) $d['monthly_installment'],
                        'interest_rate' => (float) $d['interest_rate'],
                        'due_date' => $d['due_date'] ?? '',
                        'notes' => $d['notes'] ?? '',
                    ], JSON_UNESCAPED_UNICODE);
                    $searchText = strtolower($d['title'] . ' ' . $d['person_name'] . ' ' . ($d['notes'] ?? ''));
                ?>
                    <div class="item-card <?= $d['status'] === 'lunas' ? 'is-done' : '' ?>"
                         data-item
                         data-status="<?= e($d['status']) ?>"
                         data-search="<?= e($searchText) ?>">
                        <div class="item-top">
                            <div>
                                <div class="item-title"><?= e($d['title']) ?></div>
                                <div class="item-sub">Peminjam: <?= e($d['person_name']) ?> &middot; Tempo: <?= e(format_date_id($d['due_date'])) ?></div>
                            </div>
                            <div class="badge-group">
                                <?php if ($d['status'] === 'aktif' && $dueInfo['days_left'] !== null && $dueInfo['days_left'] <= 5): ?>
                                    <span class="badge <?= e($dueInfo['badge']) ?>"><?= e($dueInfo['label']) ?></span>
                                <?php endif; ?>
                                <span class="badge <?= $d['status'] === 'lunas' ? 'badge-success' : 'badge-info' ?>">
                                    <?= $d['status'] === 'lunas' ? 'Lunas' : 'Belum Lunas' ?>
                                </span>
                            </div>
                        </div>

                        <div class="progress-wrap">
                            <div class="progress-meta">
                                <span>Diterima: <?= money_span((float) $d['paid_amount']) ?> (<?= $pct ?>%)</span>
                                <span>Sisa: <strong><?= money_span($remaining) ?></strong></span>
                            </div>
                            <div class="progress-bar"><div class="progress-fill fill-success" style="width: <?= $pct ?>%"></div></div>
                        </div>

                        <div class="item-meta-line">
                            <span>Total: <?= money_span((float) $d['total_amount']) ?></span>
                            <?php if ((float) $d['monthly_installment'] > 0): ?>
                                <span>Rencana cicilan/bln: <?= money_span((float) $d['monthly_installment']) ?></span>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($d['notes'])): ?>
                            <div class="item-note"><?= e($d['notes']) ?></div>
                        <?php endif; ?>

                        <div class="item-actions">
                            <?php if ($d['status'] === 'aktif' && $remaining > 0): ?>
                                <form method="post" action="index.php?page=debts" class="inline-pay-form">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="pay_debt">
                                    <input type="hidden" name="debt_id" value="<?= (int) $d['id'] ?>">
                                    <input type="number" name="pay_amount" min="<?= (int) min(1000, max(1, ceil($remaining))) ?>" max="<?= (int) ceil($remaining) ?>" step="500"
                                           value="<?= (int) min($remaining, $d['monthly_installment'] > 0 ? $d['monthly_installment'] : $remaining) ?>"
                                           aria-label="Nominal piutang diterima" data-money-input required>
                                    <button type="submit" class="btn btn-success btn-sm">Catat Diterima</button>
                                    <label class="sync-check" title="Tambah Saldo Kas Saat Ini secara otomatis sebesar nominal diterima">
                                        <input type="checkbox" name="sync_balance" value="1">
                                        <span>Tambah ke saldo kas</span>
                                    </label>
                                </form>
                            <?php endif; ?>

                            <div class="card-btn-row">
                                <?php if ($d['status'] === 'aktif' && $remaining > 0): ?>
                                    <button type="button" class="btn btn-outline btn-sm" data-wa="<?= e($waPayload) ?>" onclick="openWaModalFromBtn(this)">
                                        Buat Pesan WA
                                    </button>
                                <?php endif; ?>
                                <button type="button" class="btn btn-outline btn-sm" data-debt="<?= e($editPayload) ?>" onclick="openEditDebtModal(this)">Ubah</button>
                                <form method="post" action="index.php?page=debts"
                                      data-confirm-title="Hapus Catatan Piutang"
                                      data-confirm-message="Hapus catatan piutang &quot;<?= e($d['title']) ?>&quot;? Data pembayaran yang sudah masuk tidak bisa dikembalikan."
                                      data-confirm-btn="Hapus Catatan">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="delete_debt">
                                    <input type="hidden" name="debt_id" value="<?= (int) $d['id'] ?>">
                                    <button type="submit" class="btn btn-ghost-danger btn-sm">Hapus</button>
                                </form>
                            </div>
                        </div>

                        <?php $itemLogs = $snap['debt_logs'][(int) $d['id']] ?? []; ?>
                        <?php if (!empty($itemLogs)): ?>
                            <details class="history-details">
                                <summary>Riwayat diterima (<?= count($itemLogs) ?>)</summary>
                                <div class="history-list">
                                    <?php foreach ($itemLogs as $lg): ?>
                                        <div class="history-row">
                                            <div>
                                                <strong class="money-val"><?= e(rupiah((float) $lg['amount'])) ?></strong>
                                                <span class="history-meta">&middot; <?= e(format_date_id(substr((string) $lg['created_at'], 0, 10))) ?></span>
                                            </div>
                                            <form method="post" action="index.php?page=debts"
                                                  data-confirm-title="Batalkan Penerimaan"
                                                  data-confirm-message="Batalkan penerimaan <?= e(rupiah((float) $lg['amount'])) ?>? Sisa piutang akan bertambah kembali."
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
                <div class="empty-state filter-empty" hidden>Tidak ada catatan piutang yang cocok dengan filter atau pencarianmu.</div>
            </div>
        <?php endif; ?>
    </div>
</section>

<div class="modal-overlay" id="waModal" role="dialog" aria-modal="true" aria-labelledby="waModalTitle" hidden>
    <div class="modal-box">
        <div class="modal-header">
            <h3 id="waModalTitle">Generator Pesan Pengingat WhatsApp</h3>
            <button type="button" class="icon-btn" onclick="closeModal('waModal')" aria-label="Tutup">&times;</button>
        </div>
        <div class="modal-body">
            <div class="wa-tone-tabs">
                <button type="button" class="btn btn-sm btn-outline active" data-tone="santai" onclick="setWaTone('santai')">Gaya Santai</button>
                <button type="button" class="btn btn-sm btn-outline" data-tone="sopan" onclick="setWaTone('sopan')">Sopan &amp; Netral</button>
                <button type="button" class="btn btn-sm btn-outline" data-tone="tempo" onclick="setWaTone('tempo')">Pengingat Tempo</button>
            </div>
            <textarea id="waMessageText" rows="5" class="wa-textarea" aria-label="Isi pesan WhatsApp"></textarea>
            <div class="modal-footer-actions">
                <button type="button" class="btn btn-outline" onclick="copyWaMessage()">Salin Teks</button>
                <a href="#" id="waDirectLink" target="_blank" rel="noopener" class="btn btn-success">Buka di WhatsApp</a>
            </div>
        </div>
    </div>
</div>

<div class="modal-overlay" id="editDebtModal" role="dialog" aria-modal="true" aria-labelledby="editDebtModalTitle" hidden>
    <div class="modal-box modal-box-lg">
        <div class="modal-header">
            <h3 id="editDebtModalTitle">Ubah Catatan Utang / Piutang</h3>
            <button type="button" class="icon-btn" onclick="closeModal('editDebtModal')" aria-label="Tutup">&times;</button>
        </div>
        <form method="post" action="index.php?page=debts" class="form-grid">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="edit_debt">
            <input type="hidden" name="debt_id" id="editDebtId">

            <div class="form-group">
                <label for="editDebtType">Jenis Catatan</label>
                <select id="editDebtType" name="type" required>
                    <option value="hutang">Utang Saya (Kewajiban)</option>
                    <option value="piutang">Piutang (Uang di Orang Lain)</option>
                </select>
            </div>

            <div class="form-group">
                <label for="editDebtPerson">Nama Pihak</label>
                <input type="text" id="editDebtPerson" name="person_name" required>
            </div>

            <div class="form-group">
                <label for="editDebtTitle">Judul / Keterangan</label>
                <input type="text" id="editDebtTitle" name="title" required>
            </div>

            <div class="form-group">
                <label for="editDebtWa">Nomor WhatsApp (opsional)</label>
                <input type="text" id="editDebtWa" name="whatsapp" placeholder="081234567890">
            </div>

            <div class="form-group">
                <label for="editDebtTotal">Total Nominal (Rp)</label>
                <input type="number" id="editDebtTotal" name="total_amount" min="1000" step="1000" data-money-input required>
            </div>

            <div class="form-group">
                <label for="editDebtPaid">Sudah Terbayar (Rp)</label>
                <input type="number" id="editDebtPaid" name="paid_amount" min="0" step="1000" data-money-input required>
            </div>

            <div class="form-group">
                <label for="editDebtInstallment">Cicilan per Bulan (Rp)</label>
                <input type="number" id="editDebtInstallment" name="monthly_installment" min="0" step="1000" data-money-input>
            </div>

            <div class="form-group">
                <label for="editDebtRate">Bunga per Bulan (%)</label>
                <input type="number" id="editDebtRate" name="interest_rate" min="0" max="100" step="0.1">
            </div>

            <div class="form-group">
                <label for="editDebtDue">Tanggal Jatuh Tempo</label>
                <input type="date" id="editDebtDue" name="due_date">
            </div>

            <div class="form-group">
                <label for="editDebtNotes">Catatan Tambahan</label>
                <input type="text" id="editDebtNotes" name="notes">
            </div>

            <div class="modal-footer-actions full-span">
                <button type="button" class="btn btn-outline" onclick="closeModal('editDebtModal')">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
