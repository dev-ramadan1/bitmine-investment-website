<?php
require_once __DIR__ . '/../config/config.php';
requireUser();

$user = getCurrentUser();
$db   = getDB();
$vipInfo = getVipBadge($user['vip_level']);

// Get referrer info
$referrer = null;
if ($user['referred_by']) {
    $stmt = $db->prepare("SELECT full_name, user_id FROM users WHERE id = ?");
    $stmt->execute([$user['referred_by']]);
    $referrer = $stmt->fetch();
}

$currentPage = 'profile';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title>Profile – <?= SITE_NAME ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/custom.css">
<link rel="icon" type="image/png" href="<?= SITE_URL ?>/logo.png">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
<style>
  body {
    font-family: 'Plus Jakarta Sans', sans-serif;
    background-color: #f1f5f9;
    color: #1e293b;
  }
  .app-shell {
    background-color: #ffffff;
    max-width: 430px;
    margin: 0 auto;
    min-height: 100vh;
    box-shadow: 0 10px 50px rgba(0,0,0,0.08);
  }
  .top-bar {
    background-color: rgba(255, 255, 255, 0.85);
    backdrop-filter: blur(12px);
    border-bottom: 1px solid rgba(0,0,0,0.05);
  }
  .glass-card {
    background: #ffffff;
    border: 1px solid rgba(0,0,0,0.06);
    border-radius: 20px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.02);
  }
  .action-row {
    transition: all 0.2s ease;
    border-bottom: 1px solid rgba(0,0,0,0.03);
  }
  .action-row:hover {
    background: rgba(0, 0, 0, 0.02);
    transform: translateX(4px);
  }
  .text-grotesk {
    font-family: 'Space Grotesk', sans-serif;
  }
