<?php
require_once __DIR__ . '/../config/config.php';
requireUser();

$user = getCurrentUser();
$db   = getDB();
$rate = (float) getSetting('usd_to_ghs_rate', 15);

// Handle miner activation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'activate') {
    csrf_verify();
    $planId = (int)($_POST['plan_id'] ?? 0);

    // Get plan
    $stmt = $db->prepare("SELECT * FROM miner_plans WHERE id = ? AND status = 'active'");
    $stmt->execute([$planId]);
    $plan = $stmt->fetch();

    if (!$plan) {
        setFlash('error', 'Invalid miner plan.');
    } else {
        $costUsd = (float)$plan['cost_usd'];
        $costGhs = usdToGhs($costUsd);

        // Check VIP 0 once only
        if ($plan['vip_badge'] == 0 && hasActivatedVip0($user['id'])) {
            setFlash('error', 'VIP 0 miner can only be activated once.');
        } elseif ($costUsd > 0 && $user['balance'] < $costUsd) {
            setFlash('error', 'Insufficient balance. Please deposit first.');
        } else {
            // Deduct balance for paid plans (in USD)
            if ($costUsd > 0) {
                $db->prepare("UPDATE users SET balance = balance - ? WHERE id = ?")->execute([$costUsd, $user['id']]);
                // Record purchase transaction in USD
                $db->prepare("INSERT INTO transactions (user_id, type, amount_ghs, amount_usd, currency, status, method, note) VALUES (?,?,?,?,'USD','completed',NULL,'Miner activation: ".$plan['name']."')")
                   ->execute([$user['id'], 'deposit', -$costGhs, -$costUsd]);
            }

            // Calculate first earning time
            $now = date('Y-m-d H:i:s');
            $nextEarning = date('Y-m-d H:i:s', strtotime($now . ' +24 hours'));

            // Activate miner
            $stmt = $db->prepare("INSERT INTO user_miners (user_id, plan_id, activated_at, next_earning_at, status) VALUES (?,?,?,?,'active')");
            $stmt->execute([$user['id'], $planId, $now, $nextEarning]);
            $minerActivationId = $db->lastInsertId();

            // Update user VIP level
            $db->prepare("UPDATE users SET vip_level = GREATEST(vip_level, ?) WHERE id = ?")->execute([$plan['vip_badge'], $user['id']]);

            // Process referral activation bonus (30% to referrer if plan costs money, in USD)
            if ($costUsd > 0 && $user['referred_by']) {
                $refUser = $db->query("SELECT * FROM users WHERE id = " . $user['referred_by'])->fetch();
                if ($refUser) {
                    $bonusUsd = round($costUsd * 0.30, 2);
                    $bonusGhs = round($costGhs * 0.30, 2);
                    $db->prepare("UPDATE users SET referral_earnings = referral_earnings + ?, total_earnings = total_earnings + ? WHERE id = ?")->execute([$bonusUsd, $bonusUsd, $refUser['id']]);
                    $db->prepare("INSERT INTO transactions (user_id, type, amount_ghs, amount_usd, currency, status, note) VALUES (?,?,?,?,'USD','completed','Referral activation bonus from: ".$user['full_name']."')")
                       ->execute([$refUser['id'], 'referral_bonus', $bonusGhs, $bonusUsd]);
                    $db->prepare("INSERT INTO referral_earnings (referrer_id, referred_user_id, user_miner_id, type, amount_ghs, amount_usd) VALUES (?,?,?,'activation_bonus',?,?)")
                       ->execute([$refUser['id'], $user['id'], $minerActivationId, $bonusGhs, $bonusUsd]);
                }
            }

            setFlash('success', 'Miner activated successfully! First earnings in 24 hours.');
        }
    }
    header('Location: ' . SITE_URL . '/user/miners.php');
    exit;
}

// Get all active plans
$plans = $db->query("SELECT * FROM miner_plans WHERE status = 'active' ORDER BY vip_badge ASC, cost_usd ASC")->fetchAll();
$vip0Used = hasActivatedVip0($user['id']);

