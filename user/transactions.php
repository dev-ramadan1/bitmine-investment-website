<?php
require_once __DIR__ . '/../config/config.php';
requireUser();

$user = getCurrentUser();
$db   = getDB();

$filter = $_GET['filter'] ?? 'all';
$page   = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset  = ($page - 1) * $perPage;

$typeMap = [
    'deposit'          => 'Deposit',
    'withdrawal'       => 'Withdrawal',
    'mining_profit'    => 'Daily Profit',
    'referral_bonus'   => 'Referral Bonus',
    'referral_earning' => 'Referral Earning',
];

$where = "WHERE t.user_id = ?";
$params = [$user['id']];

if ($filter === 'deposit')    { $where .= " AND t.type = 'deposit'"; }
if ($filter === 'withdraw')   { $where .= " AND t.type = 'withdrawal'"; }
if ($filter === 'earnings')   { $where .= " AND t.type IN ('mining_profit','referral_bonus','referral_earning')"; }

$total = $db->prepare("SELECT COUNT(*) FROM transactions t $where");
$total->execute($params);
$total = $total->fetchColumn();

$txs = $db->prepare("SELECT * FROM transactions t $where ORDER BY t.created_at DESC LIMIT $perPage OFFSET $offset");
$txs->execute($params);
$txs = $txs->fetchAll();

$currentPage = 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title>Transactions – <?= SITE_NAME ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/custom.css">
<link rel="icon" type="image/png" href="<?= SITE_URL ?>/logo.png">
</head>
<body class="bg-gray-100">
<div class="app-shell">

  <div class="top-bar">
    <div class="flex items-center gap-2">
      <a href="<?= SITE_URL ?>/user/dashboard.php" class="text-gray-400">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
      </a>
      <h1 class="font-bold text-gray-900">Transactions</h1>
    </div>
    <span class="text-xs text-gray-400"><?= $total ?> records</span>
  </div>

  <div class="px-4 pt-4">
    <!-- Filter Tabs -->
    <div class="flex gap-2 overflow-x-auto pb-2 mb-4" style="scrollbar-width:none">
      <?php
      $filters = ['all' => 'All', 'deposit' => 'Deposit', 'withdraw' => 'Withdraw', 'earnings' => 'Earnings'];
      foreach ($filters as $k => $v):
        $active = $filter === $k ? 'bg-green-600 text-white' : 'bg-white text-gray-600 border border-gray-200';
      ?>
      <a href="?filter=<?= $k ?>" class="px-4 py-2 rounded-xl text-xs font-semibold whitespace-nowrap <?= $active ?>"><?= $v ?></a>
      <?php endforeach; ?>
    </div>

    <?php if (empty($txs)): ?>
    <div class="text-center py-12 text-gray-400">
      <div class="text-5xl mb-3">📋</div>
      <p class="font-semibold">No transactions found</p>
    </div>
    <?php else: ?>
    <div class="card" style="padding:0;overflow:hidden">
      <?php foreach ($txs as $tx):
        $label = $typeMap[$tx['type']] ?? $tx['type'];
        $isCredit = in_array($tx['type'], ['mining_profit','referral_bonus','referral_earning','deposit']);

        $icons = [
          'mining_profit'    => ['🟢', 'bg-green-50'],
          'referral_bonus'   => ['💜', 'bg-purple-50'],
          'referral_earning' => ['💜', 'bg-purple-50'],
          'deposit'          => ['🔵', 'bg-blue-50'],
          'withdrawal'       => ['🟠', 'bg-orange-50'],
        ];
        $ico = $icons[$tx['type']] ?? ['⚪', 'bg-gray-50'];
      ?>
      <div class="tx-item px-4">
        <div class="tx-icon <?= $ico[1] ?> rounded-2xl w-10 h-10 flex items-center justify-center">
          <span class="text-lg"><?= $ico[0] ?></span>
        </div>
        <div class="flex-1 min-w-0">
          <p class="text-sm font-semibold text-gray-800"><?= $label ?></p>
          <p class="text-xs text-gray-400"><?= date('d M Y, h:i A', strtotime($tx['created_at'])) ?></p>
          <?php if ($tx['method']): ?>
          <p class="text-xs text-gray-400"><?= strtoupper($tx['method']) ?><?= $tx['network'] ? ' · ' . $tx['network'] : '' ?></p>
          <?php endif; ?>
        </div>
        <div class="text-right">
          <p class="font-bold <?= $isCredit ? 'text-green-600' : 'text-red-500' ?>"><?= $isCredit ? '+' : '-' ?><?= formatUsd($tx['amount_usd']) ?></p>
          <span class="badge-<?= $tx['status'] ?>"><?= ucfirst($tx['status']) ?></span>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php echo paginate($total, $perPage, $page, '?filter=' . $filter); ?>
    <?php endif; ?>
  </div>

  <?php include __DIR__ . '/../includes/user_nav.php'; ?>
</div>
</body>
</html>
