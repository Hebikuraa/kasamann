// KasAman - Interaktivitas UI

function formatRupiah(num) {
    const n = Math.round(Number(num) || 0);
    const prefix = n < 0 ? '-Rp ' : 'Rp ';
    return prefix + Math.abs(n).toLocaleString('id-ID');
}

function formatThousandId(rawDigits) {
    if (rawDigits === '' || rawDigits === null || rawDigits === undefined) return '';
    const num = Number(String(rawDigits).replace(/[^0-9]/g, ''));
    if (Number.isNaN(num)) return '';
    return num.toLocaleString('id-ID');
}

function escapeHtml(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function normalizeWhatsapp(phone) {
    const digits = String(phone || '').replace(/[^0-9]/g, '');
    if (!digits) return '';
    if (digits.startsWith('0')) return '62' + digits.slice(1);
    if (digits.startsWith('8') && digits.length >= 9) return '62' + digits;
    return digits;
}

// Notifikasi toast non-blocking
function showToast(message, type = 'info') {
    const container = document.getElementById('toastContainer');
    if (!container) return;
    const el = document.createElement('div');
    el.className = `toast toast-${type}`;
    el.textContent = message;
    container.appendChild(el);
    requestAnimationFrame(() => el.classList.add('show'));
    setTimeout(() => {
        el.classList.remove('show');
        setTimeout(() => el.remove(), 220);
    }, 2600);
}

// Helper modal terpadu (ESC & klik backdrop untuk menutup)
function openModal(id) {
    const modal = document.getElementById(id);
    if (!modal) return;
    modal.hidden = false;
    const firstInput = modal.querySelector('input:not([type="hidden"]), select, textarea, button');
    if (firstInput) firstInput.focus();
}

function closeModal(id) {
    const modal = document.getElementById(id);
    if (modal) modal.hidden = true;
}

function focusTarget(id, selectVal) {
    const raw = document.getElementById(id);
    if (!raw) return;
    const target = raw.type === 'hidden' && raw.dataset.displayId
        ? document.getElementById(raw.dataset.displayId) || raw
        : raw;
    if (typeof selectVal === 'string' && target.tagName === 'SELECT') {
        target.value = selectVal;
    }
    target.scrollIntoView({ behavior: 'smooth', block: 'center' });
    setTimeout(() => target.focus(), 200);
}

// 1. Mode Gelap / Terang
(function initThemeMode() {
    const btn = document.getElementById('themeToggle');
    const label = document.getElementById('themeLabel');
    if (!btn) return;

    function applyTheme(dark) {
        if (dark) {
            document.documentElement.setAttribute('data-theme', 'dark');
        } else {
            document.documentElement.removeAttribute('data-theme');
        }
        btn.setAttribute('aria-pressed', dark ? 'true' : 'false');
        if (label) label.textContent = dark ? 'Mode Terang' : 'Mode Gelap';
    }

    const isDarkNow = document.documentElement.getAttribute('data-theme') === 'dark';
    applyTheme(isDarkNow);

    btn.addEventListener('click', function () {
        const nextDark = document.documentElement.getAttribute('data-theme') !== 'dark';
        try {
            localStorage.setItem('kasaman_theme', nextDark ? 'dark' : 'light');
        } catch (err) {}
        applyTheme(nextDark);
    });
})();

// 2. Mode Privasi (Blur Nominal)
(function initPrivacyMode() {
    const btn = document.getElementById('privacyToggle');
    const label = document.getElementById('privacyLabel');
    if (!btn) return;

    function applyState(on) {
        document.body.classList.toggle('privacy-mode', on);
        btn.setAttribute('aria-pressed', on ? 'true' : 'false');
        if (label) label.textContent = on ? 'Tampilkan' : 'Privasi';
    }

    const saved = localStorage.getItem('kasaman_privacy') === '1';
    applyState(saved);

    btn.addEventListener('click', function () {
        const next = !document.body.classList.contains('privacy-mode');
        localStorage.setItem('kasaman_privacy', next ? '1' : '0');
        applyState(next);
    });
})();

// 3. Sidebar Mobile Toggle
(function initMobileSidebar() {
    const toggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    if (!toggle || !sidebar || !backdrop) return;

    function closeMenu() {
        sidebar.classList.remove('open');
        backdrop.classList.remove('open');
    }

    toggle.addEventListener('click', function () {
        sidebar.classList.toggle('open');
        backdrop.classList.toggle('open');
    });
    backdrop.addEventListener('click', closeMenu);
})();

// 4. Tutup Modal saat klik backdrop atau tekan Escape
(function initModalDismiss() {
    document.querySelectorAll('.modal-overlay').forEach((overlay) => {
        overlay.addEventListener('click', function (e) {
            if (e.target === overlay) {
                overlay.hidden = true;
            }
        });
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-overlay:not([hidden])').forEach((m) => {
                m.hidden = true;
            });
        }
    });
})();

