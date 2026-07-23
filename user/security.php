<?php
require_once __DIR__ . '/../config/config.php';
requireUser();

$user = getCurrentUser();
$db   = getDB();
$error = ''; $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (!password_verify($current, $user['password'])) {
            $error = 'Current password is incorrect.';
        } elseif ($new !== $confirm) {
            $error = 'New passwords do not match.';
        } elseif (strlen($new) < 6) {
            $error = 'Password must be at least 6 characters.';
        } else {
            $hash = password_hash($new, PASSWORD_BCRYPT, ['cost' => 12]);
            $db->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hash, $user['id']]);
            $success = 'Password updated successfully.';
        }
    } elseif ($action === 'set_pin') {
        $pin     = $_POST['withdrawal_pin'] ?? '';
        $confirm = $_POST['confirm_pin'] ?? '';
        if (!is_numeric($pin) || strlen($pin) < 4 || strlen($pin) > 6) {
            $error = 'PIN must be 4-6 digits.';
        } elseif ($pin !== $confirm) {
            $error = 'PINs do not match.';
        } else {
            $hash = password_hash($pin, PASSWORD_BCRYPT);
            $db->prepare("UPDATE users SET withdrawal_pin = ? WHERE id = ?")->execute([$hash, $user['id']]);
            $success = 'Withdrawal PIN set successfully.';
        }
    }
}

// Login history
$loginHistory = $db->prepare("SELECT * FROM login_history WHERE user_type = 'user' AND user_id = ? ORDER BY created_at DESC LIMIT 10");
$loginHistory->execute([$user['id']]);
$loginHistory = $loginHistory->fetchAll();

$currentPage = 'profile';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title>Security Settings – <?= SITE_NAME ?></title>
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
      <h1 class="font-bold text-gray-900">Security Settings</h1>
    </div>
  </div>

  <div class="px-4 pt-4">
    <?php if ($error): ?>
    <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-4 text-sm"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
    <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl mb-4 text-sm"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <!-- Change Password -->
    <div class="card mb-4">
      <div class="flex items-center gap-2 mb-4 cursor-pointer" onclick="toggleSection('passwordSection')">
        <div class="w-10 h-10 rounded-xl bg-green-50 flex items-center justify-center">
          <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
        </div>
        <div class="flex-1">
          <p class="font-bold text-gray-900">Change Password</p>
          <p class="text-xs text-gray-500">Update your account password</p>
        </div>
        <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
      </div>
      <div id="passwordSection" class="hidden">
        <form method="POST">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="change_password">
          <div class="form-group">
            <label class="form-label">Current Password</label>
            <input type="password" name="current_password" class="form-input" required>
          </div>
          <div class="form-group">
            <label class="form-label">New Password</label>
            <input type="password" name="new_password" class="form-input" required minlength="6">
          </div>
          <div class="form-group">
            <label class="form-label">Confirm New Password</label>
            <input type="password" name="confirm_password" class="form-input" required>
          </div>
          <button type="submit" class="btn-primary" style="font-size:13px; padding:10px">Update Password</button>
        </form>
      </div>
    </div>

    <!-- Withdrawal PIN -->
    <div class="card mb-4">
      <div class="flex items-center gap-2 mb-4 cursor-pointer" onclick="toggleSection('pinSection')">
        <div class="w-10 h-10 rounded-xl bg-blue-50 flex items-center justify-center">
          <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
        </div>
        <div class="flex-1">
          <p class="font-bold text-gray-900">Withdrawal PIN</p>
          <p class="text-xs text-gray-500">Manage your withdrawal PIN</p>
        </div>
        <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
      </div>
      <div id="pinSection" class="hidden">
        <form method="POST">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="set_pin">
          <div class="form-group">
            <label class="form-label">New PIN (4-6 digits)</label>
            <input type="password" name="withdrawal_pin" class="form-input text-center tracking-widest text-lg" maxlength="6" pattern="[0-9]{4,6}" required inputmode="numeric">
          </div>
          <div class="form-group">
            <label class="form-label">Confirm PIN</label>
            <input type="password" name="confirm_pin" class="form-input text-center tracking-widest text-lg" maxlength="6" required inputmode="numeric">
          </div>
          <button type="submit" class="btn-primary" style="font-size:13px;padding:10px"><?= $user['withdrawal_pin'] ? 'Update PIN' : 'Set PIN' ?></button>
        </form>
      </div>
    </div>

    <!-- Login History -->
    <div class="card mb-4">
      <h3 class="font-bold text-gray-900 mb-3 text-sm">Login History</h3>
      <?php foreach ($loginHistory as $log): ?>
      <div class="flex items-center gap-3 py-2 border-b border-gray-50 last:border-0">
        <div class="w-8 h-8 rounded-full <?= $log['status'] === 'success' ? 'bg-green-50' : 'bg-red-50' ?> flex items-center justify-center">
          <?= $log['status'] === 'success' ? '✅' : '❌' ?>
        </div>
        <div class="flex-1">
          <p class="text-xs text-gray-700 font-medium"><?= $log['status'] === 'success' ? 'Successful login' : 'Failed attempt' ?></p>
          <p class="text-xs text-gray-400"><?= date('d M Y, h:i A', strtotime($log['created_at'])) ?></p>
          <p class="text-xs text-gray-300"><?= $log['ip_address'] ?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <?php include __DIR__ . '/../includes/user_nav.php'; ?>
</div>

<script>
function toggleSection(id) {
  const el = document.getElementById(id);
  el.classList.toggle('hidden');
}
</script>
</body>
</html>
