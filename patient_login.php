<?php
session_start();
require_once 'config/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    $stmt = $pdo->prepare("SELECT * FROM patients WHERE email = ?");
    $stmt->execute([$email]);
    $patient = $stmt->fetch();

    if ($patient && password_verify($password, $patient['password'])) {
        $_SESSION['patient_id'] = $patient['patient_id'];
        $_SESSION['patient_name'] = $patient['full_name'];
        header("Location: patient_portal.php");
        exit();
    } else {
        $error = "Invalid email or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Patient Access Gateway</title>
    <link rel="icon" href="<?= $system_favicon ?>" sizes="any">
    <link rel="apple-touch-icon" href="<?= $system_favicon ?>">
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
    <style>
        body { font-family: 'Inter', sans-serif; background: #0f172a; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        [data-theme="light"] body { background: #f8fafc; }
        .login-box { background: #1e293b; padding: 40px; border-radius: 12px; width: 350px; box-shadow: 0 20px 50px rgba(0,0,0,0.5); border: 1px solid rgba(255,255,255,0.1); color: #f8fafc; }
        h2 { text-align: center; margin-bottom: 25px; }
        label { display: block; margin-bottom: 5px; font-size: 14px; color: #94a3b8; }
        input { width: 100%; padding: 12px; margin-bottom: 20px; box-sizing: border-box; border: 1px solid rgba(255,255,255,0.1); background: rgba(0,0,0,0.2); color: white; border-radius: 6px; }
        button { width: 100%; padding: 12px; background: #2563eb; color: white; border: none; border-radius: 6px; font-weight: bold; cursor: pointer; transition: 0.3s; }
        button:hover { background: #1d4ed8; }
        .error { color: #ef4444; background: rgba(239, 68, 68, 0.1); padding: 10px; border-radius: 4px; margin-bottom: 20px; text-align: center; font-size: 14px; }
        .back { display: block; text-align: center; margin-top: 20px; color: #94a3b8; text-decoration: none; font-size: 13px; }
        .register-link { display: block; text-align: center; margin-top: 15px; padding: 10px; border: 1px solid #2563eb; color: #2563eb; text-decoration: none; border-radius: 6px; font-weight: bold; transition: 0.3s; }
        .register-link:hover { background: #2563eb; color: white; }
        .login-box { animation: loginPop 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275); }

        @keyframes loginPop {
            from { opacity: 0; transform: scale(0.8); }
            to { opacity: 1; transform: scale(1); }
        }

        :root {
            --dock-bg: rgba(255, 255, 255, 0.1);
            --dock-border: rgba(255, 255, 255, 0.2);
            --dock-text: rgba(255,255,255,0.7);
        }
        [data-theme="light"] {
            --dock-bg: rgba(255, 255, 255, 0.95);
            --dock-border: rgba(255, 255, 255, 1);
            --dock-text: #0891b2; /* Specific Cyan for Patient Portal accessibility */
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
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.1)); transition: color 0.3s; 
        }
        .login-dock small {
            font-size: 9px; color: inherit; opacity: 0; transition: opacity 0.3s;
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

        /* Selective Hover Colors */
        .login-dock a:nth-child(1):hover { color: #e74c3c; }
        .login-dock a:nth-child(2):hover { color: #1abc9c; }
        .login-dock a:nth-child(3):hover { color: #3498db; }
        .login-dock a:nth-child(4):hover { color: #6366f1; }
        .login-dock a:nth-child(5):hover { color: #f59e0b; }
        .login-dock a:nth-child(6):hover { color: #8e44ad; }
        .login-dock a:nth-child(7):hover { color: #22c55e; }
        .login-dock a:nth-child(8):hover { color: #0891b2; }

        @keyframes dockFadeIn { from { opacity: 0; transform: translateX(-50%) translateY(-20px); } to { opacity: 1; transform: translateX(-50%) translateY(0); } }

        @media (max-width: 768px) { .login-dock { top: auto; bottom: 20px; background: white; width: 90%; gap: 10px; } .login-dock small { display: none; } }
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
        <h2>Patient Login</h2>
        <?php if($error): ?><div class="error"><?= $error ?></div><?php endif; ?>
        <form method="POST">
            <label>Registered Email</label>
            <input type="email" name="email" required placeholder="name@example.com">
            <label>Secure Password</label>
            <input type="password" name="password" required placeholder="••••••••">
            <button type="submit">Sign In to Medical Chart</button>
        </form>
        <a href="patient_register.php" class="register-link">New Patient? Register Now</a>
        <a href="index.php" class="back">← Return to Gateway</a>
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
        ['mousemove', 'keydown', 'scroll', 'touchstart'].forEach(evt => window.addEventListener(evt, resetIdleTimer));
        resetIdleTimer();
    </script>
</body>
</html>