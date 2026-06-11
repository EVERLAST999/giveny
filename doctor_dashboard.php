<?php
// C:\xampp\htdocs\hospital_management_system\doctor_dashboard.php
require_once __DIR__ . '/config/config.php';
require_role(['doctor', 'admin']);

// Resolve the actual doctor_id linked to this user session for clinical filtering
$doc_lookup = $pdo->prepare("SELECT doctor_id FROM doctors WHERE user_id = ?");
$doc_lookup->execute([$_SESSION['user_id']]);
$doctor_id = $doc_lookup->fetchColumn();

// Fetch "New Arrivals": Patients assigned to this doctor who do not have a pending or completed lab request yet
$new_patients_sql = "SELECT p.patient_id, p.full_name, p.contact_number, a.appointment_time 
                     FROM patients p 
                     JOIN appointments a ON p.patient_id = a.patient_id 
                     WHERE a.doctor_id = ? AND a.appointment_date = CURDATE()
                     AND a.status IN ('Scheduled', 'Checked-In')
                     AND p.patient_id NOT IN (SELECT patient_id FROM lab_requests WHERE DATE(created_at) = CURDATE() AND status != 'rejected')";
$stmt_new = $pdo->prepare($new_patients_sql);
$stmt_new->execute([$doctor_id]);
$new_patients = $stmt_new->fetchAll();

// Fetch "Analysis Results Received": Patients with completed lab tests waiting for a final prescription
$lab_ready_sql = "SELECT lr.*, p.full_name 
            FROM lab_requests lr 
            JOIN patients p ON lr.patient_id = p.patient_id 
            WHERE lr.status = 'completed' AND lr.doctor_id = ? 
            ORDER BY lr.created_at DESC";
$stmt_labs = $pdo->prepare($lab_ready_sql);
$stmt_labs->execute([$doctor_id]);
$lab_results = $stmt_labs->fetchAll();

