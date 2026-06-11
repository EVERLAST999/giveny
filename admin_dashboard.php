<?php
session_start();
require_once 'config/db.php';

// Authorization
if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
    header("Location: index.php");
    exit();
}

$msg = '';
// --- Logic: Resend Patient Credentials ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resend_patient_creds'])) {
    $p_id = intval($_POST['patient_id']);
    $stmt_p = $pdo->prepare("SELECT full_name, email FROM patients WHERE patient_id = ?");
    $stmt_p->execute([$p_id]);
    $p_data = $stmt_p->fetch();

    if ($p_data) {
        $raw_password = bin2hex(random_bytes(4)); // Generate random 8-character string
        $hashed_password = password_hash($raw_password, PASSWORD_DEFAULT);
        
        $upd = $pdo->prepare("UPDATE patients SET password = ? WHERE patient_id = ?");
        if ($upd->execute([$hashed_password, $p_id])) {
            require_once 'config/mail_handler.php';
            require_once 'config/config.php'; // For BASE_URL
            
            $subject = 'HMS Portal: Access Credentials Recovered';
            $body    = "<h3>Hello, " . htmlspecialchars($p_data['full_name']) . "</h3>
                        <p>An administrator has reset your portal access credentials. You can now login using the details below:</p>
                        <p><strong>Login URL:</strong> " . BASE_URL . "/patient_login.php<br>
                           <strong>Username:</strong> " . htmlspecialchars($p_data['email']) . "<br>
                           <strong>Secure Password:</strong> " . $raw_password . "</p>";
            
            if (send_and_log_mail($pdo, $p_data['email'], $subject, $body, $p_id)) {
                $msg = "New credentials successfully dispatched to " . $p_data['email'];
            } else {
                $error = "Local password updated, but email delivery service returned an error.";
            }
        }
    }
}

