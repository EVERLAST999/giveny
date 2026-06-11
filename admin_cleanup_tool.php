<?php
session_start();
require_once 'config/db.php';
require_once 'auth.php';

// Only allow Administrators to access this tool
check_auth(['admin']);

/**
 * Whitelist of files identified as non-functional or redundant.
 * These files are safe to remove as they are either debugging tools,
 * one-time setup scripts, or superseded by modern login pages.
 */
$targets = [
    'debug_truth.php',
    'create_admin.php',
    'login_cashier.php',
    'login_lab.php',
    'login_doctor.php',
    'login_pharmacist.php',
    'login_admin.php',
    'laboratory.php',
    'pharmacist.php'
];

$logs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['perform_cleanup'])) {
    foreach ($targets as $file) {
        $filePath = __DIR__ . DIRECTORY_SEPARATOR . $file;
        if (file_exists($filePath)) {
            if (unlink($filePath)) {
                $logs[] = ["file" => $file, "status" => "success", "msg" => "Permanently deleted."];
            } else {
                $logs[] = ["file" => $file, "status" => "error", "msg" => "Permission denied."];
            }
        } else {
            $logs[] = ["file" => $file, "status" => "info", "msg" => "File not found (already removed)."];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>System Cleanup Utility - HMS</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .cleanup-box { max-width: 600px; margin: 50px auto; padding: 30px; background: white; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .log-entry { padding: 10px; border-bottom: 1px solid #eee; font-size: 14px; }
        .status-success { color: #27ae60; font-weight: bold; }
        .status-error { color: #c0392b; font-weight: bold; }
        .status-info { color: #7f8c8d; }
        .warning-banner { background: #fff3cd; color: #856404; padding: 15px; border-radius: 4px; margin-bottom: 20px; font-size: 14px; border: 1px solid #ffeeba; }
    </style>
</head>
<body>
    <div class="cleanup-box">
        <h2>HMS System Cleanup Tool</h2>
        <p>This utility removes redundant login files and security-risk setup scripts.</p>

        <?php if (empty($logs)): ?>
            <div class="warning-banner">
                <strong>Warning:</strong> This action is permanent. Ensure you have backups before proceeding.
            </div>
            <form method="POST">
                <button type="submit" name="perform_cleanup" class="btn-pro" style="background:#c0392b; width:100%;">Authorize System Purge</button>
            </form>
        <?php else: ?>
            <div style="margin-top:20px;">
                <h3>Cleanup Results:</h3>
                <?php foreach ($logs as $log): ?>
                    <div class="log-entry">
                        <span class="status-<?= $log['status'] ?>">[<?= strtoupper($log['status']) ?>]</span> 
                        <strong><?= $log['file'] ?></strong>: <?= $log['msg'] ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <br>
            <a href="dashboard.php" class="btn-pro">Return to Dashboard</a>
        <?php endif; ?>
    </div>
</body>
</html>