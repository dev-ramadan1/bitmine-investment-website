<?php
require_once __DIR__ . '/../config/config.php';
requireAdmin();

// Set token to bypass the web request check in the cron file
$_GET['token'] = 'bitmine_cron_secret_2024';

ob_start();
// Use require instead of require_once in case of multiple script executions
require __DIR__ . '/../cron/process-earnings.php';
$output = ob_get_clean();

header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'output' => $output
]);
