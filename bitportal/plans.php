<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$db = getDB();
$action = $_GET['action'] ?? '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $postAction = $_POST['action'] ?? '';

    if ($postAction === 'add_plan' || $postAction === 'edit_plan') {
        $name      = trim($_POST['name'] ?? '');
        $vipBadge  = (int)($_POST['vip_badge'] ?? 0);
        $daily     = (float)($_POST['daily_profit_usd'] ?? 0);
        $duration  = (int)($_POST['duration_days'] ?? 0);
        $cost      = (float)($_POST['cost_usd'] ?? 0);
        $total     = round($daily * $duration, 2);
        $imgPath   = handleUpload('image', 'miners');
        $planStatus = $_POST['plan_status'] ?? 'active';

        if (empty($name) || $daily <= 0 || $duration <= 0) {
            setFlash('error', 'Please fill all required fields.');
            $redirectUrl = SITE_URL . '/bitportal/plans.php';
            if ($postAction === 'edit_plan') {
                $planId = (int)($_POST['plan_id'] ?? 0);
                $redirectUrl .= '?action=edit&id=' . $planId;
            }
            header('Location: ' . $redirectUrl);
            exit;
        } else {
            if ($postAction === 'add_plan') {
                $db->prepare("INSERT INTO miner_plans (name,vip_badge,daily_profit_usd,duration_days,cost_usd,total_profit_usd,image,status) VALUES (?,?,?,?,?,?,?,?)")
                   ->execute([$name,$vipBadge,$daily,$duration,$cost,$total,$imgPath,$planStatus]);
                setFlash('success', 'Miner plan added successfully.');
            } else {
                $planId = (int)($_POST['plan_id'] ?? 0);
                if ($imgPath) {
                    $db->prepare("UPDATE miner_plans SET name=?,vip_badge=?,daily_profit_usd=?,duration_days=?,cost_usd=?,total_profit_usd=?,image=?,status=? WHERE id=?")
                       ->execute([$name,$vipBadge,$daily,$duration,$cost,$total,$imgPath,$planStatus,$planId]);
                } else {
                    $db->prepare("UPDATE miner_plans SET name=?,vip_badge=?,daily_profit_usd=?,duration_days=?,cost_usd=?,total_profit_usd=?,status=? WHERE id=?")
                       ->execute([$name,$vipBadge,$daily,$duration,$cost,$total,$planStatus,$planId]);
                }
                setFlash('success', 'Miner plan updated successfully.');
            }
            header('Location: ' . SITE_URL . '/bitportal/plans.php');
            exit;
        }
    } elseif ($postAction === 'delete_plan') {
        $planId = (int)($_POST['plan_id'] ?? 0);
        
        $stmt = $db->prepare("SELECT status FROM miner_plans WHERE id = ?");
        $stmt->execute([$planId]);
        $currentStatus = $stmt->fetchColumn();
        $newStatus = $currentStatus === 'active' ? 'inactive' : 'active';

        $db->prepare("UPDATE miner_plans SET status=? WHERE id=?")->execute([$newStatus, $planId]);
        setFlash('success', 'Plan status updated to ' . $newStatus . '.');
        header('Location: ' . SITE_URL . '/bitportal/plans.php');
        exit;
    }
}

// Edit mode
$editPlan = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $stmt = $db->prepare("SELECT * FROM miner_plans WHERE id = ?");
    $stmt->execute([(int)$_GET['id']]);
    $editPlan = $stmt->fetch();
}

$plans = $db->query("SELECT * FROM miner_plans ORDER BY vip_badge ASC, created_at DESC")->fetchAll();
$rate  = (float)getSetting('usd_to_ghs_rate', 15);

$pageTitle = 'Miner Plans';
$currentAdminPage = 'plans';
include __DIR__ . '/includes/header.php';
?>

<?= showFlash() ?>

<!-- Add / Edit Form Modal -->
<div id="planModal" class="modal-overlay <?= $editPlan ? '' : 'hidden' ?>" onclick="if(event.target===this)closePlanModal()">
  <div class="modal-box max-w-lg">
    <div class="flex justify-between items-center mb-4">
      <h2 class="font-bold text-gray-900 text-lg" id="modalTitle"><?= $editPlan ? 'Edit Plan' : 'Add New Plan' ?></h2>
      <button type="button" onclick="closePlanModal()" class="text-gray-400 hover:text-gray-600 text-lg">✕</button>
    </div>
    
    <form method="POST" enctype="multipart/form-data" id="planForm">
      <?= csrf_field() ?>
      <input type="hidden" name="action" id="formAction" value="<?= $editPlan ? 'edit_plan' : 'add_plan' ?>">
      <input type="hidden" name="plan_id" id="formPlanId" value="<?= $editPlan['id'] ?? '' ?>">

      <div class="form-group">
        <label class="form-label">Plan Name</label>
        <input type="text" name="name" id="planNameInput" class="form-input" value="<?= clean($editPlan['name'] ?? '') ?>" placeholder="e.g., Antminer S9" required>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div class="form-group">
          <label class="form-label">VIP Badge</label>
          <select name="vip_badge" id="vipBadgeSelect" class="form-select">
            <?php for ($i=0;$i<=5;$i++): ?>
            <option value="<?= $i ?>" <?= ($editPlan['vip_badge']??0)==$i?'selected':'' ?>>VIP <?= $i ?></option>
            <?php endfor; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Status</label>
          <select name="plan_status" id="planStatusSelect" class="form-select">
            <option value="active" <?= ($editPlan['status']??'active')==='active'?'selected':'' ?>>Active</option>
            <option value="inactive" <?= ($editPlan['status']??'')==='inactive'?'selected':'' ?>>Inactive</option>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Daily Profit (USD)</label>
        <input type="number" name="daily_profit_usd" class="form-input" step="0.01" value="<?= $editPlan['daily_profit_usd'] ?? '' ?>" placeholder="0.50" required oninput="calcTotal()" id="dailyInput">
      </div>
      <div class="form-group">
        <label class="form-label">Duration (Days)</label>
        <input type="number" name="duration_days" class="form-input" value="<?= $editPlan['duration_days'] ?? '' ?>" placeholder="180" required oninput="calcTotal()" id="durationInput">
      </div>
      <div class="form-group">
        <label class="form-label">Cost (USD) <span class="text-gray-400 text-xs">(0 = Free)</span></label>
        <input type="number" name="cost_usd" id="costInput" class="form-input" step="0.01" value="<?= $editPlan['cost_usd'] ?? '0' ?>" placeholder="50">
      </div>
      <div class="form-group">
        <label class="form-label">Total Profit (USD)</label>
        <input type="text" id="totalProfitDisplay" class="form-input bg-gray-100" readonly value="<?= $editPlan['total_profit_usd'] ?? '0.00' ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Miner Image (optional)</label>
        <input type="file" name="image" class="form-input" accept="image/*">
        <?php if ($editPlan && $editPlan['image']): ?>
         <img id="editImagePreview" src="<?= SITE_URL ?>/assets/uploads/<?= $editPlan['image'] ?>" class="w-20 h-20 object-contain mt-2 rounded-lg border">
         <?php endif; ?>
       </div>
       <div class="flex gap-2 mt-4">
         <button type="submit" class="btn-primary flex-1"><?= $editPlan ? 'Update Plan' : 'Add Plan' ?></button>
         <button type="button" onclick="closePlanModal()" class="btn-outline flex-1">Cancel</button>
       </div>
    </form>
  </div>