// Data Fetching
try {
    $stmt = $pdo->query("SELECT user_id, full_name, role, username, password, profile_pic FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Fetch total counts for the summary metrics bar
    $total_users = count($users);
    $total_patients = $pdo->query("SELECT COUNT(*) FROM patients")->fetchColumn();

    // Calculate distribution statistics for specific roles
    $role_stats = [];
    foreach ($users as $user) {
        $role_stats[$user['role']] = ($role_stats[$user['role']] ?? 0) + 1;
    }

    // Fetch recent patients for the recovery tool
    $stmt_p = $pdo->query("SELECT patient_id, full_name, email FROM patients ORDER BY patient_id DESC LIMIT 10");
    $patients = $stmt_p->fetchAll(PDO::FETCH_ASSOC);

    // Fetch Financial Summary Data
    $stmt_rev = $pdo->query("SELECT payment_method, SUM(total_amount_tzs) as total FROM billing WHERE payment_status = 'Paid' GROUP BY payment_method");
    $revenue_summary = $stmt_rev->fetchAll();
    $stmt_total = $pdo->query("SELECT SUM(total_amount_tzs) as grand_total FROM billing WHERE payment_status = 'Paid'");
    $grand_total_revenue = $stmt_total->fetchColumn() ?: 0;

    // Fetch Revenue Trend (Last 7 Days)
    $stmt_trend = $pdo->query("SELECT DATE(bill_date) as date_label, SUM(total_amount_tzs) as daily_total 
                               FROM billing WHERE payment_status = 'Paid' AND bill_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) 
                               GROUP BY DATE(bill_date) ORDER BY date_label ASC");
    $revenue_trend = $stmt_trend->fetchAll();
} catch (PDOException $e) {
    $error = "Database Error: " . $e->getMessage();
}

// Fetch current administrator profile picture for the dashboard header
$stmt_me = $pdo->prepare("SELECT profile_pic FROM users WHERE user_id = ?");
$stmt_me->execute([$_SESSION['user_id']]);
$me_data = $stmt_me->fetch();
$current_avatar = "assets/images/" . (!empty($me_data['profile_pic']) ? $me_data['profile_pic'] : 'default_user.png');

// --- Logic: Personal Details Update ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_personal_details'])) {
    $user_id = $_SESSION['user_id'];
    $username = trim($_POST['new_username']);
    $password = $_POST['new_password'];
    
    $upd_fields = ["username = ?"];
    $params = [$username];

    if (isset($_FILES['new_profile_pic']) && $_FILES['new_profile_pic']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['new_profile_pic']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
            $new_name = "profile_" . $user_id . "_" . time() . "." . $ext;
            if (move_uploaded_file($_FILES['new_profile_pic']['tmp_name'], __DIR__ . "/assets/images/" . $new_name)) {
                $upd_fields[] = "profile_pic = ?";
                $params[] = $new_name;
            }
        }
    }

    if (!empty($password)) {
        $upd_fields[] = "password = ?";
        $params[] = password_hash($password, PASSWORD_DEFAULT);
    }

    $sql = "UPDATE users SET " . implode(', ', $upd_fields) . " WHERE user_id = ?";
    $params[] = $user_id;
    $pdo->prepare($sql)->execute($params);
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}
$user_details = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$user_details->execute([$_SESSION['user_id']]);
$u = $user_details->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - HMS</title>
    <link rel="icon" href="<?= $system_favicon ?>" sizes="any">
    <link rel="apple-touch-icon" href="<?= $system_favicon ?>">
    <style>
        body { font-family: 'Segoe UI', sans-serif; background-color: #f4f7f6; margin: 0; display: flex; }
        .sidebar { width: 60px; height: 100vh; background: #2c3e50; color: white; position: fixed; padding-top: 20px; transition: width 0.3s; overflow-x: hidden; z-index: 1000; }
        .sidebar:hover { width: 250px; }
        .sidebar h2 { text-align: center; color: #28a745; }
        .sidebar a { display: block; padding: 15px 20px; color: white; text-decoration: none; border-bottom: 1px solid #34495e; white-space: nowrap; }
        .sidebar a:hover { background: #34495e; }
        .sidebar a.active { background: #10b981; border-left: 4px solid white; font-weight: bold; }
        .sidebar .link-text { display: none; }
        .sidebar:hover .link-text { display: inline; margin-left: 10px; }
        .sidebar .symbol { font-size: 1.2em; width: 25px; display: inline-block; text-align: center; }

        .main-content { margin-left: 60px; padding: 20px; width: 100%; transition: margin-left 0.3s; }
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #fff;
            padding: 15px 30px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            margin-bottom: 25px;
        }
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 20px; }
        
        /* Pro Buttons */
        .btn-pro { padding: 8px 16px; background-color: #28a745; color: white; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; font-weight: 600; transition: 0.3s; }
        .btn-pro:hover { background-color: #218838; transform: translateY(-1px); box-shadow: 0 2px 4px rgba(0,0,0,0.2); }
        .btn-blue { background-color: #007bff; }
        .btn-blue:hover { background-color: #0069d9; }

        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { background: #28a745; color: white; padding: 12px; text-align: left; }
        td { padding: 12px; border: 1px solid #ddd; }

        /* Role Badges */
        .badge { padding: 4px 8px; border-radius: 12px; font-size: 0.75em; font-weight: bold; text-transform: uppercase; }
        .badge-admin { background: #fee2e2; color: #991b1b; }
        .badge-doctor { background: #dcfce7; color: #166534; }
        .badge-staff { background: #e0f2fe; color: #075985; }

        /* Page Entrance Animation */
        .main-content {
            animation: slideIn 0.6s ease-out forwards;
        }
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Profile Modal */
        .profile-modal { display: none; position: fixed; z-index: 2000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); align-items: center; justify-content: center; backdrop-filter: blur(4px); }
        .pm-content { background: white; padding: 40px; border-radius: 12px; width: 380px; text-align: center; position: relative; animation: slideIn 0.4s ease; box-shadow: 0 20px 40px rgba(0,0,0,0.2); }
        .pm-close { position: absolute; top: 15px; right: 20px; font-size: 28px; cursor: pointer; color: #95a5a6; }
        .pm-avatar { width: 130px; height: 130px; border-radius: 50%; object-fit: cover; border: 5px solid #f8f9fa; margin-bottom: 20px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .pm-info { margin-bottom: 25px; }
        .pm-info h3 { margin: 0; color: #2c3e50; font-size: 1.4em; }
        .pm-info p { margin: 5px 0; color: #7f8c8d; text-transform: uppercase; font-size: 0.8em; font-weight: bold; letter-spacing: 1px; }
        .pm-upload input { margin-bottom: 15px; font-size: 0.8em; }

        /* Responsive Revenue Grid & Chart Container */
        .revenue-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }
        .chart-container {
            height: 240px;
            min-width: 0;
            background: #f8fafc;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            position: relative; /* Crucial for Chart.js automatic resizing */
        }
        .chart-toggle-btn { padding: 4px 10px; font-size: 10px; cursor: pointer; border: 1px solid #e2e8f0; background: #fff; color: #64748b; border-radius: 4px; font-weight: bold; transition: 0.2s; }
        .chart-toggle-btn:hover { background: #f1f5f9; color: #1e293b; }
        .chart-toggle-btn.active { background: #e74c3c; color: #white; border-color: #e74c3c; color: white; }

        @media (max-width: 1024px) {
            .revenue-grid { grid-template-columns: 1fr; }
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <?php include 'components/sidebar.php'; ?>

    <div class="main-content">
        <?php 
            $header_title = "Executive Provisioning Hub";
            $accent_color = "#e74c3c";
            include 'components/header.php'; 
        ?>

        <!-- System Utilities Bar -->
        <div style="margin-bottom: 25px; display: flex; justify-content: flex-end;">
            <a href="admin_system_health.php" class="btn-pro" style="background: var(--secondary); display: flex; align-items: center; gap: 8px;">
                <span>🛡️</span> Automated System Health Check
            </a>
        </div>

        <!-- Metric Summary Bar -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 20px; margin-bottom: 25px;">
            <?php 
            $metrics = [
                ['label' => 'Total Personnel', 'val' => $total_users, 'bg' => '#f1f5f9', 'txt' => '#475569'],
                ['label' => 'Total Patients', 'val' => $total_patients, 'bg' => '#ecfeff', 'txt' => '#0891b2'],
                ['label' => 'Physicians', 'val' => $role_stats['doctor'] ?? 0, 'bg' => '#e0f2fe', 'txt' => '#075985'],
                ['label' => 'Nursing Staff', 'val' => $role_stats['nurse'] ?? 0, 'bg' => '#e0e7ff', 'txt' => '#3730a3'],
                ['label' => 'Pathologists', 'val' => $role_stats['lab_tech'] ?? 0, 'bg' => '#fef3c7', 'txt' => '#92400e'],
                ['label' => 'Pharmacists', 'val' => $role_stats['pharmacist'] ?? 0, 'bg' => '#f3e8ff', 'txt' => '#6b21a8']
            ];
            foreach($metrics as $m): ?>
                <div class="card" style="margin:0; padding: 15px; display: flex; flex-direction: column; align-items: center; background: <?= $m['bg'] ?>; border:none;">
                    <span style="font-size: 0.7em; font-weight: bold; text-transform: uppercase; color: <?= $m['txt'] ?>;"><?= $m['label'] ?></span>
                    <span style="font-size: 1.8em; font-weight: 800; color: <?= $m['txt'] ?>;"><?= $m['val'] ?></span>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if($msg): ?>
            <div style="background: #dcfce7; color: #166534; padding: 15px; border-radius: 8px; margin-bottom: 25px; border: 1px solid #bbf7d0; font-weight: bold; animation: slideIn 0.4s ease;">
                ✅ <?= htmlspecialchars($msg) ?>
            </div>
        <?php endif; ?>

        <!-- Profile Interaction Modal -->
        <div id="profileModal" class="profile-modal">
            <div class="pm-content">
                <span class="pm-close" onclick="toggleModal('profileModal', false)">&times;</span>
                <img src="<?= $current_avatar ?>" class="pm-avatar">
                <div class="pm-info">
                    <h3><?= htmlspecialchars($u['full_name']) ?></h3>
                    <p><?= htmlspecialchars($u['role']) ?></p>
                </div>
                <div class="pm-upload">
                    <form method="POST" enctype="multipart/form-data">
                        <label style="display:block; margin-bottom:5px; font-size: 0.85em; font-weight:bold; color:#7f8c8d; text-align: left;">Username</label>
                        <input type="text" name="new_username" value="<?= htmlspecialchars($u['username']) ?>" required style="width: 100%; margin-bottom: 10px;">
                        <label style="display:block; margin-bottom:5px; font-size: 0.85em; font-weight:bold; color:#7f8c8d; text-align: left;">New Password (empty to keep current)</label>
                        <input type="password" name="new_password" placeholder="••••••••" style="width: 100%; margin-bottom: 10px;">
                        <label style="display:block; margin-bottom:5px; font-size: 0.85em; font-weight:bold; color:#7f8c8d; text-align: left;">Profile Picture</label>
                        <input type="file" name="new_profile_pic" accept="image/*" style="width: 100%; margin-bottom: 15px;">
                        <button type="submit" name="update_personal_details" class="btn-pro" style="width:100%;">Save Changes</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- User Directory -->
        <div class="card" style="--accent-glow: #e74c3c; --accent-rgb: 231, 76, 60;">
            <h2>System User Directory</h2>
            <p style="color: #7f8c8d; font-size: 0.9em; margin-bottom: 20px;">Personnel registry and security credential audit.</p>
            <table>
                <thead><tr><th>Pic</th><th>Full Name</th><th>Role</th><th>Username</th><th>Password String</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td><img src="assets/images/<?= !empty($user['profile_pic']) ? $user['profile_pic'] : 'default_user.png' ?>" style="width:35px; height:35px; border-radius:50%; object-fit:cover; border:1px solid #ddd;"></td>
                        <td><?= htmlspecialchars($user['full_name']) ?></td>
                        <td><span class="badge badge-staff"><?= htmlspecialchars($user['role']) ?></span></td>
                        <td><?= htmlspecialchars($user['username']) ?></td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <code class="pwd-string" style="font-size:0.85em; word-break:break-all; color:#e74c3c; -webkit-text-security: disc;"><?= htmlspecialchars($user['password']) ?></code>
                                <button type="button" style="padding: 4px 8px; font-size: 0.7em; background: #64748b; color: white; border: none; border-radius: 4px; cursor: pointer; min-width: 50px;" onclick="togglePassword(this)">Show</button>
                            </div>
                        </td>
                        <td style="white-space: nowrap;">
                            <a href="admin.php?action=edit&id=<?= urlencode($user['user_id'] ?? '') ?>" class="btn-pro btn-blue" style="font-size: 0.8em; padding: 5px 10px;">Edit</a>
                            <a href="admin_id_card_generator.php?entity_type=staff&entity_id=<?= urlencode($user['user_id'] ?? '') ?>" class="btn-pro" style="background: var(--success); color: #ffffff !important; font-size: 0.8em; padding: 5px 10px;">Generate ID</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Financial Revenue Summary -->
        <div class="card" style="--accent-glow: #10b981; --accent-rgb: 16, 185, 129; margin-top: 30px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px;">
                <h2 style="margin: 0;">Financial Revenue Summary</h2>
                <div style="display: flex; gap: 10px;">
                    <button onclick="window.print()" class="btn-pro" style="background: #34495e; font-size: 0.8em; padding: 8px 15px;">🖨️ Print PDF</button>
                    <a href="export_revenue.php?format=csv" class="btn-pro btn-blue" style="font-size: 0.8em; padding: 8px 15px;">📥 Export CSV</a>
                </div>
            </div>
            <p style="color: #7f8c8d; font-size: 0.9em; margin-bottom: 20px;">Real-time overview of institutional revenue across all payment channels.</p>
            <div class="revenue-grid">
                <table>
                    <thead><tr><th>Payment Method</th><th>Total Revenue (TZS)</th></tr></thead>
                    <tbody>
                        <?php foreach ($revenue_summary as $rev): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($rev['payment_method']) ?></strong></td>
                            <td><?= number_format($rev['total'], 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($revenue_summary)): ?>
                        <tr><td colspan="2" style="text-align:center; padding: 20px; color: #7f8c8d;">No paid transactions recorded.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                <div style="background: #f0fdf4; padding: 30px; border-radius: 12px; border: 1px solid #bbf7d0; display: flex; flex-direction: column; justify-content: center; align-items: center; text-align: center;">
                    <span style="font-size: 0.85em; color: #166534; font-weight: bold; text-transform: uppercase;">Total Gross Revenue</span>
                    <div style="font-size: 2.5em; font-weight: 800; color: #10b981; margin-top: 10px; font-family: 'Cool Jazz', 'Samsung Sans', cursive;">
                        <?= number_format($grand_total_revenue, 0) ?> <span style="font-size: 0.4em;">TZS</span>
                    </div>
                </div>
                <div class="chart-container">
                    <h4 style="margin: 0 0 10px 0; font-size: 0.75em; color: #64748b; text-transform: uppercase;">Channel Distribution</h4>
                    <canvas id="revenueChart"></canvas>
                </div>
                <div class="chart-container">
                    <h4 style="margin: 0 0 10px 0; font-size: 0.75em; color: #64748b; text-transform: uppercase;">7-Day Collection Trend</h4>
                    <canvas id="trendChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Patient Credential Management -->
        <div class="card" style="--accent-glow: #3498db; --accent-rgb: 52, 152, 219; margin-top: 30px;">
            <h2>Patient Account Recovery Tool</h2>
            <p style="color: #7f8c8d; font-size: 0.9em; margin-bottom: 20px;">Use this utility to reset and resend login credentials to patients who did not receive their automated induction email.</p>
            <table>
                <thead><tr><th>Patient Identity</th><th>Email Address</th><th>Recovery Action</th></tr></thead>
                <tbody>
                    <?php if(empty($patients)): ?>
                        <tr><td colspan="3" style="text-align:center; padding: 20px; color: #7f8c8d;">No registered patients found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($patients as $p): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($p['full_name']) ?></strong> <small>(#<?= $p['patient_id'] ?>)</small></td>
                            <td><?= htmlspecialchars($p['email']) ?></td>
                            <td>
                                <form method="POST" style="margin:0;" onsubmit="return confirm('This will invalidate the patient\'s current password and send them a new one. Proceed?');">
                                    <input type="hidden" name="patient_id" value="<?= $p['patient_id'] ?>">
                                    <button type="submit" name="resend_patient_creds" class="btn-pro" style="background-color: #3498db; font-size: 0.85em;">Reset & Resend</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function checkSystemSecurity() {
            fetch('check_db_status.php')
                .then(r => r.json())
                .then(data => {
                    const indicator = document.getElementById('db-status-dot');
                    const text = document.getElementById('db-status-text');
                    if (data.connected) {
                        indicator.style.background = '#22c55e';
                        text.textContent = 'CENTRAL COMMAND SECURE';
                        text.style.color = '#166534';
                    } else {
                        indicator.style.background = '#ef4444';
                        text.textContent = 'CENTRAL COMMAND OFFLINE';
                        text.style.color = '#991b1b';
                    }
                }).catch(() => {
                    document.getElementById('db-status-dot').style.background = '#ef4444';
                    document.getElementById('db-status-text').textContent = 'CONNECTION ERROR';
                });
        }
        setInterval(checkSystemSecurity, 15000); checkSystemSecurity();

        function pollMessages() {
            fetch('ajax_unread_count.php').then(r => r.json()).then(data => {
                const badge = document.getElementById('sidebar-msg-badge');
                if (data.unread > 0) {
                    badge.innerHTML = `<span style="background:#ef4444; color:white; border-radius:50%; padding:1px 6px; font-size:0.8em; margin-left:5px;">${data.unread}</span>`;
                } else {
                    badge.innerHTML = '';
                }
            });
        }
        setInterval(pollMessages, 10000); pollMessages();

        function toggleModal(id, show) {
            document.getElementById(id).style.display = show ? 'flex' : 'none';
        }

        function togglePassword(btn) {
            const pwd = btn.parentElement.querySelector('.pwd-string');
            if (pwd.style.webkitTextSecurity === 'disc') {
                pwd.style.webkitTextSecurity = 'none';
                btn.textContent = 'Hide';
                btn.style.background = '#e74c3c';
            } else {
                pwd.style.webkitTextSecurity = 'disc';
                btn.textContent = 'Show';
                btn.style.background = '#64748b';
            }
        }

        function updateClock() {
            const now = new Date();
            const clock = document.getElementById('digital-clock');
            if (clock) {
                const timeStr = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });
                const dateStr = now.toLocaleDateString([], { weekday: 'short', day: '2-digit', month: 'short', year: 'numeric' });
                clock.textContent = dateStr + ' | ' + timeStr;
            }
        }
        setInterval(updateClock, 1000);
        updateClock();

        // Global Chart Instance for dynamic updates
        let revenueChartInstance;
        const revenueLabels = <?= json_encode(array_column($revenue_summary, 'payment_method')) ?>;
        const revenueData = <?= json_encode(array_column($revenue_summary, 'total')) ?>;

        function initRevenueChart(type = 'bar') {
            if (revenueChartInstance) revenueChartInstance.destroy();
            
            const revCtx = document.getElementById('revenueChart').getContext('2d');
            const isPie = type === 'pie';

            revenueChartInstance = new Chart(revCtx, {
                type: type,
                data: {
                    labels: revenueLabels,
                    datasets: [{
                        label: 'Revenue (TZS)',
                        data: revenueData,
                        backgroundColor: isPie ? ['#10b981', '#3498db', '#f59e0b', '#8e44ad'] : '#10b981',
                        borderColor: isPie ? '#fff' : '#059669',
                        borderWidth: 1,
                        borderRadius: isPie ? 0 : 6,
                        barThickness: isPie ? null : 35
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: isPie, position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } }
                    },
                    scales: isPie ? {} : {
                        y: { beginAtZero: true, grid: { color: '#f1f5f9' }, ticks: { font: { size: 10 } } },
                        x: { grid: { display: false } }
                    }
                }
            });

            // Update button states
            document.getElementById('btn-bar').classList.toggle('active', type === 'bar');
            document.getElementById('btn-pie').classList.toggle('active', type === 'pie');
        }

        function updateChartType(type) {
            initRevenueChart(type);
        }

        // Initialize defaults
        initRevenueChart('bar');

        // Initialize Revenue Trend Line Chart
        const trendCtx = document.getElementById('trendChart').getContext('2d');
        new Chart(trendCtx, {
            type: 'line',
            data: {
                labels: <?= json_encode(array_column($revenue_trend, 'date_label')) ?>,
                datasets: [{
                    label: 'Collection',
                    data: <?= json_encode(array_column($revenue_trend, 'daily_total')) ?>,
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.3,
                    pointRadius: 4,
                    pointBackgroundColor: '#fff',
                    pointBorderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: '#f1f5f9' },
                        ticks: { font: { size: 10 }, callback: v => v.toLocaleString() }
                    },
                    x: { grid: { display: false }, ticks: { font: { size: 10 } } }
                }
            }
        });
    </script>
</body>
</html>