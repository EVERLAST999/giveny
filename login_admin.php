<?php
session_start();
require_once 'config/db.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND role = 'admin'");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if ($user) {
        $is_plain = ($password === $user['password']);
        $is_hashed = password_verify($password, $user['password']);

        if ($is_hashed || $is_plain) {
            $_SESSION['user_id']   = $user['user_id']; 
            $_SESSION['username']  = $user['username'];
            $_SESSION['full_name'] = $user['full_name']; 
            $_SESSION['role']      = $user['role'];
            
            if ($is_plain) {
                $new_hash = password_hash($password, PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?")->execute([$new_hash, $user['user_id']]);
            }
            header("Location: admin_dashboard.php"); exit;
        } else { $error = "Invalid Administrative credentials."; }
    } else { $error = "Invalid Administrative credentials."; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Admin Login</title><link rel="stylesheet" href="assets/style.css"></head>
<body style="background:#2c3e50;">
    <div class="container" style="max-width:450px; margin-top:100px;">
        <h2 style="text-align:center; color:#2c3e50;">🔑 Admin Secure Terminal</h2>
        <?php if($error): ?><div style="color:red; font-weight:bold; margin:10px 0;"><?= $error ?></div><?php endif; ?>
        <form method="POST" autocomplete="off">
            <label>Username</label><input type="text" name="username" required autocomplete="new-password">
            <label>Password</label><input type="password" name="password" required autocomplete="new-password">
            <button type="submit" style="width:100%; background:#2c3e50;">Access Admin Core</button>
        </form>
        <p style="text-align:center; margin-top:15px;"><a href="index.php">← Back to Main Homepage</a></p>
    </div>
</body>
</html>