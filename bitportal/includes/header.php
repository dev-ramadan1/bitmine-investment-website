<?php
// Admin Portal - Common Header/Sidebar Include
// Usage: include at top of all admin pages after requireAdmin()
$adminUser = getCurrentAdmin();
$currentAdminPage = $currentAdminPage ?? 'dashboard';

// Get pending counts for sidebar badges
$db = getDB();
$pendingDeposits    = $db->query("SELECT COUNT(*) FROM transactions WHERE type='deposit' AND status='pending'")->fetchColumn();
$pendingWithdrawals = $db->query("SELECT COUNT(*) FROM transactions WHERE type='withdrawal' AND status='pending'")->fetchColumn();
$openTickets        = $db->query("SELECT COUNT(*) FROM support_tickets WHERE status='open'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $pageTitle ?? 'Admin' ?> – BitMine Portal</title>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/custom.css">
<link rel="icon" type="image/png" href="<?= SITE_URL ?>/logo.png">
<style>
body { background: #f3f4f6; }
</style>
</head>
<body>

<!-- Sidebar -->
<aside class="admin-sidebar" id="adminSidebar">
  <div class="p-4 border-b border-gray-100">
    <div class="flex items-center gap-2">
      <img src="<?= SITE_URL ?>/logo.png" alt="BitMine" class="w-9 h-9">
      <div>
        <p class="font-black text-green-700 text-sm">BitMine</p>
        <p class="text-xs text-gray-400 font-semibold uppercase tracking-wide">Admin Portal</p>
      </div>
    </div>
  </div>

  <div class="py-3">
    <p class="text-xs text-gray-400 font-semibold uppercase tracking-wide px-4 mb-2">MAIN</p>
    <a href="<?= SITE_URL ?>/bitportal/index.php" class="sidebar-link <?= $currentAdminPage==='dashboard'?'active':'' ?>">
      <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
      Dashboard
    </a>
    <a href="<?= SITE_URL ?>/bitportal/users.php" class="sidebar-link <?= $currentAdminPage==='users'?'active':'' ?>">
      <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
      Users
    </a>
    <a href="<?= SITE_URL ?>/bitportal/user-miners.php" class="sidebar-link <?= $currentAdminPage==='user-miners'?'active':'' ?>">
      <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
      User Miners
    </a>
    <a href="<?= SITE_URL ?>/bitportal/plans.php" class="sidebar-link <?= $currentAdminPage==='plans'?'active':'' ?>">
      <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3H5a2 2 0 00-2 2v4m6-6h10a2 2 0 012 2v4M9 3v18m0 0h10a2 2 0 002-2V9M9 21H5a2 2 0 01-2-2V9m0 0h18"/></svg>
      Plans
    </a>
    <a href="<?= SITE_URL ?>/bitportal/deposits.php" class="sidebar-link <?= $currentAdminPage==='deposits'?'active':'' ?>">
      <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
      Deposits
      <?php if ($pendingDeposits > 0): ?><span class="ml-auto bg-orange-500 text-white text-xs px-2 py-0.5 rounded-full"><?= $pendingDeposits ?></span><?php endif; ?>
    </a>
    <a href="<?= SITE_URL ?>/bitportal/withdrawals.php" class="sidebar-link <?= $currentAdminPage==='withdrawals'?'active':'' ?>">
      <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2z"/></svg>
      Withdrawals
      <?php if ($pendingWithdrawals > 0): ?><span class="ml-auto bg-red-500 text-white text-xs px-2 py-0.5 rounded-full"><?= $pendingWithdrawals ?></span><?php endif; ?>
    </a>
    <a href="<?= SITE_URL ?>/bitportal/transactions.php" class="sidebar-link <?= $currentAdminPage==='transactions'?'active':'' ?>">
      <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
      Transactions
    </a>

    <p class="text-xs text-gray-400 font-semibold uppercase tracking-wide px-4 mb-2 mt-4">MANAGEMENT</p>
    <a href="<?= SITE_URL ?>/bitportal/moderators.php" class="sidebar-link <?= $currentAdminPage==='moderators'?'active':'' ?>">
      <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
      Moderators
    </a>
    <a href="<?= SITE_URL ?>/bitportal/tickets.php" class="sidebar-link <?= $currentAdminPage==='tickets'?'active':'' ?>">
      <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
      Support Tickets
      <?php if ($openTickets > 0): ?><span class="ml-auto bg-blue-500 text-white text-xs px-2 py-0.5 rounded-full"><?= $openTickets ?></span><?php endif; ?>
    </a>
    <a href="<?= SITE_URL ?>/bitportal/settings.php" class="sidebar-link <?= $currentAdminPage==='settings'?'active':'' ?>">
      <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
      Settings
    </a>
    <button onclick="triggerCronJob(this)" class="sidebar-link w-full text-left flex items-center gap-2 border-0 bg-transparent cursor-pointer" style="font-family: inherit;">
      <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 1121.21 7.89H18v3z"/></svg>
      <span>Process Earnings</span>
    </button>
  </div>

  <!-- Admin Profile -->
  <div class="absolute bottom-0 left-0 right-0 p-4 border-t border-gray-100 bg-white">
    <div class="flex items-center gap-3">
      <div class="w-9 h-9 rounded-full bg-green-600 flex items-center justify-center text-white font-bold text-sm">
        <?= strtoupper(substr($adminUser['full_name'], 0, 1)) ?>
      </div>
      <div class="flex-1 min-w-0">
        <p class="font-semibold text-gray-900 text-sm truncate"><?= clean($adminUser['full_name']) ?></p>
        <p class="text-xs text-green-600 font-medium">Super Administrator</p>
      </div>
      <a href="<?= SITE_URL ?>/logout.php" class="text-gray-400 hover:text-red-500">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
      </a>
    </div>
  </div>
</aside>

<!-- Main Content Wrapper -->
<div class="admin-main">
  <!-- Top Bar -->
  <header class="admin-topbar">
    <div class="flex items-center gap-3">
      <button onclick="toggleSidebar(event)" class="text-gray-500 hover:text-gray-700 md:hidden">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
      </button>
      <h1 class="font-bold text-gray-900 text-lg"><?= $pageTitle ?? 'Dashboard' ?></h1>
    </div>
    <div class="flex items-center gap-3">
      <div class="relative hidden md:block">
        <input type="text" placeholder="Search anything..." class="pl-9 pr-4 py-2 text-sm border border-gray-200 rounded-xl bg-gray-50 focus:outline-none focus:border-green-400" style="width:220px">
        <svg class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
      </div>
      <?php if ($pendingDeposits + $pendingWithdrawals > 0): ?>
      <div class="relative">
        <button class="relative text-gray-500 hover:text-gray-700">
          <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
          <span class="absolute -top-1 -right-1 w-4 h-4 bg-red-500 text-white text-xs rounded-full flex items-center justify-center"><?= $pendingDeposits + $pendingWithdrawals ?></span>
        </button>
      </div>
      <?php endif; ?>
      <a href="<?= SITE_URL ?>/logout.php" class="text-sm text-gray-500 hover:text-red-500 font-medium">Logout</a>
    </div>
  </header>

  <!-- Page Content starts here -->
  <main class="p-6">