// Fetch current user info for header and profile modal
$stmt_me = $pdo->prepare("SELECT profile_pic, full_name, role, username FROM users WHERE user_id = ?");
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Physician Portal - HMS</title>
    <link rel="icon" href="<?= $system_favicon ?>" sizes="any">
    <link rel="apple-touch-icon" href="<?= $system_favicon ?>">
    <link rel="stylesheet" href="assets/style.css">
    <style>
        body { font-size: 18px; }
        .main-content { animation: fadeIn 0.5s ease-out; }
        .sidebar { width: 60px; height: 100vh; background: #2c3e50; color: white; position: fixed; padding-top: 20px; transition: width 0.3s; overflow-x: hidden; z-index: 1000; }
        .sidebar:hover { width: 250px; }
        .sidebar h2 { font-size: 1.4em; padding: 10px 15px; white-space: nowrap; border-bottom: 2px solid var(--primary); margin-bottom: 10px; }
        .sidebar a { display: block; padding: 15px 20px; color: white; text-decoration: none; border-bottom: 1px solid #34495e; white-space: nowrap; }
        .sidebar a.active { background: #10b981; border-left: 4px solid white; font-weight: bold; }
        .sidebar .link-text { display: none; }
        .sidebar:hover .link-text { display: inline; margin-left: 10px; }
        .sidebar .symbol { font-size: 1.4em; width: 25px; display: inline-block; text-align: center; }
        .main-content { margin-left: 60px; padding: 20px; transition: margin-left 0.3s; }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Profile Interaction Styles */
        .profile-modal { display: none; position: fixed; z-index: 2000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); align-items: center; justify-content: center; backdrop-filter: blur(4px); }
        .pm-content { background: white; padding: 40px; border-radius: 12px; width: 380px; text-align: center; position: relative; animation: fadeIn 0.4s ease; box-shadow: 0 20px 40px rgba(0,0,0,0.2); color: #2c3e50; }
        .pm-close { position: absolute; top: 15px; right: 20px; font-size: 28px; cursor: pointer; color: #95a5a6; }
        .pm-avatar { width: 130px; height: 130px; border-radius: 50%; object-fit: cover; border: 5px solid #f8f9fa; margin-bottom: 20px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .pm-info { margin-bottom: 25px; }
        .pm-info h3 { margin: 0; color: #2c3e50; font-size: 1.6em; }
        .pm-info p { margin: 5px 0; color: #7f8c8d; text-transform: uppercase; font-size: 1em; font-weight: bold; letter-spacing: 1px; }
    </style>
</head>
<body>
    <?php include 'components/sidebar.php'; ?>

    <div class="main-content">
        <div class="card" style="--accent-glow: #2980b9; --accent-rgb: 41, 128, 185;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <div style="display:flex; align-items:center; gap:15px;">
                    <img src="<?= $current_avatar ?>" style="width:50px; height:50px; border-radius:50%; object-fit:cover; cursor:pointer; border:2px solid var(--primary); flex-shrink: 0;" onclick="toggleModal('profileModal', true)">
                    <h2 style="margin:0; color: var(--secondary);">Initial Triage Queue</h2>
                </div>
                <div id="digital-clock" style="font-family: 'Cool Jazz', 'Samsung Sans', cursive; font-size: 1.2em; font-weight: 800; color: var(--primary); white-space: nowrap;">00:00:00</div>
            </div>
            <p><span style="white-space: nowrap;"><?= get_time_greeting() ?>, Dr. <?= htmlspecialchars($_SESSION['full_name'] ?? 'Physician') ?>.</span> Examine new arrivals to request laboratory investigations.</p>

            <table class="data-table">
                <thead>
                    <tr>
                        <th>Patient Identity</th>
                        <th>Triage Time</th>
                        <th style="text-align: center;">Clinical Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($new_patients)): ?>
                    <?php foreach($new_patients as $row): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($row['full_name']) ?></strong></td>
                        <td><?= htmlspecialchars($row['appointment_time']) ?></td>
                        <td style="text-align: center;">
                            <a href="patient_chart.php?id=<?= $row['patient_id'] ?>" class="btn-pro">Begin Diagnosis</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="3" style="text-align:center; padding: 20px; color: #7f8c8d;">No new patients assigned in the current stream.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- New Laboratory Results Feed -->
        <div class="card" style="margin-top: 30px; border-top: 4px solid var(--warning);">
            <h2 style="margin-top:0; color: var(--secondary);">Pathology Results Received</h2>
            <p>Review findings from the Lab Technician and finalize clinical treatment/prescriptions.</p>

            <table class="data-table">
                <thead>
                    <tr>
                        <th>Patient Name</th>
                        <th>Investigation Requested</th>
                        <th>Diagnostic Results</th>
                        <th>Date Received</th>
                        <th style="text-align: center;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($lab_results)): ?>
                        <?php foreach($lab_results as $lab): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($lab['full_name']) ?></strong></td>
                            <td><?= htmlspecialchars($lab['lab_test_required']) ?></td>
                            <td style="color: var(--success); font-weight: 600;"><?= nl2br(htmlspecialchars($lab['results'])) ?></td>
                            <td style="font-size: 0.85em; color: #7f8c8d;"><?= $lab['created_at'] ?></td>
                            <td style="text-align: center;">
                                <a href="patient_chart.php?id=<?= $lab['patient_id'] ?>" class="btn-pro">Finalize Treatment</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" style="text-align:center; padding: 20px; color: #7f8c8d;">No new laboratory findings reported in your pipeline.</td></tr>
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
                    <button type="submit" name="update_personal_details" class="btn-pro" style="width:100%;">Save Changes</button>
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
            const clock = document.getElementById('digital-clock');
            if (clock) {
                const timeStr = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });
                const dateStr = now.toLocaleDateString([], { weekday: 'short', day: '2-digit', month: 'short', year: 'numeric' });
                clock.textContent = dateStr + ' | ' + timeStr;
            }
        }
        setInterval(updateClock, 1000);
        updateClock();
    </script>
</body>
</html>