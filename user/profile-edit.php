<?php
// BitMine Profile Edit Page
require_once __DIR__ . '/../config/config.php';
requireUser();

$user = getCurrentUser();
$db   = getDB();
$error = ''; $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $fullName = trim($_POST['full_name'] ?? '');

    if (empty($fullName) || strlen($fullName) < 3) {
        $error = 'Full name must be at least 3 characters.';
    } else {
        $db->prepare("UPDATE users SET full_name = ? WHERE id = ?")->execute([$fullName, $user['id']]);
        $success = 'Profile updated successfully.';
        $user = getCurrentUser();
    }
}

$currentPage = 'profile';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title>Edit Profile – <?= SITE_NAME ?></title>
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
      <h1 class="font-bold text-gray-900">Edit Profile</h1>
    </div>
  </div>

  <div class="px-4 pt-6">
    <?php if ($error): ?>
    <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-4 text-sm"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
    <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl mb-4 text-sm"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <!-- Avatar -->
    <div class="flex justify-center mb-6">
      <div class="w-24 h-24 rounded-full bg-gradient-to-br from-green-500 to-green-700 flex items-center justify-center text-white text-4xl font-black">
        <?= strtoupper(substr($user['full_name'], 0, 1)) ?>
      </div>
    </div>

    <div class="card">
      <form method="POST">
        <?= csrf_field() ?>
        <div class="form-group">
          <label class="form-label">Full Name</label>
          <input type="text" name="full_name" class="form-input" value="<?= clean($user['full_name']) ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Phone Number</label>
          <input type="tel" class="form-input bg-gray-100" value="<?= clean($user['phone']) ?>" disabled>
          <p class="text-xs text-gray-400 mt-1">Phone number cannot be changed.</p>
        </div>
        <div class="form-group">
          <label class="form-label">User ID</label>
          <input type="text" class="form-input bg-gray-100 font-mono" value="<?= $user['user_id'] ?>" disabled>
        </div>
        <div class="form-group">
          <label class="form-label">Member Since</label>
          <input type="text" class="form-input bg-gray-100" value="<?= date('d M Y', strtotime($user['created_at'])) ?>" disabled>
        </div>
        <button type="submit" class="btn-primary">Save Changes</button>
      </form>
    </div>
  </div>

  <?php include __DIR__ . '/../includes/user_nav.php'; ?>
</div>
</body>
</html>
