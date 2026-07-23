<?php
require_once __DIR__ . '/../config/config.php';
requireUser();

$user = getCurrentUser();
$db   = getDB();

$momoNumber  = getSetting('momo_number');
$momoName    = getSetting('momo_name');
$momoProvider= getSetting('momo_provider');
$rate        = (float)getSetting('usd_to_ghs_rate', 15);
$minUSDT     = (float)getSetting('min_deposit_usdt', 10);
$minGHS      = $minUSDT * $rate;

if (!$momoNumber) {
    setFlash('info', 'MOMO deposit option will come soon. Please use USDT for now.');
    header('Location: ' . SITE_URL . '/user/deposit.php');
    exit;
}

$error = ''; $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $amountUsd = (float)($_POST['amount_usd'] ?? 0);
    $senderNumber = trim($_POST['sender_number'] ?? '');

    if ($amountUsd < $minUSDT) {
        $error = "Minimum deposit is " . formatUsd($minUSDT) . ".";
    } elseif (empty($senderNumber)) {
        $error = "Please enter your mobile money number.";
    } else {
        $amountGhs = round($amountUsd * $rate, 2);
        $stmt = $db->prepare("INSERT INTO transactions (user_id, type, amount_ghs, amount_usd, currency, status, method, momo_number, network) VALUES (?,?,?,?,'USD','pending','momo',?,?)");
        $stmt->execute([$user['id'], 'deposit', $amountGhs, $amountUsd, $senderNumber, $momoProvider]);
        $success = 'Deposit submitted! Your account will be credited with ' . formatUsd($amountUsd) . ' after verification (usually within 30 minutes).';
    }
}

$currentPage = 'deposit';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title>Deposit MOMO – <?= SITE_NAME ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/custom.css">
<link rel="icon" type="image/png" href="<?= SITE_URL ?>/logo.png">
</head>
<body class="bg-gray-100">
<div class="app-shell">

  <div class="top-bar">
    <div class="flex items-center gap-2">
      <a href="<?= SITE_URL ?>/user/deposit.php" class="text-gray-400">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
      </a>
      <h1 class="font-bold text-gray-900">Deposit with Mobile Money</h1>
    </div>
  </div>

  <div class="px-4 pt-4">
    <?php if ($error): ?>
    <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-4 text-sm"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
    <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl mb-4 text-sm"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <div class="card mb-4">
      <h3 class="font-bold text-gray-900 mb-1">Send the exact amount to the number below using MOMO.</h3>
      <div class="space-y-3 mt-3">
        <div class="bg-gray-50 rounded-xl p-3">
          <p class="text-xs text-gray-500 mb-0.5">Provider</p>
          <p class="font-semibold text-gray-800"><?= clean($momoProvider) ?></p>
        </div>
        <div class="bg-gray-50 rounded-xl p-3">
          <p class="text-xs text-gray-500 mb-0.5">Name</p>
          <p class="font-semibold text-gray-800"><?= clean($momoName) ?></p>
        </div>
        <div class="bg-gray-50 rounded-xl p-3 flex items-center justify-between">
          <div>
            <p class="text-xs text-gray-500 mb-0.5">Mobile Number</p>
            <p class="font-bold text-gray-900 text-lg tracking-wider"><?= clean($momoNumber) ?></p>
          </div>
          <button onclick="copyText('<?= clean($momoNumber) ?>')" class="copy-btn">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
            Copy
          </button>
        </div>
      </div>
    </div>

    <!-- Rate Info -->
    <div class="bg-blue-50 border border-blue-200 rounded-xl p-3 mb-4 text-sm text-blue-700">
      <strong>Rate:</strong> $1 = GHS <?= $rate ?> &nbsp;·&nbsp; Min: <?= formatUsd($minUSDT) ?> (GHS <?= number_format($minGHS, 2) ?>)
    </div>

    <!-- Confirm Form -->
    <div class="card mb-4">
      <h3 class="font-bold text-gray-900 mb-3">Confirm Your Payment</h3>
      <form method="POST">
        <?= csrf_field() ?>
        <div class="form-group">
          <label class="form-label">Amount to Deposit (USD)</label>
          <input type="number" name="amount_usd" id="usdAmountInput" class="form-input" placeholder="Enter amount in USD (e.g. 50)" min="<?= $minUSDT ?>" step="0.01" required oninput="calcGhs(this.value)">
        </div>

        <div class="bg-gray-50 rounded-xl p-3 mb-4 text-sm text-gray-600 border border-gray-100 hidden" id="conversionBox">
          <div class="flex justify-between">
            <span>Equivalent in Cedis:</span>
            <span class="font-bold text-green-700" id="ghsOutput">GHS 0.00</span>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Your MOMO Number (Sender)</label>
          <input type="tel" name="sender_number" class="form-input" placeholder="055 123 4567" required>
        </div>
        <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-3 mb-4 text-xs text-yellow-700">
          ⚠️ Send the <strong>exact GHS amount</strong> listed above. Your deposit will be verified and credited as USD.
        </div>
        <button type="submit" class="btn-primary">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
          I Have Sent
        </button>
      </form>
    </div>
  </div>

  <?php include __DIR__ . '/../includes/user_nav.php'; ?>
</div>
<script>
const rate = <?= $rate ?>;
function calcGhs(val) {
  const usd = parseFloat(val) || 0;
  const box = document.getElementById('conversionBox');
  if (usd <= 0) {
    box.classList.add('hidden');
    return;
  }
  const ghs = (usd * rate).toFixed(2);
  document.getElementById('ghsOutput').textContent = 'GHS ' + parseFloat(ghs).toLocaleString(undefined, {minimumFractionDigits:2});
  box.classList.remove('hidden');
}

function copyText(text) {
  navigator.clipboard.writeText(text).then(() => alert('Copied: ' + text));
}
</script>
</body>
</html>
