<?php
require_once __DIR__ . '/../config/config.php';
requireModerator();

$mod = getCurrentModerator();
$db  = getDB();
$modId = $mod['id'];

$searchId = trim($_GET['id'] ?? '');
$result   = null;

if ($searchId) {
    // Search by user_id prefix — must start with moderator's code
    $stmt = $db->prepare("
        SELECT u.*, 
        (SELECT COUNT(*) FROM user_miners um WHERE um.user_id=u.id AND um.status='active') as active_miners,
        (SELECT COUNT(*) FROM users r WHERE r.referred_by=u.id) as referral_count,
        (SELECT SUM(t.amount_usd) FROM transactions t WHERE t.user_id=u.id AND t.type='deposit' AND t.status='completed') as total_deposited
        FROM users u WHERE u.user_id=? AND u.moderator_id=?
    ");
    $stmt->execute([$searchId, $modId]);
    $result = $stmt->fetch();
}

$pageTitle = 'Find User';
$currentModPage = 'find';
include __DIR__ . '/includes/header.php';
?>

<div class="max-w-2xl mx-auto">
  <div class="bg-white rounded-2xl shadow-sm p-6 mb-6">
    <h2 class="font-bold text-gray-900 mb-1">Search User by ID</h2>
    <p class="text-sm text-gray-500 mb-4">Only users under your code <strong class="text-green-600"><?= $mod['referral_code'] ?></strong> will be shown.</p>
    <form method="GET" class="flex gap-3">
      <input type="text" name="id" value="<?= clean($searchId) ?>" class="form-input flex-1" placeholder="Enter full User ID (e.g. BT53920001)" required>
      <button type="submit" class="btn-primary" style="width:auto;padding:12px 24px;font-size:13px">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
        Find
      </button>
    </form>
  </div>

  <?php if ($searchId && !$result): ?>
  <div class="bg-red-50 border border-red-200 rounded-2xl p-6 text-center">
    <div class="text-4xl mb-2">🔍</div>
    <p class="font-bold text-red-700">User Not Found</p>
    <p class="text-sm text-red-500 mt-1">No user with ID "<?= clean($searchId) ?>" found under your code.</p>
  </div>
  <?php endif; ?>

  <?php if ($result):
    $vip = getVipBadge($result['vip_level']);
    // Get their recent transactions
    $recentTxs = $db->prepare("SELECT * FROM transactions WHERE user_id=? ORDER BY created_at DESC LIMIT 5");
    $recentTxs->execute([$result['id']]);
    $recentTxs = $recentTxs->fetchAll();

    // Get their miners
    $miners = $db->prepare("SELECT um.*, mp.name, mp.vip_badge FROM user_miners um JOIN miner_plans mp ON um.plan_id=mp.id WHERE um.user_id=? AND um.status='active'");
    $miners->execute([$result['id']]);
    $miners = $miners->fetchAll();
  ?>
  <div class="bg-white rounded-2xl shadow-sm p-6 mb-4">
    <div class="flex items-center gap-4 mb-4">
      <div class="w-16 h-16 rounded-2xl bg-green-100 flex items-center justify-center text-green-700 font-black text-3xl">
        <?= strtoupper(substr($result['full_name'],0,1)) ?>
      </div>
      <div>
        <h2 class="font-black text-xl text-gray-900"><?= clean($result['full_name']) ?></h2>
        <p class="text-gray-500 text-sm"><?= clean($result['phone']) ?></p>
        <div class="flex items-center gap-2 mt-1">
          <span class="font-mono text-sm text-green-700 font-bold"><?= $result['user_id'] ?></span>
          <span class="vip-badge vip-<?= $result['vip_level'] ?>"><?= $vip['label'] ?></span>
          <span class="badge-<?= $result['status']==='active'?'completed':'rejected' ?>"><?= ucfirst($result['status']) ?></span>
        </div>
      </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
      <div class="bg-gray-50 rounded-xl p-3 text-center">
        <p class="text-xs text-gray-500 mb-0.5">Balance</p>
        <p class="font-black text-green-600"><?= formatUsd($result['balance']) ?></p>
      </div>
      <div class="bg-gray-50 rounded-xl p-3 text-center">
        <p class="text-xs text-gray-500 mb-0.5">Total Earned</p>
        <p class="font-black"><?= formatUsd($result['total_earnings']) ?></p>
      </div>
      <div class="bg-gray-50 rounded-xl p-3 text-center">
        <p class="text-xs text-gray-500 mb-0.5">Total Deposited</p>
        <p class="font-black"><?= formatUsd($result['total_deposited']??0) ?></p>
      </div>
      <div class="bg-gray-50 rounded-xl p-3 text-center">
        <p class="text-xs text-gray-500 mb-0.5">Referrals</p>
        <p class="font-black"><?= $result['referral_count'] ?></p>
      </div>
    </div>

    <!-- Active Miners -->
    <?php if (!empty($miners)): ?>
    <h3 class="font-bold text-gray-800 mb-2 text-sm">Active Miners (<?= count($miners) ?>)</h3>
    <div class="space-y-2 mb-4">
      <?php foreach ($miners as $m): ?>
      <div class="flex items-center justify-between bg-gray-50 rounded-xl px-3 py-2 text-sm">
        <span class="font-semibold"><?= clean($m['name']) ?></span>
        <span class="vip-badge vip-<?= $m['vip_badge'] ?>">VIP <?= $m['vip_badge'] ?></span>
        <span class="text-xs text-gray-500">Day <?= $m['days_completed'] ?></span>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Recent Transactions -->
    <h3 class="font-bold text-gray-800 mb-2 text-sm">Recent Transactions</h3>
    <div class="space-y-2">
      <?php foreach ($recentTxs as $tx):
        $isCredit = in_array($tx['type'],['mining_profit','referral_bonus','referral_earning','deposit']);
      ?>
      <div class="flex items-center gap-3 py-2 border-b border-gray-50 last:border-0">
        <div class="flex-1">
          <p class="text-sm font-semibold"><?= ucfirst(str_replace('_',' ',$tx['type'])) ?></p>
          <p class="text-xs text-gray-400"><?= date('M d, Y H:i', strtotime($tx['created_at'])) ?></p>
        </div>
        <span class="font-bold <?= $isCredit?'text-green-600':'text-red-500' ?>"><?= $isCredit?'+':'-' ?><?= formatUsd($tx['amount_usd']) ?></span>
        <span class="badge-<?= $tx['status'] ?>"><?= ucfirst($tx['status']) ?></span>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
