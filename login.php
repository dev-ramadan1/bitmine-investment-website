<?php
require_once __DIR__ . '/config/config.php';

if (isLoggedIn()) { header('Location: ' . SITE_URL . '/user/dashboard.php'); exit; }
if (isAdmin())    { header('Location: ' . SITE_URL . '/bitportal/index.php'); exit; }
if (isModerator()){ header('Location: ' . SITE_URL . '/moderator/index.php'); exit; }

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $phone    = trim($_POST['phone'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($phone) || empty($password)) {
        $error = 'Please enter phone number and password.';
    } else {
        $db = getDB();

        $stmt = $db->prepare("SELECT * FROM users WHERE phone = ? AND status = 'active'");
        $stmt->execute([$phone]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_type'] = 'user';
            $_SESSION['user_name'] = $user['full_name'];
            $db->prepare("INSERT INTO login_history (user_type, user_id, ip_address, user_agent, status) VALUES (?,?,?,?,'success')")
               ->execute(['user', $user['id'], $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT']]);
            header('Location: ' . SITE_URL . '/user/dashboard.php');
            exit;
        }

        $stmt = $db->prepare("SELECT * FROM admins WHERE username = ?");
        $stmt->execute([$phone]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['user_id']   = $admin['id'];
            $_SESSION['user_type'] = 'admin';
            $_SESSION['user_name'] = $admin['full_name'];
            $db->prepare("INSERT INTO login_history (user_type, user_id, ip_address, user_agent, status) VALUES (?,?,?,?,'success')")
               ->execute(['admin', $admin['id'], $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT']]);
            header('Location: ' . SITE_URL . '/bitportal/index.php');
            exit;
        }

        $stmt = $db->prepare("SELECT * FROM moderators WHERE phone = ? AND status = 'active'");
        $stmt->execute([$phone]);
        $mod = $stmt->fetch();

        if ($mod && password_verify($password, $mod['password'])) {
            $_SESSION['user_id']   = $mod['id'];
            $_SESSION['user_type'] = 'moderator';
            $_SESSION['user_name'] = $mod['full_name'];
            $db->prepare("INSERT INTO login_history (user_type, user_id, ip_address, user_agent, status) VALUES (?,?,?,?,'success')")
               ->execute(['moderator', $mod['id'], $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT']]);
            header('Location: ' . SITE_URL . '/moderator/index.php');
            exit;
        }

        $db->prepare("INSERT INTO login_history (user_type, user_id, ip_address, user_agent, status) VALUES ('user',0,?,?,'failed')")
           ->execute([$_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT']]);
        $error = 'Invalid credentials. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title>Login – <?= SITE_NAME ?></title>
<meta name="description" content="Login to BitMine – Your secure Bitcoin mining platform.">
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

  /* Soft decorative blobs */
  body::before {
    content: '';
    position: fixed;
    top: -80px; left: -80px;
    width: 280px; height: 280px;
    background: radial-gradient(circle, rgba(16,185,129,0.10) 0%, transparent 70%);
    border-radius: 50%; pointer-events: none;
  }
  body::after {
    content: '';
    position: fixed;
    bottom: -80px; right: -80px;
    width: 280px; height: 280px;
    background: radial-gradient(circle, rgba(5,150,105,0.08) 0%, transparent 70%);
    border-radius: 50%; pointer-events: none;
  }

  .card {
    background: #ffffff;
    border: 1px solid rgba(16,185,129,0.12);
    border-radius: 28px;
    width: 100%;
    max-width: 360px;
    box-shadow: 0 8px 40px rgba(0,0,0,0.08), 0 1px 4px rgba(0,0,0,0.04);
    overflow: hidden;
    position: relative;
    z-index: 1;
  }

  /* Top accent bar */
  .card-top-bar {
    height: 4px;
    background: linear-gradient(90deg, #10b981, #059669, #34d399);
  }

  /* Logo header */
  .logo-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 20px 12px;
    border-bottom: 1px solid #f1f5f9;
  }
  .logo-row { display: flex; align-items: center; gap: 8px; }
  .logo-row img { width: 32px; height: 32px; border-radius: 9px; }
  .logo-row span {
    font-family: 'Space Grotesk', sans-serif;
    font-size: 17px; font-weight: 700;
    color: #1e293b; letter-spacing: -0.3px;
  }
  .logo-row span em { color: #10b981; font-style: normal; }
  .register-link {
    font-size: 12px; font-weight: 600;
    color: #10b981; text-decoration: none;
    padding: 5px 12px; border-radius: 20px;
    border: 1.5px solid #10b981;
    transition: background 0.15s, color 0.15s;
  }
  .register-link:hover { background: #10b981; color: #fff; }

  /* Login image */
  .login-img-wrap {
    display: flex;
    justify-content: center;
    padding: 20px 20px 8px;
  }
  .login-img-wrap img {
    width: 130px;
    height: auto;
    filter: drop-shadow(0 4px 12px rgba(16,185,129,0.15));
  }

  /* Heading */
  .heading { text-align: center; padding: 4px 20px 16px; }
  .heading h1 { font-size: 19px; font-weight: 800; color: #0f172a; margin-bottom: 3px; }
  .heading p  { font-size: 12px; color: #94a3b8; font-weight: 500; }

  /* Form area */
  .form-area { padding: 0 20px 22px; }

  .alert-error {
    background: #fef2f2; border: 1px solid #fecaca;
    color: #dc2626; padding: 10px 13px; border-radius: 12px;
    font-size: 12px; margin-bottom: 14px;
    display: flex; align-items: center; gap: 8px;
  }
  .alert-error svg { width: 14px; height: 14px; flex-shrink: 0; }

  .form-group { margin-bottom: 12px; }
  label.fl {
    display: block; font-size: 11px; font-weight: 700;
    color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 5px;
  }

  .input-wrap { position: relative; }
  .input-wrap .ico {
    position: absolute; left: 11px; top: 50%; transform: translateY(-50%);
    color: #94a3b8; display: flex; align-items: center;
  }
  .input-wrap .ico svg { width: 15px; height: 15px; }

  input[type="text"],
  input[type="password"],
  input[type="tel"] {
    width: 100%;
    background: #f8fafc;
    border: 1.5px solid #e2e8f0;
    border-radius: 12px;
    padding: 11px 12px 11px 36px;
    color: #0f172a; font-size: 13px;
    font-family: inherit; outline: none;
    transition: border-color 0.2s, background 0.2s, box-shadow 0.2s;
  }
  input::placeholder { color: #cbd5e1; }
  input:focus {
    border-color: #10b981;
    background: #fff;
    box-shadow: 0 0 0 3px rgba(16,185,129,0.10);
  }

  .eye-btn {
    position: absolute; right: 11px; top: 50%; transform: translateY(-50%);
    background: none; border: none; cursor: pointer; color: #94a3b8;
    display: flex; align-items: center; padding: 0;
  }
  .eye-btn svg { width: 15px; height: 15px; }
  .eye-btn:hover { color: #64748b; }

  .forgot {
    text-align: right; margin-bottom: 16px; margin-top: -4px;
  }
  .forgot a {
    font-size: 11px; color: #10b981; text-decoration: none; font-weight: 600;
  }
  .forgot a:hover { text-decoration: underline; }

  .btn-submit {
    width: 100%; padding: 12px; border: none; border-radius: 14px;
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    color: #fff; font-size: 13px; font-weight: 800; font-family: inherit;
    cursor: pointer; display: flex; align-items: center;
    justify-content: center; gap: 8px;
    box-shadow: 0 4px 14px rgba(16,185,129,0.30);
    transition: transform 0.15s, box-shadow 0.15s;
  }
  .btn-submit:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(16,185,129,0.40); }
  .btn-submit:active { transform: translateY(0); }
  .btn-submit:disabled { opacity: 0.6; cursor: not-allowed; transform: none; }
  .btn-submit svg { width: 15px; height: 15px; }

  .footer-link {
    text-align: center; margin-top: 14px;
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
    <a href="<?= SITE_URL ?>/register.php" class="register-link">Register</a>
  </div>

  <!-- Login image -->
  <div class="login-img-wrap">
    <img src="<?= SITE_URL ?>/login_image.png" alt="Welcome to BitMine">
  </div>

  <!-- Heading -->
  <div class="heading">
    <h1>Welcome Back 👋</h1>
    <p>Sign in to your account to continue</p>
  </div>

  <!-- Form -->
  <div class="form-area">
    <?php if ($error): ?>
    <div class="alert-error">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
      <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <form method="POST" id="loginForm">
      <?= csrf_field() ?>

      <div class="form-group">
        <label class="fl">Phone / Username</label>
        <div class="input-wrap">
          <span class="ico">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
          </span>
          <input type="text" name="phone" id="phone" placeholder="Enter your phone number"
                 value="<?= clean($_POST['phone'] ?? '') ?>" required autocomplete="username">
        </div>
      </div>

      <div class="form-group">
        <label class="fl">Password</label>
        <div class="input-wrap">
          <span class="ico">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
          </span>
          <input type="password" name="password" id="password" placeholder="Enter your password"
                 required autocomplete="current-password">
          <button type="button" class="eye-btn" onclick="togglePwd('password')">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
          </button>
        </div>
      </div>

      <div class="forgot"><a href="#">Forgot password?</a></div>

      <button type="submit" class="btn-submit" id="loginBtn">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/></svg>
        Sign In
      </button>

      <p class="footer-link">
        Don't have an account? <a href="<?= SITE_URL ?>/register.php">Create one</a>
      </p>
    </form>
  </div>
</div>

<script>
function togglePwd(id) {
  const f = document.getElementById(id);
  f.type = f.type === 'password' ? 'text' : 'password';
}
document.getElementById('loginForm').addEventListener('submit', function() {
  const btn = document.getElementById('loginBtn');
  btn.innerHTML = '<svg class="animate-spin" style="width:15px;height:15px" fill="none" viewBox="0 0 24 24"><circle style="opacity:.25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path style="opacity:.75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg> Signing in…';
  btn.disabled = true;
});
</script>
</body>
</html>
