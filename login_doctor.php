<?php
session_start();
require_once 'config/db.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND role = 'doctor'");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['user_id']; $_SESSION['username'] = $user['username'];
        $_SESSION['full_name'] = $user['full_name']; $_SESSION['role'] = $user['role'];
        header("Location: doctor_dashboard.php"); exit;
    } else { $error = "Invalid Clinical Medical credentials."; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Doctor Login</title><link rel="stylesheet" href="assets/style.css"></head>
<body style="background:#3498db;">
    <div class="container" style="max-width:450px; margin-top:100px;">
        <h2 style="text-align:center; color:#3498db;">🩺 Doctor Consultation Login</h2>
        <?php if($error): ?><div style="color:red; font-weight:bold; margin:10px 0;"><?= $error ?></div><?php endif; ?>
        <form method="POST" autocomplete="off">
            <label>Username</label><input type="text" name="username" required autocomplete="new-password">
            <label>Password</label><input type="password" name="password" required autocomplete="new-password">
            <button type="submit" style="width:100%; background:#3498db;">Access Clinic Logs</button>
        </form>
        <p style="text-align:center; margin-top:15px;"><a href="index.php">← Back to Main Homepage</a></p>
    </div>
</body>
</html>