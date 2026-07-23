<?php
require_once __DIR__ . '/../config/config.php';
requireUser();

$user = getCurrentUser();
$db   = getDB();

$tab = $_GET['tab'] ?? 'active';

// Active miners
$activeMiners = $db->prepare("
    SELECT um.*, mp.name, mp.daily_profit_usd, mp.duration_days, mp.vip_badge, mp.image, mp.total_profit_usd, mp.cost_usd
    FROM user_miners um JOIN miner_plans mp ON um.plan_id = mp.id
    WHERE um.user_id = ? AND um.status = 'active'
    ORDER BY um.activated_at DESC
");
$activeMiners->execute([$user['id']]);
$activeMiners = $activeMiners->fetchAll();

// Completed miners
$completedMiners = $db->prepare("
    SELECT um.*, mp.name, mp.daily_profit_usd, mp.duration_days, mp.vip_badge, mp.image, mp.total_profit_usd
    FROM user_miners um JOIN miner_plans mp ON um.plan_id = mp.id
    WHERE um.user_id = ? AND um.status = 'completed'
    ORDER BY um.activated_at DESC
");
$completedMiners->execute([$user['id']]);
$completedMiners = $completedMiners->fetchAll();

$currentPage = 'miners';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title>My Miners – <?= SITE_NAME ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/custom.css">
<link rel="icon" type="image/png" href="<?= SITE_URL ?>/logo.png">
</head>
<body class="bg-gray-100">
<div class="app-shell">

  <!-- Top Bar -->
  <div class="top-bar">
    <div class="flex items-center gap-2">
      <a href="<?= SITE_URL ?>/user/dashboard.php" class="text-gray-400 hover:text-gray-600">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
      </a>
      <h1 class="font-bold text-gray-900">My Miners</h1>
    </div>
    <a href="<?= SITE_URL ?>/user/miners.php" class="text-green-600 text-sm font-semibold">+ Buy More</a>
  </div>

  <div class="px-4 pt-4 pb-4">

    <!-- Tabs -->
    <div class="flex bg-gray-100 p-1 rounded-xl mb-4">
      <a href="?tab=active" class="flex-1 py-2 text-center text-sm font-semibold rounded-lg transition <?= $tab === 'active' ? 'bg-white text-green-600 shadow-sm' : 'text-gray-500' ?>">
        Active (<?= count($activeMiners) ?>)
      </a>
      <a href="?tab=completed" class="flex-1 py-2 text-center text-sm font-semibold rounded-lg transition <?= $tab === 'completed' ? 'bg-white text-green-600 shadow-sm' : 'text-gray-500' ?>">
        Completed (<?= count($completedMiners) ?>)
      </a>
    </div>

    <?php if ($tab === 'active'): ?>
    <!-- Active Miners -->
    <?php if (empty($activeMiners)): ?>
    <div class="text-center py-12">
      <div class="text-5xl mb-3">⛏️</div>
      <p class="font-semibold text-gray-700 mb-1">No Active Miners</p>
      <p class="text-sm text-gray-500 mb-4">Purchase a miner to start earning</p>
      <a href="<?= SITE_URL ?>/user/miners.php" class="btn-primary" style="max-width:180px;margin:0 auto;font-size:13px;padding:10px">Browse Miners</a>
    </div>
    <?php else: ?>
    <?php foreach ($activeMiners as $m):
      $progress = $m['duration_days'] > 0 ? min(100, round(($m['days_completed'] / $m['duration_days']) * 100)) : 0;
      $earningsToDate = $m['days_completed'] * $m['daily_profit_usd'];
      $nextEarning = $m['next_earning_at'] ? date('h:i A, d M', strtotime($m['next_earning_at'])) : 'N/A';
    ?>
    <div class="miner-card">
      <div class="flex items-start gap-3 mb-3">
        <div class="w-16 h-16 bg-gray-50 rounded-xl flex items-center justify-center flex-shrink-0">
          <?php if ($m['image']): ?>
          <img src="<?= SITE_URL ?>/assets/uploads/<?= clean($m['image']) ?>" class="w-14 h-14 object-contain">
          <?php else: ?><span class="text-3xl">⛏️</span><?php endif; ?>
        </div>
        <div class="flex-1">
          <div class="flex items-center gap-2 mb-1">
            <h3 class="font-bold text-gray-900"><?= clean($m['name']) ?></h3>
            <span class="vip-badge vip-<?= $m['vip_badge'] ?>">VIP <?= $m['vip_badge'] ?></span>
          </div>
          <div class="grid grid-cols-2 gap-x-3 text-xs text-gray-500">
            <div>Daily Profit: <strong class="text-gray-800"><?= formatUsd($m['daily_profit_usd']) ?></strong></div>
            <div>Earnings: <strong class="text-green-600"><?= formatUsd($earningsToDate) ?></strong></div>
          </div>
        </div>
      </div>

      <!-- Progress -->
      <div class="flex justify-between text-xs text-gray-500 mb-1">
        <span><?= $m['days_completed'] ?>/<?= $m['duration_days'] ?> Days</span>
        <span><?= $progress ?>%</span>
      </div>
      <div class="progress-bar mb-2">
        <div class="progress-fill" style="width:<?= $progress ?>%"></div>
      </div>

      <div class="flex justify-between text-xs text-gray-400">
        <span>Activated: <?= date('d M Y', strtotime($m['activated_at'])) ?></span>
        <span>Next earning: <?= $nextEarning ?></span>
      </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>

    <?php else: ?>
    <!-- Completed Miners -->
    <?php if (empty($completedMiners)): ?>
    <div class="text-center py-12 text-gray-400">
      <div class="text-5xl mb-3">✅</div>
      <p class="font-semibold">No completed miners yet</p>
    </div>
    <?php else: ?>
    <?php foreach ($completedMiners as $m):
      $totalEarned = $m['duration_days'] * $m['daily_profit_usd'];
    ?>
    <div class="miner-card opacity-80">
      <div class="flex items-center gap-3">
        <div class="w-14 h-14 bg-gray-100 rounded-xl flex items-center justify-center flex-shrink-0 grayscale">
          <?php if ($m['image']): ?>
          <img src="<?= SITE_URL ?>/assets/uploads/<?= clean($m['image']) ?>" class="w-12 h-12 object-contain">
          <?php else: ?><span class="text-3xl">⛏️</span><?php endif; ?>
        </div>
        <div class="flex-1">
          <div class="flex items-center gap-2 mb-0.5">
            <h3 class="font-bold text-gray-700"><?= clean($m['name']) ?></h3>
            <span class="vip-badge vip-<?= $m['vip_badge'] ?>">VIP <?= $m['vip_badge'] ?></span>
          </div>
          <div class="text-xs text-gray-500">Total earned: <strong class="text-gray-700"><?= formatUsd($totalEarned) ?></strong></div>
          <div class="text-xs text-gray-400"><?= $m['duration_days'] ?> days · Completed</div>
        </div>
        <span class="badge-completed">Done</span>
      </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
    <?php endif; ?>

  </div>

  <?php include __DIR__ . '/../includes/user_nav.php'; ?>
</div>
</body>
</html>
