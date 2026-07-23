<?php
require_once __DIR__ . '/../config/config.php';
requireUser();

$user = getCurrentUser();
$db   = getDB();

$usdtWallet = getSetting('usdt_wallet_address');
$momoNumber = getSetting('momo_number');
$momoName   = getSetting('momo_name');
$momoProvider = getSetting('momo_provider');
$minDeposit = getSetting('min_deposit_usdt', 10);
$currentPage = 'deposit';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title>Deposit – <?= SITE_NAME ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/custom.css">
<link rel="icon" type="image/png" href="<?= SITE_URL ?>/logo.png">
</head>
<body class="bg-gray-100">
<div class="app-shell">

  <!-- Top Bar -->
  <div class="top-bar">
    <div class="flex items-center gap-2">
      <a href="<?= SITE_URL ?>/user/dashboard.php" class="text-gray-400">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
      </a>
      <h1 class="font-bold text-gray-900">Choose Deposit Method</h1>
    </div>
    <a href="<?= SITE_URL ?>/user/transactions.php" class="text-gray-400">
      <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
    </a>
  </div>

  <div class="px-4 pt-6">

    <!-- USDT Option -->
    <a href="<?= SITE_URL ?>/user/deposit-usdt.php" class="method-card">
      <div class="w-12 h-12 rounded-2xl bg-green-50 flex items-center justify-center flex-shrink-0">
        <svg class="w-7 h-7 text-green-600" viewBox="0 0 32 32" fill="currentColor"><circle cx="16" cy="16" r="16" fill="#26A17B"/><path d="M17.922 17.383v-.002c-.11.008-.677.042-1.942.042-1.01 0-1.721-.03-1.971-.042v.003c-3.888-.171-6.79-.848-6.79-1.658 0-.809 2.902-1.486 6.79-1.66v2.644c.254.018.982.061 1.988.061 1.207 0 1.812-.05 1.925-.06v-2.643c3.88.173 6.775.85 6.775 1.658 0 .81-2.895 1.485-6.775 1.657m0-3.585v-2.368h5.414V8.207H8.595v3.223h5.414v2.367c-4.4.202-7.709 1.074-7.709 2.118 0 1.044 3.309 1.915 7.709 2.118v7.582h3.913v-7.584c4.393-.202 7.694-1.073 7.694-2.116 0-1.043-3.301-1.914-7.694-2.117" fill="white"/></svg>
      </div>
      <div class="flex-1">
        <p class="font-bold text-gray-900">USDT (TRC20)</p>
        <p class="text-xs text-gray-500">Fast • Secure • Instant</p>
      </div>
      <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
    </a>

    <!-- MOMO Option -->
    <?php if (!$momoNumber): ?>
    <div class="method-card opacity-60 cursor-not-allowed" style="pointer-events:none;">
      <div class="w-12 h-12 rounded-2xl bg-yellow-50 flex items-center justify-center flex-shrink-0">
        <svg class="w-7 h-7 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
      </div>
      <div class="flex-1">
        <p class="font-bold text-gray-700">Mobile Money (MOMO)</p>
        <p class="text-xs text-orange-500">🚧 Coming Soon</p>
      </div>
    </div>
    <?php else: ?>
    <a href="<?= SITE_URL ?>/user/deposit-momo.php" class="method-card">
      <div class="w-12 h-12 rounded-2xl bg-yellow-50 flex items-center justify-center flex-shrink-0">
        <svg class="w-7 h-7 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
      </div>
      <div class="flex-1">
        <p class="font-bold text-gray-900">Mobile Money (MOMO)</p>
        <p class="text-xs text-gray-500">Instant • Secure</p>
      </div>
      <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
    </a>
    <?php endif; ?>

    <!-- Important Notes -->
    <div class="card mt-4">
      <h3 class="font-bold text-gray-900 text-sm mb-3">📌 Important Notes</h3>
      <ul class="space-y-2 text-sm text-gray-600">
        <li class="flex items-start gap-2"><span class="text-green-500 mt-0.5">•</span> Make sure you send the correct amount.</li>
        <li class="flex items-start gap-2"><span class="text-green-500 mt-0.5">•</span> Don't send from exchange platforms.</li>
        <li class="flex items-start gap-2"><span class="text-green-500 mt-0.5">•</span> Deposits will be credited after confirmation.</li>
        <li class="flex items-start gap-2"><span class="text-green-500 mt-0.5">•</span> Contact support if you need help.</li>
      </ul>
    </div>

  </div>

  <?php include __DIR__ . '/../includes/user_nav.php'; ?>
</div>
</body>
</html>
