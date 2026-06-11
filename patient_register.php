<?php
session_start();
require_once 'config/db.php';
require_once 'config/mail_handler.php';
require_once 'config/config.php';

$msg = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $dob = $_POST['dob'];
    $gender = $_POST['gender'];
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);

    // Check if email already exists
    $check = $pdo->prepare("SELECT patient_id FROM patients WHERE email = ?");
    $check->execute([$email]);
    if ($check->fetch()) {
        $error = "This email is already registered in our system.";
    } else {
        $pass_input = $_POST['password']; 
        $hashed_password = password_hash($pass_input, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("INSERT INTO patients (full_name, email, dob, gender, contact_number, address, password) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$name, $email, $dob, $gender, $phone, $address, $hashed_password])) {
            $patient_id = $pdo->lastInsertId();
            $subject = 'HMS Account Initialized';
            $body    = "<h3>Welcome to HMS, " . htmlspecialchars($name) . "</h3>
                        <p>Your patient portal account has been created. You can now view your lab results and prescriptions online.</p>
                        <p><strong>Login Email:</strong> " . htmlspecialchars($email) . "</p>";
            
            if (send_and_log_mail($pdo, $email, $subject, $body, $patient_id)) {
                $msg = "Account created! You can now login with your chosen password.";
            } else {
                $msg = "Registration successful! You can now login. (Note: Notification email failed to send).";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Patient Self-Registration - HMS</title>
    <style>
        body { font-family: 'Inter', sans-serif; background: #0f172a; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; padding: 20px; box-sizing: border-box; }
        .reg-box { background: #1e293b; padding: 40px; border-radius: 12px; width: 450px; box-shadow: 0 20px 50px rgba(0,0,0,0.5); border: 1px solid rgba(255,255,255,0.1); color: #f8fafc; }
        h2 { text-align: center; margin-bottom: 25px; color: #3498db; }
        label { display: block; margin-bottom: 5px; font-size: 13px; color: #94a3b8; font-weight: 600; }
        input, select, textarea { width: 100%; padding: 10px; margin-bottom: 15px; box-sizing: border-box; border: 1px solid rgba(255,255,255,0.1); background: rgba(0,0,0,0.2); color: white; border-radius: 6px; font-family: inherit; }
        button { width: 100%; padding: 12px; background: #3498db; color: white; border: none; border-radius: 6px; font-weight: bold; cursor: pointer; transition: 0.3s; margin-top: 10px; }
        button:hover { background: #2980b9; }
        .msg { background: rgba(34, 197, 94, 0.1); color: #22c55e; padding: 12px; border-radius: 6px; margin-bottom: 20px; text-align: center; border: 1px solid rgba(34, 197, 94, 0.2); }
        .err { background: rgba(239, 68, 68, 0.1); color: #ef4444; padding: 12px; border-radius: 6px; margin-bottom: 20px; text-align: center; border: 1px solid rgba(239, 68, 68, 0.2); }
        .footer-links { display: flex; justify-content: space-between; margin-top: 20px; font-size: 13px; }
        .footer-links a { color: #94a3b8; text-decoration: none; }
        .footer-links a:hover { color: #3498db; }
    </style>
</head>
<body>
    <div class="reg-box">
        <h2>Patient Registration</h2>
        <?php if($msg): ?><div class="msg"><?= $msg ?></div><?php endif; ?>
        <?php if($error): ?><div class="err"><?= $error ?></div><?php endif; ?>

        <form method="POST">
            <label>Full Name</label>
            <input type="text" name="name" required placeholder="e.g. John Doe">
            
            <label>Email Address</label>
            <input type="email" name="email" required placeholder="john@example.com">
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div>
                    <label>Date of Birth</label>
                    <input type="date" name="dob" required>
                </div>
                <div>
                    <label>Gender</label>
                    <select name="gender"><option>Male</option><option>Female</option></select>
                </div>
            </div>

            <label>Create Login Password</label>
            <input type="password" name="password" required placeholder="Choose a secure password">

            <label>Phone Number</label>
            <input type="text" name="phone" placeholder="Include country code">

            <label>Residential Address</label>
            <textarea name="address" rows="2" placeholder="Full physical address..."></textarea>

            <button type="submit">Register Medical Account</button>
        </form>
        <div class="footer-links">
            <a href="patient_login.php">← Already registered? Login</a>
            <a href="index.php">Gateway Home</a>
        </div>
    </div>
</body>
</html>