<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$db = getDB();
$search = trim($_GET['q'] ?? '');
$page   = max(1,(int)($_GET['page'] ?? 1));
$perPage = 25;
$offset = ($page-1)*$perPage;
$error = ''; $success = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $userId = (int)($_POST['user_id'] ?? 0);

    if ($action === 'suspend') {
        $db->prepare("UPDATE users SET status='suspended' WHERE id=?")->execute([$userId]);
        setFlash('success', 'User suspended.');
    } elseif ($action === 'activate') {
        $db->prepare("UPDATE users SET status='active' WHERE id=?")->execute([$userId]);
        setFlash('success', 'User activated.');
    } elseif ($action === 'credit') {
        $amount = (float)($_POST['credit_amount'] ?? 0);
        $note   = trim($_POST['note'] ?? 'Admin credit');
        if ($amount > 0) {
            $rate = (float)getSetting('usd_to_ghs_rate', 15);
            $amountGhs = round($amount * $rate, 2);
            $db->prepare("UPDATE users SET balance=balance+? WHERE id=?")->execute([$amount,$userId]);
            $db->prepare("INSERT INTO transactions (user_id,type,amount_ghs,amount_usd,currency,status,note) VALUES (?,'deposit',?,?, 'USD','completed',?)")
               ->execute([$userId,$amountGhs,$amount,$note]);
            setFlash('success', 'User balance credited: ' . formatUsd($amount));
        }
    } elseif ($action === 'debit') {
        $amount = (float)($_POST['debit_amount'] ?? 0);
        $note   = trim($_POST['note'] ?? 'Admin debit');
        $stmt = $db->prepare("SELECT balance FROM users WHERE id=?");
        $stmt->execute([$userId]);
        $usr = $stmt->fetch();
        if ($amount > 0 && $usr['balance'] >= $amount) {
            $rate = (float)getSetting('usd_to_ghs_rate', 15);
            $amountGhs = round($amount * $rate, 2);
            $db->prepare("UPDATE users SET balance=balance-? WHERE id=?")->execute([$amount,$userId]);
            $db->prepare("INSERT INTO transactions (user_id,type,amount_ghs,amount_usd,currency,status,note) VALUES (?,'withdrawal',?,?, 'USD','completed',?)")
               ->execute([$userId,$amountGhs,$amount,$note]);
            setFlash('success', 'User balance debited: ' . formatUsd($amount));
        }
    }
    header('Location: ' . SITE_URL . '/bitportal/users.php');
    exit;
}

$where = "WHERE 1=1";
$params = [];
if ($search) {
    $where .= " AND (u.full_name LIKE ? OR u.phone LIKE ? OR u.user_id LIKE ?)";
    $params = ["%$search%", "%$search%", "%$search%"];
}

$total = $db->prepare("SELECT COUNT(*) FROM users u $where");
$total->execute($params);
$total = $total->fetchColumn();

$users = $db->prepare("
    SELECT u.*, m.full_name as mod_name, m.referral_code as mod_code,
           (SELECT COUNT(*) FROM user_miners um WHERE um.user_id=u.id AND um.status='active') as active_miners
    FROM users u
    LEFT JOIN moderators m ON u.moderator_id = m.id
    $where ORDER BY u.created_at DESC LIMIT $perPage OFFSET $offset
");
$users->execute($params);
$users = $users->fetchAll();

$pageTitle = 'Users';
$currentAdminPage = 'users';
include __DIR__ . '/includes/header.php';
?>

<?= showFlash() ?>

<!-- Search Bar -->
<div class="flex gap-3 mb-4">
  <form method="GET" class="flex gap-2 flex-1">
    <div class="relative flex-1">
      <input type="text" name="q" value="<?= clean($search) ?>" placeholder="Search by name, phone, or user ID..." class="form-input pl-10">
      <svg class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
    </div>
    <button type="submit" class="btn-primary" style="width:auto;padding:10px 20px;font-size:13px">Search</button>
  </form>
</div>

<div class="bg-white rounded-2xl shadow-sm overflow-hidden">
  <div class="px-6 py-4 border-b flex items-center justify-between">
    <h2 class="font-bold text-gray-900">Users (<?= $total ?>)</h2>
  </div>
  <div class="overflow-x-auto">
    <table class="admin-table">
      <thead><tr><th>User</th><th>User ID</th><th>VIP</th><th>Balance</th><th>Total Earned</th><th>Miners</th><th>Moderator</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($users as $u):
          $vip = getVipBadge($u['vip_level']);
        ?>
        <tr>
          <td>
            <div class="flex items-center gap-2">
              <div class="avatar w-8 h-8 text-xs"><?= strtoupper(substr($u['full_name'],0,1)) ?></div>
              <div>
                <p class="font-semibold text-sm"><?= clean($u['full_name']) ?></p>
                <p class="text-xs text-gray-400"><?= clean($u['phone']) ?></p>
              </div>
            </div>
          </td>
          <td class="font-mono text-sm font-semibold text-green-700"><?= $u['user_id'] ?></td>
          <td><span class="vip-badge vip-<?= $u['vip_level'] ?>"><?= $vip['label'] ?></span></td>
          <td class="font-bold"><?= formatUsd($u['balance']) ?></td>
          <td><?= formatUsd($u['total_earnings']) ?></td>
          <td class="text-center"><span class="<?= $u['active_miners']>0?'text-green-600 font-bold':'text-gray-400' ?>"><?= $u['active_miners'] ?></span></td>
          <td class="text-xs"><?= $u['mod_name'] ? clean($u['mod_name']).' ('.$u['mod_code'].')' : '<span class="text-gray-400">None</span>' ?></td>
          <td><span class="badge-<?= $u['status']==='active'?'completed':'rejected' ?>"><?= ucfirst($u['status']) ?></span></td>
          <td class="text-xs text-gray-500"><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
          <td>
            <div class="flex gap-1">
              <button onclick="openUserModal(<?= $u['id'] ?>, '<?= clean($u['full_name']) ?>', <?= $u['balance'] ?>, '<?= $u['status'] ?>')" class="px-2 py-1 bg-blue-100 text-blue-700 rounded-lg text-xs font-semibold hover:bg-blue-200">Manage</button>
              <a href="<?= SITE_URL ?>/bitportal/user-miners.php?user_id=<?= $u['id'] ?>" class="px-2 py-1 bg-green-100 text-green-700 rounded-lg text-xs font-semibold hover:bg-green-200">Miners</a>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($users)): ?><tr><td colspan="10" class="text-center py-8 text-gray-400">No users found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <div class="px-6 py-4"><?= paginate($total, $perPage, $page, '?q='.urlencode($search)) ?></div>