$currentPage = 'miners';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title>Miners – <?= SITE_NAME ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/custom.css">
<link rel="icon" type="image/png" href="<?= SITE_URL ?>/logo.png">
</head>
<body class="bg-gray-100">
<div class="app-shell">

  <!-- Top Bar -->
  <div class="top-bar">
    <div>
      <h1 class="font-bold text-gray-900">Choose Your Miner</h1>
      <p class="text-xs text-gray-500">The more you invest, the more you earn</p>
    </div>
    <a href="<?= SITE_URL ?>/user/my-miners.php" class="text-green-600 text-sm font-medium">My Miners</a>
  </div>

  <div class="px-4 pt-4 pb-4">
    <?= showFlash() ?>

    <!-- Balance Info -->
    <div class="bg-green-50 border border-green-200 rounded-xl px-4 py-3 mb-4 flex items-center justify-between">
      <div>
        <p class="text-xs text-green-700">Available Balance</p>
        <p class="font-bold text-green-800"><?= formatUsd($user['balance']) ?></p>
      </div>
      <a href="<?= SITE_URL ?>/user/deposit.php" class="text-xs bg-green-600 text-white px-3 py-1.5 rounded-lg font-semibold">+ Deposit</a>
    </div>

    <!-- Miner Plans -->
    <?php foreach ($plans as $plan):
      $costUsd = (float)$plan['cost_usd'];
      $isVip0 = $plan['vip_badge'] == 0;
      $canAfford = $isVip0 ? !$vip0Used : ($user['balance'] >= $costUsd);
    ?>
    <div class="miner-card">
      <div class="flex items-start gap-3">
        <!-- Miner Image -->
        <div class="w-20 h-20 bg-gray-50 rounded-xl flex items-center justify-center flex-shrink-0 border border-gray-100">
          <?php if ($plan['image']): ?>
          <img src="<?= SITE_URL ?>/assets/uploads/<?= clean($plan['image']) ?>" class="w-16 h-16 object-contain">
          <?php else: ?>
          <span class="text-4xl">⛏️</span>
          <?php endif; ?>
        </div>
        <!-- Info -->
        <div class="flex-1">
          <div class="flex items-center gap-2 mb-1">
            <h3 class="font-bold text-gray-900 text-sm"><?= clean($plan['name']) ?></h3>
            <span class="vip-badge vip-<?= $plan['vip_badge'] ?>">VIP <?= $plan['vip_badge'] ?></span>
          </div>
          <div class="grid grid-cols-2 gap-x-4 gap-y-1 text-xs text-gray-500 mb-2">
            <div>Daily Profit: <strong class="text-gray-800"><?= formatUsd($plan['daily_profit_usd']) ?></strong></div>
            <div>Duration: <strong class="text-gray-800"><?= $plan['duration_days'] ?> Days</strong></div>
          </div>
          <p class="text-xs text-green-600 font-semibold">Total Profit: <?= formatUsd($plan['total_profit_usd']) ?></p>
        </div>
      </div>

      <!-- Price & Buy Row -->
      <div class="flex items-center justify-between mt-3 pt-3 border-t border-gray-100">
        <div>
          <span class="text-xl font-black text-gray-900">
            <?= $isVip0 ? '<span class="text-green-600">FREE</span>' : formatUsd($costUsd) ?>
          </span>
          <?php if ($isVip0 && $vip0Used): ?>
          <span class="text-xs text-red-500 ml-1">(Already activated)</span>
          <?php endif; ?>
        </div>
        <?php if ($isVip0 && $vip0Used): ?>
        <button disabled class="px-4 py-2 rounded-xl bg-gray-200 text-gray-500 text-sm font-semibold cursor-not-allowed">Activated</button>
        <?php elseif (!$isVip0 && !$canAfford): ?>
        <a href="<?= SITE_URL ?>/user/deposit.php" class="px-4 py-2 rounded-xl bg-orange-500 text-white text-sm font-semibold">Deposit</a>
        <?php else: ?>
        <button onclick="confirmActivate(<?= $plan['id'] ?>, '<?= addslashes($plan['name']) ?>', '<?= $isVip0 ? "FREE" : formatUsd($costUsd) ?>')"
                class="px-4 py-2 rounded-xl bg-green-600 text-white text-sm font-semibold hover:bg-green-700 transition">
          <?= $isVip0 ? 'Activate Free' : 'Buy Now' ?>
        </button>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>

    <?php if (empty($plans)): ?>
    <div class="text-center py-12 text-gray-400">
      <div class="text-5xl mb-3">⛏️</div>
      <p class="font-semibold">No miners available</p>
      <p class="text-sm">Check back soon!</p>
    </div>
    <?php endif; ?>
  </div>

  <?php include __DIR__ . '/../includes/user_nav.php'; ?>
</div>

<!-- Confirm Modal -->
<div id="activateModal" class="modal-overlay hidden" onclick="if(event.target===this)closeModal()">
  <div class="modal-box">
    <h3 class="text-lg font-bold text-gray-900 mb-2">Confirm Activation</h3>
    <p class="text-gray-600 text-sm mb-1">You are about to activate:</p>
    <p class="font-bold text-gray-900 mb-1" id="modalMinerName"></p>
    <p class="text-gray-600 text-sm mb-4">Cost: <strong id="modalMinerCost" class="text-green-600"></strong></p>
    <form method="POST" id="activateForm">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="activate">
      <input type="hidden" name="plan_id" id="activatePlanId">
      <div class="flex gap-3">
        <button type="button" onclick="closeModal()" class="flex-1 py-3 rounded-xl border border-gray-200 text-gray-600 font-semibold text-sm">Cancel</button>
        <button type="submit" class="flex-1 py-3 rounded-xl bg-green-600 text-white font-semibold text-sm">Confirm</button>
      </div>
    </form>
  </div>
</div>

<script>
function confirmActivate(id, name, cost) {
  document.getElementById('activatePlanId').value = id;
  document.getElementById('modalMinerName').textContent = name;
  document.getElementById('modalMinerCost').textContent = cost;
  document.getElementById('activateModal').classList.remove('hidden');
}
function closeModal() {
  document.getElementById('activateModal').classList.add('hidden');
}
</script>
</body>
</html>
