<?php
require_once __DIR__ . '/config/config.php';

$db = getDB();

// Get latest completed withdrawals for single-row flip ticker
$tickerTx = $db->query("
    SELECT u.full_name, t.amount_ghs, t.amount_usd, t.currency
    FROM transactions t JOIN users u ON t.user_id = u.id
    WHERE t.type = 'withdrawal' AND t.status = 'completed'
    ORDER BY t.processed_at DESC LIMIT 12
")->fetchAll();

// Get single HIGHEST miner plan for homepage preview
$plans = $db->query("
    SELECT * FROM miner_plans WHERE status = 'active'
    ORDER BY vip_badge DESC, cost_usd DESC LIMIT 1
")->fetchAll();

$rate        = (float) getSetting('usd_to_ghs_rate', 15);
$currentPage = 'home';

// ── User-specific data (only if logged in) ────────────────────────────────────
$availableSpins = 0;
$todayMining    = 0;
$loggedUser     = null;

if (isLoggedIn()) {
    $loggedUser = getCurrentUser();
    $uid        = $loggedUser['id'];

    // Today's mining profit (no referral earnings)
    $stmt = $db->prepare("
        SELECT COALESCE(SUM(amount_usd), 0) FROM transactions
        WHERE user_id = ? AND type = 'mining_profit' AND DATE(created_at) = CURDATE()
    ");
    $stmt->execute([$uid]);
    $todayMining = (float) $stmt->fetchColumn();

    // Spins used
    $usedStmt = $db->prepare("SELECT COUNT(*) FROM user_spins WHERE user_id = ?");
    $usedStmt->execute([$uid]);
    $usedSpins = (int) $usedStmt->fetchColumn();

    // Referral depositors
    $refStmt = $db->prepare("
        SELECT COUNT(DISTINCT t.user_id) FROM transactions t
        JOIN users ru ON t.user_id = ru.id
        WHERE ru.referred_by = ? AND t.type = 'deposit' AND t.status = 'completed'
    ");
    $refStmt->execute([$uid]);
    $refDeposits = (int) $refStmt->fetchColumn();

    $availableSpins = max(0, 1 + $refDeposits - $usedSpins);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title><?= SITE_NAME ?> – The Smart Way to Mine Bitcoin</title>
<meta name="description" content="BitMine is a secure, transparent, and profitable Bitcoin mining platform. Purchase mining machines and earn daily profits.">
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/custom.css">
<link rel="icon" type="image/png" href="<?= SITE_URL ?>/logo.png">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
<style>
  body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f1f5f9; color: #1e293b; }
  .app-shell { background-color: #ffffff; max-width: 430px; margin: 0 auto; min-height: 100vh; box-shadow: 0 10px 50px rgba(0,0,0,0.08); }
  .top-bar { background-color: rgba(255,255,255,0.85); backdrop-filter: blur(12px); border-bottom: 1px solid rgba(0,0,0,0.05); }
  .nav-card { background: #ffffff; border: 1px solid rgba(0,0,0,0.06); box-shadow: 0 4px 12px rgba(0,0,0,0.02); }
  .btn-gradient { background: linear-gradient(135deg, #10b981 0%, #059669 100%); box-shadow: 0 4px 14px rgba(16,185,129,0.25); transition: all 0.3s ease; }
  .btn-gradient:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(16,185,129,0.4); }
  .glass-card { background: #ffffff; border: 1px solid rgba(0,0,0,0.06); border-radius: 20px; box-shadow: 0 4px 20px rgba(0,0,0,0.02); }
  .text-grotesk { font-family: 'Space Grotesk', sans-serif; }
  .hero-section { height: 220px; border-radius: 24px; overflow: hidden; position: relative; background: url('<?= SITE_URL ?>/hero1.png') center/cover no-repeat; box-shadow: 0 10px 30px rgba(0,0,0,0.15); }
  .hero-overlay { position: absolute; inset: 0; background: linear-gradient(180deg, rgba(0,0,0,0.1) 0%, rgba(0,0,0,0.7) 100%); display: flex; flex-direction: column; justify-content: flex-end; padding: 20px; }

  /* ── Flip Ticker ─────────────────────────────────── */
  .flip-wrap { perspective: 900px; background: #f8fafc; border: 1px solid rgba(0,0,0,0.04); border-radius: 16px; padding: 10px 12px; }
  .flip-item { transform-style: preserve-3d; transition: transform 0.38s ease, opacity 0.38s ease; }

  /* ── Spin Card ───────────────────────────────────── */
  .spin-card {
    background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 60%, #a21caf 100%);
    border-radius: 20px; position: relative; overflow: hidden;
    box-shadow: 0 8px 24px rgba(79,70,229,0.35);
  }
  .spin-card::before { content:''; position:absolute; top:-25px; right:-25px; width:90px; height:90px; background:rgba(255,255,255,0.09); border-radius:50%; }
  .spin-card::after  { content:''; position:absolute; bottom:-15px; left:-15px; width:70px; height:70px; background:rgba(255,255,255,0.06); border-radius:50%; }
  .notif-dot { position:absolute; top:-3px; right:-3px; width:13px; height:13px; background:#ef4444; border-radius:50%; border:2px solid white; animation: pulse-dot 1.4s infinite; }
  @keyframes pulse-dot { 0%,100%{transform:scale(1);} 50%{transform:scale(1.35);} }

  /* ── Earnings Card ───────────────────────────────── */
  .earnings-card {
    background: linear-gradient(135deg, #059669 0%, #065f46 100%);
    border-radius: 20px; position: relative; overflow: hidden;
    box-shadow: 0 8px 24px rgba(5,150,105,0.3);
  }
  .earnings-card::before { content:''; position:absolute; top:-20px; right:-20px; width:80px; height:80px; background:rgba(255,255,255,0.07); border-radius:50%; }

  /* ── Spin Wheel Modal ────────────────────────────── */
  .spin-modal-overlay {
    position: fixed; inset: 0; background: rgba(0,0,0,0.88);
    z-index: 9999; display: flex; align-items: center; justify-content: center;
    backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px);
  }
  .spin-modal {
    background: #0f172a; border-radius: 28px; padding: 24px 20px 28px;
    max-width: 360px; width: 93%; position: relative;
    border: 1px solid rgba(255,255,255,0.09);
    box-shadow: 0 30px 90px rgba(0,0,0,0.6);
  }
  .wheel-pointer {
    position: absolute; top: -16px; left: 50%; transform: translateX(-50%);
    width: 0; height: 0;
    border-left: 13px solid transparent;
    border-right: 13px solid transparent;
    border-bottom: 30px solid #f59e0b;
    filter: drop-shadow(0 3px 6px rgba(245,158,11,0.55));
    z-index: 10;
  }

  /* ── Prize Popup ─────────────────────────────────── */
  .prize-popup-overlay {
    position: fixed; inset: 0; z-index: 10000;
    display: flex; align-items: center; justify-content: center;
    background: rgba(0,0,0,0.5); backdrop-filter: blur(4px);
  }
  .prize-popup-card {
    background: #0f172a; border: 2px solid #f59e0b; border-radius: 24px;
    padding: 36px 28px; text-align: center; max-width: 300px; width: 90%;
    box-shadow: 0 0 70px rgba(245,158,11,0.3);
    animation: popIn 0.4s cubic-bezier(0.175,0.885,0.32,1.275);
  }
  @keyframes popIn { from{transform:scale(0.4);opacity:0;} to{transform:scale(1);opacity:1;} }

  /* ── Confetti ────────────────────────────────────── */
  @keyframes confettiFall {
    0%   { transform: translateY(-30px) rotate(0deg);   opacity: 1; }
    100% { transform: translateY(700px) rotate(720deg); opacity: 0; }
  }
</style>
</head>
<body>
<div class="app-shell pb-24">

  <!-- ── Top Bar ──────────────────────────────────────────────────────────── -->
  <div class="top-bar flex items-center justify-between px-5 py-4 sticky top-0 z-50">
    <div class="flex items-center gap-2.5">
      <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-green-500 to-emerald-400 flex items-center justify-center shadow-lg shadow-green-500/10">
        <img src="<?= SITE_URL ?>/logo.png" alt="BitMine" class="w-6 h-6 object-contain">
      </div>
      <span class="text-grotesk text-xl font-bold tracking-tight text-slate-800">Bit<span class="text-emerald-500">Mine</span></span>
    </div>
    <div class="flex items-center gap-3">
      <?php if (isLoggedIn()): ?>
      <a href="<?= SITE_URL ?>/user/dashboard.php" class="w-9 h-9 rounded-xl bg-slate-100 border border-slate-200 flex items-center justify-center hover:bg-slate-200 transition">
        <svg class="w-5 h-5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/></svg>
      </a>
      <?php else: ?>
      <a href="<?= SITE_URL ?>/login.php" class="text-xs bg-slate-100 text-slate-700 border border-slate-200 px-3 py-1.5 rounded-xl font-semibold hover:bg-slate-200 transition">Sign In</a>
      <?php endif; ?>
    </div>
  </div>

  <div class="px-4 pt-4 space-y-5">

    <!-- ── Hero ─────────────────────────────────────────────────────────── -->
    <div class="hero-section">
      <div class="hero-overlay">
        <span class="text-emerald-400 text-[10px] font-extrabold tracking-widest uppercase bg-emerald-500/20 px-2.5 py-1 rounded-full mb-2 self-start backdrop-blur-sm">LAUNCH OFFER</span>
        <h2 class="text-white text-xl font-extrabold leading-tight mb-1.5 text-grotesk drop-shadow">The Smart Way to Mine Bitcoin</h2>
        <p class="text-slate-200 text-xs mb-3 font-medium drop-shadow">Start earning automated daily returns today.</p>
        <a href="<?= SITE_URL ?>/user/miners.php" class="inline-flex items-center gap-1.5 btn-gradient text-white px-4 py-2 rounded-xl font-bold text-xs self-start">
          ⚡ Activate Free Miner
        </a>
      </div>
    </div>

    <!-- ── Quick Stats ────────────────────────────────────────────────── -->
    <div class="grid grid-cols-4 gap-2.5">
      <?php
      $features = [
        ['🔒', 'Secured',   'SSL Tech'],
        ['🛡️', 'Moderated', 'Local Mod'],
        ['⚡', 'Fast Cash', 'Instant'],
        ['📈', 'Earning',   'Passive'],
      ];
      foreach ($features as $f): ?>
      <div class="nav-card rounded-2xl p-2.5 text-center flex flex-col justify-between min-h-[76px]">
        <span class="text-lg mb-1 block"><?= $f[0] ?></span>
        <div>
          <p class="text-[10px] font-extrabold text-slate-800 leading-none mb-0.5"><?= $f[1] ?></p>
          <p class="text-[8px] text-slate-400 font-semibold uppercase leading-none"><?= $f[2] ?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- ── Spin to Win + Today's Earnings (logged-in only) ───────────── -->
    <?php if (isLoggedIn()): ?>
    <div class="grid grid-cols-2 gap-3">

      <!-- Spin to Win Card -->
      <div class="spin-card p-4 text-white cursor-pointer active:scale-95 transition-transform select-none"
           id="openSpinBtn" style="min-height:114px;">
        <div class="relative inline-block mb-2">
          <div class="w-10 h-10 rounded-2xl bg-white/15 flex items-center justify-center text-xl">🎡</div>
          <?php if ($availableSpins > 0): ?>
          <span class="notif-dot" id="spinNotifDot"></span>
          <?php endif; ?>
        </div>
        <p class="text-[10px] font-bold text-purple-200 uppercase tracking-wider mb-0.5">Spin to Win</p>
        <p class="text-lg font-black leading-tight" id="spinCardCount">
          <?= $availableSpins ?> Spin<?= $availableSpins !== 1 ? 's' : '' ?>
        </p>
        <p class="text-[10px] text-purple-300 mt-1"><?= $availableSpins > 0 ? 'Tap to spin! 🎉' : 'No spins yet' ?></p>
      </div>

      <!-- Today's Earnings Card -->
      <div class="earnings-card p-4 text-white" style="min-height:114px;">
        <div class="w-10 h-10 rounded-2xl bg-white/15 flex items-center justify-center text-xl mb-2">💰</div>
        <p class="text-[10px] font-bold text-emerald-200 uppercase tracking-wider mb-0.5">Today's Earnings</p>
        <p class="text-lg font-black leading-tight">$<?= number_format($todayMining, 2) ?></p>
        <p class="text-[10px] text-emerald-300 mt-1">Mining profit only</p>
      </div>

    </div>
    <?php endif; ?>

    <!-- ── Live Withdrawals – Single-Row Flip ───────────────────────── -->
    <div class="space-y-2.5">
      <div class="flex items-center justify-between">
        <h3 class="text-sm font-extrabold text-slate-800 text-grotesk tracking-wide uppercase flex items-center gap-1.5">
          <span>🔔</span> Live Withdrawals
        </h3>
        <span class="text-[10px] text-emerald-600 font-bold bg-emerald-100 px-2 py-0.5 rounded-full animate-pulse">Realtime</span>
      </div>

      <div class="flip-wrap">
        <div id="flipTickerItem" class="flip-item flex items-center justify-between bg-white border border-slate-100 rounded-xl px-3 py-2.5 shadow-sm">
          <div class="flex items-center gap-2.5">
            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse flex-shrink-0"></span>
            <span class="font-mono text-slate-500 text-xs font-semibold" id="flipPhone">05954XXXXX</span>
          </div>
          <span class="text-emerald-600 font-extrabold text-xs uppercase tracking-wide" id="flipAmount">withdrew $150</span>
        </div>
      </div>
    </div>

    <!-- ── Featured Mining Rig (highest 1 only) ──────────────────────── -->
    <div class="space-y-3">
      <div class="flex items-center justify-between">
        <h3 class="text-sm font-extrabold text-slate-800 text-grotesk tracking-wide uppercase">⚡ Featured Mining Rig</h3>
        <a href="<?= SITE_URL ?>/user/miners.php" class="text-emerald-600 text-xs font-bold hover:underline">View All</a>
      </div>

      <?php if (!empty($plans)): $plan = $plans[0]; ?>
      <div class="glass-card p-4 hover:border-emerald-500/30 transition-all duration-300 relative overflow-hidden group">
        <div class="absolute -right-6 -bottom-6 w-20 h-20 bg-emerald-500/5 rounded-full blur-xl group-hover:bg-emerald-500/10 transition-all duration-300"></div>

        <div class="flex items-center gap-3.5">
          <div class="w-14 h-14 rounded-2xl bg-slate-100 border border-slate-200 flex items-center justify-center flex-shrink-0 relative">
            <?php if ($plan['image']): ?>
            <img src="<?= SITE_URL ?>/assets/uploads/<?= clean($plan['image']) ?>" class="w-11 h-11 object-contain">
            <?php else: ?>
            <span class="text-2xl">⛏️</span>
            <?php endif; ?>
            <span class="absolute -top-1.5 -left-1.5 vip-badge vip-<?= $plan['vip_badge'] ?> text-[8px] font-extrabold">VIP <?= $plan['vip_badge'] ?></span>
          </div>

          <div class="flex-1 min-w-0">
            <div class="flex items-center justify-between mb-1">
              <span class="font-extrabold text-slate-800 text-sm truncate"><?= clean($plan['name']) ?></span>
              <span class="text-xs font-black text-emerald-600 text-grotesk">
                <?= $plan['cost_usd'] == 0 ? 'FREE' : formatUsd($plan['cost_usd']) ?>
              </span>
            </div>
            <div class="flex items-center gap-3 text-[10px] text-slate-500 font-semibold mb-1.5">
              <span>Daily: <strong class="text-emerald-600"><?= formatUsd($plan['daily_profit_usd']) ?></strong></span>
              <span class="w-1.5 h-1.5 bg-slate-200 rounded-full"></span>
              <span>Duration: <strong><?= $plan['duration_days'] ?> Days</strong></span>
            </div>
            <div class="text-[10px] text-emerald-600 font-bold bg-emerald-50 border border-emerald-100 px-2 py-0.5 rounded inline-block">
              Expected Profit: <?= formatUsd($plan['total_profit_usd']) ?>
            </div>
          </div>
        </div>
      </div>
      <?php else: ?>
      <div class="glass-card p-6 text-center">
        <span class="text-4xl block mb-2">⛏️</span>
        <p class="text-slate-600 text-sm font-semibold">Mining plans coming soon</p>
      </div>
      <?php endif; ?>
    </div>

    <!-- ── CTA Banner ─────────────────────────────────────────────────── -->
    <div class="relative rounded-3xl p-6 overflow-hidden text-center" style="background: linear-gradient(135deg, #059669 0%, #064e3b 100%);">
      <div class="absolute inset-0 bg-[radial-gradient(circle_at_bottom_left,_var(--tw-gradient-stops))] from-white/10 via-transparent to-transparent pointer-events-none"></div>
      <h3 class="font-black text-xl text-white mb-1.5 text-grotesk relative z-10">Activate Your Free Plan</h3>
      <p class="text-emerald-100 text-xs mb-4 max-w-[280px] mx-auto leading-relaxed relative z-10">Sign up now and get your VIP 0 Starter Miner loaded onto your account instantly.</p>
      <a href="<?= isLoggedIn() ? SITE_URL . '/user/miners.php' : SITE_URL . '/register.php' ?>" class="inline-block bg-white text-emerald-700 font-black px-6 py-2.5 rounded-xl text-xs shadow-lg hover:scale-105 transition-all relative z-10">
        <?= isLoggedIn() ? 'View Free Plan' : 'Join Now & Get Started' ?>
      </a>
    </div>

  </div><!-- /px-4 -->

  <?php include __DIR__ . '/includes/user_nav.php'; ?>
</div><!-- /app-shell -->

<!-- ═══════════════════════════════════════════════════════════════════════
     SPIN WHEEL MODAL (only rendered for logged-in users)
     ═══════════════════════════════════════════════════════════════════════ -->
<?php if (isLoggedIn()): ?>

<div id="spinModal" class="spin-modal-overlay" style="display:none;" role="dialog" aria-modal="true" aria-label="Spin to Win Wheel">
  <div class="spin-modal">

    <!-- Close -->
    <button id="closeSpinModal" aria-label="Close"
      class="absolute top-4 right-4 w-8 h-8 rounded-full bg-white/10 flex items-center justify-center text-white hover:bg-white/20 transition">
      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
    </button>

    <!-- Header -->
    <div class="text-center mb-5">
      <h2 class="text-white font-black text-xl text-grotesk">Spin &amp; Win!</h2>
      <p class="text-slate-400 text-xs mt-1">
        Spins available: <span id="spinCountDisplay" class="text-purple-400 font-bold"><?= $availableSpins ?></span>
      </p>
    </div>

    <!-- Wheel -->
    <div class="flex justify-center mb-5">
      <div class="relative" style="width:288px;height:288px;">
        <div class="wheel-pointer"></div>
        <canvas id="wheelCanvas" width="288" height="288"
          style="border-radius:50%;filter:drop-shadow(0 0 22px rgba(99,102,241,0.45));display:block;">
        </canvas>
      </div>
    </div>

    <!-- Spin Button -->
    <button id="spinBtn"
      class="w-full py-3.5 rounded-2xl font-black text-sm text-white transition-all active:scale-95"
      style="background:linear-gradient(135deg,#6366f1,#a855f7);box-shadow:0 4px 22px rgba(99,102,241,0.45);"
      <?= $availableSpins <= 0 ? 'disabled style="opacity:0.5;cursor:not-allowed;"' : '' ?>>
      <?= $availableSpins > 0 ? '🎡&nbsp;&nbsp;SPIN NOW' : 'No Spins Available' ?>
    </button>
    <?php if ($availableSpins <= 0): ?>
    <p class="text-center text-slate-500 text-[11px] mt-2.5 leading-relaxed">
      Invite friends who deposit to earn free spins!
    </p>
    <?php endif; ?>
  </div>
</div>

<!-- Prize Result Popup -->
<div id="prizePopup" class="prize-popup-overlay" style="display:none;">
  <div class="prize-popup-card">
    <div class="text-5xl mb-3" id="prizeEmoji">🎉</div>
    <p class="text-yellow-400 font-black text-sm uppercase tracking-wider mb-2" id="prizeTitle">Congratulations!</p>
    <p class="text-white font-black text-3xl mb-1" id="prizeAmountText">$0.50</p>
    <p class="text-slate-400 text-xs mb-5" id="prizeSubtext">Added to your balance!</p>
    <button id="closePrizeBtn"
      class="w-full py-3 rounded-xl font-bold text-sm text-white"
      style="background:linear-gradient(135deg,#f59e0b,#d97706);box-shadow:0 4px 16px rgba(245,158,11,0.4);">
      Awesome! 🎊
    </button>
  </div>
</div>

<!-- Confetti layer -->
<div id="confettiContainer" style="position:fixed;inset:0;pointer-events:none;z-index:10001;overflow:hidden;display:none;"></div>

<?php endif; /* isLoggedIn */ ?>

<!-- ═══════════════════════════════════════════════════════════════════════ -->
<script>
// ─── Flip Ticker ───────────────────────────────────────────────────────────────
const phonePrefixes  = ['05954','02445','05032','05581','02044','02773','05492','02443','05931'];
const withdrawAmts   = [15, 30, 50, 75, 100, 150, 200, 300, 500];

function randFlip() {
  return {
    phone:  phonePrefixes[Math.random() * phonePrefixes.length | 0] + 'XXXXX',
    amount: 'withdrew $' + withdrawAmts[Math.random() * withdrawAmts.length | 0],
  };
}

// Seed pool with DB records + random fillers
const dbFeed = <?php
  $items = [];
  foreach ($tickerTx as $tx) {
    $n  = explode(' ', $tx['full_name'])[0];
    $nm = strlen($n) > 3 ? substr($n, 0, 3) . '***' : $n . '***';
    $amt = $tx['amount_ghs'] > 0
         ? 'withdrew GHS ' . number_format($tx['amount_ghs'], 0)
         : 'withdrew $' . number_format($tx['amount_usd'], 0);
    $items[] = ['phone' => $nm, 'amount' => $amt];
  }
  echo json_encode($items);
?>;

let flipPool = dbFeed.length > 0 ? [...dbFeed] : [];
for (let i = 0; i < 8; i++) flipPool.push(randFlip());

const flipPhone  = document.getElementById('flipPhone');
const flipAmount = document.getElementById('flipAmount');
const flipItem   = document.getElementById('flipTickerItem');

let flipIdx = 0;
// Set initial content
flipPhone.textContent  = flipPool[0].phone;
flipAmount.textContent = flipPool[0].amount;

function doFlip() {
  // Flip out (fold up)
  flipItem.style.transition = 'transform 0.32s ease, opacity 0.32s ease';
  flipItem.style.transform  = 'rotateX(85deg)';
  flipItem.style.opacity    = '0';

  setTimeout(() => {
    // Advance content
    flipIdx = (flipIdx + 1) % flipPool.length;
    flipPhone.textContent  = flipPool[flipIdx].phone;
    flipAmount.textContent = flipPool[flipIdx].amount;

    // Position behind (fold from below)
    flipItem.style.transition = 'none';
    flipItem.style.transform  = 'rotateX(-60deg)';
    flipItem.style.opacity    = '0';

    // Flip in
    requestAnimationFrame(() => requestAnimationFrame(() => {
      flipItem.style.transition = 'transform 0.42s cubic-bezier(0.22,1,0.36,1), opacity 0.35s ease';
      flipItem.style.transform  = 'rotateX(0deg)';
      flipItem.style.opacity    = '1';
    }));
  }, 330);
}

setInterval(doFlip, 3200);

<?php if (isLoggedIn()): ?>
// ─── Spin Wheel ────────────────────────────────────────────────────────────────

// 12 segments: 4 Try Again + 8 prize tiers
const SEGMENTS = [
  { label: 'Try Again', color: '#ef4444', amount: 0 },       // 0
  { label: '$0.01',     color: '#10b981', amount: 0.01 },    // 1
  { label: '$0.25',     color: '#f59e0b', amount: 0.25 },    // 2
  { label: 'Try Again', color: '#8b5cf6', amount: 0 },       // 3
  { label: '$0.50',     color: '#3b82f6', amount: 0.50 },    // 4
  { label: '$4.00',     color: '#ec4899', amount: 4.00 },    // 5
  { label: 'Try Again', color: '#64748b', amount: 0 },       // 6
  { label: '$0.75',     color: '#10b981', amount: 0.75 },    // 7
  { label: '$1.00',     color: '#f59e0b', amount: 1.00 },    // 8
  { label: '$10.00',    color: '#6366f1', amount: 10.00 },   // 9
  { label: 'Try Again', color: '#ef4444', amount: 0 },       // 10
  { label: '$50.00',    color: '#f97316', amount: 50.00 },   // 11
];

const TRY_AGAIN_INDICES = [0, 3, 6, 10];

const canvas = document.getElementById('wheelCanvas');
const ctx    = canvas.getContext('2d');
const cx     = canvas.width  / 2;
const cy     = canvas.height / 2;
const radius = cx - 6;
const SEG_A  = (2 * Math.PI) / SEGMENTS.length;

let currentRot = 0;
let isSpinning = false;

function drawWheel(rot) {
  ctx.clearRect(0, 0, canvas.width, canvas.height);

  for (let i = 0; i < SEGMENTS.length; i++) {
    const sa = rot + i * SEG_A - Math.PI / 2;
    const ea = sa + SEG_A;

    // Segment base fill
    ctx.beginPath();
    ctx.moveTo(cx, cy);
    ctx.arc(cx, cy, radius, sa, ea);
    ctx.closePath();
    ctx.fillStyle = SEGMENTS[i].color;
    ctx.fill();

    // Subtle radial highlight
    ctx.beginPath();
    ctx.moveTo(cx, cy);
    ctx.arc(cx, cy, radius, sa, ea);
    ctx.closePath();
    const rg = ctx.createRadialGradient(cx, cy, radius * 0.35, cx, cy, radius);
    rg.addColorStop(0, 'rgba(255,255,255,0.18)');
    rg.addColorStop(1, 'rgba(0,0,0,0.10)');
    ctx.fillStyle = rg;
    ctx.fill();

    // Divider
    ctx.strokeStyle = 'rgba(255,255,255,0.28)';
    ctx.lineWidth   = 1.5;
    ctx.stroke();

    // Label
    ctx.save();
    ctx.translate(cx, cy);
    ctx.rotate(sa + SEG_A / 2);
    ctx.textAlign    = 'right';
    ctx.fillStyle    = '#ffffff';
    ctx.shadowColor  = 'rgba(0,0,0,0.55)';
    ctx.shadowBlur   = 5;
    const fs = SEGMENTS[i].label.length > 8 ? 8.5 : 10;
    ctx.font = `bold ${fs}px 'Plus Jakarta Sans', sans-serif`;
    ctx.fillText(SEGMENTS[i].label, radius - 9, 4);
    ctx.restore();
  }

  // Outer ring border
  ctx.beginPath();
  ctx.arc(cx, cy, radius, 0, 2 * Math.PI);
  ctx.strokeStyle = 'rgba(255,255,255,0.18)';
  ctx.lineWidth   = 3;
  ctx.stroke();

  // Center disc
  ctx.beginPath();
  ctx.arc(cx, cy, 30, 0, 2 * Math.PI);
  const cg = ctx.createRadialGradient(cx - 5, cy - 5, 3, cx, cy, 30);
  cg.addColorStop(0, '#334155');
  cg.addColorStop(1, '#0f172a');
  ctx.fillStyle   = cg;
  ctx.fill();
  ctx.strokeStyle = 'rgba(255,255,255,0.22)';
  ctx.lineWidth   = 2;
  ctx.stroke();

  // Center emoji
  ctx.font         = '18px sans-serif';
  ctx.textAlign    = 'center';
  ctx.shadowBlur   = 0;
  ctx.fillStyle    = '#ffffff';
  ctx.fillText('🎡', cx, cy + 6);
}

drawWheel(currentRot);

function segIndexForPrize(prizeLabel) {
  if (prizeLabel === 'Try Again') {
    return TRY_AGAIN_INDICES[Math.random() * TRY_AGAIN_INDICES.length | 0];
  }
  for (let i = 0; i < SEGMENTS.length; i++) {
    if (SEGMENTS[i].label === prizeLabel) return i;
  }
  return 0;
}

function spinToSegment(segIdx, onDone) {
  if (isSpinning) return;
  isSpinning = true;

  const normalCur  = ((currentRot % (2 * Math.PI)) + 2 * Math.PI) % (2 * Math.PI);
  const targetNorm = ((-(segIdx + 0.5) * SEG_A) % (2 * Math.PI) + 2 * Math.PI) % (2 * Math.PI);
  let   diff       = (targetNorm - normalCur + 2 * Math.PI) % (2 * Math.PI);
  if (diff < 0.15) diff += 2 * Math.PI;

  const targetRot = currentRot + 6 * 2 * Math.PI + diff; // 6 full rotations
  const duration  = 5500; // ms
  const startRot  = currentRot;
  const t0        = performance.now();

  function easeOut(x) { return 1 - Math.pow(1 - x, 5); } // quintic

  function frame(now) {
    const p = Math.min((now - t0) / duration, 1);
    currentRot = startRot + (targetRot - startRot) * easeOut(p);
    drawWheel(currentRot);
    if (p < 1) requestAnimationFrame(frame);
    else { currentRot = targetRot; isSpinning = false; onDone(); }
  }
  requestAnimationFrame(frame);
}

// ── Modal controls ─────────────────────────────────────────────────────────────
const spinModal      = document.getElementById('spinModal');
const openSpinBtn    = document.getElementById('openSpinBtn');
const closeSpinBtn   = document.getElementById('closeSpinModal');
const spinBtn        = document.getElementById('spinBtn');
const spinCountDisp  = document.getElementById('spinCountDisplay');
const spinCardCount  = document.getElementById('spinCardCount');
const spinNotifDot   = document.getElementById('spinNotifDot');

openSpinBtn.addEventListener('click', () => {
  spinModal.style.display = 'flex';
  drawWheel(currentRot);
});

closeSpinBtn.addEventListener('click', () => {
  if (!isSpinning) spinModal.style.display = 'none';
});

spinModal.addEventListener('click', (e) => {
  if (e.target === spinModal && !isSpinning) spinModal.style.display = 'none';
});

// ── Spin request ───────────────────────────────────────────────────────────────
spinBtn.addEventListener('click', () => {
  const avail = parseInt(spinCountDisp.textContent);
  if (avail <= 0 || isSpinning) return;

  spinBtn.disabled    = true;
  spinBtn.innerHTML   = '⏳&nbsp;&nbsp;Spinning…';

  fetch('<?= SITE_URL ?>/api/spin.php', {
    method:  'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body:    'csrf_token=<?= csrf_token() ?>',
  })
  .then(r => r.json())
  .then(data => {
    if (!data.success) {
      alert(data.message || 'Spin failed. Please try again.');
      resetSpinBtn(avail);
      return;
    }

    const segIdx = segIndexForPrize(data.prize_label);
    spinToSegment(segIdx, () => showPrize(data));
  })
  .catch(() => resetSpinBtn(avail));
});

function resetSpinBtn(avail) {
  spinBtn.disabled  = avail <= 0;
  spinBtn.innerHTML = avail > 0 ? '🎡&nbsp;&nbsp;SPIN NOW' : 'No Spins Available';
}

// ── Prize popup ────────────────────────────────────────────────────────────────
function showPrize(data) {
  const { prize_label, prize_amount, spins_remaining } = data;

  const popup      = document.getElementById('prizePopup');
  const emojiEl    = document.getElementById('prizeEmoji');
  const titleEl    = document.getElementById('prizeTitle');
  const amtEl      = document.getElementById('prizeAmountText');
  const subtextEl  = document.getElementById('prizeSubtext');

  if (prize_amount > 0) {
    emojiEl.textContent   = '🎉';
    titleEl.textContent   = 'Congratulations!';
    amtEl.textContent     = prize_label;
    amtEl.style.fontSize  = '';
    subtextEl.textContent = 'Added to your balance!';
    launchConfetti();
  } else {
    emojiEl.textContent   = '😅';
    titleEl.textContent   = 'Try Again!';
    amtEl.textContent     = 'Better luck next time';
    amtEl.style.fontSize  = '18px';
    subtextEl.textContent = 'Invite a friend who deposits to earn a free spin!';
  }

  popup.style.display = 'flex';

  // Update spin counters
  spinCountDisp.textContent = spins_remaining;
  const lbl = spins_remaining + (spins_remaining !== 1 ? ' Spins' : ' Spin');
  if (spinCardCount) spinCardCount.textContent = lbl;

  // Toggle notification dot
  if (spinNotifDot) {
    spinNotifDot.style.display = spins_remaining > 0 ? 'block' : 'none';
  }

  document.getElementById('closePrizeBtn').onclick = () => {
    popup.style.display = 'none';
    document.getElementById('confettiContainer').style.display = 'none';
    document.getElementById('confettiContainer').innerHTML = '';

    if (spins_remaining > 0) {
      spinBtn.disabled  = false;
      spinBtn.innerHTML = '🎡&nbsp;&nbsp;SPIN NOW';
    } else {
      spinBtn.disabled  = true;
      spinBtn.innerHTML = 'No Spins Available';
    }
  };
}

// ── Confetti ───────────────────────────────────────────────────────────────────
function launchConfetti() {
  const container = document.getElementById('confettiContainer');
  container.style.display = 'block';
  container.innerHTML = '';
  const colors = ['#f59e0b','#10b981','#6366f1','#ec4899','#ef4444','#3b82f6','#f97316'];

  for (let i = 0; i < 70; i++) {
    const el    = document.createElement('div');
    const color = colors[Math.random() * colors.length | 0];
    const size  = Math.random() * 9 + 5;
    const left  = Math.random() * 100;
    const delay = Math.random() * 0.9;
    const dur   = Math.random() * 1.6 + 1.6;
    const round = Math.random() > 0.45 ? '50%' : '2px';
    el.style.cssText = `
      position:absolute; left:${left}%; top:-20px;
      width:${size}px; height:${size}px; background:${color};
      border-radius:${round};
      animation:confettiFall ${dur}s ${delay}s ease-in forwards;
    `;
    container.appendChild(el);
  }
}
<?php endif; /* isLoggedIn */ ?>
</script>
</body>
</html>