// 5. Dialog Konfirmasi Kustom (pengganti browser confirm())
(function initConfirmModal() {
    const modal = document.getElementById('confirmModal');
    const titleEl = document.getElementById('confirmModalTitle');
    const msgEl = document.getElementById('confirmModalMessage');
    const cancelBtn = document.getElementById('confirmCancelBtn');
    const cancelIcon = document.getElementById('confirmCancelIcon');
    const acceptBtn = document.getElementById('confirmAcceptBtn');
    if (!modal || !acceptBtn) return;

    let pendingForm = null;

    function closeConfirm() {
        modal.hidden = true;
        pendingForm = null;
    }

    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        const message = form.dataset.confirmMessage;
        if (!message) return;

        e.preventDefault();
        pendingForm = form;
        if (titleEl) titleEl.textContent = form.dataset.confirmTitle || 'Konfirmasi Tindakan';
        if (msgEl) msgEl.textContent = message;
        acceptBtn.textContent = form.dataset.confirmBtn || 'Lanjutkan';
        acceptBtn.className = form.dataset.confirmTone === 'primary' ? 'btn btn-primary' : 'btn btn-danger';
        openModal('confirmModal');
    });

    acceptBtn.addEventListener('click', function () {
        if (!pendingForm) return;
        const targetForm = pendingForm;
        delete targetForm.dataset.confirmMessage;
        closeConfirm();
        targetForm.submit();
    });

    if (cancelBtn) cancelBtn.addEventListener('click', closeConfirm);
    if (cancelIcon) cancelIcon.addEventListener('click', closeConfirm);
})();

// 6. Toggle Lihat/Tutup Kata Sandi
function initPasswordToggles() {
    document.querySelectorAll('[data-toggle-pw]').forEach((btn) => {
        btn.addEventListener('click', function () {
            const input = document.getElementById(btn.dataset.togglePw);
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.textContent = show ? 'Tutup' : 'Lihat';
        });
    });
}

// 7. Input Nominal Bertitik Ribuan Otomatis ([data-money-input])
function syncMoneyDisplay(hiddenInput) {
    if (!hiddenInput) return;
    hiddenInput.dispatchEvent(new Event('sync-money'));
}