</style>
</head>
<body>
<div class="app-shell pb-24">

  <!-- Top Bar -->
  <div class="top-bar flex items-center justify-between px-5 py-4 sticky top-0 z-50">
    <div class="flex items-center gap-2">
      <div class="w-8 h-8 rounded-xl bg-gradient-to-tr from-green-500 to-emerald-400 flex items-center justify-center shadow-lg shadow-green-500/10">
        <img src="<?= SITE_URL ?>/logo.png" alt="" class="w-5 h-5 object-contain">
      </div>
      <span class="text-grotesk text-base font-bold text-slate-800">Bit<span class="text-emerald-500">Mine</span></span>
    </div>
    <a href="<?= SITE_URL ?>/user/support.php" class="w-9 h-9 rounded-xl bg-slate-100 border border-slate-200 flex items-center justify-center hover:bg-slate-200 transition">
      <svg class="w-5 h-5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
    </a>
  </div>

  <div class="px-4 pt-4 space-y-4">

    <!-- Profile Identity Card -->
    <div class="glass-card p-5 text-center relative overflow-hidden">
      <div class="absolute -right-10 -top-10 w-24 h-24 bg-emerald-500/5 rounded-full blur-2xl"></div>
      
      <div class="w-20 h-20 rounded-2xl bg-gradient-to-br from-emerald-400 to-emerald-600 flex items-center justify-center text-white text-3xl font-black mx-auto mb-3 shadow-lg shadow-emerald-500/20">
        <?= strtoupper(substr($user['full_name'], 0, 1)) ?>
      </div>
      
      <h2 class="font-extrabold text-slate-800 text-lg mb-0.5"><?= clean($user['full_name']) ?></h2>
      <p class="text-slate-400 text-xs font-semibold mb-3"><?= clean($user['phone']) ?></p>
      
      <div class="flex items-center justify-center gap-2">
        <span class="vip-badge vip-<?= $user['vip_level'] ?> text-[10px] font-extrabold px-3 py-0.5 rounded-full"><?= $vipInfo['label'] ?></span>
        <button onclick="copyUserId('<?= $user['user_id'] ?>')" class="text-[10px] text-slate-600 font-mono bg-slate-100 border border-slate-200 px-2.5 py-0.5 rounded-full flex items-center gap-1 hover:bg-slate-200 transition" id="copyIdBtn">
          <span>ID: <?= $user['user_id'] ?></span>
          <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2H9a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
        </button>
      </div>
    </div>

    <!-- Quick Stats Grid -->
    <div class="grid grid-cols-2 gap-3">
      <div class="glass-card p-4 relative overflow-hidden">
        <div class="absolute -left-6 -bottom-6 w-16 h-16 bg-emerald-500/5 rounded-full blur-xl"></div>
        <p class="text-[10px] text-slate-400 font-bold uppercase tracking-wider mb-1">Available Balance</p>
        <p class="text-xl font-black text-emerald-600 text-grotesk"><?= formatUsd($user['balance']) ?></p>
      </div>
      
      <div class="glass-card p-4 relative overflow-hidden">
        <div class="absolute -right-6 -bottom-6 w-16 h-16 bg-emerald-500/5 rounded-full blur-xl"></div>
        <p class="text-[10px] text-slate-400 font-bold uppercase tracking-wider mb-1">Total Accumulated</p>
        <p class="text-xl font-black text-slate-800 text-grotesk"><?= formatUsd($user['total_earnings']) ?></p>
      </div>
    </div>

    <!-- Interactive Navigation Rows -->
    <div class="glass-card divide-y divide-slate-100 overflow-hidden">
      <?php
      $menuItems = [
        ['Personal Info', SITE_URL.'/user/profile-edit.php', '👤', 'bg-blue-100 text-blue-600'],
        ['Security & PIN', SITE_URL.'/user/security.php', '🔐', 'bg-amber-100 text-amber-600'],
        ['Billing Details', SITE_URL.'/user/bank-details.php', '💳', 'bg-indigo-100 text-indigo-600'],
        ['My Miners', SITE_URL.'/user/my-miners.php', '⛏️', 'bg-emerald-100 text-emerald-600'],
        ['Withdrawal Logs', SITE_URL.'/user/withdrawal-history.php', '📊', 'bg-pink-100 text-pink-600'],
        ['Invite Program', SITE_URL.'/user/referrals.php', '👥', 'bg-purple-100 text-purple-600'],
        ['Transactions', SITE_URL.'/user/transactions.php', '📋', 'bg-sky-100 text-sky-600'],
        ['Help Desk', SITE_URL.'/user/support.php', '🎧', 'bg-rose-100 text-rose-600'],
      ];
      foreach ($menuItems as $item): ?>
      <a href="<?= $item[1] ?>" class="flex items-center justify-between px-4 py-3.5 action-row">
        <div class="flex items-center gap-3">
          <div class="w-8 h-8 rounded-xl <?= $item[3] ?> flex items-center justify-center font-bold text-base">
            <?= $item[2] ?>
          </div>
          <span class="text-xs font-bold text-slate-700"><?= $item[0] ?></span>
        </div>
        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
      </a>
      <?php endforeach; ?>
    </div>

    <!-- Account Detail Stats -->
    <div class="glass-card p-5 space-y-3">
      <h3 class="font-extrabold text-slate-800 text-xs tracking-wider uppercase text-grotesk mb-1.5">Meta Details</h3>
      <div class="space-y-2.5 text-xs">
        <div class="flex justify-between items-center">
          <span class="text-slate-400">Account ID</span>
          <span class="font-bold text-slate-700 font-mono"><?= $user['user_id'] ?></span>
        </div>
        <div class="flex justify-between items-center border-t border-slate-100 pt-2.5">
          <span class="text-slate-400">Registered Number</span>
          <span class="font-bold text-slate-700"><?= clean($user['phone']) ?></span>
        </div>
        <div class="flex justify-between items-center border-t border-slate-100 pt-2.5">
          <span class="text-slate-400">Creation Date</span>
          <span class="font-bold text-slate-700"><?= date('d M Y', strtotime($user['created_at'])) ?></span>
        </div>
        <?php if ($referrer): ?>
        <div class="flex justify-between items-center border-t border-slate-100 pt-2.5">
          <span class="text-slate-400">Clan Referrer</span>
          <span class="font-bold text-slate-700"><?= clean($referrer['full_name']) ?></span>
        </div>
        <?php endif; ?>
        <?php if ($user['mod_name']): ?>
        <div class="flex justify-between items-center border-t border-slate-100 pt-2.5">
          <span class="text-slate-400">Moderator Desk</span>
          <span class="font-bold text-emerald-600"><?= clean($user['mod_name']) ?></span>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Logout Button -->
    <a href="<?= SITE_URL ?>/logout.php" class="flex items-center justify-center gap-2 text-red-600 font-bold text-xs bg-red-50 border border-red-100 rounded-2xl py-3.5 hover:bg-red-100 transition duration-300">
      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
      Log Out Account
    </a>

  </div>

  <!-- Bottom Nav -->
  <?php include __DIR__ . '/../includes/user_nav.php'; ?>
</div>
<script>
function copyUserId(id) {
  navigator.clipboard.writeText(id).then(() => {
    const btn = document.getElementById('copyIdBtn');
    const origHTML = btn.innerHTML;
    btn.innerHTML = '<span>Copied!</span>';
    setTimeout(() => { btn.innerHTML = origHTML; }, 1500);
  });
}
</script>
</body>
</html>
