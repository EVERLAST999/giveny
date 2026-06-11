<?php
session_start();
require_once 'config/db.php';

// Authorization check
if (!isset($_SESSION['user_id']) || !in_array(strtolower(trim($_SESSION['role'])), ['cashier', 'admin'])) {
    header("Location: cashier_login.php");
    exit();
}

// Fetch unpaid bills with fee breakdown
$bills = [];
try {
    $sql = "SELECT b.bill_id, p.full_name, b.diagnosis_fee, b.medicine_fee, b.total_amount_tzs 
            FROM billing b
            JOIN patients p ON b.patient_id = p.patient_id
            WHERE b.payment_status = 'Unpaid'";
    $bills = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Database Error: " . $e->getMessage();
}

// Fetch current user avatar and info
$stmt_me = $pdo->prepare("SELECT profile_pic, full_name, role, username FROM users WHERE user_id = ?");
$stmt_me->execute([$_SESSION['user_id']]);
$u = $stmt_me->fetch();
$current_avatar = "assets/images/" . (!empty($u['profile_pic']) ? $u['profile_pic'] : 'default_user.png');

// Handle Profile Picture Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['new_profile_pic'])) {
    if (handle_profile_pic_upload($pdo, 'user', $_SESSION['user_id'], $_FILES['new_profile_pic'])) {
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Cashier Dashboard</title>
    <link rel="icon" href="<?= $system_favicon ?>" sizes="any">
    <link rel="apple-touch-icon" href="<?= $system_favicon ?>">
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f7f6; margin: 0; display: flex; }
        .sidebar { width: 60px; height: 100vh; background: #2c3e50; color: white; position: fixed; padding-top: 20px; transition: width 0.3s; overflow-x: hidden; z-index: 1000; }
        .sidebar:hover { width: 250px; }
        .sidebar h2 { text-align: center; color: #28a745; }
        .sidebar a { display: block; padding: 15px 20px; color: white; text-decoration: none; border-bottom: 1px solid #34495e; white-space: nowrap; }
        .sidebar a:hover { background: #34495e; }
        .sidebar a.active { background: #10b981; border-left: 4px solid white; font-weight: bold; }
        .sidebar .link-text { display: none; }
        .sidebar:hover .link-text { display: inline; margin-left: 10px; }
        .sidebar .symbol { font-size: 1.2em; width: 25px; display: inline-block; text-align: center; }
        .main-content { margin-left: 60px; padding: 20px; width: 100%; transition: margin-left 0.3s; }
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { background: #28a745; color: white; padding: 12px; text-align: left; }
        td { padding: 12px; border: 1px solid #ddd; }
        button { padding: 8px 15px; background: #28a745; color: white; border: none; border-radius: 4px; cursor: pointer; }

        /* Profile Modal */
        .profile-modal { display: none; position: fixed; z-index: 2000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); align-items: center; justify-content: center; backdrop-filter: blur(4px); }
        .pm-content { background: white; padding: 40px; border-radius: 12px; width: 380px; text-align: center; position: relative; animation: loginPop 0.4s ease; box-shadow: 0 20px 40px rgba(0,0,0,0.2); color: #2c3e50; }
        .pm-close { position: absolute; top: 15px; right: 20px; font-size: 28px; cursor: pointer; color: #95a5a6; }
        .pm-avatar { width: 130px; height: 130px; border-radius: 50%; object-fit: cover; border: 5px solid #f8f9fa; margin-bottom: 20px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .pm-info { margin-bottom: 25px; }
        .pm-info h3 { margin: 0; color: #2c3e50; font-size: 1.4em; }
        .pm-info p { margin: 5px 0; color: #7f8c8d; text-transform: uppercase; font-size: 0.8em; font-weight: bold; letter-spacing: 1px; }
    </style>
</head>
<body>
    <?php include 'components/sidebar.php'; ?>
    <div class="main-content">
        <div class="card" style="--accent-glow: #22c55e; --accent-rgb: 34, 197, 94;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <div style="display:flex; align-items:center; gap:15px;">
                    <img src="<?= $current_avatar ?>" style="width:50px; height:50px; border-radius:50%; object-fit:cover; cursor:pointer; border:2px solid #28a745; flex-shrink: 0;" onclick="toggleModal('profileModal', true)">
                    <h1 style="margin:0;">Pending Payments</h1>
                </div>
                <div id="digital-clock" style="font-family: 'Cool Jazz', 'Samsung Sans', cursive; font-size: 1.2em; font-weight: 800; color: #28a745; white-space: nowrap;">00:00:00</div>
            </div>
            <p style="margin-bottom: 20px; white-space: nowrap;"><span style="font-weight: 500;"><?= get_time_greeting() ?>, <?= htmlspecialchars($_SESSION['full_name'] ?? 'Cashier') ?></span></p>
            <?php if (isset($error)): ?><p style="color:red;"><?php echo $error; ?></p><?php endif; ?>
            <table>
                <thead>
                    <tr><th>Patient</th><th>Diagnosis</th><th>Medicine</th><th>Total (TZS)</th><th>Method</th><th>Action</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($bills as $bill): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($bill['full_name']); ?></td>
                        <td><?php echo number_format($bill['diagnosis_fee'], 2); ?></td>
                        <td><?php echo number_format($bill['medicine_fee'], 2); ?></td>
                        <td style="font-weight:bold;"><?php echo number_format($bill['total_amount_tzs'], 2); ?></td>
                        <td>
                            <form action="process_payment.php" method="POST">
                                <input type="hidden" name="bill_id" value="<?php echo $bill['bill_id']; ?>">
                                <select name="payment_method" style="padding: 5px; border-radius: 4px; border: 1px solid #ddd; margin-right: 10px;">
                                    <option value="Cash">Cash</option>
                                    <option value="Mobile Money">Mobile Money</option>
                                    <option value="Insurance">Insurance</option>
                                    <option value="Bank Transfer">Bank Transfer</option>
                                </select>
                                <button type="submit">Finalize</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Profile Interaction Modal -->
    <div id="profileModal" class="profile-modal">
        <div class="pm-content">
            <span class="pm-close" onclick="toggleModal('profileModal', false)">&times;</span>
            <img src="<?= $current_avatar ?>" class="pm-avatar">
            <div class="pm-info">
                <h3><?= htmlspecialchars($u['full_name']) ?></h3>
                <p><?= htmlspecialchars($u['role']) ?> • @<?= htmlspecialchars($u['username']) ?></p>
            </div>
            <div class="pm-upload">
                <form method="POST" enctype="multipart/form-data">
                    <label style="display:block; margin-bottom:10px; font-size: 0.85em; font-weight:bold; color:#7f8c8d;">UPDATE AVATAR</label>
                    <input type="file" name="new_profile_pic" accept="image/*" required style="margin-bottom: 15px; font-size: 0.8em; width: 100%;">
                    <button type="submit" class="btn" style="width:100%; border:none; padding:10px;">Upload New Photo</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function toggleModal(id, show) {
            document.getElementById(id).style.display = show ? 'flex' : 'none';
        }

        function updateClock() {
            const now = new Date();
            const clock = document.getElementById('digital-clock');
            if (clock) {
                const timeStr = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });
                const dateStr = now.toLocaleDateString([], { weekday: 'short', day: '2-digit', month: 'short', year: 'numeric' });
                clock.textContent = dateStr + ' | ' + timeStr;
            }
        }
        setInterval(updateClock, 1000);
        updateClock();
    </script>
</body>
</html>