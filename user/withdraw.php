<?php
require_once __DIR__ . '/../config/config.php';
requireUser();

$user = getCurrentUser();
$db   = getDB();

$feePercent   = (float)getSetting('withdrawal_fee_percent', 5);
$minWithdraw  = (float)getSetting('min_withdrawal_usd', getSetting('min_withdrawal_ghs', 5));
$maxWithdraw  = (float)getSetting('max_withdrawal_usd', getSetting('max_withdrawal_ghs', 500));
$rate         = (float)getSetting('usd_to_ghs_rate', 15);

$hasBankDetails = $user['momo_number'] || $user['usdt_address'];
$hasActiveNonVip0 = hasActiveNonVip0Miner($user['id']);

$error = ''; $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $method    = $_POST['method'] ?? '';
    $amount    = (float)($_POST['amount'] ?? 0);
    $walletType = $_POST['wallet_type'] ?? 'mining'; // mining or referral

    // Check bank details
    if (!$hasBankDetails) {
        $error = 'Please add your withdrawal account first.';
    } elseif ($walletType === 'referral' && !$hasActiveNonVip0) {
        $error = 'You need an active miner (VIP 1 or higher) to withdraw referral earnings.';
    } elseif ($amount < $minWithdraw) {
        $error = "Minimum withdrawal is " . formatUsd($minWithdraw) . ".";
    } elseif ($amount > $maxWithdraw) {
        $error = "Maximum withdrawal is " . formatUsd($maxWithdraw) . ".";
    } else {
        // Check balance
        $availBal = $walletType === 'referral' ? $user['referral_earnings'] : $user['balance'];
        $feeAmt = round($amount * ($feePercent / 100), 2);
        $netAmt = $amount - $feeAmt;

        if ($amount > $availBal) {
            $error = 'Insufficient balance.';
        } else {
            // Deduct from balance
            if ($walletType === 'referral') {
                $db->prepare("UPDATE users SET referral_earnings = referral_earnings - ? WHERE id = ?")->execute([$amount, $user['id']]);
            } else {
                $db->prepare("UPDATE users SET balance = balance - ? WHERE id = ?")->execute([$amount, $user['id']]);
            }

            // Get destination
            if ($method === 'momo') {
                $dest = $user['momo_number'];
                $network = $user['momo_network'];
            } else {
                $dest = $user['usdt_address'];
                $network = 'TRC20';
            }

            $db->prepare("INSERT INTO transactions (user_id, type, amount_ghs, amount_usd, currency, status, method, momo_number, network, note) VALUES (?,?,?,?,'USD','pending',?,?,?,?)")
               ->execute([$user['id'], 'withdrawal', round($amount * $rate, 2), $amount, $method, $dest, $network, 'Fee: ' . $feeAmt . ' USD']);

            $success = 'Withdrawal request submitted! Net amount: ' . formatUsd($netAmt) . '. Processing in 24-48 hours.';
            // Refresh user
            $user = getCurrentUser();
        }
    }
}

