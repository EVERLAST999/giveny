<?php
session_start();
require_once 'config/db.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    
    // Check database for active receptionist profiles
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND status = 'Active'");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if ($user) {
        // Security Protocol: Detect if we are using a hash or plain text
        $is_plain = ($password === $user['password']);
        $is_hashed = password_verify($password, $user['password']);

        if ($is_hashed || $is_plain) {
            $role = strtolower(trim($user['role']));
            if ($role === 'receptionist' || $role === 'admin') {
            // Set session credentials
            $_SESSION['user_id']   = $user['user_id']; 
            $_SESSION['username']  = $user['username'];
            $_SESSION['full_name'] = $user['full_name']; 
                $_SESSION['role']      = $role;
            
                // Auto-update to hash if plain text was used
                if ($is_plain) {
                    $new_hash = password_hash($password, PASSWORD_DEFAULT);
                    $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?")->execute([$new_hash, $user['user_id']]);
                }

            // AUTOMATIC SEARCH: Checks which dashboard file exists in your project folder
            if (file_exists('receptionist_dashboard.php')) {
                header("Location: receptionist_dashboard.php");
                exit;
            } elseif (file_exists('receptionist.php')) {
                header("Location: receptionist.php");
                exit;
            } elseif (file_exists('dashboard.php')) {
                header("Location: dashboard.php");
                exit;
            } else {
                // Fallback option if no dedicated front desk files are created yet
                if (file_exists('index.php')) {
                    header("Location: index.php");
                    exit;
                } else {
                    $error = "Login successful, but your dashboard file could not be found in your folder.";
                }
            }
            } else {
                $error = "Access Denied: Insufficient permissions.";
            }
        } else { 
            $error = "Invalid Reception Desk credentials."; 
        }
    } else { 
        $error = "Invalid Reception Desk credentials."; 
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receptionist Login</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            background: #1abc9c; 
            display: flex; 
            justify-content: center; 
            align-items: center; 
            height: 100vh; 
            margin: 0; 
        }
        .login-box { animation: loginPop 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            background: white; 
            padding: 30px; 
            border-radius: 8px; 
            width: 350px; 
            box-shadow: 0 4px 15px rgba(0,0,0,0.1); 
        }
        h2 { 
            text-align: center; 
            color: #16a085; 
            margin-top: 0; 
            margin-bottom: 20px;
            font-size: 22px;
        }
        label { 
            display: block; 
            margin-bottom: 5px; 
            color: #555; 
            font-weight: bold; 
        }
        input { 
            width: 100%; 
            padding: 10px; 
            margin-bottom: 20px; 
            box-sizing: border-box; 
            border: 1px solid #ccc; 
            border-radius: 4px; 
            font-size: 14px; 
        }
        button { 
            width: 100%; 
            padding: 12px; 
            background: #16a085; 
            color: white; 
            border: none; 
            border-radius: 4px; 
            font-size: 16px; 
            font-weight: bold; 
            cursor: pointer; 
        }
        button:hover { 
            background: #117a65; 
        }
        .error-msg { 
            color: #c0392b; 
            text-align: center; 
            font-weight: bold; 
            margin-bottom: 15px; 
            background: #fce4e4; 
            padding: 8px; 
            border-radius: 4px; 
            font-size: 14px; 
        }
        .back-link {
            display: block;
            text-align: center;
            margin-top: 15px;
            color: #7f8c8d;
            text-decoration: none;
            font-size: 14px;
        }
        .back-link:hover {
            color: #34495e;
        }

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

        /* Gentle Idle Pulse Animation */
        @keyframes dockPulse {
            0%, 100% { transform: scale(1); opacity: 0.8; }
            50% { transform: scale(1.08); opacity: 1; }
        }
        .login-dock.idle span {
            animation: dockPulse 3s infinite ease-in-out;
        }

        /* Staggered Wave Effect */
        .login-dock.idle a:nth-child(1) span { animation-delay: 0.8s; }
        .login-dock.idle a:nth-child(2) span { animation-delay: 0.7s; }
        .login-dock.idle a:nth-child(3) span { animation-delay: 0.6s; }
        .login-dock.idle a:nth-child(4) span { animation-delay: 0.5s; }
        .login-dock.idle a:nth-child(5) span { animation-delay: 0.4s; }
        .login-dock.idle a:nth-child(6) span { animation-delay: 0.3s; }
        .login-dock.idle a:nth-child(7) span { animation-delay: 0.2s; }
        .login-dock.idle a:nth-child(8) span { animation-delay: 0.1s; }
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
        <h2>Receptionist Login</h2>
        
        <?php if($error): ?>
            <div class="error-msg"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <form method="POST" autocomplete="off">
            <label>Username</label>
            <input type="text" name="username" placeholder="e.g. recep01" required autocomplete="new-password">
            
            <label>Password</label>
            <input type="password" name="password" placeholder="••••••••" required autocomplete="new-password">
            
            <button type="submit">Open Desk Stream</button>
        </form>
        
        <a href="index.php" class="back-link">← Back to Main Homepage</a>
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
            }, 5000); // Pulse starts after 5 seconds of inactivity
        }
        ['mousemove', 'keydown', 'scroll', 'touchstart'].forEach(evt => 
            window.addEventListener(evt, resetIdleTimer)
        );
        resetIdleTimer();
    </script>
</body>
</html>