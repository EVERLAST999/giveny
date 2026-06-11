<?php
// C:\xampp\htdocs\hospital_management_system\hospital_management_system\admin_system_health.php
require_once __DIR__ . '/config/config.php';
require_role(['admin']);

$results = ['db' => [], 'fs' => [], 'logs' => [], 'mail' => []];

// 1. Database Table Verification
$required_tables = [
    'users', 'patients', 'appointments', 'billing', 'clinical_encounters', 
    'lab_requests', 'medicines', 'messages', 'prescriptions', 
    'prescription_items', 'mail_logs'
];

try {
    $stmt = $pdo->query("SHOW TABLES");
    $existing_tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    foreach ($required_tables as $table) {
        $results['db'][$table] = in_array($table, $existing_tables);
    }
} catch (Exception $e) { $db_error = $e->getMessage(); }

// 2. Filesystem Writable Check
$folders_to_check = [
    'uploads' => __DIR__ . '/uploads',
    'assets/images' => __DIR__ . '/assets/images',
    'logs' => __DIR__ . '/logs'
];

foreach ($folders_to_check as $label => $path) {
    if (!is_dir($path)) @mkdir($path, 0777, true);
    $results['fs'][$label] = is_writable($path);
}

// 3. Log Audit (Last 24 Hours)
$recent_alerts = [];
$log_file = __DIR__ . '/logs/mail.log';
if (file_exists($log_file)) {
    $lines = file($log_file);
    $yesterday = strtotime('-24 hours');
    foreach ($lines as $line) {
        if (preg_match('/^\[(.*?)\]/', $line, $matches)) {
            $log_time = strtotime($matches[1]);
            if ($log_time >= $yesterday) {
                if (stripos($line, 'Error') !== false || stripos($line, 'Warning') !== false) {
                    $recent_alerts[] = $line;
                }
            }
        }
    }
}
$results['logs'] = array_slice(array_reverse($recent_alerts), 0, 15);

// 4. Mailing System Configuration Check
$results['mail'] = [
    'PHPMailer Engine'   => file_exists(__DIR__ . '/config/PHPMailer/src/PHPMailer.php'),
    'Mailing Handler'    => file_exists(__DIR__ . '/config/mail_handler.php'),
    'SMTP Configuration' => defined('SMTP_USER') && !empty(SMTP_USER)
];