$currentPage = 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title>Withdraw – <?= SITE_NAME ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/custom.css">
<link rel="icon" type="image/png" href="<?= SITE_URL ?>/logo.png">
</head>
<body class="bg-gray-100">
<div class="app-shell">

  <div class="top-bar">
    <div class="flex items-center gap-2">
      <a href="<?= SITE_URL ?>/user/dashboard.php" class="text-gray-400">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
      </a>
      <h1 class="font-bold text-gray-900">Withdraw Funds</h1>
    </div>
    <a href="<?= SITE_URL ?>/user/withdrawal-history.php" class="text-green-600 text-sm font-medium">History</a>
  </div>

  <div class="px-4 pt-4">
    <?php if ($error): ?>
    <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-4 text-sm"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
    <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl mb-4 text-sm"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <!-- Balance Tabs -->
    <div class="grid grid-cols-2 gap-3 mb-4">
      <div class="card text-center" style="margin-bottom:0; cursor:pointer;" onclick="selectWallet('mining')" id="miningCard">
        <p class="text-xs text-gray-500 mb-0.5">Mining Balance</p>
        <p class="font-black text-gray-900 text-lg"><?= formatUsd($user['balance']) ?></p>
        <p class="text-xs text-green-600 mt-0.5">Available</p>
      </div>
      <div class="card text-center" style="margin-bottom:0; cursor:pointer;" onclick="selectWallet('referral')" id="referralCard">
        <p class="text-xs text-gray-500 mb-0.5">Referral Balance</p>
        <p class="font-black text-gray-900 text-lg"><?= formatUsd($user['referral_earnings']) ?></p>
        <?php if (!$hasActiveNonVip0): ?>
        <p class="text-xs text-red-500 mt-0.5">🔒 Locked</p>
        <?php else: ?>
        <p class="text-xs text-green-600 mt-0.5">Available</p>
        <?php endif; ?>
      </div>
    </div>

    <?php if (!$hasActiveNonVip0): ?>
    <div class="bg-orange-50 border border-orange-200 rounded-xl p-3 mb-4 text-sm text-orange-700">
      🔒 <strong>Referral earnings are locked.</strong> Activate a VIP 1 or higher miner to unlock referral withdrawals.
    </div>
    <?php endif; ?>

    <?php if (!$hasBankDetails): ?>
    <div class="card text-center py-6">
      <div class="text-4xl mb-3">💳</div>
      <p class="font-semibold text-gray-800 mb-1">No Withdrawal Account</p>
      <p class="text-sm text-gray-500 mb-4">Add your bank/wallet details to withdraw</p>
      <a href="<?= SITE_URL ?>/user/bank-details.php" class="btn-primary" style="max-width:200px;margin:0 auto;font-size:13px;">Add Account</a>
    </div>
    <?php else: ?>

    <!-- Withdrawal Form -->
    <div class="card">
      <form method="POST" id="withdrawForm">
        <?= csrf_field() ?>
        <input type="hidden" name="wallet_type" id="walletType" value="mining">

        <div class="form-group">
          <label class="form-label">Select Withdrawal Method</label>
          <?php if ($user['usdt_address']): ?>
          <label class="method-card" style="margin-bottom:8px; cursor:pointer;">
            <input type="radio" name="method" value="usdt" class="accent-green-600" checked>
            <div class="w-10 h-10 rounded-xl bg-green-50 flex items-center justify-center flex-shrink-0">
              <span class="text-lg">💲</span>
            </div>
            <div>
              <p class="font-semibold text-gray-900 text-sm">USDT (TRC20)</p>
              <p class="text-xs text-gray-400 font-mono"><?= substr($user['usdt_address'], 0, 12) ?>...<?= substr($user['usdt_address'], -6) ?></p>
            </div>
          </label>
          <?php endif; ?>

          <?php if ($user['momo_number']): ?>
          <label class="method-card" style="margin-bottom:0; cursor:pointer;">
            <input type="radio" name="method" value="momo" class="accent-green-600" <?= !$user['usdt_address'] ? 'checked' : '' ?>>
            <div class="w-10 h-10 rounded-xl bg-yellow-50 flex items-center justify-center flex-shrink-0">
              <span class="text-lg">📱</span>
            </div>
            <div>
              <p class="font-semibold text-gray-900 text-sm">Mobile Money (<?= $user['momo_network'] ?>)</p>
              <p class="text-xs text-gray-400"><?= clean($user['momo_number']) ?></p>
            </div>
          </label>
          <?php endif; ?>
        </div>

        <div class="form-group">
          <label class="form-label">Amount (USD)</label>
          <p class="text-xs text-gray-400 mb-1">Min: <?= formatUsd($minWithdraw) ?> · Max: <?= formatUsd($maxWithdraw) ?></p>
          <input type="number" name="amount" id="amountInput" class="form-input" placeholder="Enter amount in USD" min="<?= $minWithdraw ?>" max="<?= $maxWithdraw ?>" step="0.01" required oninput="calcFee(this.value)">
        </div>

        <!-- Fee Breakdown -->
        <div id="feeBreakdown" class="bg-gray-50 rounded-xl p-3 mb-4 hidden text-sm">
          <div class="flex justify-between text-gray-600 mb-1">
            <span>Amount</span>
            <span id="feeAmount">$0.00</span>
          </div>
          <div class="flex justify-between text-red-500 mb-1">
            <span>Fee (<?= $feePercent ?>%)</span>
            <span id="feeDeduct">-$0.00</span>
          </div>
          <div class="flex justify-between text-green-600 font-bold border-t border-gray-200 pt-1 mb-1">
            <span>You Receive</span>
            <span id="feeNet">$0.00</span>
          </div>
          <div class="flex justify-between text-slate-500 text-xs border-t border-dashed border-gray-200 pt-1 hidden" id="momoConversionRow">
            <span>Equivalent Payout</span>
            <span id="feeMomoNet" class="font-semibold text-slate-800">GHS 0.00</span>
          </div>
        </div>

        <button type="submit" class="btn-primary">
          Request Withdrawal
        </button>
      </form>
    </div>

    <!-- Withdrawal Instructions -->
    <div class="card mt-4">
      <h3 class="font-bold text-gray-900 text-sm mb-3">📌 Withdrawal Instructions</h3>
      <ul class="space-y-2.5 text-xs text-gray-600">
        <li class="flex items-start gap-2">
          <span class="text-green-600 font-bold">•</span>
          <div>
            <strong>Processing Duration:</strong> All withdrawals are processed and sent to your account within <strong>24 hours</strong> of request submission.
          </div>
        </li>
        <li class="flex items-start gap-2">
          <span class="text-green-600 font-bold">•</span>
          <div>
            <strong>Working Days Only:</strong> Withdrawals are only processed on official working days (Monday to Friday). No transactions will be processed on weekends (Saturdays & Sundays).
          </div>
        </li>
        <li class="flex items-start gap-2">
          <span class="text-green-600 font-bold">•</span>
          <div>
            <strong>Withdrawal Fee:</strong> A platform processing fee of <strong><?= $feePercent ?>%</strong> is deducted from the requested amount.
          </div>
        </li>
        <li class="flex items-start gap-2">
          <span class="text-green-600 font-bold">•</span>
          <div>
            <strong>Actual Amount Received:</strong> The net amount you will receive (after fee deduction) is dynamically shown in the **Fee Breakdown** box above before you submit.
          </div>
        </li>
        <li class="flex items-start gap-2">
          <span class="text-green-600 font-bold">•</span>
          <div>
            <strong>Account Accuracy:</strong> Ensure your Mobile Money network details or USDT TRC20 wallet address is correct. BitMine is not responsible for transfers sent to incorrect details.
          </div>
        </li>
      </ul>
    </div>
    <?php endif; ?>

  </div>

  <?php include __DIR__ . '/../includes/user_nav.php'; ?>