</div>

<!-- User Management Modal -->
<div id="userModal" class="modal-overlay hidden" onclick="if(event.target===this)closeUserModal()">
  <div class="modal-box max-w-md">
    <div class="flex justify-between items-center mb-4">
      <h3 class="font-bold text-gray-900">Manage User: <span id="modalUserName"></span></h3>
      <button onclick="closeUserModal()" class="text-gray-400">✕</button>
    </div>
    <input type="hidden" id="modalUserId">

    <!-- Tabs -->
    <div class="flex bg-gray-100 p-1 rounded-xl mb-4">
      <button onclick="switchTab('credit')" class="flex-1 py-1.5 text-xs font-semibold rounded-lg tab-btn active-tab" id="tab-credit">Credit Balance</button>
      <button onclick="switchTab('debit')" class="flex-1 py-1.5 text-xs font-semibold rounded-lg tab-btn" id="tab-debit">Debit Balance</button>
      <button onclick="switchTab('status')" class="flex-1 py-1.5 text-xs font-semibold rounded-lg tab-btn" id="tab-status">Status</button>
    </div>

    <!-- Credit Tab -->
    <div id="panel-credit">
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="credit">
        <input type="hidden" name="user_id" id="creditUserId">
        <div class="form-group">
          <label class="form-label">Amount (USD)</label>
          <input type="number" name="credit_amount" class="form-input" step="0.01" min="1" required>
        </div>
        <div class="form-group">
          <label class="form-label">Note</label>
          <input type="text" name="note" class="form-input" value="Admin credit">
        </div>
        <button type="submit" class="btn-primary" style="font-size:13px;padding:10px">Credit Balance</button>
      </form>
    </div>

    <!-- Debit Tab -->
    <div id="panel-debit" class="hidden">
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="debit">
        <input type="hidden" name="user_id" id="debitUserId">
        <div class="form-group">
          <label class="form-label">Amount (USD)</label>
          <input type="number" name="debit_amount" class="form-input" step="0.01" min="1" required>
        </div>
        <div class="form-group">
          <label class="form-label">Note</label>
          <input type="text" name="note" class="form-input" value="Admin debit">
        </div>
        <button type="submit" class="btn-primary" style="background:#dc2626;font-size:13px;padding:10px">Debit Balance</button>
      </form>
    </div>

    <!-- Status Tab -->
    <div id="panel-status" class="hidden">
      <form method="POST" id="statusForm">
        <?= csrf_field() ?>
        <input type="hidden" name="user_id" id="statusUserId">
        <input type="hidden" name="action" id="statusAction">
        <p class="text-sm text-gray-600 mb-4">Current status: <strong id="currentStatus"></strong></p>
        <div class="flex gap-3">
          <button type="button" onclick="setStatusAction('activate')" class="flex-1 py-3 rounded-xl bg-green-100 text-green-700 font-semibold text-sm">Activate</button>
          <button type="button" onclick="setStatusAction('suspend')" class="flex-1 py-3 rounded-xl bg-red-100 text-red-700 font-semibold text-sm">Suspend</button>
        </div>
      </form>
    </div>
  </div>
</div>

<style>
.tab-btn { color: #6b7280; cursor: pointer; }
.active-tab { background: white; color: #16a34a; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
</style>

<script>
function openUserModal(id, name, balance, status) {
  document.getElementById('modalUserName').textContent = name;
  document.getElementById('creditUserId').value = id;
  document.getElementById('debitUserId').value = id;
  document.getElementById('statusUserId').value = id;
  document.getElementById('currentStatus').textContent = status;
  document.getElementById('userModal').classList.remove('hidden');
  switchTab('credit');
}
function closeUserModal() { document.getElementById('userModal').classList.add('hidden'); }

function switchTab(tab) {
  ['credit','debit','status'].forEach(t => {
    document.getElementById('panel-'+t).classList.add('hidden');
    document.getElementById('tab-'+t).classList.remove('active-tab');
  });
  document.getElementById('panel-'+tab).classList.remove('hidden');
  document.getElementById('tab-'+tab).classList.add('active-tab');
}

function setStatusAction(action) {
  document.getElementById('statusAction').value = action;
  if (confirm('Are you sure you want to ' + action + ' this user?')) {
    document.getElementById('statusForm').submit();
  }
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
