<?php
require_once __DIR__ . '/config/config.php';

$db = getDB();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($fullName) || empty($username) || empty($password)) {
        $error = 'All fields are required.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } else {
        try {
            // Hash the password with bcrypt (cost 12 matches original configuration)
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

            // Check if admin already exists (we'll update the first admin, or insert if none exist)
            $stmt = $db->query("SELECT id FROM admins ORDER BY id ASC LIMIT 1");
            $existingAdmin = $stmt->fetch();

            if ($existingAdmin) {
                // Update existing admin
                $updateStmt = $db->prepare("UPDATE admins SET full_name = ?, username = ?, password = ? WHERE id = ?");
                $updateStmt->execute([$fullName, $username, $hashedPassword, $existingAdmin['id']]);
                $success = 'Admin credentials updated successfully!';
            } else {
                // Create a new superadmin if none exists
                $insertStmt = $db->prepare("INSERT INTO admins (full_name, username, password, role) VALUES (?, ?, ?, 'superadmin')");
                $insertStmt->execute([$fullName, $username, $hashedPassword]);
                $success = 'Admin user created successfully!';
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Admin Credentials – BitMine</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/custom.css">
    <link rel="icon" type="image/png" href="<?= SITE_URL ?>/logo.png">
</head>
<body class="bg-gray-900 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-3xl shadow-xl overflow-hidden p-6 border border-gray-100">
        
        <!-- Header -->
        <div class="flex items-center gap-2 mb-6 justify-center">
            <img src="<?= SITE_URL ?>/logo.png" alt="BitMine Logo" class="w-9 h-9">
            <span class="logo-text text-xl">BitMine Admin Reset</span>
        </div>

        <!-- Warning Alert -->
        <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6 rounded-r-xl">
            <div class="flex">
                <div class="flex-shrink-0">
                    <svg class="h-5 w-5 text-red-500" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                    </svg>
                </div>
                <div class="ml-3">
                    <p class="text-xs font-bold text-red-800 uppercase tracking-wider">CRITICAL SECURITY WARNING</p>
                    <p class="text-xs text-red-700 mt-1 font-medium">Delete this file (<code class="bg-red-100 px-1 py-0.5 rounded font-mono">updateadmin.php</code>) immediately from your server after updating the credentials. Leaving this file online allows anyone to hijack your administrator account.</p>
                </div>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-4 text-sm font-semibold">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl mb-4 text-sm font-semibold">
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <!-- Reset Form -->
        <form method="POST" class="space-y-4">
            <div class="form-group">
                <label class="form-label text-gray-700">Admin Full Name</label>
                <input type="text" name="full_name" class="form-input text-sm" placeholder="e.g. Super Administrator" required>
            </div>
            
            <div class="form-group">
                <label class="form-label text-gray-700">Admin Username</label>
                <input type="text" name="username" class="form-input text-sm" placeholder="e.g. admin" required>
            </div>

            <div class="form-group">
                <label class="form-label text-gray-700">New Password</label>
                <input type="password" name="password" class="form-input text-sm" placeholder="At least 6 characters" required>
            </div>

            <button type="submit" class="w-full btn-primary py-3 text-sm font-bold uppercase tracking-wider transition hover:bg-green-700">
                Update Credentials
            </button>
        </form>

        <!-- Back Button -->
        <div class="mt-4 text-center">
            <a href="<?= SITE_URL ?>/login.php" class="text-xs text-gray-500 hover:text-green-600 font-semibold">
                Go to Login Page
            </a>
        </div>
    </div>
</body>
</html>
