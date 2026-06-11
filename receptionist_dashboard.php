<?php
require_once __DIR__ . '/config/config.php';
require_role(['receptionist', 'admin']); // Ensure role check is explicit
require_once 'config/mail_handler.php';

// --- Logic: Logout ---
if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    header("Location: logout.php");
    exit();
}

// --- Logic: Unarchive Patient ---
if (isset($_GET['unarchive'])) {
    try {
        $stmt = $pdo->prepare("UPDATE patients SET status = 'Active' WHERE patient_id = ?");
        $stmt->execute([$_GET['unarchive']]);
        set_flash('success', 'Patient unarchived successfully!');
        header("Location: receptionist_dashboard.php?page=archived"); // Redirect back to archived list
        exit();
    } catch (PDOException $e) {
        set_flash('error', 'Failed to unarchive patient: ' . $e->getMessage());
        header("Location: receptionist_dashboard.php?page=archived");
        exit();
    }
}
// --- Logic: Archive Patient (Soft Delete) ---
if (isset($_GET['archive'])) {
    try {
        $stmt = $pdo->prepare("UPDATE patients SET status = 'Archived' WHERE patient_id = ?");
        $stmt->execute([$_GET['archive']]);
        header("Location: receptionist_dashboard.php?page=list");
        exit();
    } catch (PDOException $e) {
        header("Location: receptionist_dashboard.php?page=list&error=archive_failed");
        exit();
    }
}

// --- Logic: Hard Delete Patient ---
if (isset($_GET['delete'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM patients WHERE patient_id = ?");
        $stmt->execute([$_GET['delete']]);
        header("Location: receptionist_dashboard.php?page=list");
        exit();
    } catch (PDOException $e) {
        $p_id = $_GET['delete'];
        $checks = [
            'appointments' => 'Appointments',
            'billing' => 'Financial Bills',
            'prescriptions' => 'Prescriptions',
            'lab_requests' => 'Laboratory Requests'
        ];
        $found_link = 'Linked Clinical Data';
        foreach($checks as $tbl => $label) {
            $c = $pdo->prepare("SELECT COUNT(*) FROM $tbl WHERE patient_id = ?");
            $c->execute([$p_id]);
            if($c->fetchColumn() > 0) { $found_link = $label; break; }
        }
        header("Location: receptionist_dashboard.php?page=list&error=linked_data&type=" . urlencode($found_link));
        exit();
    }
}

// --- Logic: Assign Doctor to Patient (Triage) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_doctor'])) {
    $p_id = intval($_POST['patient_id']);
    $doc_id = intval($_POST['doctor_id']);

    // Check if there is already a scheduled appointment for today
    $check = $pdo->prepare("SELECT appointment_id FROM appointments WHERE patient_id = ? AND appointment_date = CURDATE()");
    $check->execute([$p_id]);
    $existing = $check->fetch();

    if ($existing) {
        $upd = $pdo->prepare("UPDATE appointments SET doctor_id = ?, status = 'Scheduled', appointment_time = CURTIME() WHERE appointment_id = ?");
        $upd->execute([$doc_id, $existing['appointment_id']]);
    } else {
        $ins = $pdo->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, status) VALUES (?, ?, CURDATE(), CURTIME(), 'Scheduled')");
        $ins->execute([$p_id, $doc_id]);
    }
    header("Location: receptionist_dashboard.php?page=list&msg=assigned");
    exit();
}

// --- Logic: Add Patient & Email ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_patient'])) {
    $raw_password = bin2hex(random_bytes(4)); // Generate random 8-char password
    $hashed_password = password_hash($raw_password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("INSERT INTO patients (full_name, email, dob, gender, contact_number, address, password) VALUES (?, ?, ?, ?, ?, ?, ?)");
    if ($stmt->execute([$_POST['name'], $_POST['email'], $_POST['dob'], $_POST['gender'], $_POST['phone'], $_POST['address'], $hashed_password])) {
        $patient_id = $pdo->lastInsertId();
        $doctor_id = intval($_POST['doctor_id']);

        // Create appointment record for doctor assignment tracking
        $appt = $pdo->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, status) VALUES (?, ?, CURDATE(), CURTIME(), 'Scheduled')");
        $appt->execute([$patient_id, $doctor_id]);

        // Professional Email Dispatch via Centralized Handler
        $subject = "HMS Registration Successful: Medical Account Initialized";
        $body    = "<h3>Welcome to HMS, " . htmlspecialchars($_POST['name']) . "</h3>
                    <p>Your electronic medical record has been created successfully. You can now access your portal.</p>
                    <p><strong>Portal URL:</strong> " . BASE_URL . "/patient_login.php<br>
                       <strong>Username:</strong> " . htmlspecialchars($_POST['email']) . "<br>
                       <strong>Security Password:</strong> " . $raw_password . "</p>";
        send_and_log_mail($pdo, $_POST['email'], $subject, $body, $patient_id);
    }
    
    header("Location: receptionist_dashboard.php?page=list");
}

