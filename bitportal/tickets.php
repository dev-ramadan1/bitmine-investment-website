<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$db = getDB();
$search = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? 'open';
$page = max(1,(int)($_GET['page']??1));
$perPage = 20;
$offset = ($page-1)*$perPage;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action   = $_POST['action'] ?? '';
    $ticketId = (int)($_POST['ticket_id'] ?? 0);
    $message  = trim($_POST['message'] ?? '');
    $newStatus = $_POST['new_status'] ?? '';

    if ($action === 'reply' && !empty($message)) {
        $db->prepare("INSERT INTO ticket_replies (ticket_id, sender_type, sender_id, message) VALUES (?,?,?,?)")
           ->execute([$ticketId, 'admin', $_SESSION['user_id'], $message]);
        if ($newStatus) {
            $db->prepare("UPDATE support_tickets SET status=? WHERE id=?")->execute([$newStatus,$ticketId]);
        }
        setFlash('success', 'Reply sent.');
    }
    header('Location: ' . SITE_URL . '/bitportal/tickets.php?view=' . $ticketId);
    exit;
}

$where = "WHERE 1=1";
$params = [];
if ($status !== 'all') { $where .= " AND t.status=?"; $params[] = $status; }
if ($search) { $where .= " AND (t.subject LIKE ? OR t.ticket_id LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }

$total = $db->prepare("SELECT COUNT(*) FROM support_tickets t $where");
$total->execute($params);
$total = $total->fetchColumn();

$tickets = $db->prepare("SELECT t.*, u.full_name, u.user_id as uid FROM support_tickets t JOIN users u ON t.user_id=u.id $where ORDER BY t.created_at DESC LIMIT $perPage OFFSET $offset");
$tickets->execute($params);
$tickets = $tickets->fetchAll();

// View single ticket
$viewTicket = null;
$replies = [];
if (isset($_GET['view'])) {
    $stmt = $db->prepare("SELECT t.*, u.full_name, u.user_id as uid FROM support_tickets t JOIN users u ON t.user_id=u.id WHERE t.id=?");
    $stmt->execute([(int)$_GET['view']]);
    $viewTicket = $stmt->fetch();
    if ($viewTicket) {
        $replies = $db->prepare("SELECT * FROM ticket_replies WHERE ticket_id=? ORDER BY created_at ASC");
        $replies->execute([$viewTicket['id']]);
        $replies = $replies->fetchAll();
    }
}

$pageTitle = 'Support Tickets';
$currentAdminPage = 'tickets';
include __DIR__ . '/includes/header.php';
?>

<?= showFlash() ?>

<?php if ($viewTicket): ?>
<!-- Ticket Detail View -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
  <div class="lg:col-span-2">
    <div class="bg-white rounded-2xl shadow-sm p-6 mb-4">
      <div class="flex items-center justify-between mb-4">
        <div>
          <h2 class="font-bold text-gray-900 text-lg"><?= clean($viewTicket['subject']) ?></h2>
          <p class="text-xs text-gray-400"><?= $viewTicket['ticket_id'] ?> · <?= date('M d, Y H:i A', strtotime($viewTicket['created_at'])) ?></p>
        </div>
        <span class="badge-<?= $viewTicket['status'] === 'open' ? 'open' : ($viewTicket['status']==='in_progress'?'in-progress':'closed') ?>"><?= ucfirst(str_replace('_',' ',$viewTicket['status'])) ?></span>
      </div>
      <div class="bg-gray-50 rounded-xl p-4 mb-6">
        <p class="text-sm text-gray-700"><?= nl2br(clean($viewTicket['message'])) ?></p>
      </div>
      <!-- Replies -->
      <?php foreach ($replies as $r): ?>
      <div class="flex gap-3 mb-4 <?= $r['sender_type']==='user'?'':'flex-row-reverse' ?>">
        <div class="w-8 h-8 rounded-full <?= $r['sender_type']==='user'?'bg-gray-200':'bg-green-600' ?> flex items-center justify-center text-xs font-bold <?= $r['sender_type']!=='user'?'text-white':'' ?>">
          <?= $r['sender_type']==='user'?'U':'A' ?>
        </div>
        <div class="flex-1">
          <div class="<?= $r['sender_type']==='user'?'bg-gray-100':'bg-green-50 border border-green-200' ?> rounded-xl px-4 py-3 text-sm">
            <?= nl2br(clean($r['message'])) ?>
          </div>
          <p class="text-xs text-gray-400 mt-1 <?= $r['sender_type']!=='user'?'text-right':'' ?>"><?= date('M d, H:i A', strtotime($r['created_at'])) ?></p>
        </div>
      </div>
      <?php endforeach; ?>

      <!-- Reply Form -->
      <?php if ($viewTicket['status'] !== 'closed'): ?>
      <form method="POST" class="mt-4">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="reply">
        <input type="hidden" name="ticket_id" value="<?= $viewTicket['id'] ?>">
        <textarea name="message" class="form-input mb-3" rows="3" placeholder="Type your reply..." required></textarea>
        <div class="flex gap-3">
          <select name="new_status" class="form-select" style="width:auto">
            <option value="">Keep Status</option>
            <option value="in_progress">Mark In Progress</option>
            <option value="closed">Close Ticket</option>
          </select>
          <button type="submit" class="btn-primary" style="width:auto;padding:10px 20px;font-size:13px">Send Reply</button>
        </div>
      </form>
      <?php endif; ?>
    </div>
    <a href="<?= SITE_URL ?>/bitportal/tickets.php" class="text-green-600 text-sm font-medium">← Back to Tickets</a>
  </div>
  <div>
    <div class="bg-white rounded-2xl shadow-sm p-5">
      <h3 class="font-bold text-gray-900 mb-3">User Info</h3>
      <div class="space-y-2 text-sm">
        <div><span class="text-gray-500">Name:</span> <strong><?= clean($viewTicket['full_name']) ?></strong></div>
        <div><span class="text-gray-500">ID:</span> <strong><?= $viewTicket['uid'] ?></strong></div>
      </div>
      <a href="<?= SITE_URL ?>/bitportal/users.php?q=<?= $viewTicket['uid'] ?>" class="btn-outline mt-4 text-center text-sm" style="padding:8px">View User</a>
    </div>
  </div>
</div>
<?php else: ?>

<!-- Filters -->
<div class="flex gap-2 mb-4 flex-wrap">
  <?php foreach (['open'=>'Open','in_progress'=>'In Progress','closed'=>'Closed','all'=>'All'] as $k=>$v): ?>
  <a href="?status=<?= $k ?>" class="px-4 py-2 rounded-xl text-sm font-semibold <?= $status===$k?'bg-green-600 text-white':'bg-white text-gray-600 border border-gray-200' ?>"><?= $v ?></a>
  <?php endforeach; ?>
</div>

<div class="bg-white rounded-2xl shadow-sm overflow-hidden">
  <div class="px-6 py-4 border-b flex items-center justify-between">
    <h2 class="font-bold text-gray-900">Support Tickets (<?= $total ?>)</h2>
  </div>
  <table class="admin-table">
    <thead><tr><th>Ticket</th><th>User</th><th>Subject</th><th>Status</th><th>Date</th><th>Action</th></tr></thead>
    <tbody>
      <?php foreach ($tickets as $t): ?>
      <tr>
        <td class="font-mono text-xs text-green-700 font-bold"><?= $t['ticket_id'] ?></td>
        <td>
          <p class="font-semibold text-sm"><?= clean($t['full_name']) ?></p>
          <p class="text-xs text-gray-400"><?= $t['uid'] ?></p>
        </td>
        <td class="text-sm"><?= clean($t['subject']) ?></td>
        <td><span class="badge-<?= $t['status']==='open'?'open':($t['status']==='in_progress'?'in-progress':'closed') ?>"><?= ucfirst(str_replace('_',' ',$t['status'])) ?></span></td>
        <td class="text-xs text-gray-500"><?= date('M d, Y H:i', strtotime($t['created_at'])) ?></td>
        <td><a href="?view=<?= $t['id'] ?>" class="text-xs text-blue-600 font-semibold hover:underline">Reply</a></td>
      </tr>
      <?php endforeach; ?>
      <?php if (empty($tickets)): ?><tr><td colspan="6" class="text-center py-8 text-gray-400">No tickets found.</td></tr><?php endif; ?>
    </tbody>
  </table>
  <div class="px-6 py-4"><?= paginate($total, $perPage, $page, '?status='.$status) ?></div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
