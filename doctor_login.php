<?php
session_start();
require_once 'config/db.php';

$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // Query the database for the user
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user) {
        // Security Protocol: Detect if we are using a hash or plain text
        $is_plain = ($password === $user['password']);
        $is_hashed = password_verify($password, $user['password']);

        if ($is_hashed || $is_plain) {
        $role = strtolower(trim($user['role']));
        if ($role === 'doctor' || $role === 'admin') {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $role;

                // Auto-update to hash if plain text was used (Self-healing security)
                if ($is_plain) {
                    $new_hash = password_hash($password, PASSWORD_DEFAULT);
                    $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?")->execute([$new_hash, $user['user_id']]);
                }
            
            header("Location: doctor_dashboard.php");
            exit();
        } else {
            $error_msg = "Access Denied: Only physicians are authorized for this portal.";
        }
        } else {
            $error_msg = "Access Denied: Invalid Physician Credentials.";
        }
    } else {
        $error_msg = "Access Denied: Invalid Physician Credentials.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Doctor Login</title>
    <style>
        body { background: #3498db; font-family: 'Segoe UI', sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .login-box { background: white; padding: 40px; border-radius: 8px; width: 350px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); text-align: center; animation: loginPop 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
        h2 { color: #2c3e50; margin-top: 0; }
        input { width: 100%; padding: 12px; margin: 10px 0; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        button { background: #2980b9; color: white; border: none; padding: 12px; width: 100%; border-radius: 4px; cursor: pointer; font-weight: bold; transition: background 0.3s; }
        button:hover { background: #3498db; }
        .error { color: #e74c3c; margin-bottom: 15px; font-weight: bold; font-size: 0.9rem; }
        .back-link { display: block; text-align: center; margin-top: 15px; color: #7f8c8d; text-decoration: none; font-size: 14px; transition: 0.3s; }
        .back-link:hover { color: #2c3e50; }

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
            transition: color 0.3s; 
        }

        /* Gentle Idle Pulse Animation with Staggered Wave */
        @keyframes dockPulse {
            0%, 100% { transform: scale(1); opacity: 0.8; }
            50% { transform: scale(1.08); opacity: 1; }
        }
        .login-dock.idle span {
            animation: dockPulse 3s infinite ease-in-out;
        }
        .login-dock.idle a:nth-child(1) span { animation-delay: 0.8s; }
        .login-dock.idle a:nth-child(2) span { animation-delay: 0.7s; }
        .login-dock.idle a:nth-child(3) span { animation-delay: 0.6s; }
        .login-dock.idle a:nth-child(4) span { animation-delay: 0.5s; }
        .login-dock.idle a:nth-child(5) span { animation-delay: 0.4s; }
        .login-dock.idle a:nth-child(6) span { animation-delay: 0.3s; }
        .login-dock.idle a:nth-child(7) span { animation-delay: 0.2s; }
        .login-dock.idle a:nth-child(8) span { animation-delay: 0.1s; }

        .login-dock small {
            font-size: 9px; color: white; opacity: 0; transition: opacity 0.3s;
            text-transform: uppercase; font-weight: bold;
        }
        .login-dock a:hover small { opacity: 1; }

        @keyframes dockFadeIn { from { opacity: 0; transform: translateX(-50%) translateY(-20px); } to { opacity: 1; transform: translateX(-50%) translateY(0); } }

        /* Selective Hover Colors */
        .login-dock a:nth-child(1):hover { color: #e74c3c; }
        .login-dock a:nth-child(2):hover { color: #1abc9c; }
        .login-dock a:nth-child(3):hover { color: #3498db; }
        .login-dock a:nth-child(4):hover { color: #6366f1; }
        .login-dock a:nth-child(5):hover { color: #f59e0b; }
        .login-dock a:nth-child(6):hover { color: #8e44ad; }
        .login-dock a:nth-child(7):hover { color: #22c55e; }
        .login-dock a:nth-child(8):hover { color: #0891b2; }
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
    <h2>Doctor Login</h2>
    <?php if ($error_msg): ?><p class="error"><?= $error_msg ?></p><?php endif; ?>
    
    <form method="POST">
        <input type="text" name="username" placeholder="Username" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit">Login Medical Stream</button>
    </form>
    <a href="index.php" class="back-link">← Return to Main Menu</a>
</div>

<script>
    let idleTimer;
    const dock = document.querySelector('.login-dock');
    function resetIdleTimer() {
        if (!dock) return;
        dock.classList.remove('idle');
        clearTimeout(idleTimer);
        idleTimer = setTimeout(() => {
            dock.classList.add('idle');
        }, 5000); 
    }
    ['mousemove', 'keydown', 'scroll', 'touchstart'].forEach(evt => 
        window.addEventListener(evt, resetIdleTimer)
    );
    resetIdleTimer();
</script>

</body>
</html>