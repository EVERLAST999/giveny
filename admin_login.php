<?php
require_once 'config/db.php';
session_start();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // Check database specifically for your admin user (Removed strict status check for compatibility)
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND role = 'admin'");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user) {
        // Security Protocol: Detect if we are using a hash or plain text
        $is_plain = ($password === $user['password']);
        $is_hashed = password_verify($password, $user['password']);

        if ($is_hashed || $is_plain) {
            $_SESSION['user_id']   = $user['user_id'];
            $_SESSION['role']      = 'admin';
            $_SESSION['full_name'] = $user['full_name'];
            
            // Auto-update to hash if plain text was used (Self-healing security)
            if ($is_plain) {
                $new_hash = password_hash($password, PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?")->execute([$new_hash, $user['user_id']]);
            }

            header("Location: admin_dashboard.php");
            exit();
        } else {
            $error = 'Invalid password entered.';
        }
    } else {
        $error = 'Admin user account not found.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Gateway</title>
    <script>
        function applyTheme() {
            const saved = localStorage.getItem('hms-theme') || 'dark';
            if (saved === 'system') {
                const isDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                document.documentElement.setAttribute('data-theme', isDark ? 'dark' : 'light');
            } else {
                document.documentElement.setAttribute('data-theme', saved);
            }
        }
        applyTheme();
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', applyTheme);
    </script>
    <link rel="icon" href="<?= $system_favicon ?>" sizes="any">
    <link rel="apple-touch-icon" href="<?= $system_favicon ?>">
    <style>
        body { font-family: Arial, sans-serif; background: #2c3e50; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        [data-theme="light"] body { background: #f1f5f9; }
        .login-box { background: white; padding: 30px; border-radius: 8px; width: 320px; box-shadow: 0 4px 15px rgba(0,0,0,0.2); }
        h2 { text-align: center; color: #333; margin-bottom: 20px; font-size: 22px; }
        label { display: block; margin-bottom: 5px; color: #666; font-weight: bold; }
        input { width: 100%; padding: 10px; margin-bottom: 20px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; font-size: 14px; }
        button { width: 100%; padding: 12px; background: #e74c3c; color: white; border: none; border-radius: 4px; font-size: 16px; font-weight: bold; cursor: pointer; }
        button:hover { background: #c0392b; }
        .error-msg { color: #e74c3c; text-align: center; font-weight: bold; margin-bottom: 15px; background: #fce4e4; padding: 8px; border-radius: 4px; font-size: 14px; }
        .login-box { animation: loginPop 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
        
        :root {
            --dock-bg: rgba(255, 255, 255, 0.1);
            --dock-border: rgba(255, 255, 255, 0.2);
            --dock-text: rgba(255,255,255,0.7);
        }
        [data-theme="light"] {
            --dock-bg: rgba(255, 255, 255, 0.95);
            --dock-border: rgba(0, 0, 0, 0.1);
            --dock-text: #1e293b;
        }

        /* macOS Inspired Dock Header */
        .login-dock {
            position: fixed; top: 20px; left: 50%; transform: translateX(-50%);
            display: flex; gap: 15px; background: var(--dock-bg);
            backdrop-filter: blur(12px); padding: 10px 25px; border-radius: 50px;
            border: 1px solid var(--dock-border); z-index: 10000;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            opacity: 0; animation: dockFadeIn 0.8s ease-out 0.3s forwards;
        }
        .login-dock a {
            text-decoration: none; display: flex; flex-direction: column; align-items: center;
            transition: transform 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            color: var(--dock-text);
        }
        .login-dock a:hover { transform: scale(1.3) translateY(10px); }
        .login-dock span { 
            font-size: 36px; 
            width: 60px; height: 60px; 
            display: flex; align-items: center; justify-content: center;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.2)); transition: color 0.3s; 
        }
        .login-dock small {
            font-size: 9px; color: inherit; opacity: 0; transition: opacity 0.3s;
            text-transform: uppercase; font-weight: bold; margin-top: 2px;
        }
        .login-dock a:hover small { opacity: 1; }

        /* Mobile Dock Adjustment */
        @media (max-width: 768px) {
            .login-dock {
                top: auto; bottom: 20px;
                width: 90%;
                padding: 10px;
                gap: 10px;
                justify-content: center;
            }
            .login-dock small { display: none; }
            .login-box { width: 90%; padding: 20px; }
        }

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

        @keyframes loginPop {
            from { opacity: 0; transform: scale(0.8); }
            to { opacity: 1; transform: scale(1); }
        }
        .back-link { display: block; text-align: center; margin-top: 15px; color: #7f8c8d; text-decoration: none; font-size: 14px; transition: 0.3s; }
        .back-link:hover { color: #e74c3c; }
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
        <h2>Admin Login</h2>
        <?php if($error): ?>
            <div class="error-msg"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <form method="POST" autocomplete="off">
            <label>Username</label>
            <input type="text" name="username" id="login_username" placeholder="admin01" autocomplete="new-password" required>
            
            <label>Password</label>
            <input type="password" name="password" id="login_password" placeholder="••••••••" autocomplete="new-password" required>
            
            <button type="submit">Authorize Admin Access</button>
        </form>
        <a href="index.php" class="back-link">← Return to Main Menu</a>
    </div>

    <script>
        window.onload = function() {
            setTimeout(function() {
                document.getElementById('login_username').value = '';
                document.getElementById('login_password').value = '';
            }, 50);

            // Inactivity Tracking Logic
            let idleTimer;
            const dock = document.querySelector('.login-dock');
            function resetIdleTimer() {
                if (!dock) return;
                dock.classList.remove('idle');
                clearTimeout(idleTimer);
                idleTimer = setTimeout(() => { dock.classList.add('idle'); }, 5000);
            }
            ['mousemove', 'keydown', 'scroll', 'touchstart'].forEach(evt => 
                window.addEventListener(evt, resetIdleTimer)
            );
            resetIdleTimer();
        };
    </script>
</body>
</html>