$page = $_GET['page'] ?? 'list';
$search = $_GET['search'] ?? '';

// Determine patient status filter based on the 'page' parameter
$status_filter = 'Active';
if ($page === 'archived') {
    $status_filter = 'Archived';
}

// Fetch active doctors for assignment dropdown
$doctors = $pdo->query("SELECT d.doctor_id, u.full_name FROM doctors d JOIN users u ON d.user_id = u.user_id WHERE u.status = 'Active'")->fetchAll();

// Fetch patients with their latest recorded sickness and current daily assignment
$sql_patients = "SELECT p.*, 
                 (SELECT notes FROM prescriptions WHERE patient_id = p.patient_id ORDER BY prescription_id DESC LIMIT 1) as sickness,
                 (SELECT doctor_id FROM appointments WHERE patient_id = p.patient_id AND appointment_date = CURDATE() LIMIT 1) as assigned_doctor_id
                 FROM patients p 
                 WHERE (p.full_name LIKE :s OR p.email LIKE :s OR p.patient_id LIKE :s)
                 AND p.status = :status_filter
                 ORDER BY p.patient_id DESC";
$stmt_patients = $pdo->prepare($sql_patients);
$stmt_patients->execute(['s' => "%$search%", 'status_filter' => $status_filter]);
$patients = $stmt_patients->fetchAll();

// Fetch current user profile picture for the header
$stmt_me = $pdo->prepare("SELECT profile_pic FROM users WHERE user_id = ?");
$stmt_me->execute([$_SESSION['user_id']]);
$me_data = $stmt_me->fetch();
$current_avatar = "assets/images/" . (!empty($me_data['profile_pic']) ? $me_data['profile_pic'] : 'default_user.png');

