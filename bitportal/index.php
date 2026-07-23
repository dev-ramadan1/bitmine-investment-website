<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$db = getDB();

// Stats
$totalUsers     = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalDeposits  = $db->query("SELECT COALESCE(SUM(amount_usd),0) FROM transactions WHERE type='deposit' AND status='completed'")->fetchColumn();
$totalWithdrawals = $db->query("SELECT COALESCE(SUM(amount_usd),0) FROM transactions WHERE type='withdrawal' AND status='completed'")->fetchColumn();
$totalInvestments = $db->query("SELECT COALESCE(SUM(mp.cost_usd),0) FROM user_miners um JOIN miner_plans mp ON um.plan_id=mp.id")->fetchColumn();
$totalProfit    = $db->query("SELECT COALESCE(SUM(amount_usd),0) FROM transactions WHERE type='mining_profit' AND status='completed'")->fetchColumn();
$pendingDepositsAmt = $db->query("SELECT COALESCE(SUM(amount_usd),0) FROM transactions WHERE type='deposit' AND status='pending'")->fetchColumn();
$pendingWithdrawAmt = $db->query("SELECT COALESCE(SUM(amount_usd),0) FROM transactions WHERE type='withdrawal' AND status='pending'")->fetchColumn();
$activeInvestments = $db->query("SELECT COUNT(*) FROM user_miners WHERE status='active'")->fetchColumn();
$pendingDepCount = $db->query("SELECT COUNT(*) FROM transactions WHERE type='deposit' AND status='pending'")->fetchColumn();
$pendingWithCount = $db->query("SELECT COUNT(*) FROM transactions WHERE type='withdrawal' AND status='pending'")->fetchColumn();
$openTicketsCount = $db->query("SELECT COUNT(*) FROM support_tickets WHERE status='open'")->fetchColumn();

// Last month stats for comparison
$lastMonthStart = date('Y-m-01', strtotime('-1 month'));
$lastMonthEnd   = date('Y-m-t', strtotime('-1 month'));
$lmUsers = $db->query("SELECT COUNT(*) FROM users WHERE DATE(created_at) BETWEEN '$lastMonthStart' AND '$lastMonthEnd'")->fetchColumn();

