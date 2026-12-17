<?php
require_once __DIR__ . '/includes/auth.php';

$user = require_login();
$pdo = get_db();
$uid = (int) $user['id'];

$fetchAll = static function (string $sql) use ($pdo, $uid): array {
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$uid]);
    return $stmt->fetchAll();
};

$payload = [
    'app' => 'KasAman',
    'backup_version' => 1,
    'exported_at' => date('c'),
    'profile' => [
        'monthly_income' => (float) $user['monthly_income'],
        'current_balance' => (float) $user['current_balance'],
        'income_mode' => $user['income_mode'],
    ],
    'debts' => $fetchAll('SELECT id, type, person_name, whatsapp, title, total_amount, paid_amount, monthly_installment, interest_rate, due_date, status, notes, created_at FROM debts WHERE user_id = ? ORDER BY id ASC'),
    'bills' => $fetchAll('SELECT id, name, category, amount, due_day, is_subscription, is_paid, last_paid_month, notes, created_at FROM bills WHERE user_id = ? ORDER BY id ASC'),
    'savings' => $fetchAll('SELECT id, goal_name, category, target_amount, current_amount, monthly_target, target_months, is_emergency, created_at FROM savings WHERE user_id = ? ORDER BY id ASC'),
    'transactions' => $fetchAll('SELECT id, type, category, title, amount, tx_date, notes, created_at FROM transactions WHERE user_id = ? ORDER BY id ASC'),
    'activity_logs' => $fetchAll('SELECT id, entity_type, entity_id, entity_title, action_type, amount, note, created_at FROM activity_logs WHERE user_id = ? ORDER BY id ASC'),
];

$filename = 'kasaman-backup-' . date('Y-m-d') . '.json';
header('Content-Type: application/json; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
exit;
