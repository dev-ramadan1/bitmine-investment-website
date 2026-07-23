<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$db = getDB();
$error = ''; $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $postAction = $_POST['action'] ?? '';

    if ($postAction === 'add_moderator') {
        $fullName  = trim($_POST['full_name'] ?? '');
        $phone     = trim($_POST['phone'] ?? '');
        $password  = trim($_POST['password'] ?? '');
        $refCode   = strtoupper(trim($_POST['referral_code'] ?? ''));
        $whatsapp  = trim($_POST['whatsapp'] ?? '');

        if (empty($fullName) || empty($phone) || empty($password) || empty($refCode)) {
            $error = 'All required fields must be filled.';
        } elseif (strlen($refCode) < 4 || strlen($refCode) > 10) {
            $error = 'Referral code must be 4-10 characters.';
        } else {
            // Check uniqueness
            $stmt = $db->prepare("SELECT id FROM moderators WHERE phone=? OR referral_code=?");
            $stmt->execute([$phone, $refCode]);
            if ($stmt->fetch()) {
                $error = 'Phone or referral code already exists.';
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
                $db->prepare("INSERT INTO moderators (full_name,phone,password,referral_code,whatsapp) VALUES (?,?,?,?,?)")
                   ->execute([$fullName,$phone,$hash,$refCode,$whatsapp]);
                $success = "Moderator '{$fullName}' added with code {$refCode}.";
            }
        }
    } elseif ($postAction === 'toggle_status') {
        $modId = (int)($_POST['mod_id'] ?? 0);
        $status = $_POST['status'] ?? 'active';
        $db->prepare("UPDATE moderators SET status=? WHERE id=?")->execute([$status, $modId]);
        $success = 'Moderator status updated.';
    } elseif ($postAction === 'update_whatsapp') {
        $modId = (int)($_POST['mod_id'] ?? 0);
        $wa = trim($_POST['whatsapp'] ?? '');
        $db->prepare("UPDATE moderators SET whatsapp=? WHERE id=?")->execute([$wa,$modId]);
        $success = 'WhatsApp updated.';
    }
}

