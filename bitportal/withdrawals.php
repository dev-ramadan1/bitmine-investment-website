<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$db = getDB();
$status = $_GET['status'] ?? 'all';
$page   = max(1,(int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page-1)*$perPage;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $txId   = (int)($_POST['tx_id'] ?? 0);
    $note   = trim($_POST['note'] ?? '');

    $stmt = $db->prepare("SELECT * FROM transactions WHERE id = ? AND type = 'withdrawal'");
    $stmt->execute([$txId]);
    $tx = $stmt->fetch();

    if ($tx && $tx['status'] === 'pending') {
        if ($action === 'approve') {
            $db->prepare("UPDATE transactions SET status='completed', processed_by=?, processed_by_type='admin', processed_at=NOW(), note=? WHERE id=?")
               ->execute([$_SESSION['user_id'], $note, $txId]);
            setFlash('success', 'Withdrawal approved and marked as completed.');
        } elseif ($action === 'reject') {
            // Refund user balance (in USD)
            $db->prepare("UPDATE users SET balance = balance + ? WHERE id = ?")->execute([$tx['amount_usd'], $tx['user_id']]);
            $db->prepare("UPDATE transactions SET status='rejected', processed_by=?, processed_by_type='admin', processed_at=NOW(), note=? WHERE id=?")
               ->execute([$_SESSION['user_id'], $note, $txId]);
            setFlash('error', 'Withdrawal rejected and amount refunded.');
        }
    }
    header('Location: ' . SITE_URL . '/bitportal/withdrawals.php');
    exit;
}

$where = "WHERE t.type = 'withdrawal'";
$params = [];
if ($status !== 'all') { $where .= " AND t.status = ?"; $params[] = $status; }

$total = $db->prepare("SELECT COUNT(*) FROM transactions t $where");
$total->execute($params);
$total = $total->fetchColumn();

$txs = $db->prepare("SELECT t.*, u.full_name, u.user_id as uid, u.momo_number, u.usdt_address, u.momo_network FROM transactions t JOIN users u ON t.user_id=u.id $where ORDER BY t.created_at DESC LIMIT $perPage OFFSET $offset");
$txs->execute($params);
$txs = $txs->fetchAll();

$feePercent = (float)getSetting('withdrawal_fee_percent', 5);

$pageTitle = 'Withdrawals';
$currentAdminPage = 'withdrawals';
include __DIR__ . '/includes/header.php';
?>

<?= showFlash() ?>

<div class="flex gap-2 mb-4 flex-wrap">
  <?php foreach (['all'=>'All','pending'=>'Pending','completed'=>'Completed','rejected'=>'Rejected'] as $k=>$v): ?>
  <a href="?status=<?= $k ?>" class="px-4 py-2 rounded-xl text-sm font-semibold <?= $status===$k?'bg-green-600 text-white':'bg-white text-gray-600 border border-gray-200' ?>"><?= $v ?></a>
  <?php endforeach; ?>
</div>

<div class="bg-white rounded-2xl shadow-sm overflow-hidden">
  <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
    <h2 class="font-bold text-gray-900">Withdrawals (<?= $total ?>)</h2>
  </div>
  <div class="overflow-x-auto">
    <table class="admin-table">
      <thead><tr>
        <th>User</th><th>Amount</th><th>Fee</th><th>Net</th><th>Method</th><th>Destination</th><th>Status</th><th>Date</th><th>Actions</th>
      </tr></thead>
      <tbody>
        <?php foreach ($txs as $tx):
          $fee = round($tx['amount_usd'] * $feePercent / 100, 2);
          $net = $tx['amount_usd'] - $fee;
          $netGhs = round($tx['amount_ghs'] * (1 - $feePercent / 100), 2);
        ?>
        <tr>
          <td>
            <div class="flex items-center gap-2">
              <div class="avatar w-8 h-8 text-xs"><?= strtoupper(substr($tx['full_name'],0,1)) ?></div>
              <div>
                <p class="font-semibold text-sm"><?= clean($tx['full_name']) ?></p>
                <p class="text-xs text-gray-400"><?= $tx['uid'] ?></p>
              </div>
            </div>
          </td>
          <td class="font-bold"><?= formatUsd($tx['amount_usd']) ?></td>
          <td class="text-red-500 text-sm">-<?= formatUsd($fee) ?></td>
          <td class="font-bold text-green-600"><?= formatUsd($net) ?></td>
          <td><span class="px-2 py-1 rounded-lg text-xs font-semibold <?= $tx['method']==='usdt'?'bg-green-100 text-green-700':'bg-yellow-100 text-yellow-700' ?>"><?= strtoupper($tx['method'] ?? 'N/A') ?></span></td>
          <td class="text-xs font-mono text-gray-600">
            <?php if ($tx['method'] === 'usdt'): ?>
              <?= substr($tx['momo_number']??$tx['usdt_address'],0,15).'...' ?>
            <?php else: ?>
              <?= clean($tx['momo_number'].'/'.$tx['momo_network']) ?>
              <div class="text-green-600 font-semibold mt-0.5">Pay: GHS <?= number_format($netGhs, 2) ?></div>
            <?php endif; ?>
          </td>
          <td><span class="badge-<?= $tx['status'] ?>"><?= ucfirst($tx['status']) ?></span></td>
          <td class="text-xs text-gray-500"><?= date('M d, Y H:i', strtotime($tx['created_at'])) ?></td>
          <td>
            <?php if ($tx['status'] === 'pending'): ?>
            <form method="POST" class="flex gap-1" onsubmit="return confirm('Are you sure?')">
              <?= csrf_field() ?>
              <input type="hidden" name="tx_id" value="<?= $tx['id'] ?>">
              <input type="hidden" name="note" value="Processed by admin">
              <button name="action" value="approve" class="px-3 py-1 bg-green-100 text-green-700 rounded-lg text-xs font-semibold hover:bg-green-200">✓ Pay</button>
              <button name="action" value="reject" class="px-3 py-1 bg-red-100 text-red-700 rounded-lg text-xs font-semibold hover:bg-red-200">✕ Reject</button>
            </form>
            <?php else: ?>
            <span class="text-xs text-gray-300">Done</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($txs)): ?>
        <tr><td colspan="9" class="text-center py-8 text-gray-400">No withdrawals found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <div class="px-6 py-4"><?= paginate($total, $perPage, $page, '?status='.$status) ?></div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
