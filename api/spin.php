<?php
// api/spin.php – Spin-to-Win AJAX endpoint
require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please log in to spin.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

csrf_verify();

$db     = getDB();
$userId = $_SESSION['user_id'];

// ─── Count spins used ─────────────────────────────────────────────────────────
$usedStmt = $db->prepare("SELECT COUNT(*) FROM user_spins WHERE user_id = ?");
$usedStmt->execute([$userId]);
$totalUsed = (int) $usedStmt->fetchColumn();

// ─── Count referral deposits (1 referral deposit = 1 earned spin) ─────────────
$refStmt = $db->prepare("
    SELECT COUNT(DISTINCT t.user_id)
    FROM transactions t
    JOIN users ru ON t.user_id = ru.id
    WHERE ru.referred_by = ?
      AND t.type = 'deposit'
      AND t.status = 'completed'
");
$refStmt->execute([$userId]);
$refDeposits = (int) $refStmt->fetchColumn();

// ─── Availability check ───────────────────────────────────────────────────────
// 1 free spin on registration + 1 per referred depositor
$totalGranted    = 1 + $refDeposits;
$availableSpins  = $totalGranted - $totalUsed;

if ($availableSpins <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'No spins available. Invite friends who deposit to earn free spins!',
    ]);
    exit;
}

// ─── Determine prize ─────────────────────────────────────────────────────────
$spinNumber  = $totalUsed + 1;
[$prizeLabel, $prizeAmount] = getSpinPrize($spinNumber);

// ─── Record spin ──────────────────────────────────────────────────────────────
$insertStmt = $db->prepare("
    INSERT INTO user_spins (user_id, spin_number, prize_label, prize_amount)
    VALUES (?, ?, ?, ?)
");
$insertStmt->execute([$userId, $spinNumber, $prizeLabel, $prizeAmount]);

// ─── Credit balance if won ────────────────────────────────────────────────────
if ($prizeAmount > 0) {
    $db->prepare("UPDATE users SET balance = balance + ? WHERE id = ?")
       ->execute([$prizeAmount, $userId]);
}

// ─── Fetch updated balance ────────────────────────────────────────────────────
$balStmt = $db->prepare("SELECT balance FROM users WHERE id = ?");
$balStmt->execute([$userId]);
$newBalance = (float) $balStmt->fetchColumn();

echo json_encode([
    'success'         => true,
    'prize_label'     => $prizeLabel,
    'prize_amount'    => (float) $prizeAmount,
    'new_balance'     => $newBalance,
    'spins_remaining' => max(0, $availableSpins - 1),
]);

// ─── Prize Sequence (hidden from users) ──────────────────────────────────────
function getSpinPrize(int $spinNumber): array
{
    // Exact predetermined prizes for specific spins
    $exact = [
        1   => ['$0.50',  0.50],
        2   => ['Try Again', 0],
        3   => ['$0.01',  0.01],
        4   => ['$0.75',  0.75],
        5   => ['Try Again', 0],
        6   => ['$1.00',  1.00],
        7   => ['Try Again', 0],
        8   => ['$0.25',  0.25],
        9   => ['$0.25',  0.25],
        10  => ['Try Again', 0],
        11  => ['$0.50',  0.50],
        12  => ['$0.01',  0.01],
        13  => ['$0.75',  0.75],
        14  => ['$0.25',  0.25],
        15  => ['$4.00',  4.00],
        50  => ['$10.00', 10.00],
        120 => ['$50.00', 50.00],
    ];

    if (isset($exact[$spinNumber])) {
        return $exact[$spinNumber];
    }

    // For all other spins: rotating prizes (max $1.00, no big jackpots)
    $rotation = [
        ['Try Again', 0],
        ['$0.01',  0.01],
        ['Try Again', 0],
        ['$0.25',  0.25],
        ['$0.50',  0.50],
        ['Try Again', 0],
        ['$0.75',  0.75],
        ['$1.00',  1.00],
        ['Try Again', 0],
        ['$0.25',  0.25],
    ];

    $idx = ($spinNumber - 1) % count($rotation);
    return $rotation[$idx];
}
