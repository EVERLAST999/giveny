<?php
session_start();
require_once 'config/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        // Security Protocol: Detect if we are using a hash or plain text
        $is_plain = ($password === $user['password']);
        $is_hashed = password_verify($password, $user['password']);

        if ($is_hashed || $is_plain) {
            $db_role = trim($user['role']);
            if ($db_role === 'nurse' || $db_role === 'admin') {
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $db_role;
                $_SESSION['full_name'] = $user['full_name'];

                // Auto-update to hash if plain text was used
                if ($is_plain) {
                    $new_hash = password_hash($password, PASSWORD_DEFAULT);
                    $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?")->execute([$new_hash, $user['user_id']]);
                }

                header("Location: nurse_dashboard.php");
                exit();
            } else {
                $error = "Access Denied: You do not have Nursing privileges.";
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
    <title>Nursing Gateway</title>
    <style>
        body { background: #6366f1; font-family: sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .box { background: white; padding: 40px; border-radius: 12px; width: 350px; box-shadow: 0 10px 25px rgba(0,0,0,0.2); animation: loginPop 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
        input { width: 100%; padding: 12px; margin: 10px 0; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background: #4f46e5; color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; }
        .error { color: #c0392b; font-weight: bold; margin-bottom: 15px; text-align: center; font-size: 14px; }
        .back-link { display: block; text-align: center; margin-top: 15px; color: #7f8c8d; text-decoration: none; font-size: 14px; }

        @keyframes loginPop {
            from { opacity: 0; transform: scale(0.8); }
            to { opacity: 1; transform: scale(1); }
        }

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

    <div class="box">
        <h2 style="text-align: center; color: #1e293b;">Nurse Login</h2>
        <?php if($error): ?><p class="error"><?= $error ?></p><?php endif; ?>
        <form method="POST">
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit">Access Nursing Terminal</button>
        </form>
        <a href="index.php" class="back-link">← Return to Main Menu</a>
    </div>
</body>
</html>