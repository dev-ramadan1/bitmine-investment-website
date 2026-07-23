<?php
require_once __DIR__ . '/config/config.php';

if (isLoggedIn()) { header('Location: ' . SITE_URL . '/user/dashboard.php'); exit; }

$error   = '';
$success = '';
$refCode = clean($_GET['ref'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $fullName    = trim($_POST['full_name'] ?? '');
    $phone       = trim($_POST['phone'] ?? '');
    $password    = trim($_POST['password'] ?? '');
    $confirm     = trim($_POST['confirm_password'] ?? '');
    $refInput    = strtoupper(trim($_POST['referral_code'] ?? ''));
    $captchaIn   = strtoupper(trim($_POST['captcha'] ?? ''));
    $captchaReal = strtoupper($_SESSION['captcha'] ?? '');

    if (empty($fullName) || empty($phone) || empty($password) || empty($confirm) || empty($refInput)) {
        $error = 'All fields are required including referral code.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($captchaIn !== $captchaReal) {
        $error = 'Invalid security code. Please try again.';
        unset($_SESSION['captcha']);
    } else {
        $db = getDB();

        $stmt = $db->prepare("SELECT id FROM users WHERE phone = ?");
        $stmt->execute([$phone]);
        if ($stmt->fetch()) {
            $error = 'Phone number already registered.';
        } else {
            $moderatorId = null;
            $referredBy  = null;
            $modCode     = '';

            $stmt = $db->prepare("SELECT * FROM moderators WHERE referral_code = ? AND status = 'active'");
            $stmt->execute([$refInput]);
            $moderator = $stmt->fetch();

            if ($moderator) {
                $moderatorId = $moderator['id'];
                $modCode     = $moderator['referral_code'];
            } else {
                $stmt = $db->prepare("SELECT * FROM users WHERE user_id = ?");
                $stmt->execute([$refInput]);
                $refUser = $stmt->fetch();

                if ($refUser) {
                    $referredBy  = $refUser['id'];
                    $moderatorId = $refUser['moderator_id'];
                    $stmt = $db->prepare("SELECT referral_code FROM moderators WHERE id = ?");
                    $stmt->execute([$moderatorId]);
                    $modRow  = $stmt->fetch();
                    $modCode = $modRow ? $modRow['referral_code'] : 'BT0000';
                } else {
                    $error = 'Invalid referral code. Please check and try again.';
                }
            }

            if (!$error) {
                if (!$modCode) $modCode = 'BT0000';
                $userId   = generateUserId($modCode);
                $passHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

                $stmt = $db->prepare("INSERT INTO users (user_id, moderator_id, referred_by, full_name, phone, password, vip_level) VALUES (?,?,?,?,?,?,0)");
                $stmt->execute([$userId, $moderatorId, $referredBy, $fullName, $phone, $passHash]);

                $newUserId = $db->lastInsertId();
                unset($_SESSION['captcha']);

                $_SESSION['user_id']   = $newUserId;
                $_SESSION['user_type'] = 'user';
                $_SESSION['user_name'] = $fullName;

                setFlash('success', 'Welcome to BitMine! Your account has been created. Activate a miner to start earning!');
                header('Location: ' . SITE_URL . '/user/dashboard.php');
                exit;
            }
        }
    }

    if ($error) unset($_SESSION['captcha']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title>Register – <?= SITE_NAME ?></title>
<meta name="description" content="Create your BitMine account and start mining Bitcoin today.">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
<link rel="icon" type="image/png" href="<?= SITE_URL ?>/logo.png">
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  body {
    font-family: 'Plus Jakarta Sans', sans-serif;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 16px;
    background: linear-gradient(150deg, #f0fdf4 0%, #ecfdf5 40%, #f0f9ff 100%);
  }
  body::before {
    content: '';
    position: fixed; top: -60px; right: -60px;
    width: 260px; height: 260px;
    background: radial-gradient(circle, rgba(16,185,129,0.10) 0%, transparent 70%);
    border-radius: 50%; pointer-events: none;
  }
  body::after {
    content: '';
    position: fixed; bottom: -60px; left: -60px;
    width: 260px; height: 260px;
    background: radial-gradient(circle, rgba(5,150,105,0.08) 0%, transparent 70%);
    border-radius: 50%; pointer-events: none;
  }

  .card {
    background: #ffffff;
    border: 1px solid rgba(16,185,129,0.12);
    border-radius: 28px;
    width: 100%;
    max-width: 370px;
    box-shadow: 0 8px 40px rgba(0,0,0,0.08), 0 1px 4px rgba(0,0,0,0.04);
    overflow: hidden;
    position: relative;
    z-index: 1;
  }

  .card-top-bar {
    height: 4px;
    background: linear-gradient(90deg, #10b981, #059669, #34d399);
  }

  .logo-header {
    display: flex; align-items: center; justify-content: space-between;
    padding: 14px 20px 12px; border-bottom: 1px solid #f1f5f9;
  }
  .logo-row { display: flex; align-items: center; gap: 8px; }
  .logo-row img { width: 30px; height: 30px; border-radius: 8px; }
  .logo-row span {
    font-family: 'Space Grotesk', sans-serif;
    font-size: 16px; font-weight: 700; color: #1e293b; letter-spacing: -0.3px;
  }
  .logo-row span em { color: #10b981; font-style: normal; }
  .login-link {
    font-size: 12px; font-weight: 600; color: #10b981;
    text-decoration: none; padding: 5px 12px;
    border-radius: 20px; border: 1.5px solid #10b981;
    transition: background 0.15s, color 0.15s;
  }
  .login-link:hover { background: #10b981; color: #fff; }

  .heading { text-align: center; padding: 16px 20px 10px; }
  .heading h1 { font-size: 18px; font-weight: 800; color: #0f172a; margin-bottom: 3px; }
  .heading p  { font-size: 12px; color: #94a3b8; font-weight: 500; }

  .form-area { padding: 0 20px 22px; }

  .alert-error {
    background: #fef2f2; border: 1px solid #fecaca;
    color: #dc2626; padding: 10px 13px; border-radius: 12px;
    font-size: 12px; margin-bottom: 12px;
    display: flex; align-items: flex-start; gap: 8px;
  }
  .alert-error svg { width: 14px; height: 14px; flex-shrink: 0; margin-top: 1px; }

  .form-group { margin-bottom: 11px; }
  label.fl {
    display: block; font-size: 10.5px; font-weight: 700;
    color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 5px;
  }
  label.fl span { color: #ef4444; }

  .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }

  .input-wrap { position: relative; }
  .input-wrap .ico {
    position: absolute; left: 11px; top: 50%; transform: translateY(-50%);
    color: #94a3b8; display: flex; align-items: center;
  }
  .input-wrap .ico svg { width: 14px; height: 14px; }

  input[type="text"],
  input[type="password"],
  input[type="tel"] {
    width: 100%;
    background: #f8fafc; border: 1.5px solid #e2e8f0;
    border-radius: 11px; padding: 10px 11px 10px 34px;
    color: #0f172a; font-size: 13px; font-family: inherit; outline: none;
    transition: border-color 0.2s, background 0.2s, box-shadow 0.2s;
  }
  input::placeholder { color: #cbd5e1; }
  input:focus {
    border-color: #10b981; background: #fff;
    box-shadow: 0 0 0 3px rgba(16,185,129,0.10);
  }
  input.upper { text-transform: uppercase; letter-spacing: 2px; }

  .eye-btn {
    position: absolute; right: 10px; top: 50%; transform: translateY(-50%);
    background: none; border: none; cursor: pointer; color: #94a3b8;
    display: flex; align-items: center; padding: 0;
  }
  .eye-btn svg { width: 14px; height: 14px; }
  .eye-btn:hover { color: #64748b; }

  /* Captcha */
  .captcha-row { display: flex; align-items: center; gap: 8px; margin-bottom: 6px; }
  .captcha-row img {
    height: 38px; border-radius: 9px; cursor: pointer;
    border: 1.5px solid #e2e8f0;
  }
  .refresh-btn {
    background: none; border: 1.5px solid #e2e8f0; border-radius: 9px;
    padding: 6px 10px; color: #64748b; font-size: 11px; font-weight: 600;
    cursor: pointer; font-family: inherit; display: flex;
    align-items: center; gap: 4px; transition: border-color 0.2s, color 0.2s;
  }
  .refresh-btn:hover { border-color: #10b981; color: #10b981; }
  .refresh-btn svg { width: 12px; height: 12px; }

  input.captcha-input {
    text-align: center; letter-spacing: 6px; font-size: 15px;
    font-weight: 700; text-transform: uppercase; padding-left: 11px;
  }

  .terms-row {
    display: flex; align-items: flex-start; gap: 8px;
    margin-bottom: 14px; margin-top: 6px;
  }
  .terms-row input[type="checkbox"] {
    width: 15px; height: 15px; padding: 0; flex-shrink: 0;
    border-radius: 4px; cursor: pointer; margin-top: 1px;
    accent-color: #10b981;
  }
  .terms-row label {
    font-size: 11px; color: #64748b; cursor: pointer; line-height: 1.5;
  }
  .terms-row label a { color: #10b981; text-decoration: none; font-weight: 600; }

  .btn-submit {
    width: 100%; padding: 12px; border: none; border-radius: 13px;
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    color: #fff; font-size: 13px; font-weight: 800; font-family: inherit;
    cursor: pointer; display: flex; align-items: center;
    justify-content: center; gap: 8px;
    box-shadow: 0 4px 14px rgba(16,185,129,0.30);
    transition: transform 0.15s, box-shadow 0.15s;
  }
  .btn-submit:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(16,185,129,0.40); }
  .btn-submit:disabled { opacity: 0.6; cursor: not-allowed; transform: none; }
  .btn-submit svg { width: 14px; height: 14px; }

  .footer-link {
    text-align: center; margin-top: 13px;
    font-size: 12px; color: #94a3b8;
  }
  .footer-link a { color: #10b981; font-weight: 700; text-decoration: none; }
  .footer-link a:hover { text-decoration: underline; }

  @keyframes spin { to { transform: rotate(360deg); } }
  .animate-spin { animation: spin 0.8s linear infinite; }
</style>
</head>
<body>

<div class="card">
  <div class="card-top-bar"></div>

  <!-- Logo header -->
  <div class="logo-header">
    <div class="logo-row">
      <img src="<?= SITE_URL ?>/logo.png" alt="BitMine">
      <span>Bit<em>Mine</em></span>
    </div>
    <a href="<?= SITE_URL ?>/login.php" class="login-link">Sign In</a>
  </div>

  <!-- Heading -->
  <div class="heading">
    <h1>Create Account 🚀</h1>
    <p>Join BitMine and start earning today</p>
  </div>

  <!-- Form -->
  <div class="form-area">

    <?php if ($error): ?>
    <div class="alert-error">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
      <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <form method="POST" id="regForm">
      <?= csrf_field() ?>

      <!-- Full Name -->
      <div class="form-group">
        <label class="fl">Full Name</label>
        <div class="input-wrap">
          <span class="ico"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg></span>
          <input type="text" name="full_name" placeholder="Your full name"
                 value="<?= clean($_POST['full_name'] ?? '') ?>" required>
        </div>
      </div>

      <!-- Phone -->
      <div class="form-group">
        <label class="fl">Phone Number</label>
        <div class="input-wrap">
          <span class="ico"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg></span>
          <input type="tel" name="phone" placeholder="Your phone number"
                 value="<?= clean($_POST['phone'] ?? '') ?>" required>
        </div>
      </div>

      <!-- Password + Confirm in 2 columns -->
      <div class="grid-2">
        <div class="form-group">
          <label class="fl">Password</label>
          <div class="input-wrap">
            <span class="ico"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg></span>
            <input type="password" name="password" id="reg-password" placeholder="Min 6 chars" required>
            <button type="button" class="eye-btn" onclick="togglePwd('reg-password')">
              <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
            </button>
          </div>
        </div>
        <div class="form-group">
          <label class="fl">Confirm</label>
          <div class="input-wrap">
            <span class="ico"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></span>
            <input type="password" name="confirm_password" id="confirm-password" placeholder="Repeat" required>
            <button type="button" class="eye-btn" onclick="togglePwd('confirm-password')">
              <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
            </button>
          </div>
        </div>
      </div>

      <!-- Referral Code -->
      <div class="form-group">
        <label class="fl">Referral Code <span>*</span></label>
        <div class="input-wrap">
          <span class="ico"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"/></svg></span>
          <input type="text" name="referral_code" id="referral_code" class="upper"
                 placeholder="ENTER CODE"
                 value="<?= clean($_POST['referral_code'] ?? $refCode) ?>" required>
        </div>
      </div>

      <!-- Captcha -->
      <div class="form-group">
        <label class="fl">Security Code</label>
        <div class="captcha-row">
          <img src="<?= SITE_URL ?>/api/captcha.php" id="captchaImg" alt="Captcha"
               onclick="refreshCaptcha()" title="Click to refresh">
          <button type="button" class="refresh-btn" onclick="refreshCaptcha()">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            Refresh
          </button>
        </div>
        <div class="input-wrap">
          <input type="text" name="captcha" class="captcha-input upper"
                 placeholder="_ _ _ _ _" maxlength="5" required autocomplete="off">
        </div>
      </div>

      <!-- Terms -->
      <div class="terms-row">
        <input type="checkbox" id="terms" required>
        <label for="terms">I agree to the <a href="#">Terms &amp; Conditions</a></label>
      </div>

      <button type="submit" class="btn-submit" id="regBtn">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
        Create Account
      </button>

      <p class="footer-link">
        Already have an account? <a href="<?= SITE_URL ?>/login.php">Sign in</a>
      </p>
    </form>
  </div>
</div>

<script>
function togglePwd(id) {
  const f = document.getElementById(id);
  f.type = f.type === 'password' ? 'text' : 'password';
}

function refreshCaptcha() {
  document.getElementById('captchaImg').src = '<?= SITE_URL ?>/api/captcha.php?' + Date.now();
}

const ref = new URLSearchParams(window.location.search).get('ref');
if (ref) document.getElementById('referral_code').value = ref.toUpperCase();

document.getElementById('regForm').addEventListener('submit', function() {
  const btn = document.getElementById('regBtn');
  btn.innerHTML = '<svg class="animate-spin" style="width:14px;height:14px" fill="none" viewBox="0 0 24 24"><circle style="opacity:.25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path style="opacity:.75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg> Creating Account…';
  btn.disabled = true;
});
</script>
</body>
</html>
