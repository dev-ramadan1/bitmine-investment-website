<?php
require_once __DIR__ . '/../config/config.php';
requireModerator();

$mod = getCurrentModerator();
$db  = getDB();
$modId = $mod['id'];
$status = $_GET['status'] ?? 'pending';
$view = (int)($_GET['view'] ?? 0);
$page = max(1,(int)($_GET['page']??1));
$perPage = 20;
$offset = ($page-1)*$perPage;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $txId   = (int)($_POST['tx_id'] ?? 0);
    $note   = trim($_POST['note'] ?? '');

    // Verify deposit belongs to moderator's user
    $stmt = $db->prepare("SELECT t.* FROM transactions t JOIN users u ON t.user_id=u.id WHERE t.id=? AND u.moderator_id=? AND t.type='deposit'");
    $stmt->execute([$txId, $modId]);
    $tx = $stmt->fetch();

    if ($tx && $tx['status'] === 'pending') {
        if ($action === 'approve') {
            $db->prepare("UPDATE users SET balance=balance+? WHERE id=?")->execute([$tx['amount_usd'],$tx['user_id']]);
            $db->prepare("UPDATE transactions SET status='completed',processed_by=?,processed_by_type='moderator',processed_at=NOW(),note=? WHERE id=?")
               ->execute([$modId,$note,$txId]);
            setFlash('success','Deposit approved!');
        } elseif ($action === 'reject') {
            $db->prepare("UPDATE transactions SET status='rejected',processed_by=?,processed_by_type='moderator',processed_at=NOW(),note=? WHERE id=?")
               ->execute([$modId,$note,$txId]);
            setFlash('error','Deposit rejected.');
        }
    }
    header('Location: '.$_SERVER['HTTP_REFERER'] ?? SITE_URL.'/moderator/deposits.php');
    exit;
}

$where = "WHERE u.moderator_id=? AND t.type='deposit'";
$params = [$modId];
if ($status !== 'all') { $where .= " AND t.status=?"; $params[] = $status; }

$total = $db->prepare("SELECT COUNT(*) FROM transactions t JOIN users u ON t.user_id=u.id $where"); $total->execute($params); $total = $total->fetchColumn();
$txs = $db->prepare("SELECT t.*, u.full_name, u.user_id as uid FROM transactions t JOIN users u ON t.user_id=u.id $where ORDER BY t.created_at DESC LIMIT $perPage OFFSET $offset");
$txs->execute($params);
$txs = $txs->fetchAll();

$viewTx = null;
if ($view) {
    $stmt = $db->prepare("SELECT t.*, u.full_name, u.user_id as uid FROM transactions t JOIN users u ON t.user_id=u.id WHERE t.id=? AND u.moderator_id=?");
    $stmt->execute([$view,$modId]);
    $viewTx = $stmt->fetch();
}

$pageTitle = 'Deposits';
$currentModPage = 'deposits';
include __DIR__ . '/includes/header.php';
?>

<?= showFlash() ?>

<?php if ($viewTx): ?>
<div class="modal-overlay" onclick="window.location='<?= SITE_URL ?>/moderator/deposits.php'">
  <div class="modal-box max-w-lg">
    <div class="flex justify-between mb-4"><h3 class="font-bold">Deposit Review</h3><a href="<?= SITE_URL ?>/moderator/deposits.php">✕</a></div>
    <div class="space-y-2 text-sm mb-4">
      <div class="flex justify-between py-1 border-b"><span class="text-gray-500">User</span><span><?= clean($viewTx['full_name']) ?> (<?= $viewTx['uid'] ?>)</span></div>
      <div class="flex justify-between py-1 border-b"><span class="text-gray-500">Amount</span><span class="font-bold text-green-600"><?= formatUsd($viewTx['amount_usd']) ?></span></div>
      <?php if ($viewTx['method'] === 'momo'): ?>
      <div class="flex justify-between py-1 border-b"><span class="text-gray-500">GHS Value</span><span><?= formatGhs($viewTx['amount_ghs']) ?></span></div>
      <?php endif; ?>
      <div class="flex justify-between py-1 border-b"><span class="text-gray-500">Method</span><span><?= strtoupper($viewTx['method']??'') ?></span></div>
      <?php if($viewTx['txid']): ?><div class="flex justify-between py-1 border-b"><span class="text-gray-500">TXID</span><span class="font-mono text-xs break-all"><?= clean($viewTx['txid']) ?></span></div><?php endif; ?>
      <div class="flex justify-between py-1"><span class="text-gray-500">Status</span><span class="badge-<?= $viewTx['status'] ?>"><?= ucfirst($viewTx['status']) ?></span></div>
    </div>
    <?php if ($viewTx['screenshot']): ?>
    <img src="<?= SITE_URL ?>/assets/uploads/<?= $viewTx['screenshot'] ?>" class="max-w-full rounded-xl border max-h-60 object-contain mb-4">
    <?php endif; ?>
    <?php if ($viewTx['status'] === 'pending'): ?>
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="tx_id" value="<?= $viewTx['id'] ?>">
      <div class="form-group"><label class="form-label">Note</label><input type="text" name="note" class="form-input" placeholder="Optional note"></div>
      <div class="flex gap-3">
        <button name="action" value="reject" class="flex-1 py-3 rounded-xl bg-red-100 text-red-700 font-semibold text-sm">Reject</button>
        <button name="action" value="approve" class="flex-1 py-3 rounded-xl bg-green-600 text-white font-semibold text-sm">✓ Approve</button>
      </div>
    </form>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<div class="flex gap-2 mb-4 flex-wrap">
  <?php foreach (['pending'=>'Pending','completed'=>'Completed','rejected'=>'Rejected','all'=>'All'] as $k=>$v): ?>
  <a href="?status=<?= $k ?>" class="px-4 py-2 rounded-xl text-sm font-semibold <?= $status===$k?'bg-green-600 text-white':'bg-white text-gray-600 border border-gray-200' ?>"><?= $v ?></a>
  <?php endforeach; ?>
</div>

<div class="bg-white rounded-2xl shadow-sm overflow-hidden">
  <div class="px-6 py-4 border-b"><h2 class="font-bold">Deposits (<?= $total ?>)</h2></div>
  <div class="overflow-x-auto">
    <table class="admin-table">
      <thead><tr><th>User</th><th>Amount</th><th>Method</th><th>Status</th><th>Date</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach ($txs as $tx): ?>
        <tr>
          <td><p class="font-semibold text-sm"><?= clean($tx['full_name']) ?></p><p class="text-xs text-gray-400"><?= $tx['uid'] ?></p></td>
          <td class="font-bold text-green-600"><?= formatUsd($tx['amount_usd']) ?></td>
          <td><span class="text-xs font-semibold"><?= strtoupper($tx['method']??'') ?></span></td>
          <td><span class="badge-<?= $tx['status'] ?>"><?= ucfirst($tx['status']) ?></span></td>
          <td class="text-xs text-gray-500"><?= date('M d, Y', strtotime($tx['created_at'])) ?></td>
          <td><a href="?view=<?= $tx['id'] ?>&status=<?= $status ?>" class="text-xs text-blue-600 font-semibold">View</a></td>
        </tr>
        <?php endforeach; ?>
        <?php if(empty($txs)): ?><tr><td colspan="6" class="text-center py-8 text-gray-400">No deposits found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <div class="px-6 py-4"><?= paginate($total, $perPage, $page, '?status='.$status) ?></div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
