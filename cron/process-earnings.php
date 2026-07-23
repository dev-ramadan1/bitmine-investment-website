<?php
// BitMine - Daily Earnings Processor
// Run this every minute via cron: * * * * * php /path/to/cron/process-earnings.php
// Or call via browser (secured with token)

$token = $_GET['token'] ?? $_SERVER['argv'][1] ?? '';
$validToken = 'bitmine_cron_secret_2024';

if (PHP_SAPI !== 'cli' && $token !== $validToken) {
    http_response_code(403);
    die('Unauthorized');
}

require_once __DIR__ . '/../config/config.php';

$db  = getDB();
$now = date('Y-m-d H:i:s');
$rate = (float) getSetting('usd_to_ghs_rate', 15);

echo "[" . $now . "] Processing earnings...\n";

// Get all active miners that are due for earnings
$stmt = $db->prepare("
    SELECT um.*, mp.daily_profit_usd, mp.duration_days, mp.vip_badge, mp.name as plan_name, mp.cost_usd,
           u.referred_by, u.id as uid, u.full_name
    FROM user_miners um
    JOIN miner_plans mp ON um.plan_id = mp.id
    JOIN users u ON um.user_id = u.id
    WHERE um.status = 'active' AND um.next_earning_at <= ?
");
$stmt->execute([$now]);
$dueMiners = $stmt->fetchAll();

echo "Found " . count($dueMiners) . " miners due for earnings.\n";

foreach ($dueMiners as $miner) {
    $dailyUsd  = (float)$miner['daily_profit_usd'];
    $dailyGhs  = round($dailyUsd * $rate, 2);
    $userId    = $miner['user_id'];
    $minerId   = $miner['id'];

    // Credit daily profit (in USD) to user balance
    $db->prepare("UPDATE users SET balance = balance + ?, total_earnings = total_earnings + ? WHERE id = ?")
       ->execute([$dailyUsd, $dailyUsd, $userId]);

    // Record transaction in USD
    $db->prepare("INSERT INTO transactions (user_id, type, amount_ghs, amount_usd, currency, status, note) VALUES (?,?,?,?,'USD','completed','Daily profit from: ".$miner['plan_name']."')")
       ->execute([$userId, 'mining_profit', $dailyGhs, $dailyUsd]);

    // Increment days completed
    $newDays = $miner['days_completed'] + 1;
    $isComplete = $newDays >= $miner['duration_days'];

    // Calculate next earning time (24h from last)
    $lastEarning = $miner['last_earning_at'] ?? $miner['activated_at'];
    $nextEarning = date('Y-m-d H:i:s', strtotime($lastEarning . ' +24 hours'));
    if ($isComplete && $miner['last_earning_at']) {
        $nextEarning = date('Y-m-d H:i:s', strtotime($miner['last_earning_at'] . ' +24 hours'));
    }

    $db->prepare("UPDATE user_miners SET days_completed = ?, last_earning_at = ?, next_earning_at = ?, status = ? WHERE id = ?")
       ->execute([$newDays, $now, $isComplete ? null : $nextEarning, $isComplete ? 'completed' : 'active', $minerId]);

    echo "  ✓ User #{$userId} credited " . formatUsd($dailyUsd) . " for " . $miner['plan_name'] . " (Day {$newDays}/{$miner['duration_days']})" . ($isComplete ? ' [COMPLETED]' : '') . "\n";

    // ─── Process Referral Earnings ───────────────────────────────────────────
    // Level 1 referrer gets 3% of this user's daily earnings (in USD)
    if ($miner['referred_by']) {
        $l1UserId = $miner['referred_by'];
        $l1AmountUsd = round($dailyUsd * 0.03, 2);
        $l1AmountGhs = round($l1AmountUsd * $rate, 2);

        $db->prepare("UPDATE users SET referral_earnings = referral_earnings + ?, total_earnings = total_earnings + ? WHERE id = ?")
           ->execute([$l1AmountUsd, $l1AmountUsd, $l1UserId]);
        $db->prepare("INSERT INTO transactions (user_id, type, amount_ghs, amount_usd, currency, status, note) VALUES (?,?,?,?,'USD','completed','L1 referral earning from: ".$miner['full_name']."')")
           ->execute([$l1UserId, 'referral_earning', $l1AmountGhs, $l1AmountUsd]);
        $db->prepare("INSERT INTO referral_earnings (referrer_id, referred_user_id, user_miner_id, type, amount_ghs, amount_usd) VALUES (?,?,?,'daily_l1',?,?)")
           ->execute([$l1UserId, $userId, $minerId, $l1AmountGhs, $l1AmountUsd]);

        echo "    → L1 referrer #{$l1UserId} gets " . formatUsd($l1AmountUsd) . "\n";

        // Level 2: get L1's referrer (1% of daily profit in USD)
        $l1User = $db->query("SELECT referred_by FROM users WHERE id = $l1UserId")->fetch();
        if ($l1User && $l1User['referred_by']) {
            $l2UserId = $l1User['referred_by'];
            $l2AmountUsd = round($dailyUsd * 0.01, 2);
            $l2AmountGhs = round($l2AmountUsd * $rate, 2);

            $db->prepare("UPDATE users SET referral_earnings = referral_earnings + ?, total_earnings = total_earnings + ? WHERE id = ?")
               ->execute([$l2AmountUsd, $l2AmountUsd, $l2UserId]);
            $db->prepare("INSERT INTO transactions (user_id, type, amount_ghs, amount_usd, currency, status, note) VALUES (?,?,?,?,'USD','completed','L2 referral earning from: ".$miner['full_name']."')")
               ->execute([$l2UserId, 'referral_earning', $l2AmountGhs, $l2AmountUsd]);
            $db->prepare("INSERT INTO referral_earnings (referrer_id, referred_user_id, user_miner_id, type, amount_ghs, amount_usd) VALUES (?,?,?,'daily_l2',?,?)")
               ->execute([$l2UserId, $userId, $minerId, $l2AmountGhs, $l2AmountUsd]);

            echo "    → L2 referrer #{$l2UserId} gets " . formatUsd($l2AmountUsd) . "\n";
        }
    }
}

echo "\n[" . date('Y-m-d H:i:s') . "] Done processing earnings.\n";
