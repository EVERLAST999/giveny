<?php
require_once 'config/db.php';
session_start();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND role = 'receptionist' AND status = 'Active'");
    $stmt->execute([trim($_POST['username'])]);
    $user = $stmt->fetch();

    if ($user && password_verify($_POST['password'], $user['password'])) {
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['role'] = 'receptionist';
        $_SESSION['full_name'] = $user['full_name'];
        header("Location: receptionist.php");
        exit;
    }
    $error = 'Invalid Receptionist credentials.';
}
?>
<!DOCTYPE html>
<html><head><title>Reception Desk Gateway</title><style>body{font-family:Arial;background:#1abc9c;display:flex;justify-content:center;align-items:center;height:100vh;} .login-box{background:white;padding:30px;border-radius:8px;width:320px;}</style></head>
<body>
    <div class="login-box">
        <h2>Front Desk Triage Portal</h2>
        <?php if($error): ?><p style="color:red;"><?= $error ?></p><?php endif; ?>
        <form method="POST">
            <label>Username</label><input type="text" name="username" style="width:100%;padding:8px;margin:10px 0;" required>
            <label>Password</label><input type="password" name="password" style="width:100%;padding:8px;margin:10px 0;" required>
            <button type="submit" style="width:100%;padding:10px;background:#16a085;color:white;border:none;cursor:pointer;">Open Desk Stream</button>
        </form>
    </div>
</body></html>