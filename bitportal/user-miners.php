<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$db = getDB();
$error = ''; $success = '';

// Get all active plans for the assignment dropdown
$plans = $db->query("SELECT * FROM miner_plans WHERE status='active' ORDER BY sort_order ASC, cost_usd ASC")->fetchAll();

// Handle post actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'assign_miner') {
        $targetUserId = (int)($_POST['user_id'] ?? 0);
        $planId       = (int)($_POST['plan_id'] ?? 0);

        // Verify user exists
        $ustmt = $db->prepare("SELECT id, full_name FROM users WHERE id = ?");
        $ustmt->execute([$targetUserId]);
        $targetUser = $ustmt->fetch();

        // Verify plan exists
        $pstmt = $db->prepare("SELECT id, name, duration_days FROM miner_plans WHERE id = ? AND status='active'");
        $pstmt->execute([$planId]);
        $targetPlan = $pstmt->fetch();

        if (!$targetUser) {
            $error = 'User not found.';
        } elseif (!$targetPlan) {
            $error = 'Miner plan not found or inactive.';
        } else {
            $activatedAt   = date('Y-m-d H:i:s');
            $nextEarningAt = date('Y-m-d H:i:s', strtotime('+24 hours'));
            
            $stmt = $db->prepare("
                INSERT INTO user_miners (user_id, plan_id, activated_at, next_earning_at, days_completed, status) 
                VALUES (?, ?, ?, ?, 0, 'active')
            ");
            $stmt->execute([$targetUserId, $planId, $activatedAt, $nextEarningAt]);

            setFlash('success', 'Successfully assigned ' . clean($targetPlan['name']) . ' to user ' . clean($targetUser['full_name']) . '.');
            header('Location: ' . SITE_URL . '/bitportal/user-miners.php' . ($targetUserId ? '?user_id=' . $targetUserId : ''));
            exit;
        }
    } elseif ($action === 'update_status') {
        $userMinerId = (int)($_POST['user_miner_id'] ?? 0);
        $newStatus   = $_POST['status'] ?? '';

        if (in_array($newStatus, ['active', 'completed', 'expired'])) {
            $stmt = $db->prepare("UPDATE user_miners SET status = ? WHERE id = ?");
            $stmt->execute([$newStatus, $userMinerId]);
            setFlash('success', 'Miner status updated to ' . ucfirst($newStatus) . '.');
        } else {
            $error = 'Invalid status value.';
        }
        header('Location: ' . SITE_URL . '/bitportal/user-miners.php');
        exit;
    } elseif ($action === 'delete_miner') {
        $userMinerId = (int)($_POST['user_miner_id'] ?? 0);
        
        $stmt = $db->prepare("DELETE FROM user_miners WHERE id = ?");
        $stmt->execute([$userMinerId]);
        setFlash('success', 'User miner record deleted successfully.');
        header('Location: ' . SITE_URL . '/bitportal/user-miners.php');
        exit;
    }
}

// Filtering and Searching
$filterUserId = (int)($_GET['user_id'] ?? 0);
$search = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

$where = "WHERE 1=1";
$params = [];

if ($filterUserId > 0) {
    $where .= " AND um.user_id = ?";
    $params[] = $filterUserId;
}

