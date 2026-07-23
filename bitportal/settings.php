<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();

$db = getDB();
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $fields = [
        'usdt_wallet_address', 'usdt_network', 'momo_number', 'momo_name', 'momo_provider',
        'usd_to_ghs_rate', 'withdrawal_fee_percent', 'min_deposit_usdt',
        'min_withdrawal_usd', 'max_withdrawal_usd', 'site_name', 'site_url',
        'push_message', 'push_message_title'
    ];
    foreach ($fields as $f) {
        if (isset($_POST[$f])) {
            setSetting($f, trim($_POST[$f]));
        }
    }
    // Checkbox: always save 1 or 0 regardless of checked state
    setSetting('push_message_active', isset($_POST['push_message_active']) ? '1' : '0');
    // Bump version so all user sessions re-show the modal
    setSetting('push_message_version', time());
    $success = 'Settings saved successfully.';
}

// Load all settings
$settings = [];
$rows = $db->query("SELECT * FROM settings")->fetchAll();
foreach ($rows as $r) $settings[$r['setting_key']] = $r['setting_value'];

$pageTitle = 'Settings';
$currentAdminPage = 'settings';
include __DIR__ . '/includes/header.php';
?>

<?php if ($success): ?><div class="bg-green-100 border border-green-300 text-green-700 px-4 py-3 rounded-xl mb-4"><?= htmlspecialchars($success) ?></div><?php endif; ?>