</div>

<script>
const feePercent = <?= $feePercent ?>;
const miningBal = <?= $user['balance'] ?>;
const refBal    = <?= $user['referral_earnings'] ?>;
const hasNonVip0 = <?= $hasActiveNonVip0 ? 'true' : 'false' ?>;
const rate       = <?= $rate ?>;

function calcFee(val) {
  const amt = parseFloat(val) || 0;
  if (amt <= 0) { document.getElementById('feeBreakdown').classList.add('hidden'); return; }
  const fee = (amt * feePercent / 100).toFixed(2);
  const net = (amt - fee).toFixed(2);
  
  document.getElementById('feeAmount').textContent = '$' + parseFloat(amt).toFixed(2);
  document.getElementById('feeDeduct').textContent = '-$' + fee;
  document.getElementById('feeNet').textContent = '$' + net;

  const isMomo = document.querySelector('input[name="method"]:checked')?.value === 'momo';
  const momoRow = document.getElementById('momoConversionRow');
  if (isMomo) {
    const netGhs = (net * rate).toFixed(2);
    document.getElementById('feeMomoNet').textContent = 'GHS ' + netGhs + ' (Rate: ' + rate + ')';
    momoRow.classList.remove('hidden');
  } else {
    momoRow.classList.add('hidden');
  }

  document.getElementById('feeBreakdown').classList.remove('hidden');
}

// Add event listener to method radio check updates
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('input[name="method"]').forEach(el => {
    el.addEventListener('change', () => {
      calcFee(document.getElementById('amountInput').value);
    });
  });
});

let selectedWallet = 'mining';

function selectWallet(type) {
  if (type === 'referral' && !hasNonVip0) {
    alert('You need an active VIP 1+ miner to withdraw referral earnings.');
    return;
  }
  selectedWallet = type;
  document.getElementById('walletType').value = type;

  const mCard = document.getElementById('miningCard');
  const rCard = document.getElementById('referralCard');
  if (type === 'mining') {
    mCard.style.borderColor = '#16a34a';
    mCard.style.boxShadow = '0 0 0 2px rgba(22,163,74,0.2)';
    rCard.style.borderColor = '#e5e7eb';
    rCard.style.boxShadow = '';
    document.getElementById('amountInput').max = miningBal;
  } else {
    rCard.style.borderColor = '#16a34a';
    rCard.style.boxShadow = '0 0 0 2px rgba(22,163,74,0.2)';
    mCard.style.borderColor = '#e5e7eb';
    mCard.style.boxShadow = '';
    document.getElementById('amountInput').max = refBal;
  }
}

// Default select mining
selectWallet('mining');
</script>
</body>
</html>
