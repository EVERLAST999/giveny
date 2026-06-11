<?php
session_start();
require_once 'config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['fix_id'])) {
    $fix_id = $_POST['fix_id'];

    // 1. Fetch error and fix
    $stmt = $pdo->prepare("SELECT a.suggested_fix, e.file_path FROM ai_resolutions a 
                           JOIN system_errors e ON a.error_id = e.id WHERE a.id = ?");
    $stmt->execute([$fix_id]);
    $data = $stmt->fetch();

    if ($data) {
        $file = $data['file_path'];
        $backupPath = 'backups/' . basename($file) . '_' . time() . '.bak';

        // 2. Create backup folder if missing
        if (!is_dir('backups')) mkdir('backups');

        // 3. Backup, then Apply
        if (copy($file, $backupPath) && file_put_contents($file, $data['suggested_fix'])) {
            $pdo->prepare("UPDATE ai_resolutions SET status = 'Applied' WHERE id = ?")->execute([$fix_id]);
            echo "Success! Backup saved at $backupPath and file updated.";
        } else {
            echo "Error: Failed to secure backup or apply fix.";
        }
    }
}
?>