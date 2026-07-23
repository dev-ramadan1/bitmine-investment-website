<?php
require_once __DIR__ . '/../config/config.php';
requireUser();

$user = getCurrentUser();
$db   = getDB();

// Get referral stats
$directReferrals = $db->prepare("SELECT COUNT(*) as cnt FROM users WHERE referred_by = ?");
$directReferrals->execute([$user['id']]);
$directCount = $directReferrals->fetchColumn();

$activeReferrals = $db->prepare("
    SELECT COUNT(DISTINCT um.user_id) as cnt FROM user_miners um
    JOIN users u ON um.user_id = u.id
    WHERE u.referred_by = ? AND um.status = 'active'
");
$activeReferrals->execute([$user['id']]);
$activeCount = $activeReferrals->fetchColumn();

// Total referral earnings
$totalRefEarnings = $user['referral_earnings'];

// Pending referral earnings (not yet paid out)
$pendingRef = $db->prepare("
    SELECT COALESCE(SUM(amount_ghs),0) as total FROM transactions
    WHERE user_id = ? AND type IN ('referral_bonus','referral_earning') AND status = 'pending'
");
$pendingRef->execute([$user['id']]);
$pendingRef = $pendingRef->fetchColumn();

// Recent referral tree (direct)
$refTree = $db->prepare("
    SELECT u.full_name, u.user_id, u.vip_level, u.created_at,
    (SELECT COUNT(*) FROM user_miners um WHERE um.user_id = u.id AND um.status='active') as active_miners
    FROM users u WHERE u.referred_by = ? ORDER BY u.created_at DESC LIMIT 20
");
$refTree->execute([$user['id']]);
$refTree = $refTree->fetchAll();

$siteUrl = SITE_URL;
$currentPage = 'profile';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title>Referrals – <?= SITE_NAME ?></title>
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
      <h1 class="font-bold text-gray-900">Referral Program</h1>
    </div>
  </div>

  <div class="px-4 pt-4">

    <!-- Banner -->
    <div class="card-green mb-4">
      <p class="text-green-100 text-xs mb-1">Earn more by referring others</p>
      <p class="font-black text-2xl mb-1">Referral Program</p>
      <div class="grid grid-cols-2 gap-2 mt-3 text-sm">
        <div class="bg-white bg-opacity-20 rounded-xl p-2 text-center">
          <p class="font-black">30%</p>
          <p class="text-green-100 text-xs">Activation Bonus</p>
        </div>
        <div class="bg-white bg-opacity-20 rounded-xl p-2 text-center">
          <p class="font-black">3%</p>
          <p class="text-green-100 text-xs">Daily Earnings</p>
        </div>
      </div>
    </div>

    <!-- Referral Link -->
    <div class="card mb-4">
      <p class="text-xs text-gray-500 mb-1">Your Referral Link</p>
      <div class="flex items-center gap-2 bg-gray-50 rounded-xl p-3">
        <p class="text-sm text-gray-700 flex-1 truncate font-mono"><?= $siteUrl ?>/register.php?ref=<?= $user['user_id'] ?></p>
        <button onclick="copyRef('link')" class="copy-btn flex-shrink-0" id="copyLinkBtn">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
        </button>
      </div>

      <p class="text-xs text-gray-500 mt-3 mb-1">Your Referral Code</p>
      <div class="flex items-center gap-2 bg-gray-50 rounded-xl p-3">
        <p class="text-lg font-black text-green-600 flex-1 tracking-widest"><?= $user['user_id'] ?></p>
        <button onclick="copyRef('code')" class="copy-btn flex-shrink-0" id="copyCodeBtn">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
        </button>
      </div>

      <!-- Share -->
      <button onclick="shareRef()" class="btn-primary mt-3" style="padding:10px">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"/></svg>
        Share Referral Link
      </button>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-2 gap-3 mb-4">
      <div class="stat-card">
        <div class="stat-value text-green-600"><?= $directCount ?></div>
        <div class="stat-label">Total Referrals</div>
      </div>
      <div class="stat-card">
        <div class="stat-value text-blue-600"><?= $activeCount ?></div>
        <div class="stat-label">Active Referrals</div>
      </div>
      <div class="stat-card">
        <div class="stat-value"><?= formatUsd($totalRefEarnings) ?></div>
        <div class="stat-label">Total Earnings</div>
      </div>
      <div class="stat-card">
        <div class="stat-value text-orange-500"><?= formatUsd($pendingRef) ?></div>
        <div class="stat-label">Pending</div>
      </div>
    </div>

    <!-- Referral Tree -->
    <?php if (!empty($refTree)): ?>
    <div class="card">
      <h3 class="font-bold text-gray-900 mb-3 text-sm">Your Referrals</h3>
      <?php foreach ($refTree as $ref):
        $vip = getVipBadge($ref['vip_level']);
      ?>
      <div class="flex items-center gap-3 py-2.5 border-b border-gray-50 last:border-0">
        <div class="avatar w-9 h-9 text-sm"><?= strtoupper(substr($ref['full_name'], 0, 1)) ?></div>
        <div class="flex-1">
          <p class="text-sm font-semibold text-gray-800"><?= clean($ref['full_name']) ?></p>
          <p class="text-xs text-gray-400"><?= $ref['user_id'] ?> · <?= date('d M Y', strtotime($ref['created_at'])) ?></p>
        </div>
        <div class="text-right">
          <span class="vip-badge vip-<?= $ref['vip_level'] ?>"><?= $vip['label'] ?></span>
          <?php if ($ref['active_miners'] > 0): ?>
          <p class="text-xs text-green-500 mt-0.5">⚡ Mining</p>
          <?php else: ?>
          <p class="text-xs text-gray-400 mt-0.5">Inactive</p>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="text-center py-8 text-gray-400">
      <div class="text-5xl mb-3">👥</div>
      <p class="font-semibold">No referrals yet</p>
      <p class="text-sm">Share your link to start earning!</p>
    </div>
    <?php endif; ?>

    <!-- How it Works -->
    <div class="card mt-4">
      <h3 class="font-bold text-gray-900 mb-3 text-sm">How it Works</h3>
      <div class="space-y-3 text-sm">
        <div class="flex gap-3">
          <div class="w-7 h-7 rounded-full bg-green-100 flex items-center justify-center flex-shrink-0 text-green-600 font-bold text-xs">1</div>
          <div><strong>Share your link</strong> – invite friends to register under you</div>
        </div>
        <div class="flex gap-3">
          <div class="w-7 h-7 rounded-full bg-green-100 flex items-center justify-center flex-shrink-0 text-green-600 font-bold text-xs">2</div>
          <div><strong>Earn 30%</strong> – get 30% of the miner cost when they activate</div>
        </div>
        <div class="flex gap-3">
          <div class="w-7 h-7 rounded-full bg-green-100 flex items-center justify-center flex-shrink-0 text-green-600 font-bold text-xs">3</div>
          <div><strong>Earn 3% daily</strong> – get 3% of their daily mining profits forever</div>
        </div>
        <div class="flex gap-3 bg-purple-50 rounded-xl p-3">
          <div class="w-7 h-7 rounded-full bg-purple-100 flex items-center justify-center flex-shrink-0 text-purple-600 font-bold text-xs">+</div>
          <div><strong>Level 2 bonus</strong> – earn 1% from your referral's referrals daily</div>
        </div>
      </div>
    </div>

  </div>

  <?php include __DIR__ . '/../includes/user_nav.php'; ?>
</div>

<script>
const refLink = '<?= $siteUrl ?>/register.php?ref=<?= $user['user_id'] ?>';
const refCode = '<?= $user['user_id'] ?>';

function copyRef(type) {
  const text = type === 'link' ? refLink : refCode;
  navigator.clipboard.writeText(text).then(() => {
    const btnId = type === 'link' ? 'copyLinkBtn' : 'copyCodeBtn';
    const btn = document.getElementById(btnId);
    const orig = btn.innerHTML;
    btn.innerHTML = '✅';
    setTimeout(() => btn.innerHTML = orig, 2000);
  });
}

function shareRef() {
  if (navigator.share) {
    navigator.share({
      title: 'Join BitMine – Bitcoin Mining Platform',
      text: 'Join me on BitMine and earn daily profits from Bitcoin mining! Use my referral code: ' + refCode,
      url: refLink
    });
  } else {
    copyRef('link');
    alert('Link copied! Share it with your friends.');
  }
}
</script>
</body>
</html>