// Fetch current user info for header
$stmt_me = $pdo->prepare("SELECT profile_pic, full_name FROM users WHERE user_id = ?");
$stmt_me->execute([$_SESSION['user_id']]);
$me_data = $stmt_me->fetch();
$current_avatar = "assets/images/" . (!empty($me_data['profile_pic']) ? $me_data['profile_pic'] : 'default_user.png');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>System Health Dashboard - HMS</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .health-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .status-pill { padding: 4px 10px; border-radius: 12px; font-size: 0.8em; font-weight: bold; }
        .status-ok { background: #dcfce7; color: #166534; }
        .status-fail { background: #fee2e2; color: #991b1b; }
        .log-terminal { background: #1e293b; color: #fbbf24; padding: 15px; border-radius: 6px; font-family: monospace; font-size: 0.85em; max-height: 250px; overflow-y: auto; text-align: left; }
        .sidebar { width: 60px !important; height: 100vh; background: #2c3e50; color: white; position: fixed; padding-top: 20px; transition: width 0.3s; overflow-x: hidden; z-index: 1000; }
        .sidebar:hover { width: 250px !important; }
        .sidebar h2 { font-size: 1.2em; padding: 10px 15px; white-space: nowrap; border-bottom: 2px solid var(--primary); margin-bottom: 10px; }
        .sidebar a { display: block; padding: 15px 20px; color: white; text-decoration: none; border-bottom: 1px solid #34495e; white-space: nowrap; }
        .sidebar a.active { background: #10b981; border-left: 4px solid white; font-weight: bold; }
        .sidebar .link-text { display: none; }
        .sidebar:hover .link-text { display: inline !important; margin-left: 10px; }
        .sidebar .symbol { font-size: 1.2em; width: 25px; display: inline-block; text-align: center; }
        .main-content { margin-left: 60px !important; padding: 20px; transition: margin-left 0.3s; }
    </style>
</head>
<body>
    <?php include 'components/sidebar.php'; ?>
    <div class="main-content">
        <?php $header_title = "Central Command Health Audit"; include 'components/header.php'; ?>
        <div class="card" style="margin-top: 20px;">
            <div class="health-grid">
                <div class="card" style="border: 1px solid #e2e8f0; box-shadow: none;">
                    <h3 style="margin-top:0;">🗄️ Database Integrity</h3>
                    <table style="width:100%; font-size: 0.9em;">
                        <?php foreach($results['db'] as $table => $ok): ?>
                        <tr>
                            <td style="padding: 5px 0;"><?= $table ?></td>
                            <td style="text-align:right;">
                                <span class="status-pill <?= $ok ? 'status-ok' : 'status-fail' ?>">
                                    <?= $ok ? 'REACHABLE' : 'MISSING' ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </div>

                <div>
                    <div class="card" style="border: 1px solid #e2e8f0; box-shadow: none; margin-bottom: 20px;">
                        <h3 style="margin-top:0;">📧 Mailing System Status</h3>
                        <table style="width:100%; font-size: 0.9em;">
                            <?php foreach($results['mail'] as $component => $ok): ?>
                            <tr>
                                <td style="padding: 5px 0;"><?= $component ?></td>
                                <td style="text-align:right;">
                                    <span class="status-pill <?= $ok ? 'status-ok' : 'status-fail' ?>">
                                        <?= $ok ? 'READY' : 'INCOMPLETE' ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                    </div>

                    <div class="card" style="border: 1px solid #e2e8f0; box-shadow: none; margin-bottom: 20px;">
                        <h3 style="margin-top:0;">📂 Filesystem Permissions</h3>
                        <table style="width:100%; font-size: 0.9em;">
                            <?php foreach($results['fs'] as $label => $writable): ?>
                            <tr>
                                <td style="padding: 5px 0;"><?= $label ?>/</td>
                                <td style="text-align:right;">
                                    <span class="status-pill <?= $writable ? 'status-ok' : 'status-fail' ?>">
                                        <?= $writable ? 'WRITABLE' : 'READ-ONLY' ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                    </div>
                    <div class="card" style="border: 1px solid #e2e8f0; box-shadow: none;">
                        <h3 style="margin-top:0;">📝 Communication Log Audit</h3>
                        <p style="font-size: 0.8em; color: #64748b;">Alerts detected in the last 24 hours.</p>
                        <?php if (empty($results['logs'])): ?>
                            <div class="status-pill status-ok" style="display:inline-block;">✓ No Critical Issues Discovered</div>
                        <?php else: ?>
                            <div class="log-terminal">
                                <?php foreach($results['logs'] as $log) echo htmlspecialchars($log) . "<br>"; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee; text-align: center;">
                <p style="font-size: 0.85em; color: #94a3b8;"> Audit Timestamp: <?= date('Y-m-d H:i:s') ?> </p>
                <button onclick="window.location.reload()" class="btn-pro" style="background: var(--success);">Run Re-Audit Now</button>
            </div>
        </div>
    </div>
    <script>
        function toggleModal(id, show) { document.getElementById(id).style.display = show ? 'flex' : 'none'; }
        function updateClock() {
            const now = new Date();
            const clock = document.getElementById('digital-clock');
            if (clock) clock.textContent = now.toLocaleDateString([], { weekday: 'short', day: '2-digit', month: 'short', year: 'numeric' }) + 
                                          ' | ' + now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });
        }
        setInterval(updateClock, 1000); updateClock();
    </script>
</body>
</html>