function initMoneyInputs() {
    let seq = 0;
    document.querySelectorAll('input[data-money-input]').forEach((orig) => {
        seq++;
        const minAttr = orig.getAttribute('min');
        const maxAttr = orig.getAttribute('max');
        const isRequired = orig.hasAttribute('required');
        const origId = orig.id;
        const displayId = origId ? `${origId}_display` : `money_display_${seq}`;

        const wrap = document.createElement('div');
        wrap.className = 'money-input-wrap';

        const prefix = document.createElement('span');
        prefix.className = 'money-prefix';
        prefix.textContent = 'Rp';

        const display = document.createElement('input');
        display.type = 'text';
        display.inputMode = 'numeric';
        display.autocomplete = 'off';
        display.className = 'money-display-input';
        display.id = displayId;
        if (orig.placeholder) {
            display.placeholder = formatThousandId(orig.placeholder);
        }
        if (orig.getAttribute('aria-label')) {
            display.setAttribute('aria-label', orig.getAttribute('aria-label'));
        }
        if (isRequired) {
            display.required = true;
        }

        // Hubungkan <label for="origId"> ke input tampilan agar fokus akurat
        if (origId) {
            const lbl = document.querySelector(`label[for="${CSS.escape(origId)}"]`);
            if (lbl) lbl.htmlFor = displayId;
            orig.dataset.displayId = displayId;
        }

        const rawInit = String(orig.value || '').replace(/[^0-9]/g, '');
        orig.value = rawInit;
        orig.type = 'hidden';
        orig.removeAttribute('required');

        display.value = rawInit !== '' ? formatThousandId(rawInit) : '';

        wrap.appendChild(prefix);
        wrap.appendChild(display);
        orig.parentNode.insertBefore(wrap, orig);
        wrap.appendChild(orig);

        function validateBounds() {
            const raw = orig.value;
            if (isRequired && raw === '') {
                display.setCustomValidity('Nominal wajib diisi.');
                return;
            }
            if (raw !== '') {
                const n = Number(raw);
                if (minAttr !== null && n < Number(minAttr)) {
                    display.setCustomValidity(`Nominal minimal ${formatRupiah(Number(minAttr))}.`);
                    return;
                }
                if (maxAttr !== null && n > Number(maxAttr)) {
                    display.setCustomValidity(`Nominal maksimal ${formatRupiah(Number(maxAttr))}.`);
                    return;
                }
            }
            display.setCustomValidity('');
        }

        display.addEventListener('input', function () {
            const caretFromRight = display.value.length - (display.selectionStart || 0);
            const digits = display.value.replace(/[^0-9]/g, '');
            orig.value = digits;
            display.value = digits !== '' ? formatThousandId(digits) : '';

            const nextPos = Math.max(0, display.value.length - caretFromRight);
            try {
                display.setSelectionRange(nextPos, nextPos);
            } catch (err) {}

            validateBounds();
            orig.dispatchEvent(new Event('input', { bubbles: true }));
        });

        orig.addEventListener('sync-money', function () {
            const digits = String(orig.value || '').replace(/[^0-9]/g, '');
            orig.value = digits;
            display.value = digits !== '' ? formatThousandId(digits) : '';
            validateBounds();
        });

        validateBounds();
    });
}

// 8. Petunjuk Format Rupiah Live (opsional untuk input non-money-input)
function initRupiahHints() {
    document.querySelectorAll('input[data-rupiah-hint]:not([type="hidden"])').forEach((input) => {
        const hint = document.createElement('div');
        hint.className = 'input-hint money-val';
        input.insertAdjacentElement('afterend', hint);

        function refresh() {
            const val = Number(input.value);
            if (input.value === '' || Number.isNaN(val)) {
                hint.textContent = '';
            } else {
                hint.textContent = '= ' + formatRupiah(val);
            }
        }
        refresh();
        input.addEventListener('input', refresh);
    });
}

// 9. Interaksi Grafik Tren 6 Bulan (Hover / Focus)
function initTrendChart() {
    const readout = document.getElementById('chartReadout');
    if (!readout) return;
    document.querySelectorAll('.chart-col').forEach((col) => {
        function updateReadout() {
            const { month, in: inc, out: exp, net } = col.dataset;
            readout.innerHTML = `${escapeHtml(month)}: Masuk <strong class="money-val">${escapeHtml(inc)}</strong> &middot; Keluar <strong class="money-val">${escapeHtml(exp)}</strong> &middot; Selisih <strong class="money-val">${escapeHtml(net)}</strong>`;
        }
        col.addEventListener('mouseenter', updateReadout);
        col.addEventListener('focus', updateReadout);
    });
}

