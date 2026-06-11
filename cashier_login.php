<?php
session_start();
require_once 'config/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // 1. Fetch user by username
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $is_plain = ($password === $user['password']);
        $is_hashed = password_verify($password, $user['password']);

        if ($is_hashed || $is_plain) {
        
        $role = strtolower(trim($user['role']));

        // 3. Authorization check for Cashier or Admin
        if ($role === 'cashier' || $role === 'admin') {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['role'] = $role;
            $_SESSION['full_name'] = $user['full_name'];

                if ($is_plain) {
                    $new_hash = password_hash($password, PASSWORD_DEFAULT);
                    $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?")->execute([$new_hash, $user['user_id']]);
                }
            
            header("Location: cashier_dashboard.php");
            exit();
        } else {
            $error = "Access Denied: You do not have cashier permissions.";
        }
        } else {
            $error = "Invalid username or password.";
        }
    } else {
        $error = "Invalid username or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Revenue Gateway - HMS</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #16a085; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .login-box { background: white; padding: 40px; border-radius: 8px; width: 350px; box-shadow: 0 10px 25px rgba(0,0,0,0.2); }
        h2 { text-align: center; color: #2c3e50; margin-bottom: 25px; font-size: 24px; }
        label { display: block; margin-bottom: 5px; color: #666; font-weight: bold; font-size: 14px; }
        input { width: 100%; padding: 12px; margin-bottom: 20px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; font-size: 14px; }
        button { width: 100%; padding: 12px; background: #27ae60; color: white; border: none; border-radius: 4px; font-size: 16px; font-weight: bold; cursor: pointer; transition: background 0.3s; }
        button:hover { background: #219150; }
        .error-msg { color: #e74c3c; text-align: center; font-weight: bold; margin-bottom: 15px; background: #fce4e4; padding: 8px; border-radius: 4px; font-size: 14px; }
        
        /* Entrance Animation */
        .login-box { animation: loginPop 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
        @keyframes loginPop {
            from { opacity: 0; transform: scale(0.8); }
            to { opacity: 1; transform: scale(1); }
        }
        .back-link { display: block; text-align: center; margin-top: 15px; color: #7f8c8d; text-decoration: none; font-size: 14px; }
        .back-link:hover { color: #2c3e50; }

        /* macOS Inspired Dock Header */
        .login-dock {
            position: fixed; top: 20px; left: 50%; transform: translateX(-50%);
            display: flex; gap: 15px; background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(12px); padding: 10px 25px; border-radius: 50px;
            border: 1px solid rgba(255, 255, 255, 0.2); z-index: 10000;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        .login-dock a {
            text-decoration: none; display: flex; flex-direction: column; align-items: center;
            transition: transform 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        .login-dock a:hover { transform: scale(1.3) translateY(10px); }
        .login-dock span { 
            font-size: 36px; 
            width: 60px; height: 60px; 
            display: flex; align-items: center; justify-content: center;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.2)); 
        }
        .login-dock small {
            font-size: 9px; color: white; opacity: 0; transition: opacity 0.3s;
            text-transform: uppercase; font-weight: bold; margin-top: 2px;
        }
        .login-dock a:hover small { opacity: 1; }
    </style>
</head>
<body>
    <div class="login-dock">
        <a href="admin_login.php" title="Admin"><span>&#8862;</span><small>Admin</small></a>
        <a href="receptionist_login.php" title="Reception"><span>&#10066;</span><small>Recep</small></a>
        <a href="doctor_login.php" title="Doctor"><span>&#10010;</span><small>Doctor</small></a>
        <a href="nurse_login.php" title="Nurse"><span>&#10011;</span><small>Nurse</small></a>
        <a href="lab_login.php" title="Lab"><span>&#9883;</span><small>Lab</small></a>
        <a href="pharmacist_login.php" title="Pharma"><span>&#9876;</span><small>Pharma</small></a>
        <a href="cashier_login.php" title="Cashier"><span>&#36;</span><small>Cashier</small></a>
        <a href="patient_login.php" title="Patient"><span>&#9786;</span><small>Patient</small></a>
    </div>

    <div class="login-box">
        <h2>Cashier Login</h2>
        
        <?php if($error): ?>
            <div class="error-msg"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <form method="POST" autocomplete="off">
            <label>Staff Username</label>
            <input type="text" name="username" id="login_username" placeholder="e.g. cash01" required autocomplete="new-password">
            
            <label>Security Password</label>
            <input type="password" name="password" id="login_password" placeholder="••••••••" required autocomplete="new-password">
            
            <button type="submit">Authorize Revenue Access</button>
        </form>
        
        <a href="index.php" class="back-link">← Return to Gateway</a>
    </div>

    <script>
        window.onload = function() {
            setTimeout(function() {
                document.getElementById('login_username').value = '';
                document.getElementById('login_password').value = '';
            }, 50);
        };
    </script>
</body>
</html>