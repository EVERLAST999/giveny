<?php
session_start();
require_once 'config/db.php';

$error = '';

// Check for Remember Me cookie to pre-fill or auto-login
$remembered_user = $_COOKIE['hms_remember_user'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $remember = isset($_POST['remember_me']);

    // Fetch pharmacist
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $is_plain = ($password === $user['password']);
        $is_hashed = password_verify($password, $user['password']);

        if ($is_hashed || $is_plain) {
        $role = strtolower(trim($user['role']));
        if ($role === 'pharmacist' || $role === 'admin') {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['role'] = $role;
            $_SESSION['full_name'] = $user['full_name'];

            // Set or clear the Remember Me cookie (valid for 30 days)
            if ($remember) {
                setcookie('hms_remember_user', $username, time() + (86400 * 30), "/"); 
            } else {
                setcookie('hms_remember_user', '', time() - 3600, "/");
            }

                if ($is_plain) {
                    $new_hash = password_hash($password, PASSWORD_DEFAULT);
                    $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?")->execute([$new_hash, $user['user_id']]);
                }
            
            header("Location: pharmacist_dashboard.php");
            exit();
        } else {
            $error = "Access Denied: You do not have pharmacist permissions.";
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
    <title>Pharmacist Login</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, sans-serif; background-color: #1e1b4b; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; overflow: hidden; }
        .login-box { background: white; padding: 40px; border-radius: 12px; box-shadow: 0 15px 35px rgba(0,0,0,0.2); width: 320px; animation: loginPop 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275); border-top: 5px solid #8e44ad; }
        h2 { text-align: center; color: #8e44ad; margin-bottom: 25px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; }
        input { width: 100%; padding: 12px; margin: 10px 0; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        .remember-wrap { display: flex; align-items: center; gap: 8px; margin: 10px 0 20px 0; color: #64748b; font-size: 13px; font-weight: 600; cursor: pointer; }
        .remember-wrap input { width: auto; margin: 0; cursor: pointer; }
        button { width: 100%; padding: 12px; background: #8e44ad; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; font-weight: bold; margin-top: 10px; transition: 0.3s; }
        button:hover { background: #732d91; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(142, 68, 173, 0.4); }
        .error { color: #d9534f; text-align: center; font-size: 14px; margin-bottom: 10px; }
        .back-link { display: block; text-align: center; margin-top: 15px; color: #7f8c8d; text-decoration: none; font-size: 14px; transition: 0.3s; }
        .back-link:hover { color: #8e44ad; }

        @keyframes loginPop { from { opacity: 0; transform: scale(0.8); } to { opacity: 1; transform: scale(1); } }

        /* macOS Inspired Dock Header */
        .login-dock {
            position: fixed; top: 20px; left: 50%; transform: translateX(-50%);
            display: flex; gap: 15px; background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(12px); padding: 10px 25px; border-radius: 50px;
            border: 1px solid rgba(255, 255, 255, 0.2); z-index: 10000;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            opacity: 0; animation: dockFadeIn 0.8s ease-out 0.3s forwards;
        }
        .login-dock a {
            text-decoration: none; display: flex; flex-direction: column; align-items: center;
            transition: transform 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            color: rgba(255,255,255,0.7);
        }
        .login-dock a:hover { transform: scale(1.3) translateY(10px); }
        .login-dock span { 
            font-size: 36px; 
            width: 60px; height: 60px; 
            display: flex; align-items: center; justify-content: center;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.2)); transition: color 0.3s; 
        }
        .login-dock small {
            font-size: 9px; color: white; opacity: 0; transition: opacity 0.3s;
            text-transform: uppercase; font-weight: bold; margin-top: 2px;
        }
        .login-dock a:hover small { opacity: 1; }

        /* Selective Hover Colors */
        .login-dock a:nth-child(1):hover { color: #e74c3c; } /* Admin Red */
        .login-dock a:nth-child(2):hover { color: #1abc9c; } /* Recep Teal */
        .login-dock a:nth-child(3):hover { color: #3498db; } /* Doctor Blue */
        .login-dock a:nth-child(4):hover { color: #6366f1; } /* Nurse Indigo */
        .login-dock a:nth-child(5):hover { color: #f59e0b; } /* Lab Amber */
        .login-dock a:nth-child(6):hover { color: #8e44ad; } /* Pharma Purple */
        .login-dock a:nth-child(7):hover { color: #22c55e; } /* Cashier Green */
        .login-dock a:nth-child(8):hover { color: #0891b2; } /* Patient Cyan */

        @keyframes dockFadeIn { from { opacity: 0; transform: translateX(-50%) translateY(-20px); } to { opacity: 1; transform: translateX(-50%) translateY(0); } }

        @media (max-width: 768px) { .login-dock { top: auto; bottom: 20px; width: 90%; gap: 10px; } .login-dock small { display: none; } }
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

    <form method="POST" class="login-box">
        <h2>Pharmacist Login</h2>
        <?php if($error): ?><p class="error"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
        <input type="text" name="username" placeholder="Username" required value="<?= htmlspecialchars($remembered_user) ?>">
        <input type="password" name="password" placeholder="Password" required>
        <label class="remember-wrap">
            <input type="checkbox" name="remember_me" <?= $remembered_user ? 'checked' : '' ?>>
            Keep me logged in for 30 days
        </label>
        <button type="submit">Login</button>
        <a href="index.php" class="back-link">← Return to Main Menu</a>
    </form>
</body>
</html>