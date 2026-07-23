<?php
require_once __DIR__ . '/../config/config.php';
requireUser();

$user = getCurrentUser();
$db   = getDB();

$usdtWallet = getSetting('usdt_wallet_address');
$usdtNetwork = getSetting('usdt_network', 'TRC20');
$minDeposit = getSetting('min_deposit_usdt', 10);

$error = ''; $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $amount = (float)($_POST['amount'] ?? 0);
    $txid   = trim($_POST['txid'] ?? '');
    $screenshot = handleUpload('screenshot', 'deposits');

    if ($amount < $minDeposit) {
        $error = "Minimum deposit is $" . $minDeposit . " USDT.";
    } elseif (!$screenshot) {
        $error = "Please upload the transaction screenshot.";
    } else {
        $rate    = (float)getSetting('usd_to_ghs_rate', 15);
        $amtGhs  = $amount * $rate;
        $stmt = $db->prepare("INSERT INTO transactions (user_id, type, amount_ghs, amount_usd, currency, status, method, txid, screenshot) VALUES (?,?,?,?,'USDT','pending','usdt',?,?)");
        $stmt->execute([$user['id'], 'deposit', $amtGhs, $amount, $txid, $screenshot]);
        $success = 'Deposit submitted successfully! Your account will be credited after verification.';
    }
}

$currentPage = 'deposit';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title>Deposit USDT – <?= SITE_NAME ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/custom.css">
<link rel="icon" type="image/png" href="<?= SITE_URL ?>/logo.png">
</head>
<body class="bg-gray-100">
<div class="app-shell">

  <!-- Top Bar -->
  <div class="top-bar">
    <div class="flex items-center gap-2">
      <a href="<?= SITE_URL ?>/user/deposit.php" class="text-gray-400">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
      </a>
      <h1 class="font-bold text-gray-900">Deposit – USDT (TRC20)</h1>
    </div>
    <a href="<?= SITE_URL ?>/user/transactions.php">
      <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
    </a>
  </div>

  <div class="px-4 pt-4">
    <?php if ($error): ?>
    <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-4 text-sm"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
    <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl mb-4 text-sm"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <?php if (!$usdtWallet): ?>
    <div class="card text-center py-8">
      <div class="text-5xl mb-3">🔄</div>
      <p class="font-bold text-gray-800 mb-1">USDT wallet not configured</p>
      <p class="text-sm text-gray-500">Please contact support for deposit instructions.</p>
    </div>
    <?php else: ?>

    <div class="card mb-4">
      <p class="text-sm text-gray-600 mb-3">Send USDT (<?= clean($usdtNetwork) ?>) to the address below</p>

      <!-- QR Code -->
      <div class="flex justify-center mb-4">
        <div class="qr-box">
          <img src="https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=<?= urlencode($usdtWallet) ?>" alt="QR Code" class="w-40 h-40">
        </div>
      </div>

      <!-- Wallet Address -->
      <div class="bg-gray-50 rounded-xl p-3 mb-3">
        <p class="text-xs text-gray-500 mb-1">Wallet Address</p>
        <div class="flex items-center gap-2">
          <p class="text-sm text-gray-800 font-mono break-all flex-1"><?= clean($usdtWallet) ?></p>
          <button onclick="copyText('<?= clean($usdtWallet) ?>')" class="copy-btn flex-shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
          </button>
        </div>
      </div>

      <div class="flex justify-between text-sm bg-gray-50 rounded-xl p-3">
        <div>
          <p class="text-xs text-gray-500">Network</p>
          <p class="font-semibold text-gray-800"><?= clean($usdtNetwork) ?></p>
        </div>
        <div class="text-right">
          <p class="text-xs text-gray-500">Minimum Deposit</p>
          <p class="font-semibold text-gray-800">$<?= $minDeposit ?> USDT</p>
        </div>
      </div>

      <p class="text-xs text-gray-400 text-center mt-3">⚠️ Deposit will be credited after network confirmation</p>
    </div>

    <!-- Submit Form -->
    <div class="card mb-4">
      <h3 class="font-bold text-gray-900 mb-3">Confirm Your Transfer</h3>
      <form method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="form-group">
          <label class="form-label">Amount (USDT)</label>
          <input type="number" name="amount" class="form-input" placeholder="Enter amount sent" min="<?= $minDeposit ?>" step="0.01" required>
        </div>
        <div class="form-group">
          <label class="form-label">Transaction ID (optional)</label>
          <input type="text" name="txid" class="form-input" placeholder="Paste transaction hash">
        </div>
        <div class="form-group">
          <label class="form-label">Transaction Screenshot <span class="text-red-500">*</span></label>
          <div class="border-2 border-dashed border-gray-200 rounded-xl p-4 text-center cursor-pointer hover:border-green-400 transition" onclick="document.getElementById('screenshotInput').click()">
            <div id="previewArea">
              <svg class="w-10 h-10 text-gray-300 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
              <p class="text-sm text-gray-500">Tap to upload screenshot</p>
              <p class="text-xs text-gray-400 mt-1">JPG, PNG, WEBP</p>
            </div>
            <img id="imgPreview" src="" class="hidden max-h-40 mx-auto rounded-lg">
          </div>
          <input type="file" id="screenshotInput" name="screenshot" accept="image/*" class="hidden" onchange="previewImg(this)">
        </div>
        <button type="submit" class="btn-primary">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
          I Have Sent
        </button>
      </form>
    </div>
    <?php endif; ?>
  </div>

  <?php include __DIR__ . '/../includes/user_nav.php'; ?>
</div>

<script>
function copyText(text) {
  navigator.clipboard.writeText(text).then(() => {
    const btn = event.currentTarget;
    btn.innerHTML = '<svg class="w-4 h-4 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>';
    setTimeout(() => { btn.innerHTML = '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>'; }, 2000);
  });
}

function previewImg(input) {
  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = e => {
      document.getElementById('previewArea').classList.add('hidden');
      const img = document.getElementById('imgPreview');
      img.src = e.target.result;
      img.classList.remove('hidden');
    };
    reader.readAsDataURL(input.files[0]);
  }
}
</script>
</body>
</html>
