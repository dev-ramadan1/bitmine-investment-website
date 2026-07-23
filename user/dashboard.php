<?php
require_once __DIR__ . '/../config/config.php';
requireUser();

$user = getCurrentUser();
$db   = getDB();
$rate = (float) getSetting('usd_to_ghs_rate', 15);

// Active miners
$activeMiners = $db->prepare("
    SELECT um.*, mp.name, mp.daily_profit_usd, mp.duration_days, mp.vip_badge, mp.image, mp.total_profit_usd
    FROM user_miners um JOIN miner_plans mp ON um.plan_id = mp.id
    WHERE um.user_id = ? AND um.status = 'active'
    ORDER BY um.activated_at DESC
");
$activeMiners->execute([$user['id']]);
$activeMiners = $activeMiners->fetchAll();

// Today's earnings
$todayEarnings = $db->prepare("
    SELECT COALESCE(SUM(amount_usd),0) as total FROM transactions
    WHERE user_id = ? AND type = 'mining_profit' AND DATE(created_at) = CURDATE()
");
$todayEarnings->execute([$user['id']]);
$todayEarnings = $todayEarnings->fetchColumn();

// Total earnings (mining + referral)
$totalEarnings = $user['total_earnings'];
$refEarnings   = $user['referral_earnings'];
$balance       = $user['balance'];
$vipInfo       = getVipBadge($user['vip_level']);

// Recent transactions
$recentTx = $db->prepare("
    SELECT * FROM transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 5
");
$recentTx->execute([$user['id']]);
$recentTx = $recentTx->fetchAll();

$currentPage = 'dashboard';
$firstName = explode(' ', $user['full_name'])[0];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title>Dashboard – <?= SITE_NAME ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/custom.css">
<link rel="icon" type="image/png" href="<?= SITE_URL ?>/logo.png">
</head>
<body class="bg-gray-100">
<div class="app-shell">

  <!-- Top Bar -->
  <div class="top-bar">
    <div class="flex items-center gap-3">
      <div class="avatar"><?= strtoupper(substr($user['full_name'], 0, 1)) ?></div>
      <div>
        <p class="text-xs text-gray-500">Hello,</p>
        <p class="font-bold text-gray-900 text-sm leading-tight"><?= clean($firstName) ?> 👋</p>
      </div>
    </div>
    <div class="flex items-center gap-2">
      <span class="vip-badge vip-<?= $user['vip_level'] ?>"><?= $vipInfo['label'] ?></span>
      <a href="<?= SITE_URL ?>/user/support.php" class="text-gray-400 hover:text-gray-600">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
      </a>
    </div>
  </div>

  <div class="px-4 pt-4 pb-4">
    <?= showFlash() ?>

    <!-- Balance Cards -->
    <div class="card-green mb-4">
      <div class="grid grid-cols-2 gap-4 mb-4">
        <div>
          <p class="text-green-200 text-xs mb-0.5">Total Balance</p>
          <p class="text-2xl font-black"><?= formatUsd($balance) ?></p>
        </div>
        <div>
          <p class="text-green-200 text-xs mb-0.5">Today's Earnings</p>
          <p class="text-2xl font-black"><?= formatUsd($todayEarnings) ?></p>
        </div>
      </div>
      <div class="grid grid-cols-2 gap-4">
        <div>
          <p class="text-green-200 text-xs mb-0.5">Total Earnings</p>
          <p class="text-lg font-bold"><?= formatUsd($totalEarnings) ?></p>
        </div>
        <div>
          <p class="text-green-200 text-xs mb-0.5">Referral Earnings</p>
          <p class="text-lg font-bold"><?= formatUsd($refEarnings) ?></p>
        </div>
      </div>
    </div>

    <!-- Active Miner Summary -->
    <?php if (!empty($activeMiners)): $m = $activeMiners[0]; ?>
    <div class="card mb-4">
      <div class="flex items-center justify-between mb-3">
        <p class="font-bold text-gray-800 text-sm">Active Miner</p>
        <a href="<?= SITE_URL ?>/user/my-miners.php" class="text-green-600 text-xs font-medium">View all →</a>
      </div>
      <div class="flex items-center gap-3">
        <div class="w-14 h-14 bg-gray-100 rounded-xl flex items-center justify-center text-2xl flex-shrink-0">
          <?php if ($m['image']): ?>
          <img src="<?= SITE_URL ?>/assets/uploads/<?= clean($m['image']) ?>" class="w-12 h-12 object-contain">
          <?php else: ?> ⛏️ <?php endif; ?>
        </div>
        <div class="flex-1">
          <div class="flex items-center gap-2 mb-1">
            <span class="font-bold text-gray-900"><?= clean($m['name']) ?></span>
            <span class="vip-badge vip-<?= $m['vip_badge'] ?> text-xs">VIP <?= $m['vip_badge'] ?></span>
          </div>
          <div class="flex items-center gap-3 text-xs text-gray-500 mb-2">
            <span>Daily Profit: <strong class="text-gray-900"><?= formatUsd($m['daily_profit_usd']) ?></strong></span>
            <span>Progress: <strong class="text-green-600"><?= $m['days_completed'] ?>/<?= $m['duration_days'] ?> Days</strong></span>
          </div>
          <?php $progress = $m['duration_days'] > 0 ? min(100, round(($m['days_completed'] / $m['duration_days']) * 100)) : 0; ?>
          <div class="progress-bar">
            <div class="progress-fill" style="width:<?= $progress ?>%"></div>
          </div>
          <p class="text-xs text-gray-400 mt-1"><?= $progress ?>% completed</p>
        </div>
      </div>
    </div>
    <?php else: ?>
    <div class="card mb-4 text-center py-4">
      <div class="text-4xl mb-2">⛏️</div>
      <p class="font-semibold text-gray-700 mb-1">No Active Miner</p>
      <p class="text-sm text-gray-500 mb-3">Activate a miner to start earning daily profits</p>
      <a href="<?= SITE_URL ?>/user/miners.php" class="btn-primary" style="max-width:200px; margin:0 auto; font-size:13px; padding:10px 16px;">Browse Miners</a>
    </div>
    <?php endif; ?>

    <!-- Quick Actions -->
    <div class="grid grid-cols-3 gap-3 mb-4">
      <a href="<?= SITE_URL ?>/user/deposit.php" class="card text-center py-3 hover:shadow-md transition" style="margin-bottom:0">
        <div class="w-10 h-10 rounded-xl bg-green-50 flex items-center justify-center mx-auto mb-1.5">
          <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
        </div>
        <p class="text-xs font-semibold text-gray-700">Deposit</p>
      </a>
      <a href="<?= SITE_URL ?>/user/withdraw.php" class="card text-center py-3 hover:shadow-md transition" style="margin-bottom:0">
        <div class="w-10 h-10 rounded-xl bg-orange-50 flex items-center justify-center mx-auto mb-1.5">
          <svg class="w-5 h-5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
        </div>
        <p class="text-xs font-semibold text-gray-700">Withdraw</p>
      </a>
      <a href="<?= SITE_URL ?>/user/referrals.php" class="card text-center py-3 hover:shadow-md transition" style="margin-bottom:0">
        <div class="w-10 h-10 rounded-xl bg-purple-50 flex items-center justify-center mx-auto mb-1.5">
          <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
        </div>
        <p class="text-xs font-semibold text-gray-700">Referrals</p>
      </a>
    </div>

    <!-- Recent Transactions -->
    <div class="card" style="padding-bottom:8px">
      <div class="flex items-center justify-between mb-3">
        <p class="font-bold text-gray-800 text-sm">Recent Transactions</p>
        <a href="<?= SITE_URL ?>/user/transactions.php" class="text-green-600 text-xs font-medium">View all</a>
      </div>
      <?php if (empty($recentTx)): ?>
      <p class="text-center text-sm text-gray-400 py-4">No transactions yet</p>
      <?php else: ?>
      <?php foreach ($recentTx as $tx):
        $typeIcons = [
          'mining_profit'   => ['🟢', 'bg-green-50 text-green-600'],
          'referral_bonus'  => ['💜', 'bg-purple-50 text-purple-600'],
          'referral_earning'=> ['💜', 'bg-purple-50 text-purple-600'],
          'deposit'         => ['🔵', 'bg-blue-50 text-blue-600'],
          'withdrawal'      => ['🟠', 'bg-orange-50 text-orange-600'],
        ];
        $typeIcon = $typeIcons[$tx['type']] ?? ['⚪', 'bg-gray-50 text-gray-400'];
        $typeLabels = [
          'mining_profit'   => 'Daily Profit',
          'referral_bonus'  => 'Referral Bonus',
          'referral_earning'=> 'Referral Earning',
          'deposit'         => 'Deposit',
          'withdrawal'      => 'Withdrawal',
        ];
        $label = $typeLabels[$tx['type']] ?? $tx['type'];
        $isCredit = in_array($tx['type'], ['mining_profit','referral_bonus','referral_earning','deposit']);
      ?>
      <div class="tx-item">
        <div class="tx-icon <?= $typeIcon[1] ?>">
          <span><?= $typeIcon[0] ?></span>
        </div>
        <div class="flex-1 min-w-0">
          <p class="text-sm font-semibold text-gray-800"><?= $label ?></p>
          <p class="text-xs text-gray-400"><?= date('d M Y, h:i A', strtotime($tx['created_at'])) ?></p>
        </div>
        <div class="text-right">
          <p class="font-bold <?= $isCredit ? 'text-green-600' : 'text-red-500' ?>">
            <?= $isCredit ? '+' : '-' ?><?= formatUsd($tx['amount_usd']) ?>
          </p>
          <span class="badge-<?= $tx['status'] ?>"><?= ucfirst($tx['status']) ?></span>
        </div>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>

  </div>

  <?php include __DIR__ . '/../includes/user_nav.php'; ?>
</div>
</body>
</html>
