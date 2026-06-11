<?php
require_once 'config/db.php';
require_once 'config/auth.php';
check_auth(['admin', 'receptionist']);

$msg = '';

if (isset($_POST['register_patient'])) {
    $first = trim($_POST['first_name']);
    $last = trim($_POST['last_name']);
    $dob = $_POST['dob'];
    $gender = $_POST['gender'];
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);
    $doctor_id = intval($_POST['doctor_id']);

    $stmt = $pdo->prepare("INSERT INTO patients (first_name, last_name, date_of_birth, gender, phone, email, address) VALUES (?, ?, ?, ?, ?, ?, ?)");
    if ($stmt->execute([$first, $last, $dob, $gender, $phone, $email, $address])) {
        $patient_id = $pdo->lastInsertId();
        
        // Automatically create a scheduled appointment record to assign the doctor
        $appt_stmt = $pdo->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, status) VALUES (?, ?, CURDATE(), CURTIME(), 'Scheduled')");
        
        if ($appt_stmt->execute([$patient_id, $doctor_id])) {
            $msg = "Patient EMR File initialized and assigned to doctor successfully!";
        } else {
            $msg = "Patient registered, but doctor assignment failed.";
        }
    }
}

// Fetch active doctors for selection (Joining with users to get full names)
$doctors = $pdo->query("SELECT d.doctor_id, u.full_name FROM doctors d JOIN users u ON d.user_id = u.user_id WHERE u.status = 'Active'")->fetchAll();

// Fetch current user details for the dynamic avatar image
$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$current_user = $stmt->fetch();
$user_avatar = (!empty($current_user['profile_pic']) && file_exists('./uploads/' . $current_user['profile_pic'])) ? './uploads/' . $current_user['profile_pic'] : null;

$patients = $pdo->query("SELECT * FROM patients ORDER BY patient_id DESC LIMIT 10")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Front Desk Intake Panel</title>
    <style>
        body { font-family: Arial, sans-serif; background: #eef2f7; margin: 0; padding: 0; min-height: 100vh; position: relative; padding-bottom: 120px; box-sizing: border-box; }
        .wrapper { max-width: 1200px; margin: 30px auto; padding: 0 20px; display: grid; grid-template-columns: 1fr 1.5fr; gap: 30px; }
        .box { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); height: fit-content; }
        h2, h3 { color: #16a085; margin-top: 0; border-bottom: 2px solid #ecf0f1; padding-bottom: 8px; }
        label { display: block; margin-top: 10px; font-weight: bold; }
        input, select { width:100%; padding:8px; margin: 5px 0 12px 0; box-sizing:border-box; border: 1px solid #bdc3c7; border-radius:4px; }
        button { background:#16a085; color:white; font-size:15px; border:none; padding:12px; width:100%; border-radius:4px; cursor:pointer; font-weight:bold; }
        button:hover { background: #148f77; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 14px; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background-color: #f8f9fa; }

        /* Sticky Footer Layout Structure */
        footer { position: fixed; bottom: 0; left: 0; width: 100%; background: #2c3e50; color: white; padding: 12px 40px; box-sizing: border-box; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 -4px 10px rgba(0,0,0,0.1); z-index: 100; }
        .footer-profile { display: flex; align-items: center; gap: 15px; }
        .avatar-display { width: 50px; height: 50px; border-radius: 50%; border: 2px solid #fff; object-fit: cover; }
        .avatar-placeholder { width: 50px; height: 50px; background: #7f8c8d; border-radius: 50%; border: 2px solid #fff; display: flex; align-items: center; justify-content: center; font-weight: bold; color: white; font-size: 18px; }
    </style>
</head>
<body>

    <div class="wrapper">
        <div class="box">
            <h2>Patient Registration</h2>
            <?php if($msg): ?><div style="background:#d4edda; color:#155724; padding:10px; border-radius:4px; margin-bottom:10px;"><?= $msg ?></div><?php endif; ?>
            <form method="POST">
                <label>First Name</label><input type="text" name="first_name" required>
                <label>Last Name</label><input type="text" name="last_name" required>
                <label>Date of Birth</label><input type="date" name="dob" required>
                <label>Gender</label>
                <select name="gender" required>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                </select>
                <label>Phone Contact</label><input type="text" name="phone">
                <label>Email</label><input type="email" name="email">
                <label>Home Address</label><input type="text" name="address">
                
                <label>Assign to Medical Practitioner</label>
                <select name="doctor_id" required>
                    <option value="">-- Select Physician --</option>
                    <?php foreach($doctors as $doc): ?>
                        <option value="<?= $doc['doctor_id'] ?>">Dr. <?= htmlspecialchars($doc['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>

                <button type="submit" name="register_patient">Open Patient EMR Record</button>
            </form>
        </div>

        <div class="box">
            <h3>Recent Electronic Intake Files</h3>
            <table>
                <thead>
                    <tr>
                        <th>File ID</th>
                        <th>Full Name</th>
                        <th>Gender</th>
                        <th>Contact phone</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($patients as $p): ?>
                    <tr>
                        <td><strong>MID-00<?= $p['patient_id'] ?></strong></td>
                        <td><?= htmlspecialchars($p['first_name'] . ' ' . $p['last_name']) ?></td>
                        <td><?= $p['gender'] ?></td>
                        <td><?= htmlspecialchars($p['phone'] ?? 'None') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <footer>
        <div class="footer-profile">
            <?php if($user_avatar): ?>
                <img src="<?= $user_avatar ?>" class="avatar-display">
            <?php else: ?>
                <div class="avatar-placeholder">
                    <?= substr($_SESSION['full_name'] ?? 'R', 0, 1) ?>
                </div>
            <?php endif; ?>
            <div class="welcome-text">
                Hello, <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong>! You are connected to the Reception Desk triage node.
            </div>
        </div>
        <div>
            <a href="logout.php" style="color: #e74c3c; text-decoration: none; font-weight: bold; border: 1px solid #e74c3c; padding: 6px 15px; border-radius: 4px;">Disconnect Desk</a>
        </div>
    </footer>

</body>
</html>