// Recent deposits
$recentDeposits = $db->query("
    SELECT t.*, u.full_name, u.user_id as uid FROM transactions t
    JOIN users u ON t.user_id = u.id
    WHERE t.type = 'deposit'
    ORDER BY t.created_at DESC LIMIT 10
")->fetchAll();

// Chart data (last 30 days)
$chartDays = [];
$chartDeposits = [];
$chartWithdrawals = [];
$chartProfits = [];
for ($i = 29; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-$i days"));
    $chartDays[] = date('M d', strtotime($day));
    $dep = $db->query("SELECT COALESCE(SUM(amount_usd),0) FROM transactions WHERE type='deposit' AND status='completed' AND DATE(created_at)='$day'")->fetchColumn();
    $wit = $db->query("SELECT COALESCE(SUM(amount_usd),0) FROM transactions WHERE type='withdrawal' AND status='completed' AND DATE(created_at)='$day'")->fetchColumn();
    $prf = $db->query("SELECT COALESCE(SUM(amount_usd),0) FROM transactions WHERE type='mining_profit' AND status='completed' AND DATE(created_at)='$day'")->fetchColumn();
    $chartDeposits[]    = round($dep, 2);
    $chartWithdrawals[] = round($wit, 2);
    $chartProfits[]     = round($prf, 2);
}

$rate = (float)getSetting('usd_to_ghs_rate', 15);
$pageTitle = 'Dashboard';
$currentAdminPage = 'dashboard';
include __DIR__ . '/includes/header.php';
?>

<!-- Stats Cards Row 1 -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
  <div class="admin-stat">
    <div class="admin-stat-icon bg-blue-50"><svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg></div>
    <div>
      <p class="text-xs text-gray-500 mb-1">TOTAL USERS</p>
      <p class="text-2xl font-black text-gray-900"><?= number_format($totalUsers) ?></p>
      <p class="text-xs text-green-500 mt-1">↑ <?= $lmUsers ?> last month</p>
    </div>
  </div>
  <div class="admin-stat">
    <div class="admin-stat-icon bg-green-50"><svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg></div>
    <div>
      <p class="text-xs text-gray-500 mb-1">TOTAL DEPOSITS</p>
      <p class="text-2xl font-black text-gray-900"><?= formatUsd($totalDeposits) ?></p>
    </div>
  </div>
  <div class="admin-stat">
    <div class="admin-stat-icon bg-orange-50"><svg class="w-6 h-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2z"/></svg></div>
    <div>
      <p class="text-xs text-gray-500 mb-1">TOTAL WITHDRAWALS</p>
      <p class="text-2xl font-black text-gray-900"><?= formatUsd($totalWithdrawals) ?></p>
    </div>
  </div>
  <div class="admin-stat">
    <div class="admin-stat-icon bg-purple-50"><svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg></div>
    <div>
      <p class="text-xs text-gray-500 mb-1">TOTAL INVESTMENTS</p>
      <p class="text-2xl font-black text-gray-900"><?= formatUsd($totalInvestments) ?></p>
    </div>
  </div>
</div>

<!-- Stats Cards Row 2 -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
  <div class="admin-stat">
    <div class="admin-stat-icon bg-yellow-50"><svg class="w-6 h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div>
    <div>
      <p class="text-xs text-gray-500 mb-1">TOTAL PROFITS PAID</p>
      <p class="text-2xl font-black text-gray-900"><?= formatUsd($totalProfit) ?></p>
    </div>
  </div>
  <div class="admin-stat">
    <div class="admin-stat-icon bg-orange-50"><svg class="w-6 h-6 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div>
    <div>
      <p class="text-xs text-gray-500 mb-1">PENDING DEPOSITS</p>
      <p class="text-2xl font-black text-gray-900"><?= formatUsd($pendingDepositsAmt) ?></p>
      <p class="text-xs text-orange-500 mt-1"><?= $pendingDepCount ?> Pending</p>
    </div>
  </div>
  <div class="admin-stat">
    <div class="admin-stat-icon bg-red-50"><svg class="w-6 h-6 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg></div>
    <div>
      <p class="text-xs text-gray-500 mb-1">PENDING WITHDRAWALS</p>
      <p class="text-2xl font-black text-gray-900"><?= formatUsd($pendingWithdrawAmt) ?></p>
      <p class="text-xs text-red-500 mt-1"><?= $pendingWithCount ?> Pending</p>
    </div>
  </div>
  <div class="admin-stat">
    <div class="admin-stat-icon bg-green-50"><svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3H5a2 2 0 00-2 2v4m6-6h10a2 2 0 012 2v4M9 3v18m0 0h10a2 2 0 002-2V9M9 21H5a2 2 0 01-2-2V9m0 0h18"/></svg></div>
    <div>
      <p class="text-xs text-gray-500 mb-1">ACTIVE INVESTMENTS</p>
      <p class="text-2xl font-black text-gray-900"><?= number_format($activeInvestments) ?></p>
    </div>
  </div>
</div>

<!-- Charts + Right Panel -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">

  <!-- Main Chart -->
  <div class="lg:col-span-2 bg-white rounded-2xl p-6 shadow-sm">
    <div class="flex items-center justify-between mb-4">
      <h2 class="font-bold text-gray-900">Overview</h2>
      <span class="text-xs text-gray-400">Last 30 Days</span>
    </div>
    <canvas id="overviewChart" height="120"></canvas>
  </div>

  <!-- Right Panel -->
  <div class="space-y-4">
    <!-- Pending Actions -->
    <div class="bg-white rounded-2xl p-5 shadow-sm">
      <h3 class="font-bold text-gray-900 mb-3">Pending Actions</h3>
      <div class="space-y-2">
        <a href="<?= SITE_URL ?>/bitportal/deposits.php?status=pending" class="flex justify-between items-center py-2 hover:bg-gray-50 px-2 rounded-lg text-sm">
          <span class="text-gray-600">Pending Deposits</span>
          <span class="bg-orange-100 text-orange-700 px-3 py-0.5 rounded-full font-bold text-xs"><?= $pendingDepCount ?></span>
        </a>
        <a href="<?= SITE_URL ?>/bitportal/withdrawals.php?status=pending" class="flex justify-between items-center py-2 hover:bg-gray-50 px-2 rounded-lg text-sm">
          <span class="text-gray-600">Pending Withdrawals</span>
          <span class="bg-red-100 text-red-700 px-3 py-0.5 rounded-full font-bold text-xs"><?= $pendingWithCount ?></span>
        </a>
        <a href="<?= SITE_URL ?>/bitportal/tickets.php?status=open" class="flex justify-between items-center py-2 hover:bg-gray-50 px-2 rounded-lg text-sm">
          <span class="text-gray-600">Support Tickets</span>
          <span class="bg-blue-100 text-blue-700 px-3 py-0.5 rounded-full font-bold text-xs"><?= $openTicketsCount ?></span>
        </a>
      </div>
    </div>

    <!-- Quick Links -->
    <div class="bg-white rounded-2xl p-5 shadow-sm">
      <h3 class="font-bold text-gray-900 mb-3">Quick Links</h3>
      <div class="space-y-2">
        <?php
        $quickLinks = [
          ['Add New Plan', SITE_URL.'/bitportal/plans.php?action=add', '➕'],
          ['View All Users', SITE_URL.'/bitportal/users.php', '👥'],
          ['Add Moderator', SITE_URL.'/bitportal/moderators.php?action=add', '🛡️'],
          ['Site Settings', SITE_URL.'/bitportal/settings.php', '⚙️'],
        ];
        foreach ($quickLinks as $ql): ?>
        <a href="<?= $ql[1] ?>" class="flex items-center gap-2 py-2 hover:bg-gray-50 px-2 rounded-lg text-sm text-gray-600 hover:text-green-600">
          <span><?= $ql[0] ?></span>
          <span class="text-lg"><?= $ql[2] ?></span>
        </a>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- System Info -->
    <div class="bg-white rounded-2xl p-5 shadow-sm">
      <h3 class="font-bold text-gray-900 mb-3">System Information</h3>
      <div class="space-y-1.5 text-sm">
        <div class="flex justify-between"><span class="text-gray-500">Server Time</span><span class="font-medium"><?= date('M d, Y H:i A') ?></span></div>
        <div class="flex justify-between"><span class="text-gray-500">PHP Version</span><span class="font-medium"><?= phpversion() ?></span></div>
        <div class="flex justify-between"><span class="text-gray-500">GHS/USD Rate</span><span class="font-medium text-green-600"><?= $rate ?></span></div>
        <div class="flex justify-between"><span class="text-gray-500">Total Users</span><span class="font-medium"><?= number_format($totalUsers) ?></span></div>
      </div>
    </div>
  </div>
</div>

<!-- Recent Deposits Table -->
<div class="bg-white rounded-2xl shadow-sm overflow-hidden">
  <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
    <h2 class="font-bold text-gray-900">Recent Deposits</h2>
    <a href="<?= SITE_URL ?>/bitportal/deposits.php" class="btn-primary" style="padding:8px 16px;font-size:13px;width:auto">View All Deposits</a>
  </div>
  <div class="overflow-x-auto">
    <table class="admin-table">
      <thead><tr>
        <th>User</th><th>Amount</th><th>Currency</th><th>TXID</th><th>Status</th><th>Date</th><th>Action</th>
      </tr></thead>
      <tbody>
        <?php foreach ($recentDeposits as $dep): ?>
        <tr>
          <td>
            <div class="flex items-center gap-2">
              <div class="avatar w-8 h-8 text-xs"><?= strtoupper(substr($dep['full_name'],0,1)) ?></div>
              <div>
                <p class="font-semibold text-sm"><?= clean($dep['full_name']) ?></p>
                <p class="text-xs text-gray-400"><?= $dep['uid'] ?></p>
              </div>
            </div>
          </td>
          <td class="font-bold"><?= formatUsd($dep['amount_usd']) ?></td>
          <td>
            <span class="px-2 py-1 rounded-lg text-xs font-semibold <?= $dep['currency']==='USDT' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700' ?>">
              <?= $dep['currency'] === 'USDT' ? '🟢 USDT (TRC20)' : '📱 MOMO' ?>
            </span>
          </td>
          <td class="font-mono text-xs text-gray-500"><?= $dep['txid'] ? substr($dep['txid'],0,10).'...' : 'N/A' ?></td>
          <td><span class="badge-<?= $dep['status'] ?>"><?= ucfirst($dep['status']) ?></span></td>
          <td class="text-xs text-gray-500"><?= date('M d, Y H:i A', strtotime($dep['created_at'])) ?></td>
          <td>
            <?php if ($dep['status'] === 'pending'): ?>
            <a href="<?= SITE_URL ?>/bitportal/deposits.php?view=<?= $dep['id'] ?>" class="text-xs text-green-600 font-semibold hover:underline">Review</a>
            <?php else: ?>
            <span class="text-xs text-gray-300">Done</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
const ctx = document.getElementById('overviewChart').getContext('2d');
new Chart(ctx, {
  type: 'line',
  data: {
    labels: <?= json_encode($chartDays) ?>,
    datasets: [
      { label: 'Deposits', data: <?= json_encode($chartDeposits) ?>, borderColor: '#2563eb', backgroundColor: 'rgba(37,99,235,0.05)', tension: 0.4, pointRadius: 3 },
      { label: 'Withdrawals', data: <?= json_encode($chartWithdrawals) ?>, borderColor: '#f59e0b', backgroundColor: 'rgba(245,158,11,0.05)', tension: 0.4, pointRadius: 3 },
      { label: 'Profits', data: <?= json_encode($chartProfits) ?>, borderColor: '#16a34a', backgroundColor: 'rgba(22,163,74,0.05)', tension: 0.4, pointRadius: 3 },
    ]
  },
  options: {
    responsive: true,
    plugins: { legend: { position: 'top', labels: { font: { family: 'Inter', size: 12 } } } },
    scales: {
      x: { grid: { display: false }, ticks: { font: { size: 10 } } },
      y: { beginAtZero: true, ticks: { font: { size: 10 } } }
    }
  }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