// 10. Filter Status & Pencarian
function initFilters() {
    const activeFilters = {};

    function applyFilter(groupId) {
        const container = document.getElementById(groupId);
        if (!container) return;

        const filter = activeFilters[groupId] || 'all';
        const searchInput = document.querySelector(`[data-search-group="${groupId}"]`);
        const q = (searchInput ? searchInput.value : '').trim().toLowerCase();

        let visibleCount = 0;
        container.querySelectorAll('[data-item]').forEach((item) => {
            const statuses = (item.dataset.status || '').split(/\s+/);
            const hay = (item.dataset.search || '').toLowerCase();
            const matchFilter = filter === 'all' || statuses.includes(filter);
            const matchSearch = q === '' || hay.includes(q);
            const show = matchFilter && matchSearch;
            item.hidden = !show;
            if (show) visibleCount++;
        });

        const emptyEl = container.querySelector('.filter-empty');
        if (emptyEl) {
            emptyEl.hidden = visibleCount > 0;
        }
    }

    document.querySelectorAll('[data-filter-group]').forEach((tabGroup) => {
        const groupId = tabGroup.dataset.filterGroup;
        activeFilters[groupId] = 'all';
        tabGroup.querySelectorAll('.filter-btn').forEach((btn) => {
            btn.addEventListener('click', function () {
                tabGroup.querySelectorAll('.filter-btn').forEach((b) => b.classList.remove('active'));
                btn.classList.add('active');
                activeFilters[groupId] = btn.dataset.filter || 'all';
                applyFilter(groupId);
            });
        });
    });

    document.querySelectorAll('[data-search-group]').forEach((input) => {
        const groupId = input.dataset.searchGroup;
        input.addEventListener('input', () => applyFilter(groupId));
    });
}

// 11. Generator Pesan Pengingat WhatsApp (Piutang)
let currentWaData = null;

function openWaModalFromBtn(btn) {
    try {
        currentWaData = JSON.parse(btn.dataset.wa || '{}');
    } catch (err) {
        return;
    }
    openModal('waModal');
    setWaTone('santai');
}

function setWaTone(tone) {
    if (!currentWaData) return;
    const { person, phone, title, remaining, due } = currentWaData;

    document.querySelectorAll('.wa-tone-tabs button').forEach((b) => {
        b.classList.toggle('active', b.dataset.tone === tone);
    });

    let msg = '';
    if (tone === 'santai') {
        msg = `Halo ${person}, apa kabar? Mau ngingetin santai nih soal ${title} yang sisanya ${remaining}. Rencananya jatuh tempo sekitar ${due}. Kalau sudah sempat, kabari ya. Terima kasih banyak!`;
    } else if (tone === 'sopan') {
        msg = `Selamat siang ${person}, semoga sehat selalu. Izin mengingatkan terkait catatan ${title} dengan sisa nominal ${remaining} (rencana pelunasan ${due}). Mohon konfirmasinya apabila sudah ada jadwal transfer. Terima kasih.`;
    } else {
        msg = `Halo ${person}, izin mengingatkan bahwa ${title} sebesar ${remaining} sudah mendekati atau memasuki tanggal jatuh tempo (${due}). Jika perlu dibagi pembayarannya, silakan kabari ya. Terima kasih.`;
    }

    const area = document.getElementById('waMessageText');
    const link = document.getElementById('waDirectLink');
    if (area) area.value = msg;
    if (link) {
        const normalizedPhone = normalizeWhatsapp(phone);
        const base = normalizedPhone ? `https://wa.me/${normalizedPhone}?text=` : 'https://wa.me/?text=';
        link.href = base + encodeURIComponent(msg);
    }
}

function copyWaMessage() {
    const area = document.getElementById('waMessageText');
    if (!area) return;

    function fallbackCopy() {
        area.select();
        document.execCommand('copy');
        showToast('Pesan pengingat disalin ke papan klip.', 'success');
    }

    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(area.value)
            .then(() => showToast('Pesan pengingat disalin ke papan klip.', 'success'))
            .catch(fallbackCopy);
    } else {
        fallbackCopy();
    }
}

