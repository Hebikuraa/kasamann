<?php /* Halaman Pengaturan Akun, Keamanan & Ekspor */ ?>
<section class="two-col">
    <div class="card">
        <div class="card-header">
            <div>
                <h2>Profil &amp; Pengaturan Arus Kas</h2>
                <p class="muted">Perbarui nama, mode penghasilan, saldo kas, serta rata-rata pemasukan bulanan.</p>
            </div>
        </div>

        <form method="post" action="index.php?page=settings" class="form-stack">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="update_profile">

            <div class="form-group">
                <label for="setName">Nama Lengkap</label>
                <input type="text" id="setName" name="name" value="<?= e($user['name']) ?>" minlength="2" required>
            </div>

            <div class="form-group">
                <label for="setEmail">Email Akun</label>
                <input type="email" id="setEmail" value="<?= e($user['email']) ?>" disabled>
            </div>

            <div class="form-group">
                <label for="setIncomeMode">Mode Penghasilan</label>
                <select id="setIncomeMode" name="income_mode">
                    <option value="fixed" <?= $user['income_mode'] === 'fixed' ? 'selected' : '' ?>>Gaji Tetap (Bulanan)</option>
                    <option value="freelance" <?= $user['income_mode'] === 'freelance' ? 'selected' : '' ?>>Freelance / Penghasilan Tidak Tetap</option>
                </select>
            </div>

            <div class="form-group">
                <label for="setBalance">Saldo Kas Saat Ini (Rp)</label>
                <input type="number" id="setBalance" name="current_balance" min="0" step="1000" value="<?= (int) $user['current_balance'] ?>" data-money-input required>
            </div>

            <div class="form-group">
                <label for="setIncome">Rata-rata Pemasukan Bulanan (Rp)</label>
                <input type="number" id="setIncome" name="monthly_income" min="0" step="1000" value="<?= (int) $user['monthly_income'] ?>" data-money-input required>
            </div>

            <button type="submit" class="btn btn-primary">Simpan Profil</button>
        </form>
    </div>

    <div class="page-grid">
        <div class="card">
            <div class="card-header">
                <div>
                    <h2>Keamanan Akun (Ganti Kata Sandi)</h2>
                    <p class="muted">Gunakan kata sandi minimal 6 karakter untuk menjaga keamanan catatan keuanganmu.</p>
                </div>
            </div>

            <form method="post" action="index.php?page=settings" class="form-stack">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="change_password">

                <div class="form-group">
                    <label for="curPw">Kata Sandi Saat Ini</label>
                    <div class="password-wrap">
                        <input type="password" id="curPw" name="current_password" autocomplete="current-password" required>
                        <button type="button" class="pw-toggle" data-toggle-pw="curPw" aria-label="Tampilkan kata sandi saat ini">Lihat</button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="newPw">Kata Sandi Baru (min. 6 karakter)</label>
                    <div class="password-wrap">
                        <input type="password" id="newPw" name="new_password" minlength="6" autocomplete="new-password" required>
                        <button type="button" class="pw-toggle" data-toggle-pw="newPw" aria-label="Tampilkan kata sandi baru">Lihat</button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="cfmPw">Konfirmasi Kata Sandi Baru</label>
                    <div class="password-wrap">
                        <input type="password" id="cfmPw" name="confirm_password" minlength="6" autocomplete="new-password" required>
                        <button type="button" class="pw-toggle" data-toggle-pw="cfmPw" aria-label="Tampilkan konfirmasi kata sandi baru">Lihat</button>
                    </div>
                </div>

                <button type="submit" class="btn btn-outline">Perbarui Kata Sandi</button>
            </form>
        </div>

        <div class="card">
            <div class="card-header">
                <div>
                    <h2>Cadangan &amp; Sinkronisasi Progress (PC &harr; HP)</h2>
                    <p class="muted">Simpan seluruh data akunmu sebagai file JSON agar progress mudah dipindah atau dipulihkan ke perangkat lain, maupun dibuka di Excel lewat format CSV.</p>
                </div>
            </div>

            <div class="quick-links" style="margin-bottom: 1rem;">
                <a href="backup.php" class="btn btn-primary">Unduh Cadangan Progress (JSON)</a>
                <a href="export.php" class="btn btn-outline">Unduh Laporan Excel (CSV)</a>
            </div>

            <form method="post" action="index.php?page=settings" enctype="multipart/form-data" class="form-stack">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="restore_backup">

                <div class="form-group">
                    <label for="backupFile">Pulihkan Progress dari File Cadangan (.json)</label>
                    <input type="file" id="backupFile" name="backup_file" accept=".json,application/json" required>
                </div>

                <div class="form-group">
                    <label for="restoreMode">Mode Pemulihan</label>
                    <select id="restoreMode" name="restore_mode">
                        <option value="replace">Timpa data akun saat ini dengan isi cadangan (disarankan)</option>
                        <option value="merge">Gabungkan isi cadangan ke data yang sudah ada</option>
                    </select>
                </div>

                <div class="quick-links">
                    <button type="submit" class="btn btn-outline">Pulihkan Cadangan</button>
                    <a href="logout.php" class="btn btn-ghost-danger">Keluar dari Akun</a>
                </div>
            </form>
        </div>
    </div>
</section>
