<?php
require_once __DIR__ . '/config/config.php';
require_role(['admin']);

$logs = $pdo->query("SELECT * FROM mail_logs ORDER BY created_at DESC LIMIT 50")->fetchAll();
$error_log_path = __DIR__ . '/logs/mail.log';
$file_errors = file_exists($error_log_path) ? array_reverse(explode(PHP_EOL, file_get_contents($error_log_path))) : [];

// Fetch Admin details for header
$stmt_me = $pdo->prepare("SELECT full_name, profile_pic FROM users WHERE user_id = ?");
$stmt_me->execute([$_SESSION['user_id']]);
$admin_me = $stmt_me->fetch();
$current_avatar = "assets/images/" . (!empty($admin_me['profile_pic']) ? $admin_me['profile_pic'] : 'default_user.png');

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Communication Audit - HMS Nexus</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .log-sent { color: var(--success); font-weight: bold; }
        .log-failed { color: var(--danger); font-weight: bold; }
        .terminal-box { background: #1e293b; color: #34d399; padding: 20px; border-radius: 8px; font-family: monospace; font-size: 0.85em; max-height: 300px; overflow-y: auto; margin-top: 20px; }

        .sidebar { width: 60px; height: 100vh; background: #2c3e50; color: white; position: fixed; padding-top: 20px; transition: width 0.3s; overflow-x: hidden; z-index: 1000; }
        .sidebar:hover { width: 250px; }
        .sidebar h2 { font-size: 1.2em; padding: 10px 15px; white-space: nowrap; border-bottom: 2px solid var(--primary); margin-bottom: 10px; }
        .sidebar a { display: block; padding: 15px 20px; color: white; text-decoration: none; border-bottom: 1px solid #34495e; white-space: nowrap; }
        .sidebar a.active { background: #10b981; border-left: 4px solid white; font-weight: bold; }
        .sidebar .link-text { display: none; }
        .sidebar:hover .link-text { display: inline; margin-left: 10px; }
        .sidebar .symbol { font-size: 1.2em; width: 25px; display: inline-block; text-align: center; }
        .main-content { margin-left: 60px; padding: 20px; transition: margin-left 0.3s; }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2><span class="symbol">&#9733;</span><span class="link-text">HMS Admin</span></h2>
        <a href="admin_dashboard.php"><span class="symbol">&#8862;</span><span class="link-text">Admin Dashboard</span></a>
        <a href="clinical_view.php"><span class="symbol">&#10010;</span><span class="link-text">Clinical View</span></a>
        <a href="admin_mail_logs.php" class="active"><span class="symbol">&#9776;</span><span class="link-text">Communication Audit</span></a>
        <a href="admin_id_card_generator.php"><span class="symbol">&#127891;</span><span class="link-text">ID Card Generator</span></a>
        <a href="chat.php"><span class="symbol">&#9993;</span><span class="link-text">Staff Chat <span id="admin-msg-badge"></span></span></a>
        <a href="logout.php" style="color: #ff6b6b;"><span class="symbol">&#10150;</span><span class="link-text">Logout</span></a>
    </div>

    <div class="main-content">
        <div class="dashboard-header" style="display: flex; justify-content: space-between; align-items: center; background: #fff; padding: 15px 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-bottom: 25px;">
            <div style="display: flex; align-items: center; gap: 15px;">
                <img src="<?= $current_avatar ?>" alt="Admin Profile" style="width: 45px; height: 45px; border-radius: 50%; border: 2px solid var(--primary); object-fit: cover; flex-shrink: 0;">
                <div style="white-space: nowrap; display: flex; align-items: baseline; gap: 5px;">
                    <div style="font-size: 0.8em; color: #7f8c8d;"><?= get_time_greeting() ?>,</div>
                    <div style="font-weight: bold; color: #2c3e50;"><?= htmlspecialchars($admin_me['full_name']) ?></div>
                </div>
            </div>
            <div style="text-align: right;">
                <div id="digital-clock" style="font-family: 'Cool Jazz', 'Samsung Sans', cursive; font-size: 1.1em; font-weight: bold; color: var(--primary); white-space: nowrap;">00:00:00</div>
                <div style="font-size: 0.7em; color: #7f8c8d; text-transform: uppercase;">Central Command Audit Console</div>
            </div>
        </div>

        <div class="card">
            <h2>Patient Notification Registry</h2>
            <p>Audit trail of automated emails dispatched by the Medical Registry and Clinical Chart.</p>
            
            <table class="data-table">
                <thead>
                    <tr><th>Recipient</th><th>Subject</th><th>Timestamp</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $l): ?>
                    <tr>
                        <td><?= htmlspecialchars($l['recipient']) ?></td>
                        <td><?= htmlspecialchars($l['subject']) ?></td>
                        <td><?= $l['created_at'] ?></td>
                        <td><span class="log-<?= strtolower($l['status']) ?>"><?= strtoupper($l['status']) ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <h2 style="margin-top: 40px;">System mail.log (Technical Errors)</h2>
            <p>Raw server-side error reporting for SMTP handshake failures.</p>
            <div class="terminal-box">
                <?php 
                if (empty($file_errors)) echo "> No critical communication errors reported.";
                foreach($file_errors as $err) echo htmlspecialchars($err) . "<br>";
                ?>
            </div>
        </div>
    </div>

    <script>
        function updateClock() {
            const now = new Date();
            const timeStr = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });
            const dateStr = now.toLocaleDateString([], { weekday: 'short', day: '2-digit', month: 'short', year: 'numeric' });
            document.getElementById('digital-clock').textContent = dateStr + ' | ' + timeStr;
        }
        setInterval(updateClock, 1000); updateClock();

        function pollMessages() {
            fetch('ajax_unread_count.php').then(r => r.json()).then(data => {
                const badge = document.getElementById('admin-msg-badge');
                if (data.unread > 0) {
                    badge.innerHTML = `<span style="background:#ef4444; color:white; border-radius:50%; padding:1px 6px; font-size:0.8em; margin-left:5px;">${data.unread}</span>`;
                } else {
                    badge.innerHTML = '';
                }
            });
        }
        setInterval(pollMessages, 10000); pollMessages();
    </script>
</body>
</html>