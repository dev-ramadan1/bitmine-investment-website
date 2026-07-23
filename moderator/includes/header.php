<?php
// Moderator Portal - Common Header/Sidebar
$modUser = getCurrentModerator();
$currentModPage = $currentModPage ?? 'dashboard';
$db = getDB();
$pendingDep = $db->prepare("SELECT COUNT(*) FROM transactions t JOIN users u ON t.user_id=u.id WHERE u.moderator_id=? AND t.type='deposit' AND t.status='pending'");
$pendingDep->execute([$modUser['id']]);
$pendingDep = $pendingDep->fetchColumn();
$pendingWith = $db->prepare("SELECT COUNT(*) FROM transactions t JOIN users u ON t.user_id=u.id WHERE u.moderator_id=? AND t.type='withdrawal' AND t.status='pending'");
$pendingWith->execute([$modUser['id']]);
$pendingWith = $pendingWith->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $pageTitle ?? 'Moderator' ?> – BitMine</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/custom.css">
<link rel="icon" type="image/png" href="<?= SITE_URL ?>/logo.png">
<style>body{background:#f3f4f6;}</style>
</head>
<body>
<aside class="admin-sidebar" id="modSidebar">
  <div class="p-4 border-b border-gray-100">
    <div class="flex items-center gap-2">
      <img src="<?= SITE_URL ?>/logo.png" alt="" class="w-9 h-9">
      <div>
        <p class="font-black text-green-700 text-sm">BitMine</p>
        <p class="text-xs text-gray-400 font-semibold uppercase tracking-wide">Moderator Portal</p>
      </div>
    </div>
  </div>
  <div class="py-3">
    <a href="<?= SITE_URL ?>/moderator/index.php" class="sidebar-link <?= $currentModPage==='dashboard'?'active':'' ?>">
      <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
      Dashboard
    </a>
    <a href="<?= SITE_URL ?>/moderator/users.php" class="sidebar-link <?= $currentModPage==='users'?'active':'' ?>">
      <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
      My Users
    </a>
    <a href="<?= SITE_URL ?>/moderator/deposits.php" class="sidebar-link <?= $currentModPage==='deposits'?'active':'' ?>">
      <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
      Deposits
      <?php if ($pendingDep > 0): ?><span class="ml-auto bg-orange-500 text-white text-xs px-2 py-0.5 rounded-full"><?= $pendingDep ?></span><?php endif; ?>
    </a>
    <a href="<?= SITE_URL ?>/moderator/withdrawals.php" class="sidebar-link <?= $currentModPage==='withdrawals'?'active':'' ?>">
      <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2z"/></svg>
      Withdrawals
      <?php if ($pendingWith > 0): ?><span class="ml-auto bg-red-500 text-white text-xs px-2 py-0.5 rounded-full"><?= $pendingWith ?></span><?php endif; ?>
    </a>
    <a href="<?= SITE_URL ?>/moderator/find-user.php" class="sidebar-link <?= $currentModPage==='find'?'active':'' ?>">
      <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
      Find User
    </a>
    <a href="<?= SITE_URL ?>/moderator/moderators.php" class="sidebar-link <?= $currentModPage==='moderators'?'active':'' ?>">
      <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
      All Moderators
    </a>
  </div>
  <div class="absolute bottom-0 left-0 right-0 p-4 border-t border-gray-100 bg-white">
    <div class="flex items-center gap-3">
      <div class="w-9 h-9 rounded-full bg-green-600 flex items-center justify-center text-white font-bold text-sm">
        <?= strtoupper(substr($modUser['full_name'],0,1)) ?>
      </div>
      <div class="flex-1 min-w-0">
        <p class="font-semibold text-gray-900 text-sm truncate"><?= clean($modUser['full_name']) ?></p>
        <p class="text-xs text-green-600 font-mono"><?= $modUser['referral_code'] ?></p>
      </div>
      <a href="<?= SITE_URL ?>/logout.php" class="text-gray-400 hover:text-red-500">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
      </a>
    </div>
  </div>
</aside>

<div class="admin-main">
  <header class="admin-topbar">
    <div class="flex items-center gap-3">
      <button onclick="toggleModSidebar(event)" class="text-gray-500 md:hidden">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
      </button>
      <h1 class="font-bold text-gray-900 text-lg"><?= $pageTitle ?? 'Moderator Dashboard' ?></h1>
    </div>
    <a href="<?= SITE_URL ?>/logout.php" class="text-sm text-gray-500 hover:text-red-500 font-medium">Logout</a>
  </header>
  <main class="p-6">
