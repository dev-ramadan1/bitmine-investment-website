<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$db = getDB();
$status = $_GET['status'] ?? 'all';
$view   = (int)($_GET['view'] ?? 0);
$page   = max(1,(int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page-1)*$perPage;

// Handle approve/reject
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $txId   = (int)($_POST['tx_id'] ?? 0);
    $note   = trim($_POST['note'] ?? '');

    $tx = $db->prepare("SELECT * FROM transactions WHERE id = ? AND type = 'deposit'")->execute([$txId]) ? $db->prepare("SELECT * FROM transactions WHERE id = ?")->execute([$txId]) : null;
    $stmt = $db->prepare("SELECT * FROM transactions WHERE id = ?");
    $stmt->execute([$txId]);
    $tx = $stmt->fetch();

    if ($tx && $tx['status'] === 'pending') {
        if ($action === 'approve') {
            // Credit user balance (in USD)
            $db->prepare("UPDATE users SET balance = balance + ? WHERE id = ?")->execute([$tx['amount_usd'], $tx['user_id']]);
            $db->prepare("UPDATE transactions SET status='completed', processed_by=?, processed_by_type='admin', processed_at=NOW(), note=? WHERE id=?")
               ->execute([$_SESSION['user_id'], $note, $txId]);
            setFlash('success', 'Deposit approved and user balance credited.');
        } elseif ($action === 'reject') {
            $db->prepare("UPDATE transactions SET status='rejected', processed_by=?, processed_by_type='admin', processed_at=NOW(), note=? WHERE id=?")
               ->execute([$_SESSION['user_id'], $note, $txId]);
            setFlash('error', 'Deposit rejected.');
        }
    }
    header('Location: ' . SITE_URL . '/bitportal/deposits.php');
    exit;
}

// Build query
$where = "WHERE t.type = 'deposit'";
$params = [];
if ($status !== 'all') { $where .= " AND t.status = ?"; $params[] = $status; }

$total = $db->prepare("SELECT COUNT(*) FROM transactions t $where");
$total->execute($params);
$total = $total->fetchColumn();

$txs = $db->prepare("SELECT t.*, u.full_name, u.user_id as uid, u.phone FROM transactions t JOIN users u ON t.user_id=u.id $where ORDER BY t.created_at DESC LIMIT $perPage OFFSET $offset");
$txs->execute($params);
$txs = $txs->fetchAll();

// Single view
$viewTx = null;
if ($view) {
    $stmt = $db->prepare("SELECT t.*, u.full_name, u.user_id as uid, u.phone FROM transactions t JOIN users u ON t.user_id=u.id WHERE t.id=?");
    $stmt->execute([$view]);
    $viewTx = $stmt->fetch();
}

$pageTitle = 'Deposits';
$currentAdminPage = 'deposits';
include __DIR__ . '/includes/header.php';
?>

