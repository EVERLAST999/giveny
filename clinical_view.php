<?php
session_start();
require_once 'config/db.php';

// Authorization: Ensure Admin or Doctor can access
$role = strtolower($_SESSION['role'] ?? '');
if ($role !== 'admin' && $role !== 'doctor') {
    header("Location: index.php");
    exit();
}

$dash_link = ($role === 'admin') ? 'admin_dashboard.php' : 'doctor_dashboard.php';
$dash_text = ($role === 'admin') ? 'Admin Dashboard' : 'Patient Registry';
$dash_symbol = ($role === 'admin') ? '&#8862;' : '&#10066;';
$sidebar_title = ($role === 'admin') ? 'HMS Admin' : 'HMS Clinical';
$is_admin = ($role === 'admin');

// Fetch clinical summary (Patients and their latest encounters)
try {
    $sql = "SELECT p.full_name, c.diagnosis, c.treatment, c.encounter_date 
            FROM clinical_encounters c
            JOIN patients p ON c.patient_id = p.patient_id
            ORDER BY c.encounter_date DESC";
    $clinicals = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Error: " . $e->getMessage();
}

// Fetch current user info
$stmt_me = $pdo->prepare("SELECT profile_pic, full_name, role, username FROM users WHERE user_id = ?");
$stmt_me->execute([$_SESSION['user_id']]);
$u = $stmt_me->fetch();
$current_avatar = "assets/images/" . (!empty($u['profile_pic']) ? $u['profile_pic'] : 'default_user.png');

// Handle Profile Picture Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['new_profile_pic'])) {
    if (handle_profile_pic_upload($pdo, 'user', $_SESSION['user_id'], $_FILES['new_profile_pic'])) {
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Clinical Overview - HMS</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        /* Profile Interaction Styles */
        .sidebar { width: 60px; height: 100vh; background: #2c3e50; color: white; position: fixed; padding-top: 20px; transition: width 0.3s; overflow-x: hidden; z-index: 1000; }
        .sidebar:hover { width: 250px; }
        .sidebar h2 { font-size: 1.2em; padding: 10px 15px; white-space: nowrap; border-bottom: 2px solid #28a745; margin-bottom: 10px; }
        .sidebar a { display: block; padding: 15px 20px; color: white; text-decoration: none; border-bottom: 1px solid #34495e; white-space: nowrap; }
        .sidebar a.active { background: #10b981; border-left: 4px solid white; font-weight: bold; }
        .sidebar .link-text { display: none; }
        .sidebar:hover .link-text { display: inline; margin-left: 10px; }
        .sidebar .symbol { font-size: 1.2em; width: 25px; display: inline-block; text-align: center; }
        .main-content { margin-left: 60px; padding: 20px; transition: margin-left 0.3s; width: calc(100% - 60px); }

        .profile-modal { display: none; position: fixed; z-index: 2000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); align-items: center; justify-content: center; backdrop-filter: blur(4px); }
        .pm-content { background: white; padding: 40px; border-radius: 12px; width: 380px; text-align: center; position: relative; animation: slideIn 0.4s ease; box-shadow: 0 20px 40px rgba(0,0,0,0.2); color: #2c3e50; }
        .pm-close { position: absolute; top: 15px; right: 20px; font-size: 28px; cursor: pointer; color: #95a5a6; }
        .pm-avatar { width: 130px; height: 130px; border-radius: 50%; object-fit: cover; border: 5px solid #f8f9fa; margin-bottom: 20px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .pm-info { margin-bottom: 25px; }
        .pm-info h3 { margin: 0; color: #2c3e50; font-size: 1.4em; }
        .pm-info p { margin: 5px 0; color: #7f8c8d; text-transform: uppercase; font-size: 0.8em; font-weight: bold; letter-spacing: 1px; }
        @keyframes slideIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body>

    <div class="sidebar">
        <h2><span class="symbol">&#9733;</span><span class="link-text"><?= $sidebar_title ?></span></h2>
        <a href="<?= $dash_link ?>"><span class="symbol"><?= $dash_symbol ?></span><span class="link-text"><?= $dash_text ?></span></a>
        <a href="clinical_view.php" class="active"><span class="symbol">&#10010;</span><span class="link-text">Clinical View</span></a>
        <?php if ($is_admin): ?>
            <a href="admin_mail_logs.php"><span class="symbol">&#9776;</span><span class="link-text">Communication Audit</span></a>
        <?php endif; ?>
        <a href="chat.php"><span class="symbol">&#9993;</span><span class="link-text">Staff Chat</span></a>
        <a href="logout.php" style="color: #ff6b6b; margin-top: 40px;"><span class="symbol">&#10150;</span><span class="link-text">Logout</span></a>
    </div>

    <div class="main-content">
        <div class="dashboard-header" style="display: flex; justify-content: space-between; align-items: center; background: #fff; padding: 15px 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-bottom: 25px;">
            <div style="display: flex; align-items: center; gap: 15px;">
                <img src="<?= $current_avatar ?>" alt="Admin Profile" style="width: 45px; height: 45px; border-radius: 50%; border: 2px solid var(--primary); object-fit: cover; cursor: pointer; flex-shrink: 0;" onclick="toggleModal('profileModal', true)">
                <div style="white-space: nowrap; display: flex; align-items: baseline; gap: 5px;">
                    <div style="font-size: 0.8em; color: #7f8c8d;"><?= get_time_greeting() ?>,</div>
                    <div style="font-weight: bold; color: #2c3e50;"><?= htmlspecialchars($u['full_name']) ?></div>
                </div>
            </div>
            <div id="digital-clock" style="font-family: 'Cool Jazz', 'Samsung Sans', cursive; font-size: 1.1em; font-weight: bold; color: var(--primary); white-space: nowrap;">00:00:00</div>
        </div>

        <div class="card" style="width: 100%;">
            <h2 style="margin-top:0; color: var(--secondary);">Clinical Encounter Summary</h2>
            <p>Summary of recent patient encounters and diagnoses.</p>
            
            <table class="data-table">
                <thead>
                    <tr><th>Patient Name</th><th>Diagnosis</th><th>Treatment</th><th>Date</th></tr>
                </thead>
                <tbody>
                    <?php if (!empty($clinicals)): ?>
                        <?php foreach ($clinicals as $row): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['diagnosis']); ?></td>
                            <td><?php echo htmlspecialchars($row['treatment']); ?></td>
                            <td><?php echo htmlspecialchars($row['encounter_date']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4">No clinical data found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function toggleModal(id, show) {
            document.getElementById(id).style.display = show ? 'flex' : 'none';
        }
        function updateClock() {
            const now = new Date();
            const timeStr = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });
            const dateStr = now.toLocaleDateString([], { weekday: 'short', day: '2-digit', month: 'short', year: 'numeric' });
            document.getElementById('digital-clock').textContent = dateStr + ' | ' + timeStr;
        }
        setInterval(updateClock, 1000); updateClock();
    </script>

</body>
</html>