<?php
require_once __DIR__ . '/../config/config.php';
requireUser();

$user = getCurrentUser();
$db   = getDB();
$error = ''; $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'add_momo') {
        if ($user['momo_number']) {
            $error = 'You already have a Mobile Money account added. It cannot be changed.';
        } else {
            $momoNum  = trim($_POST['momo_number'] ?? '');
            $momoName = trim($_POST['momo_name'] ?? '');
            $network  = $_POST['network'] ?? '';
            $allowed  = ['MTN','TELECEL','AIRTELTIGO'];
            if (empty($momoNum) || empty($momoName) || !in_array($network, $allowed)) {
                $error = 'Please fill all Mobile Money fields correctly.';
            } else {
                $db->prepare("UPDATE users SET momo_number=?, momo_name=?, momo_network=? WHERE id=?")->execute([$momoNum, $momoName, $network, $user['id']]);
                $success = 'Mobile Money account added successfully.';
                $user = getCurrentUser();
            }
        }
    } elseif ($action === 'add_usdt') {
        if ($user['usdt_address']) {
            $error = 'You already have a USDT wallet added. It cannot be changed.';
        } else {
            $address = trim($_POST['usdt_address'] ?? '');
            if (empty($address) || strlen($address) < 25) {
                $error = 'Please enter a valid USDT wallet address.';
            } else {
                $db->prepare("UPDATE users SET usdt_address=? WHERE id=?")->execute([$address, $user['id']]);
                $success = 'USDT wallet added successfully.';
                $user = getCurrentUser();
            }
        }
    }
}

$currentPage = 'profile';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title>Bank / Wallet Details – <?= SITE_NAME ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/custom.css">
<link rel="icon" type="image/png" href="<?= SITE_URL ?>/logo.png">
</head>
<body class="bg-gray-100">
<div class="app-shell">

  <div class="top-bar">
    <div class="flex items-center gap-2">
      <a href="<?= SITE_URL ?>/user/profile.php" class="text-gray-400">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
      </a>
      <h1 class="font-bold text-gray-900">Bank / Wallet Details</h1>
    </div>
  </div>

  <div class="px-4 pt-4">
    <?php if ($error): ?>
    <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-4 text-sm"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
    <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl mb-4 text-sm"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <div class="bg-amber-50 border border-amber-200 rounded-xl p-3 mb-4 text-sm text-amber-700">
      ⚠️ <strong>Important:</strong> You can add up to 1 MOMO and 1 USDT account. These <strong>cannot be changed</strong> once set. Please double-check before saving.
    </div>

    <!-- Mobile Money -->
    <div class="card mb-4">
      <div class="flex items-center gap-3 mb-3">
        <div class="w-10 h-10 rounded-xl bg-yellow-50 flex items-center justify-center text-xl">📱</div>
        <div>
          <p class="font-bold text-gray-900">Mobile Money Account</p>
          <p class="text-xs text-gray-500">MTN / TELECEL / AIRTELTIGO</p>
        </div>
      </div>

      <?php if ($user['momo_number']): ?>
      <div class="bg-green-50 rounded-xl p-3 space-y-2 text-sm">
        <div class="flex justify-between">
          <span class="text-gray-500">Number</span>
          <span class="font-bold text-gray-800"><?= clean($user['momo_number']) ?></span>
        </div>
        <div class="flex justify-between">
          <span class="text-gray-500">Name</span>
          <span class="font-semibold text-gray-700"><?= clean($user['momo_name']) ?></span>
        </div>
        <div class="flex justify-between">
          <span class="text-gray-500">Network</span>
          <span class="font-semibold text-green-600"><?= $user['momo_network'] ?></span>
        </div>
        <p class="text-xs text-gray-400 mt-1">✅ Account verified and locked</p>
      </div>
      <?php else: ?>
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_momo">
        <div class="form-group">
          <label class="form-label">Mobile Number</label>
          <input type="tel" name="momo_number" class="form-input" placeholder="055 123 4567" required>
        </div>
        <div class="form-group">
          <label class="form-label">Account Name</label>
          <input type="text" name="momo_name" class="form-input" placeholder="Full name on account" required>
        </div>
        <div class="form-group">
          <label class="form-label">Network</label>
          <select name="network" class="form-select" required>
            <option value="">Select Network</option>
            <option value="MTN">MTN Mobile Money</option>
            <option value="TELECEL">TELECEL Cash</option>
            <option value="AIRTELTIGO">AirtelTigo Money</option>
          </select>
        </div>
        <button type="submit" class="btn-primary" style="font-size:13px;padding:10px">Add MOMO Account</button>
      </form>
      <?php endif; ?>
    </div>

    <!-- USDT -->
    <div class="card mb-4">
      <div class="flex items-center gap-3 mb-3">
        <div class="w-10 h-10 rounded-xl bg-green-50 flex items-center justify-center text-xl">💲</div>
        <div>
          <p class="font-bold text-gray-900">USDT Wallet (TRC20)</p>
          <p class="text-xs text-gray-500">Tron TRC20 address only</p>
        </div>
      </div>

      <?php if ($user['usdt_address']): ?>
      <div class="bg-green-50 rounded-xl p-3 text-sm">
        <p class="text-gray-500 text-xs mb-1">Wallet Address</p>
        <p class="font-mono text-gray-800 break-all"><?= clean($user['usdt_address']) ?></p>
        <p class="text-xs text-gray-400 mt-2">✅ Wallet verified and locked</p>
      </div>
      <?php else: ?>
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_usdt">
        <div class="form-group">
          <label class="form-label">USDT Wallet Address (TRC20)</label>
          <textarea name="usdt_address" class="form-input" rows="3" placeholder="Paste your TRC20 wallet address here" required style="resize:none"></textarea>
          <p class="text-xs text-gray-400 mt-1">⚠️ Only paste TRC20 USDT address. Other networks are not supported.</p>
        </div>
        <button type="submit" class="btn-primary" style="font-size:13px;padding:10px">Add USDT Wallet</button>
      </form>
      <?php endif; ?>
    </div>

  </div>

  <?php include __DIR__ . '/../includes/user_nav.php'; ?>
</div>
</body>
</html>