// 12. Modal Ubah Data (Transaksi, Utang/Piutang, Tagihan, Tabungan)
function openEditTxModal(btn) {
    let data;
    try {
        data = JSON.parse(btn.dataset.tx || '{}');
    } catch (err) {
        return;
    }
    document.getElementById('editTxId').value = data.id || '';
    document.getElementById('editTxType').value = data.type || 'pengeluaran';
    document.getElementById('editTxCategory').value = data.category || 'Lainnya';
    document.getElementById('editTxTitle').value = data.title || '';
    const amtEl = document.getElementById('editTxAmount');
    amtEl.value = Math.round(Number(data.amount || 0));
    syncMoneyDisplay(amtEl);
    document.getElementById('editTxDate').value = data.tx_date || '';
    document.getElementById('editTxNotes').value = data.notes || '';
    openModal('editTxModal');
}

function openEditDebtModal(btn) {
    let data;
    try {
        data = JSON.parse(btn.dataset.debt || '{}');
    } catch (err) {
        return;
    }
    document.getElementById('editDebtId').value = data.id || '';
    document.getElementById('editDebtType').value = data.type || 'hutang';
    document.getElementById('editDebtPerson').value = data.person_name || '';
    document.getElementById('editDebtTitle').value = data.title || '';
    document.getElementById('editDebtWa').value = data.whatsapp || '';

    const totalEl = document.getElementById('editDebtTotal');
    const paidEl = document.getElementById('editDebtPaid');
    const instEl = document.getElementById('editDebtInstallment');
    totalEl.value = Math.round(Number(data.total_amount || 0));
    paidEl.value = Math.round(Number(data.paid_amount || 0));
    instEl.value = Math.round(Number(data.monthly_installment || 0));
    syncMoneyDisplay(totalEl);
    syncMoneyDisplay(paidEl);
    syncMoneyDisplay(instEl);

    document.getElementById('editDebtRate').value = Number(data.interest_rate || 0);
    document.getElementById('editDebtDue').value = data.due_date || '';
    document.getElementById('editDebtNotes').value = data.notes || '';
    openModal('editDebtModal');
}

function openEditBillModal(btn) {
    let data;
    try {
        data = JSON.parse(btn.dataset.bill || '{}');
    } catch (err) {
        return;
    }
    document.getElementById('editBillId').value = data.id || '';
    document.getElementById('editBillName').value = data.name || '';
    document.getElementById('editBillCategory').value = data.category || 'Utilitas';
    document.getElementById('editBillDueDay').value = Number(data.due_day || 1);
    const amtEl = document.getElementById('editBillAmount');
    amtEl.value = Math.round(Number(data.amount || 0));
    syncMoneyDisplay(amtEl);
    document.getElementById('editBillNotes').value = data.notes || '';
    document.getElementById('editBillSub').checked = Number(data.is_subscription || 0) === 1;
    openModal('editBillModal');
}

function openEditSavingModal(btn) {
    let data;
    try {
        data = JSON.parse(btn.dataset.saving || '{}');
    } catch (err) {
        return;
    }
    document.getElementById('editSavingId').value = data.id || '';
    document.getElementById('editSavingGoal').value = data.goal_name || '';
    document.getElementById('editSavingCategory').value = data.category || 'Keamanan';
    document.getElementById('editSavingMonths').value = Number(data.target_months || 12);

    const tgtEl = document.getElementById('editSavingTarget');
    const curEl = document.getElementById('editSavingCurrent');
    tgtEl.value = Math.round(Number(data.target_amount || 0));
    curEl.value = Math.round(Number(data.current_amount || 0));
    syncMoneyDisplay(tgtEl);
    syncMoneyDisplay(curEl);

    document.getElementById('editSavingEmergency').checked = Number(data.is_emergency || 0) === 1;
    updateEditSavingCalc();
    openModal('editSavingModal');
}

function updateEditSavingCalc() {
    const target = Number(document.getElementById('editSavingTarget')?.value || 0);
    const current = Number(document.getElementById('editSavingCurrent')?.value || 0);
    const months = Math.max(1, Number(document.getElementById('editSavingMonths')?.value || 1));
    const preview = document.getElementById('editSavingCalcPreview');
    if (!preview) return;
    const remaining = Math.max(0, target - current);
    const perMonth = remaining > 0 ? Math.ceil(remaining / months) : 0;
    preview.innerHTML = `Setoran wajib baru: <strong class="money-val">${formatRupiah(perMonth)} / bulan</strong> selama ${months} bulan`;
}

