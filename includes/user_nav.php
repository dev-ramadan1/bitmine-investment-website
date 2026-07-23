<?php
// User Navigation Include
// Usage: include this at bottom of all user pages
// $currentPage = 'home' | 'miners' | 'deposit' | 'dashboard' | 'profile'
$currentPage = $currentPage ?? 'home';

// ── Push Message Modal (version-based: re-shows whenever admin saves settings) ──
$_pushActive  = getSetting('push_message_active', '0');
$_pushMsg     = trim(getSetting('push_message', ''));
$_pushTitle   = trim(getSetting('push_message_title', ''));
$_pushVersion = getSetting('push_message_version', '0');

// Show if active, has a message, AND user hasn't seen this exact version yet
$_showPush = ($_pushActive === '1')
          && !empty($_pushMsg)
          && (($_SESSION['push_seen_version'] ?? '') !== $_pushVersion);

if ($_showPush) {
    $_SESSION['push_seen_version'] = $_pushVersion;
}

// ── Fetch Moderator's WhatsApp details for Floating Support ─────────────────
$_modWhatsapp = '';
$_modName = '';
$_waUrl = '';
if (isLoggedIn()) {
    $_user = getCurrentUser();
    if ($_user && !empty($_user['mod_whatsapp'])) {
        $_modWhatsapp = trim($_user['mod_whatsapp']);
        $_modName = trim($_user['mod_name'] ?? 'Moderator');
        // Sanitize phone number (strip non-numeric characters)
        $_cleanPhone = preg_replace('/[^0-9]/', '', $_modWhatsapp);
        if (!empty($_cleanPhone)) {
            $_waUrl = "https://wa.me/" . $_cleanPhone . "?text=" . urlencode("Hello " . $_modName . ", I need assistance with my BitMine account.");
        }
    }
}
?>

<nav class="bottom-nav">
  <a href="<?= SITE_URL ?>/" class="<?= $currentPage === 'home' ? 'active' : '' ?>">
    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
    Home
  </a>
  <a href="<?= SITE_URL ?>/user/miners.php" class="<?= $currentPage === 'miners' ? 'active' : '' ?>">
    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3H5a2 2 0 00-2 2v4m6-6h10a2 2 0 012 2v4M9 3v18m0 0h10a2 2 0 002-2V9M9 21H5a2 2 0 01-2-2V9m0 0h18"/></svg>
    Miners
  </a>
  <a href="<?= SITE_URL ?>/user/deposit.php" class="<?= $currentPage === 'deposit' ? 'active' : '' ?>">
    <div style="background: linear-gradient(135deg,#16a34a,#22c55e); width:46px; height:46px; border-radius:50%; display:flex; align-items:center; justify-content:center; box-shadow: 0 4px 12px rgba(22,163,74,0.4); margin-bottom:2px;">
      <svg style="width:22px;height:22px;color:white;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
    </div>
    Deposit
  </a>
  <a href="<?= SITE_URL ?>/user/dashboard.php" class="<?= $currentPage === 'dashboard' ? 'active' : '' ?>">
    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
    Dashboard
  </a>
  <a href="<?= SITE_URL ?>/user/profile.php" class="<?= $currentPage === 'profile' ? 'active' : '' ?>">
    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
    Profile
  </a>
</nav>

<?php if ($_showPush): ?>
<!-- ── Admin Push Message Modal ──────────────────────────────────────────────── -->
<div id="pushMsgOverlay" style="
  position: fixed; inset: 0; z-index: 99999;
  background: rgba(0,0,0,0.55);
  backdrop-filter: blur(6px);
  -webkit-backdrop-filter: blur(6px);
  display: flex; align-items: center; justify-content: center;
  padding: 20px;
  animation: pushFadeIn 0.3s ease;
