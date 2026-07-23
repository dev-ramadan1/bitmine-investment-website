<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$db = getDB();
$page   = max(1,(int)($_GET['page']??1));
$filter = $_GET['filter'] ?? 'all';
$perPage = 30;
$offset = ($page-1)*$perPage;

$where = "WHERE 1=1";
$params = [];
if ($filter !== 'all') { $where .= " AND t.type=?"; $params[] = $filter; }

$total = $db->prepare("SELECT COUNT(*) FROM transactions t $where");
$total->execute($params);
$total = $total->fetchColumn();

$txs = $db->prepare("SELECT t.*, u.full_name, u.user_id as uid FROM transactions t JOIN users u ON t.user_id=u.id $where ORDER BY t.created_at DESC LIMIT $perPage OFFSET $offset");
$txs->execute($params);
$txs = $txs->fetchAll();

$pageTitle = 'Transactions';
$currentAdminPage = 'transactions';
include __DIR__ . '/includes/header.php';
?>

<div class="flex gap-2 mb-4 flex-wrap">
  <?php foreach (['all'=>'All','deposit'=>'Deposits','withdrawal'=>'Withdrawals','mining_profit'=>'Profits','referral_bonus'=>'Ref Bonuses','referral_earning'=>'Ref Earnings'] as $k=>$v): ?>
  <a href="?filter=<?= $k ?>" class="px-3 py-2 rounded-xl text-xs font-semibold <?= $filter===$k?'bg-green-600 text-white':'bg-white text-gray-600 border border-gray-200' ?>"><?= $v ?></a>
  <?php endforeach; ?>
</div>

<div class="bg-white rounded-2xl shadow-sm overflow-hidden">
  <div class="px-6 py-4 border-b">
    <h2 class="font-bold text-gray-900">All Transactions (<?= $total ?>)</h2>
  </div>
  <div class="overflow-x-auto">
    <table class="admin-table">
      <thead><tr><th>User</th><th>Type</th><th>Amount</th><th>Method</th><th>Status</th><th>Date</th></tr></thead>
      <tbody>
        <?php
        $typeLabels = ['mining_profit'=>'Daily Profit','referral_bonus'=>'Ref Bonus','referral_earning'=>'Ref Earning','deposit'=>'Deposit','withdrawal'=>'Withdrawal'];
        foreach ($txs as $t):
          $label = $typeLabels[$t['type']] ?? ucfirst($t['type']);
          $isCredit = in_array($t['type'],['mining_profit','referral_bonus','referral_earning','deposit']);
        ?>
        <tr>
          <td>
            <p class="font-semibold text-sm"><?= clean($t['full_name']) ?></p>
            <p class="text-xs text-gray-400"><?= $t['uid'] ?></p>
          </td>
          <td class="text-sm"><?= $label ?></td>
          <td class="font-bold <?= $isCredit?'text-green-600':'text-red-500' ?>"><?= $isCredit?'+':'-' ?><?= formatUsd($t['amount_usd']) ?></td>
          <td class="text-xs"><?= strtoupper($t['method']??'—') ?></td>
          <td><span class="badge-<?= $t['status'] ?>"><?= ucfirst($t['status']) ?></span></td>
          <td class="text-xs text-gray-500"><?= date('M d, Y H:i', strtotime($t['created_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($txs)): ?><tr><td colspan="6" class="text-center py-8 text-gray-400">No transactions found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <div class="px-6 py-4"><?= paginate($total, $perPage, $page, '?filter='.$filter) ?></div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