// 13. Kalkulator Setoran Tabungan Otomatis
function updateSavingCalc() {
    const target = Number(document.getElementById('calcTarget')?.value || 0);
    const initial = Number(document.getElementById('calcInitial')?.value || 0);
    const months = Math.max(1, Number(document.getElementById('calcMonths')?.value || 1));
    const preview = document.getElementById('savingCalcPreview');
    if (!preview) return;

    const remaining = Math.max(0, target - initial);
    const perMonth = remaining > 0 ? Math.ceil(remaining / months) : 0;
    preview.innerHTML = `Estimasi setoran wajib: <strong class="money-val">${formatRupiah(perMonth)} / bulan</strong> selama ${months} bulan`;
}

// 14. Kalkulator Alokasi Pemasukan (Halaman Strategi)
function renderAllocation() {
    const container = document.getElementById('allocResults');
    const incomeEl = document.getElementById('allocIncome');
    const methodEl = document.getElementById('allocMethod');
    if (!container || !incomeEl || !methodEl) return;

    const income = Math.max(0, Number(incomeEl.value || 0));
    const method = methodEl.value;

    const presets = {
        '50_30_20': [
            { pct: 50, name: 'Kebutuhan Wajib & Tagihan', desc: 'Makan, kos/KPR, listrik, transport, dan cicilan rutin.' },
            { pct: 30, name: 'Keinginan & Fleksibel', desc: 'Hiburan, jajan, hobi, dan belanja non-prioritas.' },
            { pct: 20, name: 'Tabungan & Dana Darurat', desc: 'Setoran goal pockets, dana darurat, atau investasi.' }
        ],
        '60_20_20': [
            { pct: 60, name: 'Kebutuhan Pokok & Tagihan', desc: 'Prioritas biaya hidup utama dan kewajiban bulanan.' },
            { pct: 20, name: 'Tabungan & Pelunasan Utang', desc: 'Pengaman masa depan dan percepatan cicilan.' },
            { pct: 20, name: 'Gaya Hidup & Darurat Kecil', desc: 'Pengeluaran fleksibel yang tetap terkontrol.' }
        ],
        'freelance': [
            { pct: 45, name: 'Biaya Hidup & Tagihan Wajib', desc: 'Operasional harian dan tagihan rutin bulanan.' },
            { pct: 20, name: 'Dana Penyangga Bulan Sepi', desc: 'Cadangan khusus saat proyek atau orderan sedang turun.' },
            { pct: 20, name: 'Tabungan Tujuan & Darurat', desc: 'Dana darurat jangka panjang dan upgrade alat kerja.' },
            { pct: 15, name: 'Apresiasi Diri & Fleksibel', desc: 'Ruang bernapas agar tetap nyaman tanpa boros.' }
        ],
        'debt_focus': [
            { pct: 50, name: 'Kebutuhan Pokok Minimal', desc: 'Hanya biaya hidup esensial dan tagihan wajib.' },
            { pct: 35, name: 'Percepatan Utang & Darurat', desc: 'Bayar cicilan minimum plus dana ekstra pelunasan.' },
            { pct: 15, name: 'Pengeluaran Bebas Terbatas', desc: 'Batas ketat agar sisa kas tidak bocor.' }
        ]
    };

    const items = presets[method] || presets['50_30_20'];
    container.innerHTML = items.map((item) => {
        const val = Math.round((income * item.pct) / 100);
        return `
            <div class="alloc-card">
                <div class="alloc-pct">${item.pct}%</div>
                <div class="alloc-name">${item.name}</div>
                <div class="alloc-val money-val">${formatRupiah(val)}</div>
                <div class="alloc-desc">${item.desc}</div>
            </div>
        `;
    }).join('');
}

