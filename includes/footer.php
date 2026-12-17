        </main>
    </div>
</div>

<nav class="mobile-bottom-nav" aria-label="Navigasi seluler">
    <?php foreach ($navItems as $key => $item): ?>
        <a href="index.php?page=<?= e($key) ?>"
           class="mobile-nav-item <?= $currentPage === $key ? 'active' : '' ?>"
           <?= $currentPage === $key ? 'aria-current="page"' : '' ?>>
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="<?= e($item['icon']) ?>"></path>
            </svg>
            <span><?= e($item['short']) ?></span>
        </a>
    <?php endforeach; ?>
</nav>

<div class="modal-overlay" id="confirmModal" role="dialog" aria-modal="true" aria-labelledby="confirmModalTitle" hidden>
    <div class="modal-box modal-box-sm">
        <div class="modal-header">
            <h3 id="confirmModalTitle">Konfirmasi</h3>
            <button type="button" class="icon-btn" id="confirmCancelIcon" aria-label="Tutup">&times;</button>
        </div>
        <p class="confirm-text" id="confirmModalMessage"></p>
        <div class="modal-footer-actions">
            <button type="button" class="btn btn-outline" id="confirmCancelBtn">Batal</button>
            <button type="button" class="btn btn-danger" id="confirmAcceptBtn">Lanjutkan</button>
        </div>
    </div>
</div>

<div class="toast-container" id="toastContainer" aria-live="polite" aria-atomic="true"></div>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
<script src="assets/app.js"></script>
</body>
</html>
