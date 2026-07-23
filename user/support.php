<?php
require_once __DIR__ . '/../config/config.php';
requireUser();

$user = getCurrentUser();
$db   = getDB();
$error = ''; $success = '';

// Get user's moderator whatsapp
$modWhatsapp = $user['mod_whatsapp'] ?? null;
$modName     = $user['mod_name'] ?? null;

// Submit ticket
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    if (empty($subject) || empty($message)) {
        $error = 'Please fill in subject and message.';
    } else {
        $ticketId = generateTicketId();
        $db->prepare("INSERT INTO support_tickets (ticket_id, user_id, subject, message) VALUES (?,?,?,?)")
           ->execute([$ticketId, $user['id'], $subject, $message]);
        $success = "Ticket {$ticketId} submitted successfully! Our team will respond soon.";
    }
}

// My tickets
$tickets = $db->prepare("SELECT * FROM support_tickets WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
$tickets->execute([$user['id']]);
$tickets = $tickets->fetchAll();

$currentPage = 'profile';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title>Support – <?= SITE_NAME ?></title>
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
      <h1 class="font-bold text-gray-900">Support</h1>
    </div>
    <a href="<?= SITE_URL ?>/user/support.php">
      <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
    </a>
  </div>

  <div class="px-4 pt-4">

    <!-- Support Image -->
    <div class="flex justify-center mb-4">
      <img src="<?= SITE_URL ?>/support_image.png" alt="Support" class="w-36 h-auto">
    </div>

    <div class="text-center mb-4">
      <h2 class="font-black text-xl text-gray-900 mb-1">How can we help you?</h2>
      <p class="text-sm text-gray-500">Our support team is ready to assist you.</p>
    </div>

    <!-- WhatsApp Contact (Moderator) -->
    <?php if ($modWhatsapp): ?>
    <div class="card mb-4">
      <div class="flex items-center gap-3 mb-3">
        <div class="w-12 h-12 rounded-2xl bg-green-50 flex items-center justify-center text-2xl">💬</div>
        <div>
          <p class="font-bold text-gray-900">WhatsApp Support</p>
          <p class="text-xs text-gray-500">Chat with <?= clean($modName ?? 'your moderator') ?></p>
        </div>
      </div>
      <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $modWhatsapp) ?>" target="_blank"
         class="btn-primary" style="background: linear-gradient(135deg, #25d366, #128c7e);">
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
        Chat on WhatsApp
      </a>
    </div>
    <?php else: ?>
    <div class="card mb-4 text-center py-4">
      <p class="text-gray-500 text-sm">WhatsApp support is not available at the moment. Please use the ticket system below.</p>
    </div>
    <?php endif; ?>

    <!-- Create Ticket -->
    <div class="card mb-4">
      <h3 class="font-bold text-gray-900 mb-3">Create Support Ticket</h3>
      <?php if ($error): ?>
      <div class="bg-red-50 text-red-700 px-3 py-2 rounded-lg mb-3 text-sm"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>
      <?php if ($success): ?>
      <div class="bg-green-50 text-green-700 px-3 py-2 rounded-lg mb-3 text-sm"><?= htmlspecialchars($success) ?></div>
      <?php endif; ?>
      <form method="POST">
        <?= csrf_field() ?>
        <div class="form-group">
          <label class="form-label">Subject</label>
          <input type="text" name="subject" class="form-input" placeholder="What's your issue?" required>
        </div>
        <div class="form-group">
          <label class="form-label">Message</label>
          <textarea name="message" class="form-input" rows="4" placeholder="Describe your issue in detail..." required style="resize:none"></textarea>
        </div>
        <button type="submit" class="btn-primary" style="font-size:13px;padding:10px">Submit Ticket</button>
      </form>
    </div>

    <!-- My Tickets -->
    <?php if (!empty($tickets)): ?>
    <div class="card">
      <h3 class="font-bold text-gray-900 mb-3 text-sm">My Tickets</h3>
      <?php foreach ($tickets as $tk):
        $statusColors = ['open'=>'badge-open','in_progress'=>'badge-in-progress','closed'=>'badge-closed'];
        $sc = $statusColors[$tk['status']] ?? 'badge-open';
      ?>
      <div class="flex items-center gap-3 py-2.5 border-b border-gray-50 last:border-0">
        <div class="flex-1">
          <p class="text-sm font-semibold text-gray-800"><?= clean($tk['subject']) ?></p>
          <p class="text-xs text-gray-400"><?= $tk['ticket_id'] ?> · <?= date('d M Y', strtotime($tk['created_at'])) ?></p>
        </div>
        <span class="<?= $sc ?>"><?= ucfirst(str_replace('_',' ',$tk['status'])) ?></span>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

  </div>

  <?php include __DIR__ . '/../includes/user_nav.php'; ?>
</div>
</body>
</html>
