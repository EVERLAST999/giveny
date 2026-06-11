<?php
require_once __DIR__ . '/config/config.php';
require_role(['nurse', 'admin']);

// Fetch current user info for header and profile modal
$stmt_me = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt_me->execute([$_SESSION['user_id']]);
$u = $stmt_me->fetch();
$current_avatar = "assets/images/" . (!empty($u['profile_pic']) ? $u['profile_pic'] : 'default_user.png');

// --- Logic: Personal Details Update ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_personal_details'])) {
    $user_id = $_SESSION['user_id'];
    $username = trim($_POST['new_username']);
    $password = $_POST['new_password'];
    
    $upd_fields = ["username = ?"];
    $params = [$username];

    if (isset($_FILES['new_profile_pic']) && $_FILES['new_profile_pic']['error'] === UPLOAD_ERR_OK) {
        if ($new_name = handle_profile_pic_upload($pdo, 'user', $user_id, $_FILES['new_profile_pic'])) {
            $upd_fields[] = "profile_pic = ?";
            $params[] = $new_name;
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

// Fetch patients scheduled for today awaiting triage (vitals)
$vitals_queue = $pdo->query("
    SELECT a.appointment_id, p.full_name, p.patient_id, a.appointment_time, u.full_name as doctor_name
    FROM appointments a
    JOIN patients p ON a.patient_id = p.patient_id
    JOIN doctors d ON a.doctor_id = d.doctor_id
    JOIN users u ON d.user_id = u.user_id
    WHERE a.appointment_date = CURDATE() AND a.status = 'Scheduled'
    ORDER BY a.appointment_time ASC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Nursing Station - HMS</title>
    <link rel="icon" href="<?= $system_favicon ?>" sizes="any">
    <link rel="apple-touch-icon" href="<?= $system_favicon ?>">
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .sidebar { width: 60px; height: 100vh; background: #2c3e50; color: white; position: fixed; padding-top: 20px; transition: width 0.3s; overflow-x: hidden; z-index: 1000; }
        .sidebar:hover { width: 250px; }
        .sidebar h2 { font-size: 1.2em; padding: 10px 15px; white-space: nowrap; border-bottom: 2px solid #6366f1; margin-bottom: 10px; }
        .sidebar a { display: block; padding: 15px 20px; color: white; text-decoration: none; border-bottom: 1px solid #34495e; white-space: nowrap; }
        .sidebar a.active { background: #6366f1; border-left: 4px solid white; font-weight: bold; }
        .sidebar .link-text { display: none; }
        .sidebar:hover .link-text { display: inline; margin-left: 10px; }
        .sidebar .symbol { font-size: 1.2em; width: 25px; display: inline-block; text-align: center; }
        .main-content { margin-left: 60px; padding: 20px; transition: margin-left 0.3s; width: calc(100% - 60px); }
        
        /* Profile Modal Styles */
        .profile-modal { display: none; position: fixed; z-index: 2000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); align-items: center; justify-content: center; backdrop-filter: blur(4px); }
        .pm-content { background: white; padding: 40px; border-radius: 12px; width: 380px; text-align: center; position: relative; box-shadow: 0 20px 40px rgba(0,0,0,0.2); color: #2c3e50; }
        .pm-close { position: absolute; top: 15px; right: 20px; font-size: 28px; cursor: pointer; color: #95a5a6; }
        .pm-avatar { width: 130px; height: 130px; border-radius: 50%; object-fit: cover; border: 5px solid #f8f9fa; margin-bottom: 20px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .pm-info { margin-bottom: 25px; }
        .pm-info h3 { margin: 0; color: #2c3e50; font-size: 1.4em; }
        .pm-info p { margin: 5px 0; color: #7f8c8d; text-transform: uppercase; font-size: 0.8em; font-weight: bold; letter-spacing: 1px; }
        .btn-vitals { background: #6366f1; color: white; padding: 8px 15px; border-radius: 4px; text-decoration: none; font-weight: bold; font-size: 0.85em; }
        .btn-vitals:hover { background: #4f46e5; }
    </style>
</head>
<body>
    <?php include 'components/sidebar.php'; ?>

    <div class="main-content">
        <div class="dashboard-header" style="display: flex; justify-content: space-between; align-items: center; background: #fff; padding: 15px 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-bottom: 25px;">
            <div style="display: flex; align-items: center; gap: 15px;">
                <img src="<?= $current_avatar ?>" alt="Profile" style="width: 45px; height: 45px; border-radius: 50%; border: 2px solid #6366f1; object-fit: cover; cursor: pointer; flex-shrink: 0;" onclick="toggleModal('profileModal', true)">
                <div style="white-space: nowrap; display: flex; align-items: baseline; gap: 5px;">
                    <div style="font-size: 0.8em; color: #7f8c8d;"><?= get_time_greeting() ?>,</div>
                    <div style="font-weight: bold; color: #2c3e50;"><?= htmlspecialchars($u['full_name']) ?></div>
                </div>
            </div>
            <div id="digital-clock" style="font-family: 'Cool Jazz', 'Samsung Sans', cursive; font-size: 1.1em; font-weight: bold; color: #6366f1; white-space: nowrap;">00:00:00</div>
        </div>

        <?= get_flash() ?>

        <div class="card" style="border-top: 4px solid #6366f1;">
            <h2 style="margin-top:0; color: #1e293b;">Patient Vitals Queue</h2>
            <p style="color: #7f8c8d;">Patients awaiting initial triage and vital signs collection for today.</p>
            
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Patient Identity</th>
                        <th>Appointment Time</th>
                        <th>Assigned Physician</th>
                        <th style="text-align: center;">Activity</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($vitals_queue)): ?>
                        <?php foreach($vitals_queue as $row): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($row['full_name']) ?></strong> <small>(#<?= $row['patient_id'] ?>)</small></td>
                            <td><?= date('h:i A', strtotime($row['appointment_time'])) ?></td>
                            <td>Dr. <?= htmlspecialchars($row['doctor_name']) ?></td>
                            <td style="text-align: center;">
                                <a href="record_vitals.php?appt_id=<?= $row['appointment_id'] ?>" class="btn-vitals">Collect Vitals →</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center; padding: 40px; color: #7f8c8d;">
                                No patients currently awaiting vitals collection.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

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
                    <button type="submit" name="update_personal_details" class="btn-pro" style="width:100%; background: #6366f1;">Save Changes</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function toggleModal(id, show) {
            document.getElementById(id).style.display = show ? 'flex' : 'none';
        }

        function updateClock() {
            const now = new Date();
            document.getElementById('digital-clock').textContent = now.toLocaleDateString([], { weekday: 'short', day: '2-digit', month: 'short' }) + ' | ' + now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        }
        setInterval(updateClock, 1000); updateClock();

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
    </script>
</body>
</html>