// 15. Simulator "Boleh Beli Nggak?" (termasuk bunga cicilan / paylater)
function runImpulseCheck() {
    const form = document.getElementById('impulseForm');
    const result = document.getElementById('impulseResult');
    if (!form || !result) return;

    const rawName = (document.getElementById('impName')?.value || 'Barang ini').trim() || 'Barang ini';
    const safeName = escapeHtml(rawName);
    const price = Number(document.getElementById('impPrice')?.value || 0);
    const tenor = Math.max(1, Number(document.getElementById('impTenor')?.value || 1));
    const rateInput = document.getElementById('impRate');
    if (rateInput) {
        rateInput.disabled = tenor <= 1;
        if (tenor <= 1) rateInput.value = '0';
    }
    const monthlyRate = tenor > 1 ? Math.max(0, Number(rateInput?.value || 0)) : 0;

    if (price <= 0) {
        result.className = 'impulse-box';
        result.textContent = 'Masukkan harga barang di atas untuk melihat analisis dampaknya terhadap kondisi keuanganmu bulan ini.';
        return;
    }

    const safe = Number(form.dataset.safe || 0);
    const income = Number(form.dataset.income || 0);
    const currentDebt = Number(form.dataset.debt || 0);
    const monthlySaving = Number(form.dataset.saving || 0);

    const totalInterest = Math.round(price * (monthlyRate / 100) * tenor);
    const totalPayable = price + totalInterest;
    const monthlyHit = Math.ceil(totalPayable / tenor);
    const newSafe = safe - monthlyHit;
    const newDebtRatio = income > 0 ? (((currentDebt + (tenor > 1 ? monthlyHit : 0)) / income) * 100) : 0;

    let savingImpactText = 'Belum ada target setoran tabungan bulanan aktif untuk dibandingkan.';
    if (monthlySaving > 0) {
        const delayMonths = (totalPayable / monthlySaving).toFixed(1);
        savingImpactText = `Setara menunda target tabungan sekitar <strong>${delayMonths} bulan</strong>.`;
    }

    let verdict = 'Aman Dibeli';
    let style = 'notice notice-success';
    let advice = 'Pembelian ini masih masuk dalam batas Uang Aman Dipakai tanpa mengganggu tagihan wajib dan tabungan.';

    if (newSafe < 0 || (tenor > 1 && newDebtRatio > 30)) {
        verdict = 'Sebaiknya Tunda Dulu';
        style = 'notice notice-danger';
        advice = 'Pembelian ini membuat Uang Aman Dipakai menjadi minus atau mendorong rasio cicilan melewati batas aman 30%.';
    } else if (newSafe < safe * 0.35) {
        verdict = 'Perlu Pertimbangan';
        style = 'notice notice-warning';
        advice = 'Secara angka masih cukup, tetapi menyedot lebih dari 65% ruang aman belanjamu bulan ini. Tunggu 3 hari sebelum memutuskan.';
    }

    const interestLine = totalInterest > 0
        ? ` Total bayar menjadi <strong class="money-val">${formatRupiah(totalPayable)}</strong> (ekstra bunga <strong class="money-val">${formatRupiah(totalInterest)}</strong>).<br>`
        : '<br>';

    result.className = style;
    result.innerHTML = `
        <strong>Keputusan untuk ${safeName}: ${verdict}</strong><br>
        Dampak bulan ini: <strong class="money-val">${formatRupiah(monthlyHit)}</strong> (${tenor === 1 ? 'tunai' : 'cicilan ' + tenor + ' bulan' + (monthlyRate > 0 ? ', bunga ' + monthlyRate + '%/bln' : '')}).${interestLine}
        Sisa Uang Aman setelah beli: <strong class="money-val">${formatRupiah(newSafe)}</strong>.<br>
        ${savingImpactText}${tenor > 1 && income > 0 ? ` &middot; Rasio cicilan menjadi <strong>${newDebtRatio.toFixed(1)}%</strong>` : ''}<br>
        <span>${advice}</span>
    `;
}

document.addEventListener('DOMContentLoaded', function () {
    initMoneyInputs();
    initPasswordToggles();
    initRupiahHints();
    initTrendChart();
    initFilters();
    renderAllocation();
});