</div>

<!-- Plans List -->
<div class="bg-white rounded-2xl shadow-sm overflow-hidden">
  <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
    <h2 class="font-bold text-gray-900 text-base">All Plans (<?= count($plans) ?>)</h2>
    <button onclick="openAddModal()" class="px-4 py-2 bg-green-600 text-white rounded-xl text-sm font-semibold hover:bg-green-700 transition">
      + Add New Miner
    </button>
  </div>
  <div class="overflow-x-auto">
    <table class="admin-table">
      <thead><tr><th>Name</th><th>VIP</th><th>Daily (USD)</th><th>Duration</th><th>Cost</th><th>Total Profit</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($plans as $p): ?>
        <tr>
          <td>
            <div class="flex items-center gap-2">
              <?php if ($p['image']): ?><img src="<?= SITE_URL ?>/assets/uploads/<?= $p['image'] ?>" class="w-10 h-10 object-contain rounded-lg border"><?php else: ?><span class="text-2xl">⛏️</span><?php endif; ?>
              <span class="font-semibold text-sm"><?= clean($p['name']) ?></span>
            </div>
         </td>
         <td><span class="vip-badge vip-<?= $p['vip_badge'] ?>">VIP <?= $p['vip_badge'] ?></span></td>
         <td class="font-semibold text-green-600"><?= formatUsd($p['daily_profit_usd']) ?></td>
         <td><?= $p['duration_days'] ?> days</td>
         <td class="font-bold"><?= $p['cost_usd']==0 ? '<span class="text-green-500">FREE</span>' : formatUsd($p['cost_usd']) ?></td>
         <td class="text-green-600 font-semibold"><?= formatUsd($p['total_profit_usd']) ?></td>
         <td><span class="<?= $p['status']==='active'?'badge-completed':'badge-rejected' ?>"><?= ucfirst($p['status']) ?></span></td>
         <td>
           <div class="flex gap-1">
             <a href="?action=edit&id=<?= $p['id'] ?>" class="px-3 py-1 bg-blue-100 text-blue-700 rounded-lg text-xs font-semibold hover:bg-blue-200">Edit</a>
             <form method="POST" onsubmit="return confirm('Are you sure you want to change this plan status?')">
               <?= csrf_field() ?>
               <input type="hidden" name="action" value="delete_plan">
               <input type="hidden" name="plan_id" value="<?= $p['id'] ?>">
               <button type="submit" class="px-3 py-1 bg-red-100 text-red-700 rounded-lg text-xs font-semibold hover:bg-red-200"><?= $p['status']==='active'?'Deactivate':'Activate' ?></button>
             </form>
           </div>
         </td>
       </tr>
       <?php endforeach; ?>
     </tbody>
   </table>
  </div>
</div>

<script>
function calcTotal() {
  const daily = parseFloat(document.getElementById('dailyInput').value) || 0;
  const days  = parseInt(document.getElementById('durationInput').value) || 0;
  document.getElementById('totalProfitDisplay').value = (daily * days).toFixed(2);
}

function openAddModal() {
  document.getElementById('modalTitle').textContent = 'Add New Plan';
  document.getElementById('formAction').value = 'add_plan';
  document.getElementById('formPlanId').value = '';
  
  // Clear inputs
  document.getElementById('planNameInput').value = '';
  document.getElementById('vipBadgeSelect').value = '0';
  document.getElementById('planStatusSelect').value = 'active';
  document.getElementById('dailyInput').value = '';
  document.getElementById('durationInput').value = '';
  document.getElementById('costInput').value = '0';
  document.getElementById('totalProfitDisplay').value = '0.00';
  
  const imgPreview = document.getElementById('editImagePreview');
  if (imgPreview) imgPreview.classList.add('hidden');
  
  document.getElementById('planModal').classList.remove('hidden');
}

function closePlanModal() {
  document.getElementById('planModal').classList.add('hidden');
  <?php if ($editPlan): ?>
  window.location.href = '<?= SITE_URL ?>/bitportal/plans.php';
  <?php endif; ?>
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
