<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user = require_login();
$pdo = get_db();
$uid = (int) $user['id'];

$allowedPages = ['dashboard', 'transactions', 'debts', 'bills', 'savings', 'strategy', 'settings'];
$currentPage = $_GET['page'] ?? 'dashboard';
if (!in_array($currentPage, $allowedPages, true)) {
    $currentPage = 'dashboard';
}

function parse_valid_date(?string $raw): ?string
{
    $val = trim((string) $raw);
    if ($val === '') {
        return null;
    }
    $dt = DateTime::createFromFormat('Y-m-d', $val);
    if ($dt && $dt->format('Y-m-d') === $val) {
        return $val;
    }
    return null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('danger', 'Sesi formulir habis atau tidak valid. Muat ulang halaman lalu coba lagi.');
        header('Location: index.php?page=' . $currentPage);
        exit;
    }

    $action = $_POST['action'] ?? '';
    $redirectPage = $_POST['redirect_page'] ?? $currentPage;
    if (!in_array($redirectPage, $allowedPages, true)) {
        $redirectPage = $currentPage;
    }

    switch ($action) {
        case 'quick_balance':
            $balance = max(0, (float) ($_POST['current_balance'] ?? 0));
            $income = max(0, (float) ($_POST['monthly_income'] ?? 0));
            $stmt = $pdo->prepare('UPDATE users SET current_balance = ?, monthly_income = ? WHERE id = ?');
            $stmt->execute([$balance, $income, $uid]);
            set_flash('success', 'Saldo kas dan pemasukan bulanan diperbarui.');
            break;

        case 'add_transaction':
            $type = ($_POST['type'] ?? 'pengeluaran') === 'pemasukan' ? 'pemasukan' : 'pengeluaran';
            $category = trim((string) ($_POST['category'] ?? 'Lainnya'));
            $title = trim((string) ($_POST['title'] ?? ''));
            $amount = max(0, (float) ($_POST['amount'] ?? 0));
            $txDate = parse_valid_date($_POST['tx_date'] ?? null) ?? date('Y-m-d');
            $notes = trim((string) ($_POST['notes'] ?? ''));
            $syncBalance = !empty($_POST['sync_balance']);

            if ($title === '' || $amount <= 0) {
                set_flash('danger', 'Keterangan dan nominal transaksi lebih dari Rp 0 wajib diisi.');
                break;
            }

            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO transactions (user_id, type, category, title, amount, tx_date, notes)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$uid, $type, $category, $title, $amount, $txDate, $notes]);

                if ($syncBalance) {
                    $nextBalance = $type === 'pemasukan'
                        ? (float) $user['current_balance'] + $amount
                        : max(0.0, (float) $user['current_balance'] - $amount);
                    $balUpd = $pdo->prepare('UPDATE users SET current_balance = ? WHERE id = ?');
                    $balUpd->execute([$nextBalance, $uid]);
                }
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                set_flash('danger', 'Gagal menyimpan transaksi. Coba lagi beberapa saat.');
                break;
            }

            $msg = ($type === 'pemasukan' ? 'Pemasukan "' : 'Pengeluaran "') . $title . '" sebesar ' . rupiah($amount) . ' dicatat.';
            if ($syncBalance) {
                $msg .= $type === 'pemasukan' ? ' Saldo kas bertambah.' : ' Saldo kas berkurang.';
            }
            set_flash('success', $msg);
            break;

        case 'edit_transaction':
            $txId = (int) ($_POST['tx_id'] ?? 0);
            $type = ($_POST['type'] ?? 'pengeluaran') === 'pemasukan' ? 'pemasukan' : 'pengeluaran';
            $category = trim((string) ($_POST['category'] ?? 'Lainnya'));
            $title = trim((string) ($_POST['title'] ?? ''));
            $amount = max(0, (float) ($_POST['amount'] ?? 0));
            $txDate = parse_valid_date($_POST['tx_date'] ?? null) ?? date('Y-m-d');
            $notes = trim((string) ($_POST['notes'] ?? ''));

            if ($txId > 0 && $title !== '' && $amount > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE transactions
                     SET type = ?, category = ?, title = ?, amount = ?, tx_date = ?, notes = ?
                     WHERE id = ? AND user_id = ?'
                );
                $stmt->execute([$type, $category, $title, $amount, $txDate, $notes, $txId, $uid]);
                set_flash('success', 'Transaksi "' . $title . '" diperbarui.');
            } else {
                set_flash('danger', 'Keterangan dan nominal transaksi lebih dari Rp 0 wajib diisi.');
            }
            break;

        case 'delete_transaction':
            $txId = (int) ($_POST['tx_id'] ?? 0);
            $stmt = $pdo->prepare('DELETE FROM transactions WHERE id = ? AND user_id = ?');
            $stmt->execute([$txId, $uid]);
            set_flash('success', 'Catatan transaksi dihapus.');
            break;

        case 'add_debt':
            $type = ($_POST['type'] ?? 'hutang') === 'piutang' ? 'piutang' : 'hutang';
            $person = trim((string) ($_POST['person_name'] ?? ''));
            $title = trim((string) ($_POST['title'] ?? ''));
            $wa = normalize_whatsapp((string) ($_POST['whatsapp'] ?? ''));
            $total = max(0, (float) ($_POST['total_amount'] ?? 0));
            $alreadyPaid = max(0, (float) ($_POST['paid_amount'] ?? 0));
            $installment = max(0, (float) ($_POST['monthly_installment'] ?? 0));
            $rate = min(100, max(0, (float) ($_POST['interest_rate'] ?? 0)));
            $dueDate = parse_valid_date($_POST['due_date'] ?? null);
            $notes = trim((string) ($_POST['notes'] ?? ''));

            if ($person !== '' && $title !== '' && $total > 0) {
                $paidClamped = min($total, $alreadyPaid);
                $status = $paidClamped >= $total ? 'lunas' : 'aktif';
                $stmt = $pdo->prepare(
                    'INSERT INTO debts (user_id, type, person_name, whatsapp, title, total_amount, paid_amount, monthly_installment, interest_rate, due_date, status, notes)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$uid, $type, $person, $wa, $title, $total, $paidClamped, $installment, $rate, $dueDate, $status, $notes]);
                $label = $type === 'hutang' ? 'Utang' : 'Piutang';
                set_flash('success', $label . ' "' . $title . '" disimpan.');
            } else {
                set_flash('danger', 'Lengkapi nama pihak, judul catatan, dan nominal lebih dari Rp 0.');
            }
            break;

        case 'edit_debt':
            $debtId = (int) ($_POST['debt_id'] ?? 0);
            $type = ($_POST['type'] ?? 'hutang') === 'piutang' ? 'piutang' : 'hutang';
            $person = trim((string) ($_POST['person_name'] ?? ''));
            $title = trim((string) ($_POST['title'] ?? ''));
            $wa = normalize_whatsapp((string) ($_POST['whatsapp'] ?? ''));
            $total = max(0, (float) ($_POST['total_amount'] ?? 0));
            $paid = max(0, (float) ($_POST['paid_amount'] ?? 0));
            $installment = max(0, (float) ($_POST['monthly_installment'] ?? 0));
            $rate = min(100, max(0, (float) ($_POST['interest_rate'] ?? 0)));
            $dueDate = parse_valid_date($_POST['due_date'] ?? null);
            $notes = trim((string) ($_POST['notes'] ?? ''));

            if ($debtId > 0 && $person !== '' && $title !== '' && $total > 0) {
                $paidClamped = min($total, $paid);
                $status = $paidClamped >= $total ? 'lunas' : 'aktif';
                $stmt = $pdo->prepare(
                    'UPDATE debts
                     SET type = ?, person_name = ?, whatsapp = ?, title = ?, total_amount = ?, paid_amount = ?, monthly_installment = ?, interest_rate = ?, due_date = ?, status = ?, notes = ?
                     WHERE id = ? AND user_id = ?'
                );
                $stmt->execute([$type, $person, $wa, $title, $total, $paidClamped, $installment, $rate, $dueDate, $status, $notes, $debtId, $uid]);
                if ($stmt->rowCount() > 0) {
                    set_flash('success', 'Perubahan catatan "' . $title . '" disimpan.');
                } else {
                    set_flash('warning', 'Catatan tidak ditemukan atau tidak ada perubahan data.');
                }
            } else {
                set_flash('danger', 'Data catatan belum lengkap. Pastikan nama pihak, judul, dan nominal terisi.');
            }
            break;

        case 'pay_debt':
            $debtId = (int) ($_POST['debt_id'] ?? 0);
            $payAmount = max(0, (float) ($_POST['pay_amount'] ?? 0));
            $syncBalance = !empty($_POST['sync_balance']);

            $stmt = $pdo->prepare('SELECT * FROM debts WHERE id = ? AND user_id = ? LIMIT 1');
            $stmt->execute([$debtId, $uid]);
            $debt = $stmt->fetch();

            if (!$debt) {
                set_flash('danger', 'Catatan utang atau piutang tidak ditemukan.');
            } elseif ($payAmount <= 0) {
                set_flash('danger', 'Nominal pembayaran harus lebih dari Rp 0.');
            } else {
                $curPaid = (float) $debt['paid_amount'];
                $totalAmt = (float) $debt['total_amount'];
                $newPaid = min($totalAmt, $curPaid + $payAmount);
                $actualDelta = max(0.0, $newPaid - $curPaid);
                $newStatus = $newPaid >= $totalAmt ? 'lunas' : 'aktif';

                $pdo->beginTransaction();
                try {
                    $upd = $pdo->prepare('UPDATE debts SET paid_amount = ?, status = ? WHERE id = ? AND user_id = ?');
                    $upd->execute([$newPaid, $newStatus, $debtId, $uid]);

                    if ($actualDelta > 0) {
                        $noteTxt = $debt['type'] === 'piutang' ? 'Penerimaan piutang' : 'Cicilan utang';
                        if ($syncBalance) {
                            $noteTxt .= ' (saldo kas disesuaikan)';
                        }
                        record_activity_log($pdo, $uid, 'debt', $debtId, $debt['title'], 'pay', $actualDelta, $noteTxt);
                    }

                    if ($syncBalance && $actualDelta > 0) {
                        $nextBalance = $debt['type'] === 'piutang'
                            ? (float) $user['current_balance'] + $actualDelta
                            : max(0.0, (float) $user['current_balance'] - $actualDelta);
                        $balUpd = $pdo->prepare('UPDATE users SET current_balance = ? WHERE id = ?');
                        $balUpd->execute([$nextBalance, $uid]);
                    }
                    $pdo->commit();
                } catch (Throwable $e) {
                    $pdo->rollBack();
                    set_flash('danger', 'Gagal menyimpan pembayaran. Coba ulangi beberapa saat lagi.');
                    break;
                }

                $baseMsg = $newStatus === 'lunas'
                    ? 'Catatan "' . $debt['title'] . '" sudah lunas.'
                    : 'Pembayaran sebesar ' . rupiah($actualDelta) . ' dicatat untuk "' . $debt['title'] . '".';
                if ($syncBalance && $actualDelta > 0) {
                    $baseMsg .= $debt['type'] === 'piutang' ? ' Saldo kas ikut bertambah.' : ' Saldo kas ikut dikurangi.';
                }
                set_flash('success', $baseMsg);
            }
            break;

        case 'delete_debt':
            $debtId = (int) ($_POST['debt_id'] ?? 0);
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare('DELETE FROM debts WHERE id = ? AND user_id = ?');
                $stmt->execute([$debtId, $uid]);
                $delLog = $pdo->prepare("DELETE FROM activity_logs WHERE user_id = ? AND entity_type = 'debt' AND entity_id = ?");
                $delLog->execute([$uid, $debtId]);
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                set_flash('danger', 'Gagal menghapus catatan.');
                break;
            }
            set_flash('success', 'Catatan dihapus.');
            break;

        case 'add_bill':
            $name = trim((string) ($_POST['name'] ?? ''));
            $category = trim((string) ($_POST['category'] ?? 'Utilitas'));
            $amount = max(0, (float) ($_POST['amount'] ?? 0));
            $dueDay = max(1, min(31, (int) ($_POST['due_day'] ?? 1)));
            $isSub = !empty($_POST['is_subscription']) ? 1 : 0;
            $notes = trim((string) ($_POST['notes'] ?? ''));

            if ($name !== '' && $amount > 0) {
                $stmt = $pdo->prepare(
                    'INSERT INTO bills (user_id, name, category, amount, due_day, is_subscription, is_paid, notes)
                     VALUES (?, ?, ?, ?, ?, ?, 0, ?)'
                );
                $stmt->execute([$uid, $name, $category, $amount, $dueDay, $isSub, $notes]);
                set_flash('success', 'Tagihan "' . $name . '" ditambahkan.');
            } else {
                set_flash('danger', 'Nama tagihan dan nominal lebih dari Rp 0 wajib diisi.');
            }
            break;

        case 'edit_bill':
            $billId = (int) ($_POST['bill_id'] ?? 0);
            $name = trim((string) ($_POST['name'] ?? ''));
            $category = trim((string) ($_POST['category'] ?? 'Utilitas'));
            $amount = max(0, (float) ($_POST['amount'] ?? 0));
            $dueDay = max(1, min(31, (int) ($_POST['due_day'] ?? 1)));
            $isSub = !empty($_POST['is_subscription']) ? 1 : 0;
            $notes = trim((string) ($_POST['notes'] ?? ''));

            if ($billId > 0 && $name !== '' && $amount > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE bills
                     SET name = ?, category = ?, amount = ?, due_day = ?, is_subscription = ?, notes = ?
                     WHERE id = ? AND user_id = ?'
                );
                $stmt->execute([$name, $category, $amount, $dueDay, $isSub, $notes, $billId, $uid]);
                set_flash('success', 'Tagihan "' . $name . '" diperbarui.');
            } else {
                set_flash('danger', 'Nama tagihan dan nominal lebih dari Rp 0 wajib diisi.');
            }
            break;

        case 'toggle_bill':
            $billId = (int) ($_POST['bill_id'] ?? 0);
            $stmt = $pdo->prepare('SELECT name, amount, is_paid FROM bills WHERE id = ? AND user_id = ? LIMIT 1');
            $stmt->execute([$billId, $uid]);
            $bill = $stmt->fetch();
            if ($bill) {
                $next = (int) $bill['is_paid'] === 1 ? 0 : 1;
                $month = $next === 1 ? date('Y-m') : null;
                $upd = $pdo->prepare('UPDATE bills SET is_paid = ?, last_paid_month = ? WHERE id = ? AND user_id = ?');
                $upd->execute([$next, $month, $billId, $uid]);
                if ($next === 1) {
                    record_activity_log($pdo, $uid, 'bill', $billId, $bill['name'], 'bill_paid', (float) $bill['amount'], 'Pembayaran tagihan bulan ' . date('Y-m'));
                }
                set_flash(
                    'success',
                    $next === 1
                        ? 'Tagihan "' . $bill['name'] . '" ditandai lunas bulan ini.'
                        : 'Status tagihan "' . $bill['name'] . '" dikembalikan ke belum bayar.'
                );
            } else {
                set_flash('danger', 'Tagihan tidak ditemukan.');
            }
            break;

        case 'reset_bills':
            $stmt = $pdo->prepare('UPDATE bills SET is_paid = 0, last_paid_month = NULL WHERE user_id = ?');
            $stmt->execute([$uid]);
            set_flash('success', 'Seluruh tagihan direset ke status belum bayar untuk siklus bulan baru.');
            break;

        case 'delete_bill':
            $billId = (int) ($_POST['bill_id'] ?? 0);
            $stmt = $pdo->prepare('DELETE FROM bills WHERE id = ? AND user_id = ?');
            $stmt->execute([$billId, $uid]);
            set_flash('success', 'Tagihan dihapus.');
            break;

        case 'add_saving':
            $goal = trim((string) ($_POST['goal_name'] ?? ''));
            $category = trim((string) ($_POST['category'] ?? 'Tujuan'));
            $target = max(0, (float) ($_POST['target_amount'] ?? 0));
            $initial = max(0, (float) ($_POST['current_amount'] ?? 0));
            $months = max(1, min(120, (int) ($_POST['target_months'] ?? 12)));
            $isEmergency = !empty($_POST['is_emergency']) ? 1 : 0;

            if ($goal !== '' && $target > 0) {
                $remaining = max(0, $target - $initial);
                $monthlyTarget = $remaining > 0 ? ceil($remaining / $months) : 0;
                $stmt = $pdo->prepare(
                    'INSERT INTO savings (user_id, goal_name, category, target_amount, current_amount, monthly_target, target_months, is_emergency)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$uid, $goal, $category, $target, $initial, $monthlyTarget, $months, $isEmergency]);
                set_flash('success', 'Kantong tabungan "' . $goal . '" dibuat.');
            } else {
                set_flash('danger', 'Nama tujuan dan nominal target lebih dari Rp 0 wajib diisi.');
            }
            break;

        case 'edit_saving':
            $savingId = (int) ($_POST['saving_id'] ?? 0);
            $goal = trim((string) ($_POST['goal_name'] ?? ''));
            $category = trim((string) ($_POST['category'] ?? 'Tujuan'));
            $target = max(0, (float) ($_POST['target_amount'] ?? 0));
            $current = max(0, (float) ($_POST['current_amount'] ?? 0));
            $months = max(1, min(120, (int) ($_POST['target_months'] ?? 12)));
            $isEmergency = !empty($_POST['is_emergency']) ? 1 : 0;

            if ($savingId > 0 && $goal !== '' && $target > 0) {
                $remaining = max(0, $target - $current);
                $monthlyTarget = $remaining > 0 ? ceil($remaining / $months) : 0;
                $stmt = $pdo->prepare(
                    'UPDATE savings
                     SET goal_name = ?, category = ?, target_amount = ?, current_amount = ?, monthly_target = ?, target_months = ?, is_emergency = ?
                     WHERE id = ? AND user_id = ?'
                );
                $stmt->execute([$goal, $category, $target, $current, $monthlyTarget, $months, $isEmergency, $savingId, $uid]);
                set_flash('success', 'Kantong tabungan "' . $goal . '" diperbarui.');
            } else {
                set_flash('danger', 'Nama tujuan dan target nominal lebih dari Rp 0 wajib diisi.');
            }
            break;

        case 'update_saving':
            $savingId = (int) ($_POST['saving_id'] ?? 0);
            $delta = max(0, (float) ($_POST['delta_amount'] ?? 0));
            $dir = ($_POST['direction'] ?? 'deposit') === 'withdraw' ? 'withdraw' : 'deposit';
            $syncBalance = !empty($_POST['sync_balance']);

            $stmt = $pdo->prepare('SELECT goal_name, current_amount FROM savings WHERE id = ? AND user_id = ? LIMIT 1');
            $stmt->execute([$savingId, $uid]);
            $row = $stmt->fetch();

            if (!$row) {
                set_flash('danger', 'Kantong tabungan tidak ditemukan.');
            } elseif ($delta <= 0) {
                set_flash('danger', 'Nominal setoran atau penarikan harus lebih dari Rp 0.');
            } else {
                $curVal = (float) $row['current_amount'];
                $nextVal = $dir === 'deposit' ? $curVal + $delta : max(0.0, $curVal - $delta);
                $actualDelta = abs($nextVal - $curVal);

                if ($dir === 'withdraw' && $actualDelta <= 0) {
                    set_flash('warning', 'Saldo kantong "' . $row['goal_name'] . '" sudah Rp 0.');
                    break;
                }

                $pdo->beginTransaction();
                try {
                    $upd = $pdo->prepare('UPDATE savings SET current_amount = ? WHERE id = ? AND user_id = ?');
                    $upd->execute([$nextVal, $savingId, $uid]);

                    if ($actualDelta > 0) {
                        $noteTxt = $dir === 'deposit' ? 'Setoran ke kantong' : 'Penarikan dari kantong';
                        if ($syncBalance) {
                            $noteTxt .= ' (saldo kas disesuaikan)';
                        }
                        record_activity_log($pdo, $uid, 'saving', $savingId, $row['goal_name'], $dir, $actualDelta, $noteTxt);
                    }

                    if ($syncBalance && $actualDelta > 0) {
                        $nextBal = $dir === 'deposit'
                            ? max(0.0, (float) $user['current_balance'] - $actualDelta)
                            : (float) $user['current_balance'] + $actualDelta;
                        $balUpd = $pdo->prepare('UPDATE users SET current_balance = ? WHERE id = ?');
                        $balUpd->execute([$nextBal, $uid]);
                    }
                    $pdo->commit();
                } catch (Throwable $e) {
                    $pdo->rollBack();
                    set_flash('danger', 'Gagal memperbarui tabungan. Coba ulangi beberapa saat lagi.');
                    break;
                }

                $msg = $dir === 'deposit'
                    ? 'Setoran ' . rupiah($actualDelta) . ' masuk ke "' . $row['goal_name'] . '".'
                    : 'Penarikan ' . rupiah($actualDelta) . ' dicatat dari "' . $row['goal_name'] . '".';
                if ($syncBalance && $actualDelta > 0) {
                    $msg .= $dir === 'deposit' ? ' Saldo kas ikut dikurangi.' : ' Saldo kas ikut bertambah.';
                }
                set_flash('success', $msg);
            }
            break;

        case 'delete_saving':
            $savingId = (int) ($_POST['saving_id'] ?? 0);
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare('DELETE FROM savings WHERE id = ? AND user_id = ?');
                $stmt->execute([$savingId, $uid]);
                $delLog = $pdo->prepare("DELETE FROM activity_logs WHERE user_id = ? AND entity_type = 'saving' AND entity_id = ?");
                $delLog->execute([$uid, $savingId]);
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                set_flash('danger', 'Gagal menghapus kantong tabungan.');
                break;
            }
            set_flash('success', 'Kantong tabungan dihapus.');
            break;

        case 'undo_activity':
            $logId = (int) ($_POST['log_id'] ?? 0);
            $stmt = $pdo->prepare('SELECT * FROM activity_logs WHERE id = ? AND user_id = ? LIMIT 1');
            $stmt->execute([$logId, $uid]);
            $log = $stmt->fetch();

            if (!$log) {
                set_flash('danger', 'Riwayat aktivitas tidak ditemukan.');
                break;
            }

            $amt = (float) $log['amount'];
            $eid = (int) $log['entity_id'];
            $pdo->beginTransaction();
            try {
                if ($log['entity_type'] === 'debt' && $log['action_type'] === 'pay') {
                    $dStmt = $pdo->prepare('SELECT total_amount, paid_amount FROM debts WHERE id = ? AND user_id = ? LIMIT 1');
                    $dStmt->execute([$eid, $uid]);
                    $debtRow = $dStmt->fetch();
                    if ($debtRow) {
                        $nextPaid = max(0.0, (float) $debtRow['paid_amount'] - $amt);
                        $nextStatus = $nextPaid >= (float) $debtRow['total_amount'] ? 'lunas' : 'aktif';
                        $upd = $pdo->prepare('UPDATE debts SET paid_amount = ?, status = ? WHERE id = ? AND user_id = ?');
                        $upd->execute([$nextPaid, $nextStatus, $eid, $uid]);
                    }
                } elseif ($log['entity_type'] === 'saving') {
                    $sStmt = $pdo->prepare('SELECT current_amount FROM savings WHERE id = ? AND user_id = ? LIMIT 1');
                    $sStmt->execute([$eid, $uid]);
                    $savRow = $sStmt->fetch();
                    if ($savRow) {
                        $cur = (float) $savRow['current_amount'];
                        $nextAmt = $log['action_type'] === 'deposit'
                            ? max(0.0, $cur - $amt)
                            : $cur + $amt;
                        $upd = $pdo->prepare('UPDATE savings SET current_amount = ? WHERE id = ? AND user_id = ?');
                        $upd->execute([$nextAmt, $eid, $uid]);
                    }
                }
                $del = $pdo->prepare('DELETE FROM activity_logs WHERE id = ? AND user_id = ?');
                $del->execute([$logId, $uid]);
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                set_flash('danger', 'Gagal membatalkan riwayat aktivitas.');
                break;
            }
            set_flash('success', 'Riwayat sebesar ' . rupiah($amt) . ' untuk "' . $log['entity_title'] . '" dibatalkan dan saldo entri dikembalikan.');
            break;

        case 'update_profile':
            $name = trim((string) ($_POST['name'] ?? ''));
            $mode = ($_POST['income_mode'] ?? 'fixed') === 'freelance' ? 'freelance' : 'fixed';
            $balance = max(0, (float) ($_POST['current_balance'] ?? 0));
            $income = max(0, (float) ($_POST['monthly_income'] ?? 0));

            if (mb_strlen($name, 'UTF-8') < 2) {
                set_flash('danger', 'Nama lengkap minimal 2 karakter.');
            } else {
                $stmt = $pdo->prepare('UPDATE users SET name = ?, income_mode = ?, current_balance = ?, monthly_income = ? WHERE id = ?');
                $stmt->execute([$name, $mode, $balance, $income, $uid]);
                set_flash('success', 'Pengaturan profil disimpan.');
            }
            break;

        case 'change_password':
            $curPw = (string) ($_POST['current_password'] ?? '');
            $newPw = (string) ($_POST['new_password'] ?? '');
            $cfmPw = (string) ($_POST['confirm_password'] ?? '');

            $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([$uid]);
            $row = $stmt->fetch();

            if (!$row || !password_verify($curPw, $row['password_hash'])) {
                set_flash('danger', 'Kata sandi saat ini tidak cocok. Periksa kembali lalu coba lagi.');
            } elseif (strlen($newPw) < 6) {
                set_flash('danger', 'Kata sandi baru minimal 6 karakter.');
            } elseif ($newPw !== $cfmPw) {
                set_flash('danger', 'Konfirmasi kata sandi baru belum sama.');
            } else {
                $hash = password_hash($newPw, PASSWORD_DEFAULT);
                $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                $upd->execute([$hash, $uid]);
                set_flash('success', 'Kata sandi akun diperbarui.');
            }
            break;

        case 'restore_backup':
            $file = $_FILES['backup_file'] ?? null;
            $mode = ($_POST['restore_mode'] ?? 'replace') === 'merge' ? 'merge' : 'replace';

            if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                set_flash('danger', 'Pilih berkas cadangan JSON KasAman yang valid lalu coba lagi.');
                break;
            }
            if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
                set_flash('danger', 'Ukuran berkas cadangan terlalu besar (maksimal 5 MB).');
                break;
            }

            $rawJson = @file_get_contents((string) $file['tmp_name']);
            if (is_string($rawJson)) {
                $rawJson = preg_replace('/^\xEF\xBB\xBF/', '', $rawJson) ?? $rawJson;
            }
            $data = is_string($rawJson) ? json_decode($rawJson, true) : null;
            if (!is_array($data) || ($data['app'] ?? '') !== 'KasAman') {
                set_flash('danger', 'Format berkas tidak dikenali. Pastikan kamu mengunggah berkas JSON hasil cadangan KasAman.');
                break;
            }

            $debtsIn = is_array($data['debts'] ?? null) ? $data['debts'] : [];
            $billsIn = is_array($data['bills'] ?? null) ? $data['bills'] : [];
            $savingsIn = is_array($data['savings'] ?? null) ? $data['savings'] : [];
            $txIn = is_array($data['transactions'] ?? null) ? $data['transactions'] : [];
            $logsIn = is_array($data['activity_logs'] ?? null) ? $data['activity_logs'] : [];

            $pdo->beginTransaction();
            try {
                if ($mode === 'replace') {
                    foreach (['activity_logs', 'transactions', 'savings', 'bills', 'debts'] as $tbl) {
                        $del = $pdo->prepare("DELETE FROM {$tbl} WHERE user_id = ?");
                        $del->execute([$uid]);
                    }
                    if (!empty($data['profile']) && is_array($data['profile'])) {
                        $pMode = ($data['profile']['income_mode'] ?? 'fixed') === 'freelance' ? 'freelance' : 'fixed';
                        $pIncome = max(0, (float) ($data['profile']['monthly_income'] ?? 0));
                        $pBal = max(0, (float) ($data['profile']['current_balance'] ?? 0));
                        $uUpd = $pdo->prepare('UPDATE users SET monthly_income = ?, current_balance = ?, income_mode = ? WHERE id = ?');
                        $uUpd->execute([$pIncome, $pBal, $pMode, $uid]);
                    }
                }

                $debtMap = [];
                $insDebt = $pdo->prepare(
                    'INSERT INTO debts (user_id, type, person_name, whatsapp, title, total_amount, paid_amount, monthly_installment, interest_rate, due_date, status, notes)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                foreach ($debtsIn as $d) {
                    if (!is_array($d)) continue;
                    $dType = ($d['type'] ?? 'hutang') === 'piutang' ? 'piutang' : 'hutang';
                    $dStatus = ($d['status'] ?? 'aktif') === 'lunas' ? 'lunas' : 'aktif';
                    $insDebt->execute([
                        $uid,
                        $dType,
                        (string) ($d['person_name'] ?? '-'),
                        normalize_whatsapp((string) ($d['whatsapp'] ?? '')),
                        (string) ($d['title'] ?? 'Catatan'),
                        max(0, (float) ($d['total_amount'] ?? 0)),
                        max(0, (float) ($d['paid_amount'] ?? 0)),
                        max(0, (float) ($d['monthly_installment'] ?? 0)),
                        max(0, (float) ($d['interest_rate'] ?? 0)),
                        parse_valid_date($d['due_date'] ?? null),
                        $dStatus,
                        (string) ($d['notes'] ?? ''),
                    ]);
                    if (isset($d['id'])) {
                        $debtMap[(int) $d['id']] = (int) $pdo->lastInsertId();
                    }
                }

                $billMap = [];
                $insBill = $pdo->prepare(
                    'INSERT INTO bills (user_id, name, category, amount, due_day, is_subscription, is_paid, last_paid_month, notes)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                foreach ($billsIn as $b) {
                    if (!is_array($b)) continue;
                    $insBill->execute([
                        $uid,
                        (string) ($b['name'] ?? 'Tagihan'),
                        (string) ($b['category'] ?? 'Utilitas'),
                        max(0, (float) ($b['amount'] ?? 0)),
                        max(1, min(31, (int) ($b['due_day'] ?? 1))),
                        !empty($b['is_subscription']) ? 1 : 0,
                        !empty($b['is_paid']) ? 1 : 0,
                        !empty($b['last_paid_month']) ? substr((string) $b['last_paid_month'], 0, 7) : null,
                        (string) ($b['notes'] ?? ''),
                    ]);
                    if (isset($b['id'])) {
                        $billMap[(int) $b['id']] = (int) $pdo->lastInsertId();
                    }
                }

                $savingMap = [];
                $insSav = $pdo->prepare(
                    'INSERT INTO savings (user_id, goal_name, category, target_amount, current_amount, monthly_target, target_months, is_emergency)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                foreach ($savingsIn as $s) {
                    if (!is_array($s)) continue;
                    $insSav->execute([
                        $uid,
                        (string) ($s['goal_name'] ?? 'Tabungan'),
                        (string) ($s['category'] ?? 'Tujuan'),
                        max(0, (float) ($s['target_amount'] ?? 0)),
                        max(0, (float) ($s['current_amount'] ?? 0)),
                        max(0, (float) ($s['monthly_target'] ?? 0)),
                        max(1, min(120, (int) ($s['target_months'] ?? 12))),
                        !empty($s['is_emergency']) ? 1 : 0,
                    ]);
                    if (isset($s['id'])) {
                        $savingMap[(int) $s['id']] = (int) $pdo->lastInsertId();
                    }
                }

                $insTx = $pdo->prepare(
                    'INSERT INTO transactions (user_id, type, category, title, amount, tx_date, notes)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                foreach ($txIn as $tx) {
                    if (!is_array($tx)) continue;
                    $txType = ($tx['type'] ?? 'pengeluaran') === 'pemasukan' ? 'pemasukan' : 'pengeluaran';
                    $insTx->execute([
                        $uid,
                        $txType,
                        (string) ($tx['category'] ?? 'Lainnya'),
                        (string) ($tx['title'] ?? 'Transaksi'),
                        max(0, (float) ($tx['amount'] ?? 0)),
                        parse_valid_date($tx['tx_date'] ?? null) ?? date('Y-m-d'),
                        (string) ($tx['notes'] ?? ''),
                    ]);
                }

                $insLog = $pdo->prepare(
                    'INSERT INTO activity_logs (user_id, entity_type, entity_id, entity_title, action_type, amount, note)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                foreach ($logsIn as $lg) {
                    if (!is_array($lg)) continue;
                    $eType = (string) ($lg['entity_type'] ?? '');
                    $oldEid = (int) ($lg['entity_id'] ?? 0);
                    $newEid = null;
                    if ($eType === 'debt' && isset($debtMap[$oldEid])) {
                        $newEid = $debtMap[$oldEid];
                    } elseif ($eType === 'saving' && isset($savingMap[$oldEid])) {
                        $newEid = $savingMap[$oldEid];
                    } elseif ($eType === 'bill' && isset($billMap[$oldEid])) {
                        $newEid = $billMap[$oldEid];
                    }
                    if ($newEid === null) continue;
                    $insLog->execute([
                        $uid,
                        $eType,
                        $newEid,
                        (string) ($lg['entity_title'] ?? ''),
                        (string) ($lg['action_type'] ?? ''),
                        max(0, (float) ($lg['amount'] ?? 0)),
                        (string) ($lg['note'] ?? ''),
                    ]);
                }

                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                set_flash('danger', 'Gagal memulihkan cadangan JSON. Pastikan berkas tidak rusak lalu coba lagi.');
                break;
            }

            set_flash(
                'success',
                sprintf(
                    'Progress berhasil dipulihkan: %d utang/piutang, %d tagihan, %d kantong tabungan, dan %d transaksi harian.',
                    count($debtMap),
                    count($billMap),
                    count($savingMap),
                    count($txIn)
                )
            );
            break;

        default:
            set_flash('danger', 'Aksi formulir tidak dikenali.');
            break;
    }

    header('Location: index.php?page=' . $redirectPage);
    exit;
}

$rolledOverCount = auto_rollover_bills($pdo, $uid);
if ($rolledOverCount > 0 && empty($_SESSION['flash'])) {
    set_flash(
        'info',
        sprintf('Siklus bulan baru dimulai: %d tagihan rutin otomatis direset ke status Belum Bayar.', $rolledOverCount)
    );
}

$titles = [
    'dashboard'    => 'Dashboard Arus Kas',
    'transactions' => 'Arus Kas Harian',
    'debts'        => 'Utang & Piutang',
    'bills'        => 'Tagihan Bulanan',
    'savings'      => 'Tabungan Bulanan',
    'strategy'     => 'Strategi Manajemen Uang',
    'settings'     => 'Pengaturan Akun',
];
$pageTitle = $titles[$currentPage];
$snap = get_financial_snapshot($pdo, $user);

require __DIR__ . '/includes/header.php';
require __DIR__ . '/pages/' . $currentPage . '.php';
require __DIR__ . '/includes/footer.php';