if ($search !== '') {
    $where .= " AND (u.full_name LIKE ? OR u.phone LIKE ? OR u.user_id LIKE ? OR mp.name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Count total
$totalStmt = $db->prepare("
    SELECT COUNT(*) 
    FROM user_miners um
    JOIN users u ON um.user_id = u.id
    JOIN miner_plans mp ON um.plan_id = mp.id
    $where
");
$totalStmt->execute($params);
$total = $totalStmt->fetchColumn();

// Fetch miners
$minersStmt = $db->prepare("
    SELECT um.*, u.full_name as user_name, u.phone as user_phone, u.user_id as display_user_id,
           mp.name as plan_name, mp.vip_badge, mp.daily_profit_usd, mp.duration_days, mp.cost_usd
    FROM user_miners um
    JOIN users u ON um.user_id = u.id
    JOIN miner_plans mp ON um.plan_id = mp.id
    $where
    ORDER BY um.activated_at DESC
    LIMIT $perPage OFFSET $offset
");
$minersStmt->execute($params);
$miners = $minersStmt->fetchAll();

// Get list of all active users for the Assign select dropdown
$allUsers = $db->query("SELECT id, full_name, user_id FROM users WHERE status='active' ORDER BY full_name ASC")->fetchAll();

$pageTitle = 'User Miners';
$currentAdminPage = 'user-miners';
include __DIR__ . '/includes/header.php';
?>

<?= showFlash() ?>
<?php if ($error): ?>
<div class="bg-red-100 border border-red-300 text-red-700 px-4 py-3 rounded-xl mb-4 text-sm"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<!-- Top controls -->
<div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-6">
  
  <!-- Filter & Search Card -->
  <div class="bg-white rounded-2xl shadow-sm p-6 xl:col-span-2">
    <h3 class="font-bold text-gray-900 mb-4 flex items-center gap-2">🔍 Filter &amp; Search Miners</h3>
    <form method="GET" class="space-y-4">
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
          <label class="form-label">Search Users/Miners</label>
          <div class="relative">
            <input type="text" name="q" value="<?= clean($search) ?>" placeholder="Name, phone, UID, or plan name..." class="form-input pl-10">
            <svg class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
          </div>
        </div>
        <div>
          <label class="form-label">Filter by User</label>
          <select name="user_id" class="form-select">
            <option value="">-- All Users --</option>
            <?php foreach ($allUsers as $au): ?>
            <option value="<?= $au['id'] ?>" <?= $filterUserId === (int)$au['id'] ? 'selected' : '' ?>><?= clean($au['full_name']) ?> (<?= $au['user_id'] ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="flex justify-end gap-2">
        <?php if ($filterUserId || $search): ?>
        <a href="<?= SITE_URL ?>/bitportal/user-miners.php" class="btn-outline" style="width:auto;padding:10px 20px;font-size:13px">Reset</a>
        <?php endif; ?>
        <button type="submit" class="btn-primary" style="width:auto;padding:10px 24px;font-size:13px">Apply Filters</button>
      </div>
    </form>
  </div>

  <!-- Assign Miner Card -->
  <div class="bg-white rounded-2xl shadow-sm p-6">
    <h3 class="font-bold text-gray-900 mb-4 flex items-center gap-2">⚡ Assign Miner Plan</h3>
    <form method="POST" action="">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="assign_miner">
      
      <div class="form-group mb-3">
        <label class="form-label">Select User</label>
        <select name="user_id" class="form-select" required>
          <option value="">-- Select User --</option>
          <?php foreach ($allUsers as $au): ?>
          <option value="<?= $au['id'] ?>" <?= $filterUserId === (int)$au['id'] ? 'selected' : '' ?>><?= clean($au['full_name']) ?> (<?= $au['user_id'] ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group mb-4">
        <label class="form-label">Select Miner Plan</label>
        <select name="plan_id" class="form-select" required>
          <option value="">-- Select Plan --</option>
          <?php foreach ($plans as $p): ?>
          <option value="<?= $p['id'] ?>"><?= clean($p['name']) ?> (VIP <?= $p['vip_badge'] ?>) - $<?= number_format($p['cost_usd'], 2) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <button type="submit" class="btn-primary w-full" style="padding:10px;font-size:13px">Assign Plan to User</button>
    </form>
  </div>

</div>

<!-- Table List -->
<div class="bg-white rounded-2xl shadow-sm overflow-hidden">
  <div class="px-6 py-4 border-b flex items-center justify-between">
    <h2 class="font-bold text-gray-900">User Miners List (<?= $total ?>)</h2>
  </div>
  <div class="overflow-x-auto">
    <table class="admin-table">
      <thead>
        <tr>
          <th>User</th>
          <th>Miner Plan</th>
          <th>Cost</th>
          <th>Progress (Days)</th>
          <th>Total Earned</th>
          <th>Activated At</th>
          <th>Next Earning</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($miners as $m):
          $vip = getVipBadge($m['vip_badge']);
          $progressPercent = ($m['duration_days'] > 0) ? min(100, round(($m['days_completed'] / $m['duration_days']) * 100)) : 0;
          $earnedSoFar = (float)$m['days_completed'] * (float)$m['daily_profit_usd'];
        ?>
        <tr>
          <td>
            <div>
              <p class="font-semibold text-sm"><?= clean($m['user_name']) ?></p>
              <p class="text-xs text-gray-400 font-mono"><?= $m['display_user_id'] ?> | <?= clean($m['user_phone']) ?></p>
            </div>
          </td>
          <td>
            <div class="flex items-center gap-2">
              <span class="vip-badge vip-<?= $m['vip_badge'] ?> text-[10px] py-0.5 px-2">VIP <?= $m['vip_badge'] ?></span>
              <span class="font-bold text-sm text-slate-800"><?= clean($m['plan_name']) ?></span>
            </div>
          </td>
          <td class="font-mono text-sm font-semibold"><?= formatUsd($m['cost_usd']) ?></td>
          <td>
            <div class="w-32">
              <div class="flex justify-between text-[10px] text-gray-400 font-bold mb-0.5">
                <span><?= $m['days_completed'] ?> / <?= $m['duration_days'] ?> Days</span>
                <span><?= $progressPercent ?>%</span>
              </div>
              <div class="progress-bar" style="height: 5px;">
                <div class="progress-fill" style="width: <?= $progressPercent ?>%; height: 5px;"></div>
              </div>
            </div>
          </td>
          <td class="font-bold text-green-600 font-mono"><?= formatUsd($earnedSoFar) ?></td>
          <td class="text-xs text-gray-500"><?= date('Y-m-d H:i', strtotime($m['activated_at'])) ?></td>
          <td class="text-xs text-gray-500">
            <?= $m['next_earning_at'] ? date('Y-m-d H:i', strtotime($m['next_earning_at'])) : '<span class="text-gray-400">N/A</span>' ?>
          </td>
          <td>
            <span class="badge-<?= $m['status'] === 'active' ? 'completed' : ($m['status'] === 'completed' ? 'info' : 'rejected') ?>">
              <?= ucfirst($m['status']) ?>
            </span>
          </td>
          <td>
            <div class="flex gap-2">
              <button onclick="openStatusModal(<?= $m['id'] ?>, '<?= $m['status'] ?>')" class="px-2.5 py-1 bg-blue-50 text-blue-600 border border-blue-200 rounded-lg text-xs font-bold hover:bg-blue-100">Status</button>
              <form method="POST" action="" class="inline" onsubmit="return confirm('Are you sure you want to delete this user miner record? This does not refund user balance.');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete_miner">
                <input type="hidden" name="user_miner_id" value="<?= $m['id'] ?>">
                <button type="submit" class="px-2.5 py-1 bg-red-50 text-red-600 border border-red-200 rounded-lg text-xs font-bold hover:bg-red-100">Delete</button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($miners)): ?>
        <tr><td colspan="9" class="text-center py-8 text-gray-400">No miners found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <div class="px-6 py-4"><?= paginate($total, $perPage, $page, '?user_id=' . $filterUserId . '&q=' . urlencode($search)) ?></div>
</div>

<!-- Edit Status Modal -->
<div id="statusModal" class="modal-overlay hidden" onclick="if(event.target===this)closeStatusModal()">
  <div class="modal-box max-w-sm">
    <div class="flex justify-between items-center mb-4">
      <h3 class="font-bold text-gray-900">Modify Miner Status</h3>
      <button onclick="closeStatusModal()" class="text-gray-400">✕</button>
    </div>
    <form method="POST" action="">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_status">
      <input type="hidden" name="user_miner_id" id="statusMinerId">
      
      <div class="form-group mb-4">
        <label class="form-label">Miner Status</label>
        <select name="status" id="statusSelect" class="form-select">
          <option value="active">Active</option>
          <option value="completed">Completed</option>
          <option value="expired">Expired</option>
        </select>
      </div>

      <div class="flex gap-2">
        <button type="button" onclick="closeStatusModal()" class="btn-outline py-2" style="font-size:13px">Cancel</button>
        <button type="submit" class="btn-primary py-2" style="font-size:13px">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<script>
function openStatusModal(id, currentStatus) {
  document.getElementById('statusMinerId').value = id;
  document.getElementById('statusSelect').value = currentStatus;
  document.getElementById('statusModal').classList.remove('hidden');
}
function closeStatusModal() {
  document.getElementById('statusModal').classList.add('hidden');
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