<!-- View Modal -->
<?php if ($viewTx): ?>
<div class="modal-overlay" onclick="if(event.target===this)window.location='<?= SITE_URL ?>/bitportal/deposits.php'">
  <div class="modal-box max-w-lg">
    <div class="flex items-center justify-between mb-4">
      <h3 class="text-lg font-bold">Deposit Review</h3>
      <a href="<?= SITE_URL ?>/bitportal/deposits.php" class="text-gray-400 hover:text-gray-600">✕</a>
    </div>
    <div class="space-y-2 text-sm mb-4">
      <div class="flex justify-between py-1 border-b"><span class="text-gray-500">User</span><span class="font-semibold"><?= clean($viewTx['full_name']) ?> (<?= $viewTx['uid'] ?>)</span></div>
      <div class="flex justify-between py-1 border-b"><span class="text-gray-500">Amount</span><span class="font-bold text-green-600"><?= formatUsd($viewTx['amount_usd']) ?></span></div>
      <?php if ($viewTx['method'] === 'momo'): ?>
      <div class="flex justify-between py-1 border-b"><span class="text-gray-500">GHS Value</span><span class="font-semibold"><?= formatGhs($viewTx['amount_ghs']) ?></span></div>
      <?php endif; ?>
      <div class="flex justify-between py-1 border-b"><span class="text-gray-500">Method</span><span><?= strtoupper($viewTx['method']) ?></span></div>
      <?php if ($viewTx['txid']): ?><div class="flex justify-between py-1 border-b"><span class="text-gray-500">TXID</span><span class="font-mono text-xs break-all"><?= clean($viewTx['txid']) ?></span></div><?php endif; ?>
      <div class="flex justify-between py-1 border-b"><span class="text-gray-500">Date</span><span><?= date('M d, Y H:i A', strtotime($viewTx['created_at'])) ?></span></div>
      <div class="flex justify-between py-1"><span class="text-gray-500">Status</span><span class="badge-<?= $viewTx['status'] ?>"><?= ucfirst($viewTx['status']) ?></span></div>
    </div>
    <?php if ($viewTx['screenshot']): ?>
    <div class="mb-4">
      <p class="text-sm font-semibold text-gray-700 mb-2">Transaction Screenshot</p>
      <img src="<?= SITE_URL ?>/assets/uploads/<?= $viewTx['screenshot'] ?>" class="max-w-full rounded-xl border border-gray-200" style="max-height:300px;object-fit:contain">
    </div>
    <?php endif; ?>
    <?php if ($viewTx['status'] === 'pending'): ?>
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="tx_id" value="<?= $viewTx['id'] ?>">
      <div class="form-group">
        <label class="form-label">Note (optional)</label>
        <input type="text" name="note" class="form-input" placeholder="Add a note...">
      </div>
      <div class="flex gap-3">
        <button type="submit" name="action" value="reject" class="flex-1 py-3 rounded-xl bg-red-100 text-red-700 font-semibold text-sm hover:bg-red-200">Reject</button>
        <button type="submit" name="action" value="approve" class="flex-1 py-3 rounded-xl bg-green-600 text-white font-semibold text-sm hover:bg-green-700">✓ Approve & Credit</button>
      </div>
    </form>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<!-- Filters -->
<div class="flex gap-2 mb-4 flex-wrap">
  <?php foreach (['all'=>'All','pending'=>'Pending','completed'=>'Completed','rejected'=>'Rejected'] as $k=>$v): ?>
  <a href="?status=<?= $k ?>" class="px-4 py-2 rounded-xl text-sm font-semibold <?= $status===$k ? 'bg-green-600 text-white' : 'bg-white text-gray-600 border border-gray-200' ?>"><?= $v ?></a>
  <?php endforeach; ?>
</div>

<div class="bg-white rounded-2xl shadow-sm overflow-hidden">
  <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
    <h2 class="font-bold text-gray-900">Deposits (<?= $total ?>)</h2>
  </div>
  <div class="overflow-x-auto">
    <table class="admin-table">
      <thead><tr>
        <th>User</th><th>Amount</th><th>Method</th><th>TXID</th><th>Status</th><th>Date</th><th>Action</th>
      </tr></thead>
      <tbody>
        <?php foreach ($txs as $tx): ?>
        <tr>
          <td>
            <div class="flex items-center gap-2">
              <div class="avatar w-8 h-8 text-xs"><?= strtoupper(substr($tx['full_name'],0,1)) ?></div>
              <div>
                <p class="font-semibold text-sm"><?= clean($tx['full_name']) ?></p>
                <p class="text-xs text-gray-400"><?= $tx['uid'] ?></p>
              </div>
            </div>
          </td>
          <td class="font-bold text-green-600"><?= formatUsd($tx['amount_usd']) ?></td>
          <td><span class="px-2 py-1 rounded-lg text-xs font-semibold <?= $tx['method']==='usdt'?'bg-green-100 text-green-700':'bg-yellow-100 text-yellow-700' ?>"><?= strtoupper($tx['method'] ?? 'N/A') ?></span></td>
          <td class="font-mono text-xs text-gray-400"><?= $tx['txid'] ? substr($tx['txid'],0,12).'...' : 'N/A' ?></td>
          <td><span class="badge-<?= $tx['status'] ?>"><?= ucfirst($tx['status']) ?></span></td>
          <td class="text-xs text-gray-500"><?= date('M d, Y', strtotime($tx['created_at'])) ?></td>
          <td>
            <a href="?view=<?= $tx['id'] ?>&status=<?= $status ?>" class="text-xs text-blue-600 font-semibold hover:underline">View</a>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($txs)): ?>
        <tr><td colspan="7" class="text-center py-8 text-gray-400">No deposits found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <div class="px-6 py-4">
    <?= paginate($total, $perPage, $page, '?status='.$status) ?>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