// --- Logic: Profile Picture Update ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['new_profile_pic'])) {
    if (handle_profile_pic_upload($pdo, 'user', $_SESSION['user_id'], $_FILES['new_profile_pic'])) {
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}
$user_details = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$user_details->execute([$_SESSION['user_id']]);
$u = $user_details->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Receptionist Dashboard</title>
    <link rel="icon" href="<?= $system_favicon ?>" sizes="any">
    <link rel="apple-touch-icon" href="<?= $system_favicon ?>">
    <style>
        body { font-family: 'Segoe UI', sans-serif; display: flex; background: #f4f7f6; margin: 0; min-height: 100vh; }
        .sidebar { width: 60px; background: #2c3e50; color: white; height: 100vh; position: fixed; padding-top: 20px; transition: width 0.3s; overflow-x: hidden; z-index: 1000; box-shadow: 4px 0 10px rgba(0,0,0,0.1); }
        .sidebar:hover { width: 250px; }
        .sidebar h2 { text-align: center; color: #16a085; font-size: 1.2em; white-space: nowrap; padding: 10px 0; border-bottom: 2px solid #16a085; margin: 0 10px 20px 10px; }
        .sidebar a { display: block; color: #bdc3c7; padding: 15px 20px; text-decoration: none; border-bottom: 1px solid #34495e; white-space: nowrap; transition: 0.2s; }
        .sidebar a:hover { background: #34495e; color: white; }
        .sidebar a.active { background: #10b981; color: white; border-left: 5px solid white; font-weight: bold; }
        .sidebar .link-text { display: none; margin-left: 10px; }
        .sidebar:hover .link-text { display: inline; }
        .sidebar .symbol { font-size: 1.2em; width: 25px; display: inline-block; text-align: center; }

        .content { flex: 1; padding: 40px; margin-left: 60px; transition: margin-left 0.3s; }
        .sidebar:hover + .content { margin-left: 250px; }
        .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
        .card { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 0.95em; }
        th, td { padding: 12px; border-bottom: 1px solid #eee; text-align: left; }
        input, select, textarea { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        .btn { padding: 12px; background: #16a085; color: white; border: none; cursor: pointer; border-radius: 4px; width: 100%; font-weight: bold; }
        .del { background: #c0392b; color: white; padding: 5px 10px; text-decoration: none; border-radius: 3px; font-size: 12px; }
        .content { animation: fadeIn 0.6s ease-out; }
        @keyframes fadeIn {
            from { opacity: 0; transform: scale(0.99); }
            to { opacity: 1; transform: scale(1); }
        }

        /* Profile Modal */
        .profile-modal { display: none; position: fixed; z-index: 2000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); align-items: center; justify-content: center; backdrop-filter: blur(4px); }
        .pm-content { background: white; padding: 40px; border-radius: 12px; width: 380px; text-align: center; position: relative; animation: fadeIn 0.4s ease; box-shadow: 0 20px 40px rgba(0,0,0,0.2); color: #2c3e50; }
        .pm-close { position: absolute; top: 15px; right: 20px; font-size: 28px; cursor: pointer; color: #95a5a6; }
        .pm-avatar { width: 130px; height: 130px; border-radius: 50%; object-fit: cover; border: 5px solid #f8f9fa; margin-bottom: 20px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .pm-info { margin-bottom: 25px; }
        .pm-info h3 { margin: 0; color: #2c3e50; font-size: 1.4em; }
        .pm-info p { margin: 5px 0; color: #7f8c8d; text-transform: uppercase; font-size: 0.8em; font-weight: bold; letter-spacing: 1px; }
    </style>
</head>
<body>

<?php include 'components/sidebar.php'; ?>

<div class="content">
    <div class="top-bar">
        <div style="display: flex; align-items: center; gap: 15px;">
            <img src="<?= $current_avatar ?>" alt="Profile" style="width: 45px; height: 45px; border-radius: 50%; border: 2px solid #16a085; object-fit: cover; cursor: pointer; flex-shrink: 0;" onclick="toggleModal('profileModal', true)">
            <div style="white-space: nowrap;">
                <h3 style="margin:0;">Receptionist Dashboard</h3>
                <span style="font-size: 0.85em; color: #7f8c8d; white-space: nowrap;"><?= get_time_greeting() ?>, <?= htmlspecialchars($_SESSION['full_name']) ?></span>
            </div>
        </div>
        <div style="text-align: right;">
            <div id="digital-clock" style="font-family: 'Cool Jazz', 'Samsung Sans', cursive; font-weight: 800; color: #16a085; font-size: 1.2em; white-space: nowrap;">00:00:00</div>
        </div>
    </div>

    <?= get_flash() ?>

    <div class="card">
        <?php if (isset($_GET['error']) && $_GET['error'] == 'linked_data'): ?>
            <?php $link_type = $_GET['type'] ?? 'Medical History'; ?>
            <div style="background: #f8d7da; color: #721c24; padding: 15px; margin-bottom: 20px; border-radius: 4px; border: 1px solid #f5c6cb;">
                ⚠️ <strong>Integrity Constraint:</strong> This patient is linked to existing <u><?= htmlspecialchars($link_type) ?></u>. To protect medical legal trails, the system refuses to delete active clinical records.
            </div>
        <?php elseif (isset($_GET['error']) && $_GET['error'] == 'archive_failed'): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 15px; margin-bottom: 20px; border-radius: 4px; border: 1px solid #f5c6cb;">
                ⚠️ <strong>System Error:</strong> The archiving routine encountered a database exception.
            </div>
        <?php elseif (isset($_GET['msg']) && $_GET['msg'] == 'assigned'): ?>
            <div style="background: #dcfce7; color: #166534; padding: 15px; margin-bottom: 20px; border-radius: 4px; border: 1px solid #bbf7d0;">
                ✅ <strong>Success:</strong> Patient has been successfully assigned to the consultation stream.
            </div>
        <?php endif; ?>

        <?php if ($page == 'add'): ?>
            <h3>Add New Patient</h3>
            <form method="POST">
                <input type="text" name="name" placeholder="Full Name" required>
                <input type="email" name="email" placeholder="Email" required>
                <input type="date" name="dob" required>
                <select name="gender"><option>Male</option><option>Female</option></select>
                <input type="text" name="phone" placeholder="Phone">
                <textarea name="address" placeholder="Address"></textarea>
                
                <select name="doctor_id" required>
                    <?php if (empty($doctors)): ?>
                        <option value="">⚠️ No Doctors Found in Registry</option>
                    <?php else: ?>
                        <option value="">-- Assign Medical Practitioner --</option>
                        <?php foreach($doctors as $doc): ?>
                            <option value="<?= $doc['doctor_id'] ?>">Dr. <?= htmlspecialchars($doc['full_name']) ?></option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>

                <button type="submit" name="add_patient" class="btn">Register & Send Email</button>
            </form>
        <?php else: ?>
            <h3><?= $page === 'archived' ? 'Archived Patients' : 'Registered Patients' ?></h3>

            <form method="GET" style="display: flex; gap: 10px; margin-bottom: 20px;">
                <input type="hidden" name="page" value="list">
                <input type="text" name="search" placeholder="Search by name, email or ID..." value="<?= e($search) ?>" style="flex: 1; margin: 0;">
                <button type="submit" class="btn" style="width: auto; padding: 0 20px; margin: 0;">Search</button>
                <?php if($search): ?>
                    <a href="receptionist_dashboard.php?page=list" class="btn" style="width: auto; padding: 10px 20px; margin: 0; background: #7f8c8d; text-decoration: none; text-align: center; border-radius: 4px; display: inline-flex; align-items: center; justify-content: center;">Clear</a>
                <?php endif; ?>
            </form>

            <table>
                <tr>
                    <th>ID</th><th>Name</th><th>Email</th><th>Sickness</th>
                    <?php if ($page !== 'archived'): ?><th>Assign Doctor</th><?php endif; ?>
                    <th>Actions</th>
                </tr>
                <?php foreach($patients as $p): ?>
                <tr>
                    <td><?= $p['patient_id'] ?></td>
                    <td style="font-weight: 600; color: var(--secondary);"><?= htmlspecialchars($p['full_name']) ?></td>
                    <td><?= htmlspecialchars($p['email']) ?></td>
                    <td><span style="background: #fff7ed; color: #9a3412; padding: 4px 10px; border-radius: 12px; font-size: 0.85em; font-weight: 600; border: 1px solid #ffedd5;"><?= htmlspecialchars($p['sickness'] ?? 'Triage Pending') ?></span></td>
                    <td>
                        <?php if ($page !== 'archived'): ?>
                            <form method="POST" style="display: flex; gap: 5px; margin: 0;">
                            <input type="hidden" name="patient_id" value="<?= $p['patient_id'] ?>">
                            <select name="doctor_id" required style="padding: 5px; font-size: 0.85em; margin: 0; width: 140px;">
                                <option value="">-- Choose --</option>
                                <?php foreach($doctors as $doc): ?>
                                    <option value="<?= $doc['doctor_id'] ?>" <?= ($p['assigned_doctor_id'] == $doc['doctor_id']) ? 'selected' : '' ?>>Dr. <?= htmlspecialchars($doc['full_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" name="assign_doctor" class="btn" style="width: auto; padding: 5px 10px; font-size: 0.8em; margin: 0;">Go</button>
                        </form>
                        <?php else: ?>
                            <span style="color: #7f8c8d;">N/A</span>
                        <?php endif; ?>
                    </td>
                    <td style="white-space: nowrap;">
                        <a href="?archive=<?= $p['patient_id'] ?>" class="del" style="background: #7f8c8d;" onclick="return confirm('Archive patient? This preserves their history but removes them from the active list.')">Archive</a>
                        <a href="?delete=<?= $p['patient_id'] ?>" class="del" onclick="return confirm('PERMANENT DELETE: Are you sure? This action is irreversible and will fail if clinical data exists.')">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</div>

<!-- Profile Interaction Modal -->
<div id="profileModal" class="profile-modal">
    <div class="pm-content">
        <span class="pm-close" onclick="toggleModal('profileModal', false)">&times;</span>
        <img src="<?= $current_avatar ?>" class="pm-avatar">
        <div class="pm-info">
            <h3><?= htmlspecialchars($u['full_name']) ?></h3>
            <p><?= htmlspecialchars($u['role']) ?> • @<?= htmlspecialchars($u['username']) ?></p>
        </div>
        <div class="pm-upload">
            <form method="POST" enctype="multipart/form-data">
                <label style="display:block; margin-bottom:10px; font-size: 0.85em; font-weight:bold; color:#7f8c8d;">UPDATE AVATAR</label>
                <input type="file" name="new_profile_pic" accept="image/*" required style="margin-bottom: 15px; font-size: 0.8em; width: 100%;">
                <button type="submit" class="btn" style="width:100%;">Upload New Photo</button>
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