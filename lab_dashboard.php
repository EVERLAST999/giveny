<?php
// C:\xampp\htdocs\hospital_management_system\lab_dashboard.php
require_once __DIR__ . '/config/config.php';
require_role(['lab_tech', 'admin']);

// 1. Fetch data safely
$sql = "SELECT * FROM lab_requests WHERE status = 'pending' ORDER BY created_at ASC";
$requests = $pdo->query($sql)->fetchAll();

// Fetch technician details for header
$stmt_me = $pdo->prepare("SELECT full_name, profile_pic FROM users WHERE user_id = ?");
$stmt_me->execute([$_SESSION['user_id']]);
$tech_me = $stmt_me->fetch();
$current_avatar = "assets/images/" . (!empty($tech_me['profile_pic']) ? $tech_me['profile_pic'] : 'default_user.png');

// 2. Check if query succeeded before calling fetch_assoc
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Lab Technician Dashboard - HMS</title>
    <link rel="icon" href="<?= $system_favicon ?>" sizes="any">
    <link rel="apple-touch-icon" href="<?= $system_favicon ?>">
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .sidebar { width: 60px; height: 100vh; background: #2c3e50; color: white; position: fixed; padding-top: 20px; transition: width 0.3s; overflow-x: hidden; z-index: 1000; }
        .sidebar:hover { width: 250px; }
        .sidebar h2 { font-size: 1.2em; padding: 10px 15px; white-space: nowrap; border-bottom: 2px solid #28a745; margin-bottom: 10px; }
        .sidebar a { display: block; padding: 15px 20px; color: white; text-decoration: none; border-bottom: 1px solid #34495e; white-space: nowrap; }
        .sidebar a.active { background: #10b981; border-left: 4px solid white; font-weight: bold; }
        .sidebar .link-text { display: none; }
        .sidebar:hover .link-text { display: inline; margin-left: 10px; }
        .sidebar .symbol { font-size: 1.2em; width: 25px; display: inline-block; text-align: center; }
        .main-content { margin-left: 60px; padding: 20px; transition: margin-left 0.3s; }
    </style>
</head>
<body>
    <?php include 'components/sidebar.php'; ?>

    <div class="main-content">
        <div class="dashboard-header" style="display: flex; justify-content: space-between; align-items: center; background: #fff; padding: 15px 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-bottom: 25px;">
            <div style="display: flex; align-items: center; gap: 15px;">
                <img src="<?= $current_avatar ?>" alt="Profile" style="width: 45px; height: 45px; border-radius: 50%; border: 2px solid var(--primary); object-fit: cover; flex-shrink: 0;">
                <div style="white-space: nowrap; display: flex; align-items: baseline; gap: 5px;">
                    <div style="font-size: 0.8em; color: #7f8c8d;"><?= get_time_greeting() ?>,</div>
                    <div style="font-weight: bold; color: #2c3e50;"><?= htmlspecialchars($tech_me['full_name']) ?></div>
                </div>
            </div>
            <div style="display: flex; align-items: center; gap: 20px;">
                <div id="digital-clock" style="font-family: 'Cool Jazz', 'Samsung Sans', cursive; font-size: 1.1em; font-weight: bold; color: var(--primary); white-space: nowrap;">00:00:00</div>
                <div style="background: #f8fafc; padding: 5px 12px; border-radius: 6px; border: 1px solid #e2e8f0; display: flex; align-items: center; gap: 8px;">
                    <span id="db-status-dot" style="width: 8px; height: 8px; background: #22c55e; border-radius: 50%; display: inline-block; animation: blink 2s infinite;"></span>
                    <span id="db-status-text" style="font-size: 0.7em; font-weight: bold; color: #166534; text-transform: uppercase;">Central Command Secure</span>
                </div>
            </div>
        </div>

        <div class="card">
            <h2 style="margin-top:0; color: var(--secondary);">Incoming Lab Requests</h2>
            <table class="data-table">
                <thead>
            <th>Patient ID</th>
            <th>Diagnosis</th>
            <th>Test Needed</th>
                    <th style="text-align: center;">Action</th>
                </thead>
                <tbody>

        <?php if (!empty($requests)): ?>
            <?php foreach($requests as $row): ?>
                <tr>
                    <td><?= htmlspecialchars($row['patient_id']) ?></td>
                    <td><?= htmlspecialchars($row['diagnosis']) ?></td>
                    <td><?= htmlspecialchars($row['lab_test_required']) ?></td>
                    <td style="text-align: center;">
                        <a href="complete_test.php?id=<?= $row['id'] ?>" class="btn-pro">Record Results</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr>
                <td colspan="4" style="text-align:center; padding: 20px; color: #7f8c8d;">No pending lab requests in the stream.</td>
            </tr>
        <?php endif; ?>
                </tbody>
    </table>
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

        function checkSystemSecurity() {
            fetch('check_db_status.php')
                .then(r => r.json())
                .then(data => {
                    const indicator = document.getElementById('db-status-dot');
                    const text = document.getElementById('db-status-text');
                    if (data.connected) {
                        indicator.style.background = '#22c55e';
                        text.textContent = 'CENTRAL COMMAND SECURE';
                    } else {
                        indicator.style.background = '#ef4444';
                        text.textContent = 'CENTRAL COMMAND OFFLINE';
                    }
                }).catch(() => {
                    document.getElementById('db-status-text').textContent = 'CONNECTION ERROR';
                });
        }
        setInterval(checkSystemSecurity, 15000); checkSystemSecurity();
    </script>
</body>
</html>