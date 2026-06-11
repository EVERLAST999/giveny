<?php
require_once 'config/db.php';
require_once 'config/auth.php';
check_auth(['admin', 'doctor']);

$msg = '';
$err = '';

// Handle updating their own profile picture right from the dashboard
if (isset($_POST['update_avatar'])) {
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['profile_pic']['tmp_name'];
        $fileName = $_FILES['profile_pic']['name'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
        if (in_array($fileExtension, $allowedExtensions)) {
            $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
            $dest_path = './uploads/' . $newFileName;
            
            if(move_uploaded_file($fileTmpPath, $dest_path)) {
                $stmt = $pdo->prepare("UPDATE users SET profile_pic = ? WHERE user_id = ?");
                $stmt->execute([$newFileName, $_SESSION['user_id']]);
                $msg = "Profile picture updated successfully!";
            }
        } else {
            $err = "Invalid file type. Please upload a JPG, PNG, or GIF.";
        }
    }
}

// Fetch doctor details and profile pic
$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$current_user = $stmt->fetch();
$user_avatar = (!empty($current_user['profile_pic']) && file_exists('./uploads/' . $current_user['profile_pic'])) ? './uploads/' . $current_user['profile_pic'] : null;

// Fetch pending appointments for this doctor
$appointments = $pdo->prepare("
    SELECT a.*, p.first_name, p.last_name, p.date_of_birth 
    FROM appointments a 
    JOIN patients p ON a.patient_id = p.patient_id 
    JOIN doctors d ON a.doctor_id = d.doctor_id 
    WHERE d.user_id = ? AND a.status != 'Completed'
");
$appointments->execute([$_SESSION['user_id']]);
$my_appointments = $appointments->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Clinical Consultation Stream</title>
    <style>
        body { font-family: Arial, sans-serif; background: #eef2f7; margin: 0; padding: 0; min-height: 100vh; position: relative; padding-bottom: 120px; box-sizing: border-box; }
        .wrapper { max-width: 1200px; margin: 30px auto; padding: 0 20px; display: grid; grid-template-columns: 1fr 2fr; gap: 30px; }
        .box { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); height: fit-content; }
        h2, h3 { color: #2980b9; margin-top: 0; border-bottom: 2px solid #ecf0f1; padding-bottom: 8px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 14px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background-color: #f8f9fa; color: #333; }
        .btn { background: #3498db; color: white; border: none; padding: 8px 12px; border-radius: 4px; cursor: pointer; text-decoration: none; font-weight: bold; font-size: 13px; }
        .btn:hover { background: #2980b9; }
        
        /* Sticky Footer */
        footer { position: fixed; bottom: 0; left: 0; width: 100%; background: #2c3e50; color: white; padding: 12px 40px; box-sizing: border-box; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 -4px 10px rgba(0,0,0,0.1); z-index: 100; }
        .footer-profile { display: flex; align-items: center; gap: 15px; }
        .avatar-display { width: 50px; height: 50px; border-radius: 50%; border: 2px solid #fff; object-fit: cover; }
        .avatar-placeholder { width: 50px; height: 50px; background: #7f8c8d; border-radius: 50%; border: 2px solid #fff; display: flex; align-items: center; justify-content: center; font-weight: bold; color: white; font-size: 18px; }
    </style>
</head>
<body>

    <div class="wrapper">
        <div class="box">
            <h2>Physician Settings</h2>
            <?php if($msg): ?><div style="color:green; font-weight:bold; margin-bottom:10px;"><?= $msg ?></div><?php endif; ?>
            <?php if($err): ?><div style="color:red; font-weight:bold; margin-bottom:10px;"><?= $err ?></div><?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data">
                <p>Upload a clean, professional profile picture for your clinical electronic records page.</p>
                <input type="file" name="profile_pic" accept="image/*" style="margin-bottom:15px;" required>
                <button type="submit" name="update_avatar" class="btn">Update Picture</button>
            </form>
        </div>

        <div class="box">
            <h3>Your Scheduled Consultation Queue</h3>
            <table>
                <thead>
                    <tr>
                        <th>File ID</th>
                        <th>Patient Name</th>
                        <th>Age/DOB</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($my_appointments) > 0): ?>
                        <?php foreach($my_appointments as $app): ?>
                        <tr>
                            <td><strong>MID-00<?= $app['patient_id'] ?></strong></td>
                            <td><?= htmlspecialchars($app['first_name'] . ' ' . $app['last_name']) ?></td>
                            <td><?= $app['date_of_birth'] ?></td>
                            <td>
                                <a href="encounter.php?appointment_id=<?= $app['appointment_id'] ?>" class="btn">Start Consultation →</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center; color: #7f8c8d; padding: 20px;">No pending patient appointments in your pipeline today.</td>
                        </tr>
                    <?php endif; ?>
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
                    <?= substr($_SESSION['full_name'] ?? 'D', 0, 1) ?>
                </div>
            <?php endif; ?>
            <div class="welcome-text">
                Hello, <strong>Dr. <?= htmlspecialchars($_SESSION['full_name']) ?></strong>! You are securely connected to the clinical workspace terminal.
            </div>
        </div>
        <div>
            <a href="logout.php" style="color: #e74c3c; text-decoration: none; font-weight: bold; border: 1px solid #e74c3c; padding: 6px 15px; border-radius: 4px;">Log Out</a>
        </div>
    </footer>

</body>
</html>