$mods = $db->query("
    SELECT m.*, 
    (SELECT COUNT(*) FROM users u WHERE u.moderator_id = m.id) as user_count,
    (SELECT COUNT(*) FROM users u WHERE u.moderator_id = m.id AND u.status='active') as active_users
    FROM moderators m ORDER BY m.created_at DESC
")->fetchAll();

$pageTitle = 'Moderators';
$currentAdminPage = 'moderators';
include __DIR__ . '/includes/header.php';
?>

<?php if ($error): ?><div class="bg-red-100 border border-red-300 text-red-700 px-4 py-3 rounded-xl mb-4"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="bg-green-100 border border-green-300 text-green-700 px-4 py-3 rounded-xl mb-4"><?= htmlspecialchars($success) ?></div><?php endif; ?>

<!-- Add Moderator Form Modal -->
<div id="addModModal" class="modal-overlay hidden" onclick="if(event.target===this)closeAddModModal()">
  <div class="modal-box max-w-md">
    <div class="flex justify-between items-center mb-4">
      <h2 class="font-bold text-gray-900 text-lg">Add Moderator</h2>
      <button type="button" onclick="closeAddModModal()" class="text-gray-400 hover:text-gray-600 text-lg">✕</button>
    </div>
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_moderator">
      <div class="form-group">
        <label class="form-label">Full Name</label>
        <input type="text" name="full_name" class="form-input" required placeholder="John Doe">
      </div>
      <div class="form-group">
        <label class="form-label">Phone Number</label>
        <input type="tel" name="phone" class="form-input" required placeholder="055 123 4567">
      </div>
      <div class="form-group">
        <label class="form-label">Referral Code <span class="text-red-500">*</span></label>
        <input type="text" name="referral_code" class="form-input uppercase" required placeholder="BT5392" maxlength="10" style="text-transform:uppercase">
        <p class="text-xs text-gray-400 mt-1">All users under this moderator will have IDs starting with this code.</p>
      </div>
      <div class="form-group">
        <label class="form-label">WhatsApp Number</label>
        <input type="tel" name="whatsapp" class="form-input" placeholder="233551234567">
      </div>
      <div class="form-group">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-input" required minlength="6">
      </div>
      <div class="flex gap-2 mt-4">
        <button type="submit" class="btn-primary flex-1">Add Moderator</button>
        <button type="button" onclick="closeAddModModal()" class="btn-outline flex-1">Cancel</button>
      </div>
    </form>
  </div>
</div>

<!-- Moderators List -->
<div class="bg-white rounded-2xl shadow-sm overflow-hidden">
  <div class="px-6 py-4 border-b flex justify-between items-center">
    <h2 class="font-bold text-gray-900 text-base">Moderators (<?= count($mods) ?>)</h2>
    <button onclick="openAddModModal()" class="px-4 py-2 bg-green-600 text-white rounded-xl text-sm font-semibold hover:bg-green-700 transition">
      + Add Moderator
    </button>
  </div>
  <div class="space-y-0 divide-y divide-gray-50">
    <?php foreach ($mods as $mod): ?>
    <div class="px-6 py-4">
      <div class="flex items-start justify-between">
        <div class="flex items-center gap-3">
          <div class="w-12 h-12 rounded-2xl bg-green-100 flex items-center justify-center text-green-700 font-black text-lg">
            <?= strtoupper(substr($mod['full_name'],0,1)) ?>
          </div>
          <div>
            <div class="flex items-center gap-2">
              <p class="font-bold text-gray-900"><?= clean($mod['full_name']) ?></p>
              <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-green-100 text-green-700"><?= $mod['referral_code'] ?></span>
              <span class="badge-<?= $mod['status']==='active'?'completed':'rejected' ?>"><?= ucfirst($mod['status']) ?></span>
            </div>
            <p class="text-sm text-gray-500"><?= clean($mod['phone']) ?></p>
            <div class="flex gap-4 text-xs text-gray-400 mt-1">
              <span>👥 <?= $mod['user_count'] ?> users</span>
              <span>✅ <?= $mod['active_users'] ?> active</span>
              <?php if ($mod['whatsapp']): ?><span>📱 <?= $mod['whatsapp'] ?></span><?php endif; ?>
            </div>
          </div>
        </div>
        <div class="flex gap-2">
          <button onclick="openModModal(<?= $mod['id'] ?>, '<?= clean($mod['whatsapp']??'') ?>')" class="text-xs bg-blue-100 text-blue-700 px-3 py-1.5 rounded-lg font-semibold hover:bg-blue-200">Edit</button>
          <form method="POST" onsubmit="return confirm('Toggle status?')">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="toggle_status">
            <input type="hidden" name="mod_id" value="<?= $mod['id'] ?>">
            <input type="hidden" name="status" value="<?= $mod['status']==='active'?'inactive':'active' ?>">
            <button type="submit" class="text-xs <?= $mod['status']==='active'?'bg-red-100 text-red-700':'bg-green-100 text-green-700' ?> px-3 py-1.5 rounded-lg font-semibold hover:opacity-80">
              <?= $mod['status']==='active'?'Deactivate':'Activate' ?>
            </button>
          </form>
          <a href="<?= SITE_URL ?>/bitportal/users.php?q=<?= $mod['referral_code'] ?>" class="text-xs bg-gray-100 text-gray-700 px-3 py-1.5 rounded-lg font-semibold hover:bg-gray-200">View Users</a>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
    <?php if (empty($mods)): ?><div class="px-6 py-8 text-center text-gray-400">No moderators yet. Click + Add Moderator to create one.</div><?php endif; ?>
  </div>
</div>

<!-- Edit WhatsApp Modal -->
<div id="modModal" class="modal-overlay hidden" onclick="if(event.target===this)this.classList.add('hidden')">
  <div class="modal-box max-w-sm">
    <h3 class="font-bold text-gray-900 mb-4">Update WhatsApp</h3>
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_whatsapp">
      <input type="hidden" name="mod_id" id="modIdInput">
      <div class="form-group">
        <label class="form-label">WhatsApp Number (with country code)</label>
        <input type="tel" name="whatsapp" id="modWhatsappInput" class="form-input" placeholder="233551234567">
      </div>
      <div class="flex gap-3">
        <button type="button" onclick="document.getElementById('modModal').classList.add('hidden')" class="flex-1 py-2 border rounded-xl text-sm">Cancel</button>
        <button type="submit" class="flex-1 py-2 bg-green-600 text-white rounded-xl text-sm font-semibold">Save</button>
      </div>
    </form>
  </div>
</div>

<script>
function openModModal(id, whatsapp) {
  document.getElementById('modIdInput').value = id;
  document.getElementById('modWhatsappInput').value = whatsapp;
  document.getElementById('modModal').classList.remove('hidden');
}

function openAddModModal() {
  document.getElementById('addModModal').classList.remove('hidden');
}

function closeAddModModal() {
  document.getElementById('addModModal').classList.add('hidden');
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
