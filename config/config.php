<?php
// BitMine - Global Configuration & Helpers

define('SITE_NAME', 'BitMine');
define('SITE_URL', 'http://localhost/bitmine');
define('UPLOAD_PATH', __DIR__ . '/../assets/uploads/');
define('UPLOAD_URL', SITE_URL . '/assets/uploads/');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

// ─── CSRF Protection ───────────────────────────────────────────────────────────
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_verify() {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        die(json_encode(['success' => false, 'message' => 'Invalid request token.']));
    }
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

// ─── Settings Helper ────────────────────────────────────────────────────────────
function getSetting($key, $default = '') {
    $db = getDB();
    $stmt = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    return $row ? $row['setting_value'] : $default;
}

function setSetting($key, $value) {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
    $stmt->execute([$key, $value, $value]);
}

// ─── Authentication Helpers ─────────────────────────────────────────────────────
function isLoggedIn() {
    return isset($_SESSION['user_id']) && $_SESSION['user_type'] === 'user';
}

function isAdmin() {
    return isset($_SESSION['user_id']) && $_SESSION['user_type'] === 'admin';
}

function isModerator() {
    return isset($_SESSION['user_id']) && $_SESSION['user_type'] === 'moderator';
}

function requireUser() {
    if (!isLoggedIn()) {
        header('Location: ' . SITE_URL . '/login.php');
        exit;
    }
}

function requireAdmin() {
    if (!isAdmin()) {
        header('Location: ' . SITE_URL . '/login.php');
        exit;
    }
}

function requireModerator() {
    if (!isModerator()) {
        header('Location: ' . SITE_URL . '/login.php');
        exit;
    }
}

// ─── User Helpers ───────────────────────────────────────────────────────────────
function getCurrentUser() {
    if (!isLoggedIn()) return null;
    $db = getDB();
    $stmt = $db->prepare("SELECT u.*, m.referral_code as mod_code, m.whatsapp as mod_whatsapp, m.full_name as mod_name 
                          FROM users u 
                          LEFT JOIN moderators m ON u.moderator_id = m.id
                          WHERE u.id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

function getCurrentAdmin() {
    if (!isAdmin()) return null;
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM admins WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

function getCurrentModerator() {
    if (!isModerator()) return null;
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM moderators WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

// ─── User ID Generation ─────────────────────────────────────────────────────────
function generateUserId($moderatorCode) {
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) as cnt FROM users WHERE user_id LIKE ?");
    $stmt->execute([$moderatorCode . '%']);
    $row = $stmt->fetch();
    $seq = str_pad(($row['cnt'] + 1), 3, '0', STR_PAD_LEFT);
    return $moderatorCode . $seq;
}

// ─── VIP Level Helpers ──────────────────────────────────────────────────────────
function getVipBadge($level) {
    $badges = [
        0 => ['label' => 'VIP 0', 'color' => 'bg-gray-500'],
        1 => ['label' => 'VIP 1', 'color' => 'bg-green-500'],
        2 => ['label' => 'VIP 2', 'color' => 'bg-blue-500'],
        3 => ['label' => 'VIP 3', 'color' => 'bg-purple-500'],
        4 => ['label' => 'VIP 4', 'color' => 'bg-yellow-500'],
        5 => ['label' => 'VIP 5', 'color' => 'bg-red-500'],
    ];
    return $badges[$level] ?? ['label' => 'VIP ' . $level, 'color' => 'bg-gray-400'];
}

// ─── Currency Helpers ───────────────────────────────────────────────────────────
function usdToGhs($usd) {
    $rate = (float) getSetting('usd_to_ghs_rate', 15);
    return round($usd * $rate, 2);
}

function ghsToUsd($ghs) {
    $rate = (float) getSetting('usd_to_ghs_rate', 15);
    return $rate > 0 ? round($ghs / $rate, 2) : 0;
}

function formatGhs($amount) {
    return 'GHS ' . number_format($amount, 2);
}

function formatUsd($amount) {
    return '$' . number_format($amount, 2);
}

// ─── Flash Messages ─────────────────────────────────────────────────────────────
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function showFlash() {
    $flash = getFlash();
    if (!$flash) return '';
    $colors = [
        'success' => 'bg-green-100 text-green-800 border-green-300',
        'error'   => 'bg-red-100 text-red-800 border-red-300',
        'warning' => 'bg-yellow-100 text-yellow-800 border-yellow-300',
        'info'    => 'bg-blue-100 text-blue-800 border-blue-300',
    ];
    $color = $colors[$flash['type']] ?? $colors['info'];
    return "<div class='flash-msg border px-4 py-3 rounded-lg mb-4 text-sm {$color}'>" . htmlspecialchars($flash['message']) . "</div>";
}

// ─── Sanitization ───────────────────────────────────────────────────────────────
function clean($str) {
    return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
}

// ─── Ticket ID Generator ────────────────────────────────────────────────────────
function generateTicketId() {
    return '#TIC-' . strtoupper(substr(uniqid(), -5));
}

// ─── Active Miner Check ─────────────────────────────────────────────────────────
function hasActiveNonVip0Miner($userId) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT COUNT(*) as cnt FROM user_miners um 
        JOIN miner_plans mp ON um.plan_id = mp.id 
        WHERE um.user_id = ? AND um.status = 'active' AND mp.vip_badge > 0
    ");
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    return $row['cnt'] > 0;
}

function hasActivatedVip0($userId) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT COUNT(*) as cnt FROM user_miners um
        JOIN miner_plans mp ON um.plan_id = mp.id
        WHERE um.user_id = ? AND mp.vip_badge = 0
    ");
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    return $row['cnt'] > 0;
}

// ─── Upload Helper ──────────────────────────────────────────────────────────────
function handleUpload($fileKey, $subfolder = 'deposits') {
    if (!isset($_FILES[$fileKey]) || $_FILES[$fileKey]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $file = $_FILES[$fileKey];
    $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    if (!in_array($mime, $allowed)) return null;

    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '.' . $ext;
    $dir = UPLOAD_PATH . $subfolder . '/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    if (move_uploaded_file($file['tmp_name'], $dir . $filename)) {
        return $subfolder . '/' . $filename;
    }
    return null;
}

// ─── Time Ago ───────────────────────────────────────────────────────────────────
function timeAgo($datetime) {
    $now = new DateTime();
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);
    if ($diff->d > 0) return $diff->d . 'd ago';
    if ($diff->h > 0) return $diff->h . 'h ago';
    if ($diff->i > 0) return $diff->i . 'm ago';
    return 'Just now';
}

// ─── Pagination ─────────────────────────────────────────────────────────────────
function paginate($total, $perPage, $currentPage, $url) {
    $pages = ceil($total / $perPage);
    if ($pages <= 1) return '';
    $html = '<div class="flex gap-1 mt-4">';
    for ($i = 1; $i <= $pages; $i++) {
        $active = $i == $currentPage ? 'bg-green-600 text-white' : 'bg-white text-gray-700 border';
        $html .= "<a href='{$url}&page={$i}' class='px-3 py-1 rounded text-sm {$active}'>{$i}</a>";
    }
    $html .= '</div>';
    return $html;
}