<form method="POST">
  <?= csrf_field() ?>

  <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

    <!-- USDT Settings -->
    <div class="bg-white rounded-2xl shadow-sm p-6">
      <div class="flex items-center gap-2 mb-4">
        <div class="w-10 h-10 rounded-xl bg-green-50 flex items-center justify-center">💲</div>
        <h2 class="font-bold text-gray-900">USDT Settings</h2>
      </div>
      <div class="form-group">
        <label class="form-label">USDT Wallet Address</label>
        <textarea name="usdt_wallet_address" class="form-input" rows="3" placeholder="TYcFkMtfjRt3jR8bBuJbWFqR..."><?= clean($settings['usdt_wallet_address'] ?? '') ?></textarea>
      </div>
      <div class="form-group">
        <label class="form-label">Network</label>
        <select name="usdt_network" class="form-select">
          <option value="TRC20" <?= ($settings['usdt_network']??'TRC20')==='TRC20'?'selected':'' ?>>TRC20 (TRON)</option>
          <option value="ERC20" <?= ($settings['usdt_network']??'')==='ERC20'?'selected':'' ?>>ERC20 (Ethereum)</option>
          <option value="BEP20" <?= ($settings['usdt_network']??'')==='BEP20'?'selected':'' ?>>BEP20 (BSC)</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Minimum Deposit (USDT)</label>
        <input type="number" name="min_deposit_usdt" class="form-input" step="0.01" value="<?= $settings['min_deposit_usdt'] ?? '10' ?>">
      </div>
    </div>

    <!-- Mobile Money Settings -->
    <div class="bg-white rounded-2xl shadow-sm p-6">
      <div class="flex items-center gap-2 mb-4">
        <div class="w-10 h-10 rounded-xl bg-yellow-50 flex items-center justify-center">📱</div>
        <h2 class="font-bold text-gray-900">Mobile Money Settings</h2>
      </div>
      <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-3 text-xs text-yellow-700 mb-3">
        ⚠️ Leave MOMO Number empty to hide the MOMO deposit option (shows "Coming Soon").
      </div>
      <div class="form-group">
        <label class="form-label">Provider</label>
        <select name="momo_provider" class="form-select">
          <option value="MTN Mobile Money" <?= ($settings['momo_provider']??'')==='MTN Mobile Money'?'selected':'' ?>>MTN Mobile Money</option>
          <option value="TELECEL Cash" <?= ($settings['momo_provider']??'')==='TELECEL Cash'?'selected':'' ?>>TELECEL Cash</option>
          <option value="AirtelTigo Money" <?= ($settings['momo_provider']??'')==='AirtelTigo Money'?'selected':'' ?>>AirtelTigo Money</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Account Name</label>
        <input type="text" name="momo_name" class="form-input" placeholder="BitMine Company" value="<?= clean($settings['momo_name'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Mobile Number</label>
        <input type="tel" name="momo_number" class="form-input" placeholder="055 123 4567" value="<?= clean($settings['momo_number'] ?? '') ?>">
      </div>
    </div>

    <!-- Financial Settings -->
    <div class="bg-white rounded-2xl shadow-sm p-6">
      <div class="flex items-center gap-2 mb-4">
        <div class="w-10 h-10 rounded-xl bg-blue-50 flex items-center justify-center">💰</div>
        <h2 class="font-bold text-gray-900">Financial Settings</h2>
      </div>
      <div class="form-group">
        <label class="form-label">USD → GHS Rate</label>
        <input type="number" name="usd_to_ghs_rate" class="form-input" step="0.01" value="<?= $settings['usd_to_ghs_rate'] ?? '15' ?>">
        <p class="text-xs text-gray-400 mt-1">This rate is used to convert miner prices and profits to GHS.</p>
      </div>
      <div class="form-group">
        <label class="form-label">Withdrawal Fee (%)</label>
        <input type="number" name="withdrawal_fee_percent" class="form-input" step="0.1" value="<?= $settings['withdrawal_fee_percent'] ?? '5' ?>">
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div class="form-group">
          <label class="form-label">Min Withdrawal (USD)</label>
          <input type="number" name="min_withdrawal_usd" class="form-input" step="0.01" placeholder="e.g. 5" value="<?= $settings['min_withdrawal_usd'] ?? $settings['min_withdrawal_ghs'] ?? '5' ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Max Withdrawal (USD)</label>
          <input type="number" name="max_withdrawal_usd" class="form-input" step="0.01" placeholder="e.g. 500" value="<?= $settings['max_withdrawal_usd'] ?? $settings['max_withdrawal_ghs'] ?? '500' ?>">
        </div>
      </div>
    </div>

    <!-- Site Settings -->
    <div class="bg-white rounded-2xl shadow-sm p-6">
      <div class="flex items-center gap-2 mb-4">
        <div class="w-10 h-10 rounded-xl bg-purple-50 flex items-center justify-center">⚙️</div>
        <h2 class="font-bold text-gray-900">Site Settings</h2>
      </div>
      <div class="form-group">
        <label class="form-label">Site Name</label>
        <input type="text" name="site_name" class="form-input" value="<?= clean($settings['site_name'] ?? 'BitMine') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Site URL</label>
        <input type="text" name="site_url" class="form-input" value="<?= clean($settings['site_url'] ?? '') ?>">
      </div>

      <!-- Current Rate Preview -->
      <div class="bg-gray-50 rounded-xl p-3 mt-2">
        <p class="text-xs text-gray-500 mb-2">Live Preview (at current rate)</p>
        <div class="text-sm space-y-1">
          <div class="flex justify-between"><span>$10 USDT</span><span class="font-semibold"><?= formatGhs(10 * (float)($settings['usd_to_ghs_rate']??15)) ?></span></div>
          <div class="flex justify-between"><span>$50 USDT</span><span class="font-semibold"><?= formatGhs(50 * (float)($settings['usd_to_ghs_rate']??15)) ?></span></div>
          <div class="flex justify-between"><span>Withdrawal Fee (<?= $settings['withdrawal_fee_percent']??5 ?>%)</span><span class="font-semibold text-red-500">on amount</span></div>
        </div>
      </div>
    </div>

    <!-- Push Message Settings -->
    <div class="bg-white rounded-2xl shadow-sm p-6 lg:col-span-2">
      <div class="flex items-center justify-between mb-4">
        <div class="flex items-center gap-2">
          <div class="w-10 h-10 rounded-xl bg-indigo-50 flex items-center justify-center">📢</div>
          <div>
            <h2 class="font-bold text-gray-900">Push Message to Users</h2>
            <p class="text-xs text-gray-400">This message will appear as a pop-up modal when users log in.</p>
          </div>
        </div>
        <!-- Active / Inactive Toggle -->
        <label class="flex items-center gap-2 cursor-pointer select-none">
          <span class="text-sm font-semibold <?= ($settings['push_message_active'] ?? '0') === '1' ? 'text-green-600' : 'text-gray-400' ?>" id="pushToggleLabel">
            <?= ($settings['push_message_active'] ?? '0') === '1' ? 'Active' : 'Inactive' ?>
          </span>
          <div class="relative">
            <!-- hidden fallback: sends 0 when checkbox is unchecked -->
            <input type="hidden" name="push_message_active" value="0">
            <input type="checkbox" name="push_message_active" id="pushToggle" value="1"
              <?= ($settings['push_message_active'] ?? '0') === '1' ? 'checked' : '' ?>
              onchange="updateToggleLabel(this)"
              class="sr-only">
            <div id="pushTrack"
              class="w-12 h-6 rounded-full transition-colors duration-200 <?= ($settings['push_message_active'] ?? '0') === '1' ? 'bg-green-500' : 'bg-gray-200' ?>"
              onclick="document.getElementById('pushToggle').click()">
            </div>
            <div id="pushThumb"
              class="absolute top-0.5 left-0.5 w-5 h-5 bg-white rounded-full shadow transition-transform duration-200 <?= ($settings['push_message_active'] ?? '0') === '1' ? 'translate-x-6' : '' ?>"
              onclick="document.getElementById('pushToggle').click()">
            </div>
          </div>
        </label>
      </div>

      <div class="form-group mb-2">
        <label class="form-label">Message Title (optional)</label>
        <input type="text" name="push_message_title" class="form-input"
          placeholder="e.g. 🎉 Important Announcement"
          value="<?= clean($settings['push_message_title'] ?? '') ?>">
      </div>

      <div class="form-group mb-0">
        <label class="form-label">Message Body</label>
        <textarea name="push_message" class="form-input" rows="4"
          placeholder="Type your message here. This will be shown to all users as a pop-up when they visit the app…"><?= clean($settings['push_message'] ?? '') ?></textarea>
        <p class="text-xs text-gray-400 mt-1">Leave blank to show no message. Toggle above to activate or deactivate.</p>
      </div>
    </div>

  </div>

  <div class="mt-6">
    <button type="submit" class="btn-primary" style="max-width:300px;margin:0 auto">
      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
      Save All Settings
    </button>
  </div>
</form>

<script>
function updateToggleLabel(cb) {
  const label = document.getElementById('pushToggleLabel');
  const track = document.getElementById('pushTrack');
  const thumb = document.getElementById('pushThumb');
  if (cb.checked) {
    label.textContent = 'Active';
    label.className = 'text-sm font-semibold text-green-600';
    track.classList.remove('bg-gray-200');
    track.classList.add('bg-green-500');
    thumb.classList.add('translate-x-6');
  } else {
    label.textContent = 'Inactive';
    label.className = 'text-sm font-semibold text-gray-400';
    track.classList.remove('bg-green-500');
    track.classList.add('bg-gray-200');
    thumb.classList.remove('translate-x-6');
  }
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
