<?php
require_once __DIR__ . '/../config/config.php';
requireUser();

$user = getCurrentUser();
$db   = getDB();

$withdrawals = $db->prepare("
    SELECT * FROM transactions WHERE user_id = ? AND type = 'withdrawal'
    ORDER BY created_at DESC LIMIT 50
");
$withdrawals->execute([$user['id']]);
$withdrawals = $withdrawals->fetchAll();

$currentPage = 'profile';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title>Withdrawal History – <?= SITE_NAME ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/custom.css">
<link rel="icon" type="image/png" href="<?= SITE_URL ?>/logo.png">
</head>
<body class="bg-gray-100">
<div class="app-shell">

  <div class="top-bar">
    <div class="flex items-center gap-2">
      <a href="<?= SITE_URL ?>/user/profile.php" class="text-gray-400">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
      </a>
      <h1 class="font-bold text-gray-900">Withdrawal History</h1>
    </div>
  </div>

  <div class="px-4 pt-4">
    <?php if (empty($withdrawals)): ?>
    <div class="text-center py-12 text-gray-400">
      <div class="text-5xl mb-3">📤</div>
      <p class="font-semibold">No withdrawals yet</p>
    </div>
    <?php else: ?>
    <div class="space-y-3">
      <?php foreach ($withdrawals as $w):
        $statusColors = ['completed'=>'badge-completed','pending'=>'badge-pending','rejected'=>'badge-rejected','failed'=>'badge-failed'];
        $statusClass = $statusColors[$w['status']] ?? 'badge-pending';
        $feePercent = (float)getSetting('withdrawal_fee_percent', 5);
        $netAmtUsd = $w['amount_usd'] * (1 - $feePercent/100);
      ?>
      <div class="card" style="padding:14px; margin-bottom:0">
        <div class="flex items-start justify-between mb-2">
          <div>
            <p class="font-black text-gray-900 text-lg"><?= formatUsd($w['amount_usd']) ?></p>
            <p class="text-xs text-green-600">Net: <?= formatUsd($netAmtUsd) ?> (<?= $feePercent ?>% fee)</p>
          </div>
          <span class="<?= $statusClass ?>"><?= ucfirst($w['status']) ?></span>
        </div>
        <div class="text-xs text-gray-500 space-y-1">
          <div class="flex justify-between">
            <span>Method</span>
            <span class="font-medium"><?= $w['method'] ? strtoupper($w['method']) : 'N/A' ?><?= $w['network'] ? ' · ' . $w['network'] : '' ?></span>
          </div>
          <?php if ($w['momo_number']): ?>
          <div class="flex justify-between">
            <span>To</span>
            <span class="font-medium"><?= clean($w['momo_number']) ?></span>
          </div>
          <?php endif; ?>
          <div class="flex justify-between">
            <span>Date</span>
            <span class="font-medium"><?= date('d M Y, h:i A', strtotime($w['created_at'])) ?></span>
          </div>
          <?php if ($w['processed_at']): ?>
          <div class="flex justify-between">
            <span>Processed</span>
            <span class="font-medium"><?= date('d M Y, h:i A', strtotime($w['processed_at'])) ?></span>
          </div>
          <?php endif; ?>
          <?php if ($w['note']): ?>
          <div class="mt-1 bg-gray-50 rounded-lg p-2 text-gray-600"><?= clean($w['note']) ?></div>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <?php include __DIR__ . '/../includes/user_nav.php'; ?>
</div>
</body>
</html>
