<?php
require_once __DIR__ . '/../config/config.php';
requireModerator();

$mod = getCurrentModerator();
$db  = getDB();
$modId = $mod['id'];
$search = trim($_GET['q'] ?? '');
$page = max(1,(int)($_GET['page']??1));
$perPage = 25;
$offset = ($page-1)*$perPage;

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $userId = (int)($_POST['user_id'] ?? 0);

    // Verify user belongs to this moderator
    $stmt = $db->prepare("SELECT id FROM users WHERE id=? AND moderator_id=?");
    $stmt->execute([$userId, $modId]);
    if ($stmt->fetch()) {
        if ($action === 'credit') {
            $amount = (float)($_POST['amount'] ?? 0);
            $note   = $_POST['note'] ?? 'Moderator credit';
            if ($amount > 0) {
                $rate = (float)getSetting('usd_to_ghs_rate', 15);
                $amountGhs = round($amount * $rate, 2);
                $db->prepare("UPDATE users SET balance=balance+? WHERE id=?")->execute([$amount,$userId]);
                $db->prepare("INSERT INTO transactions (user_id,type,amount_ghs,amount_usd,currency,status,note) VALUES (?,'deposit',?,?, 'USD','completed',?)")->execute([$userId,$amountGhs,$amount,$note]);
                setFlash('success','Balance credited: '.formatUsd($amount));
            }
        } elseif ($action === 'debit') {
            $amount = (float)($_POST['amount'] ?? 0);
            $note   = $_POST['note'] ?? 'Moderator debit';
            if ($amount > 0) {
                $rate = (float)getSetting('usd_to_ghs_rate', 15);
                $amountGhs = round($amount * $rate, 2);
                $db->prepare("UPDATE users SET balance=balance-? WHERE id=? AND balance>=?")->execute([$amount,$userId,$amount]);
                $db->prepare("INSERT INTO transactions (user_id,type,amount_ghs,amount_usd,currency,status,note) VALUES (?,'withdrawal',?,?, 'USD','completed',?)")->execute([$userId,$amountGhs,$amount,$note]);
                setFlash('success','Balance debited: '.formatUsd($amount));
            }
        }
    }
    header('Location: '.$_SERVER['REQUEST_URI']);
    exit;
}

$where = "WHERE u.moderator_id = ?";
$params = [$modId];
if ($search) { $where .= " AND (u.full_name LIKE ? OR u.user_id LIKE ? OR u.phone LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }

$total = $db->prepare("SELECT COUNT(*) FROM users u $where"); $total->execute($params); $total = $total->fetchColumn();
$users = $db->prepare("SELECT u.*, (SELECT COUNT(*) FROM user_miners um WHERE um.user_id=u.id AND um.status='active') as active_miners FROM users u $where ORDER BY u.created_at DESC LIMIT $perPage OFFSET $offset");
$users->execute($params);
$users = $users->fetchAll();

$pageTitle = 'My Users';
$currentModPage = 'users';
include __DIR__ . '/includes/header.php';
?>

<?= showFlash() ?>

<div class="flex gap-3 mb-4">
  <form method="GET" class="flex gap-2 flex-1">
    <div class="relative flex-1">
      <input type="text" name="q" value="<?= clean($search) ?>" placeholder="Search by name, ID, or phone..." class="form-input pl-10">
      <svg class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
    </div>
    <button type="submit" class="btn-primary" style="width:auto;padding:10px 20px;font-size:13px">Search</button>
  </form>
</div>

<div class="bg-white rounded-2xl shadow-sm overflow-hidden">
  <div class="px-6 py-4 border-b">
    <h2 class="font-bold text-gray-900">Users Under Code: <span class="text-green-600"><?= $mod['referral_code'] ?></span> (<?= $total ?>)</h2>
  </div>
  <div class="overflow-x-auto">
    <table class="admin-table">
      <thead><tr><th>User</th><th>User ID</th><th>VIP</th><th>Balance</th><th>Active Miners</th><th>Joined</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($users as $u): $vip = getVipBadge($u['vip_level']); ?>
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
          <td class="font-mono text-sm font-bold text-green-700"><?= $u['user_id'] ?></td>
          <td><span class="vip-badge vip-<?= $u['vip_level'] ?>"><?= $vip['label'] ?></span></td>
          <td class="font-bold"><?= formatUsd($u['balance']) ?></td>
          <td class="text-center"><span class="<?= $u['active_miners']>0?'text-green-600 font-bold':'text-gray-400' ?>"><?= $u['active_miners'] ?></span></td>
          <td class="text-xs text-gray-500"><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
          <td>
            <button onclick="openManageModal(<?= $u['id'] ?>, '<?= clean($u['full_name']) ?>')" class="px-3 py-1 bg-blue-100 text-blue-700 rounded-lg text-xs font-semibold hover:bg-blue-200">Manage</button>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($users)): ?><tr><td colspan="7" class="text-center py-8 text-gray-400">No users found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <div class="px-6 py-4"><?= paginate($total, $perPage, $page, '?q='.urlencode($search)) ?></div>
</div>

<!-- Manage Modal -->
<div id="manageModal" class="modal-overlay hidden" onclick="if(event.target===this)this.classList.add('hidden')">
  <div class="modal-box max-w-sm">
    <div class="flex justify-between mb-4">
      <h3 class="font-bold">Manage: <span id="manageUserName"></span></h3>
      <button onclick="document.getElementById('manageModal').classList.add('hidden')">✕</button>
    </div>
    <!-- Credit -->
    <div class="mb-4">
      <p class="font-semibold text-sm mb-2 text-green-700">Credit Balance</p>
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="credit">
        <input type="hidden" name="user_id" id="creditUserId">
        <div class="flex gap-2">
          <input type="number" name="amount" class="form-input" placeholder="Amount USD" step="0.01" min="1" required>
          <input type="text" name="note" class="form-input" placeholder="Note" value="Moderator credit">
          <button type="submit" class="px-3 py-2 bg-green-600 text-white rounded-xl text-sm font-semibold">+</button>
        </div>
      </form>
    </div>
    <!-- Debit -->
    <div>
      <p class="font-semibold text-sm mb-2 text-red-600">Debit Balance</p>
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="debit">
        <input type="hidden" name="user_id" id="debitUserId">
        <div class="flex gap-2">
          <input type="number" name="amount" class="form-input" placeholder="Amount USD" step="0.01" min="1" required>
          <input type="text" name="note" class="form-input" placeholder="Note" value="Moderator debit">
          <button type="submit" class="px-3 py-2 bg-red-600 text-white rounded-xl text-sm font-semibold">-</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function openManageModal(id, name) {
  document.getElementById('manageUserName').textContent = name;
  document.getElementById('creditUserId').value = id;
  document.getElementById('debitUserId').value = id;
  document.getElementById('manageModal').classList.remove('hidden');
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
