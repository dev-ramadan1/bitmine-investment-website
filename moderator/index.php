<?php
require_once __DIR__ . '/../config/config.php';
requireModerator();

$mod = getCurrentModerator();
$db  = getDB();
$modId = $mod['id'];

// Stats for moderator's users
$totalUsers  = $db->prepare("SELECT COUNT(*) FROM users WHERE moderator_id=?")->execute([$modId]) ? $db->prepare("SELECT COUNT(*) FROM users WHERE moderator_id=?")->execute([$modId]) : 0;
$stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE moderator_id=?"); $stmt->execute([$modId]); $totalUsers = $stmt->fetchColumn();
$stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE moderator_id=? AND status='active'"); $stmt->execute([$modId]); $activeUsers = $stmt->fetchColumn();
$stmt = $db->prepare("SELECT COUNT(*) FROM transactions t JOIN users u ON t.user_id=u.id WHERE u.moderator_id=? AND t.type='deposit' AND t.status='pending'"); $stmt->execute([$modId]); $pendingDep = $stmt->fetchColumn();
$stmt = $db->prepare("SELECT COUNT(*) FROM transactions t JOIN users u ON t.user_id=u.id WHERE u.moderator_id=? AND t.type='withdrawal' AND t.status='pending'"); $stmt->execute([$modId]); $pendingWith = $stmt->fetchColumn();
$stmt = $db->prepare("SELECT COALESCE(SUM(t.amount_usd),0) FROM transactions t JOIN users u ON t.user_id=u.id WHERE u.moderator_id=? AND t.type='deposit' AND t.status='completed'"); $stmt->execute([$modId]); $totalDep = $stmt->fetchColumn();
$stmt = $db->prepare("SELECT COALESCE(SUM(t.amount_usd),0) FROM transactions t JOIN users u ON t.user_id=u.id WHERE u.moderator_id=? AND t.type='withdrawal' AND t.status='completed'"); $stmt->execute([$modId]); $totalWith = $stmt->fetchColumn();

// Recent users
$recentUsers = $db->prepare("SELECT * FROM users WHERE moderator_id=? ORDER BY created_at DESC LIMIT 5"); $recentUsers->execute([$modId]); $recentUsers = $recentUsers->fetchAll();

// Pending deposits for this moderator
$pendingDeposits = $db->prepare("SELECT t.*, u.full_name, u.user_id as uid FROM transactions t JOIN users u ON t.user_id=u.id WHERE u.moderator_id=? AND t.type='deposit' AND t.status='pending' ORDER BY t.created_at DESC LIMIT 5"); $pendingDeposits->execute([$modId]); $pendingDeposits = $pendingDeposits->fetchAll();

$pageTitle = 'Dashboard';
$currentModPage = 'dashboard';
include __DIR__ . '/includes/header.php';
?>

<!-- Stats Grid -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
  <div class="admin-stat">
    <div class="admin-stat-icon bg-blue-50"><svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg></div>
    <div><p class="text-xs text-gray-500">Total Users</p><p class="text-2xl font-black"><?= $totalUsers ?></p></div>
  </div>
  <div class="admin-stat">
    <div class="admin-stat-icon bg-green-50"><svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div>
    <div><p class="text-xs text-gray-500">Active Users</p><p class="text-2xl font-black text-green-600"><?= $activeUsers ?></p></div>
  </div>
  <div class="admin-stat">
    <div class="admin-stat-icon bg-orange-50"><svg class="w-5 h-5 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div>
    <div><p class="text-xs text-gray-500">Pending Deposits</p><p class="text-2xl font-black text-orange-500"><?= $pendingDep ?></p></div>
  </div>
  <div class="admin-stat">
    <div class="admin-stat-icon bg-red-50"><svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2z"/></svg></div>
    <div><p class="text-xs text-gray-500">Pending Withdrawals</p><p class="text-2xl font-black text-red-500"><?= $pendingWith ?></p></div>
  </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
  <!-- Pending Deposits -->
  <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
    <div class="flex items-center justify-between px-5 py-4 border-b">
      <h2 class="font-bold text-gray-900">Pending Deposits</h2>
      <a href="<?= SITE_URL ?>/moderator/deposits.php" class="text-green-600 text-xs font-semibold">View All →</a>
    </div>
    <?php if (empty($pendingDeposits)): ?>
    <div class="text-center py-8 text-gray-400"><p>No pending deposits</p></div>
    <?php else: ?>
    <table class="admin-table">
      <thead><tr><th>User</th><th>Amount</th><th>Method</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach ($pendingDeposits as $d): ?>
        <tr>
          <td>
            <p class="font-semibold text-sm"><?= clean($d['full_name']) ?></p>
            <p class="text-xs text-gray-400"><?= $d['uid'] ?></p>
          </td>
          <td class="font-bold text-green-600"><?= formatUsd($d['amount_usd']) ?></td>
          <td><span class="text-xs font-semibold"><?= strtoupper($d['method']??'') ?></span></td>
          <td><a href="<?= SITE_URL ?>/moderator/deposits.php?view=<?= $d['id'] ?>" class="text-xs text-blue-600 font-semibold">Review</a></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>

  <!-- Recent Users -->
  <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
    <div class="flex items-center justify-between px-5 py-4 border-b">
      <h2 class="font-bold text-gray-900">Recent Users</h2>
      <a href="<?= SITE_URL ?>/moderator/users.php" class="text-green-600 text-xs font-semibold">View All →</a>
    </div>
    <div class="divide-y divide-gray-50">
      <?php foreach ($recentUsers as $u): $vip = getVipBadge($u['vip_level']); ?>
      <div class="flex items-center gap-3 px-5 py-3">
        <div class="avatar w-9 h-9 text-sm"><?= strtoupper(substr($u['full_name'],0,1)) ?></div>
        <div class="flex-1">
          <p class="text-sm font-semibold"><?= clean($u['full_name']) ?></p>
          <p class="text-xs text-gray-400"><?= $u['user_id'] ?></p>
        </div>
        <span class="vip-badge vip-<?= $u['vip_level'] ?>"><?= $vip['label'] ?></span>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- Moderator Info -->
<div class="bg-white rounded-2xl shadow-sm p-5 mt-6">
  <h2 class="font-bold text-gray-900 mb-3">Your Info</h2>
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
    <div><p class="text-gray-500 text-xs">Referral Code</p><p class="font-black text-green-600 text-xl"><?= $mod['referral_code'] ?></p></div>
    <div><p class="text-gray-500 text-xs">WhatsApp</p><p class="font-semibold"><?= $mod['whatsapp'] ? clean($mod['whatsapp']) : 'Not set' ?></p></div>
    <div><p class="text-gray-500 text-xs">Total Deposits</p><p class="font-semibold"><?= formatUsd($totalDep) ?></p></div>
    <div><p class="text-gray-500 text-xs">Total Withdrawals</p><p class="font-semibold"><?= formatUsd($totalWith) ?></p></div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