">
  <div style="
    background: #ffffff; border-radius: 24px;
    max-width: 340px; width: 100%;
    box-shadow: 0 20px 60px rgba(0,0,0,0.25);
    overflow: hidden;
    animation: pushSlideUp 0.35s cubic-bezier(0.22,1,0.36,1);
  ">
    <!-- Coloured top strip -->
    <div style="height:5px; background: linear-gradient(90deg,#6366f1,#8b5cf6,#a855f7);"></div>

    <!-- Header -->
    <div style="
      display:flex; align-items:flex-start; justify-content:space-between;
      padding: 18px 18px 0;
    ">
      <div style="display:flex; align-items:center; gap:10px;">
        <div style="
          width:38px; height:38px; border-radius:12px;
          background:linear-gradient(135deg,#6366f1,#8b5cf6);
          display:flex; align-items:center; justify-content:center;
          font-size:18px; flex-shrink:0;
        ">📢</div>
        <div>
          <p style="font-size:10px;font-weight:700;color:#6366f1;text-transform:uppercase;letter-spacing:.6px;margin-bottom:2px;">
            Message from Admin
          </p>
          <h3 style="font-size:15px;font-weight:800;color:#0f172a;line-height:1.2;">
            <?= !empty($_pushTitle) ? clean($_pushTitle) : 'Important Notice' ?>
          </h3>
        </div>
      </div>
      <!-- Close X -->
      <button onclick="closePushMsg()" style="
        background:none; border:none; cursor:pointer;
        width:28px; height:28px; border-radius:8px;
        background:#f1f5f9; display:flex; align-items:center;
        justify-content:center; flex-shrink:0; margin-left:8px;
        transition: background .15s;
      " onmouseover="this.style.background='#e2e8f0'"
         onmouseout="this.style.background='#f1f5f9'"
         aria-label="Close">
        <svg width="14" height="14" fill="none" stroke="#64748b" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
        </svg>
      </button>
    </div>

    <!-- Body -->
    <div style="padding: 14px 18px 20px;">
      <p style="
        font-size: 13px; color: #475569; line-height: 1.65;
        white-space: pre-wrap; word-break: break-word;
      "><?= nl2br(clean($_pushMsg)) ?></p>
    </div>

    <!-- Divider -->
    <div style="height:1px; background:#f1f5f9; margin: 0 18px;"></div>

    <!-- Footer button -->
    <div style="padding:14px 18px;">
      <button onclick="closePushMsg()" style="
        width:100%; padding:11px; border:none; border-radius:14px;
        background:linear-gradient(135deg,#6366f1,#8b5cf6);
        color:#fff; font-size:13px; font-weight:800;
        cursor:pointer; font-family:inherit;
        box-shadow:0 4px 14px rgba(99,102,241,.35);
        transition: transform .15s, box-shadow .15s;
      "
        onmouseover="this.style.transform='translateY(-1px)'"
        onmouseout="this.style.transform=''">
        Got it! 👍
      </button>
    </div>
  </div>
</div>

<style>
@keyframes pushFadeIn  { from{opacity:0} to{opacity:1} }
@keyframes pushSlideUp { from{transform:translateY(30px);opacity:0} to{transform:translateY(0);opacity:1} }
</style>

<script>
function closePushMsg() {
  const el = document.getElementById('pushMsgOverlay');
  if (el) {
    el.style.opacity = '0';
    el.style.transition = 'opacity 0.25s ease';
    setTimeout(() => el.remove(), 250);
  }
}
// Also close on backdrop click
document.getElementById('pushMsgOverlay').addEventListener('click', function(e) {
  if (e.target === this) closePushMsg();
});
</script>
<?php endif; ?>

<?php if (!empty($_waUrl)): ?>
<!-- Floating Support Icon -->
<a href="<?= $_waUrl ?>" target="_blank" rel="noopener noreferrer" class="wa-float-btn" title="Chat with <?= clean($_modName) ?>">
  <div class="wa-pulse"></div>
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
    <path d="M3 18v-6a9 9 0 0 1 18 0v6"></path>
    <path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"></path>
  </svg>
</a>

<style>
.wa-float-btn {
  position: fixed;
  bottom: 82px;
  right: 20px;
  width: 44px;
  height: 44px;
  background: #16a34a;
  color: #fff !important;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 4px 14px rgba(22,163,74,0.35);
  z-index: 99;
  transition: transform 0.2s, box-shadow 0.2s, background 0.2s;
  text-decoration: none;
}
.wa-float-btn:hover {
  background: #15803d;
  transform: scale(1.06) translateY(-2px);
  box-shadow: 0 6px 18px rgba(22,163,74,0.5);
}
.wa-float-btn svg {
  width: 20px;
  height: 20px;
}
.wa-pulse {
  position: absolute;
  width: 100%;
  height: 100%;
  background: #16a34a;
  border-radius: 50%;
  z-index: -1;
  animation: wa-ripple 2s infinite;
  opacity: 0.4;
}
@keyframes wa-ripple {
  0% {
    transform: scale(0.95);
    opacity: 0.6;
  }
  100% {
    transform: scale(1.35);
    opacity: 0;
  }
}
@media (min-width: 430px) {
  .wa-float-btn {
    right: calc(50% - 195px);
  }
}
</style>
<?php endif; ?>
