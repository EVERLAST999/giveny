<?php
// 🔐 SESSION INITIALIZATION: Open secure state tracking pool
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if a valid session state tracking role exists
if (!isset($_SESSION['role'])) {
    header("Location: index.php");
    exit;
}

// 🗄️ DATABASE CONNECTION: Dynamically hook into the database engine layout
if (!isset($pdo)) {
    if (file_exists('config/db.php')) {
        require_once 'config/db.php';
    } else {
        exit("System Setup Error: The database layout engine file at 'config/db.php' is missing.");
    }
}

require_once __DIR__ . '/config/auth.php'; // Ensure handle_profile_pic_upload is available
// 🚪 HANDLE: Terminate authentication state tracking session parameters cleanly
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_unset();
    session_destroy();
    header("Location: index.php");
    exit;
}

$current_role = $_SESSION['role'];
// Fetch current user's profile pic for the global header
$stmt_avatar = $pdo->prepare("SELECT profile_pic FROM users WHERE user_id = ?");
$stmt_avatar->execute([$_SESSION['user_id']]);
$u_data = $stmt_avatar->fetch();
$user_avatar = "assets/images/" . (!empty($u_data['profile_pic']) ? $u_data['profile_pic'] : 'default_user.png');

// --- Logic: Profile Picture Update ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['new_profile_pic'])) {
    if (handle_profile_pic_upload($pdo, 'user', $_SESSION['user_id'], $_FILES['new_profile_pic'])) {
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}
$user_details = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$user_details->execute([$_SESSION['user_id']]);
$u = $user_details->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medical Matrix Hub - System Dashboard</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        /* 🎨 Dashboard Master Layout Customizations */
        body { font-size: 18px; }
        .master-dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #2c3e50;
            color: white;
            padding: 15px 25px;
            border-radius: 6px;
            margin-bottom: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        .header-identity-wrapper {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .header-circle-logo {
            width: 42px;
            height: 42px;
            object-fit: cover;
            border-radius: 50%;
            border: 2px solid rgba(255, 255, 255, 0.9);
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            background-color: #f1f2f6;
            flex-shrink: 0;
        }
        .header-identity-wrapper h2 {
            margin: 0;
            font-size: 1.45em;
            font-weight: 600;
            letter-spacing: 0.5px;
        }
        .header-identity-wrapper span.role-label {
            font-size: 0.85em;
            background: rgba(255, 255, 255, 0.2);
            padding: 3px 8px;
            border-radius: 20px;
            margin-left: 8px;
            text-transform: uppercase;
            font-weight: bold;
            vertical-align: middle;
        }
        .dashboard-nav-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #fff;
            padding: 10px 20px;
            border-radius: 6px;
            margin-bottom: 25px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.02);
            border: 1px solid #eef2f7;
        }
        .dashboard-nav-bar h1 {
            margin: 0;
            font-size: 1.3em;
            color: #34495e;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .nav-logout-action {
            background-color: #e74c3c;
            color: white;
            text-decoration: none;
            padding: 6px 14px;
            border-radius: 4px;
            font-size: 0.95em;
            font-weight: bold;
            transition: background 0.2s;
        }
        .nav-logout-action:hover {
            background-color: #c0392b;
        }

        /* Global Page Entrance Animation */
        .container {
            animation: pageEntrance 0.6s ease-out forwards;
        }
        @keyframes pageEntrance {
            from { opacity: 0; transform: translateY(15px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Profile Modal */
        .profile-modal { display: none; position: fixed; z-index: 2000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); align-items: center; justify-content: center; backdrop-filter: blur(4px); }
        .pm-content { background: white; padding: 40px; border-radius: 12px; width: 380px; text-align: center; position: relative; animation: pageEntrance 0.4s ease; box-shadow: 0 20px 40px rgba(0,0,0,0.2); color: #2c3e50; }
        .pm-close { position: absolute; top: 15px; right: 20px; font-size: 28px; cursor: pointer; color: #95a5a6; }
        .pm-avatar { width: 130px; height: 130px; border-radius: 50%; object-fit: cover; border: 5px solid #f8f9fa; margin-bottom: 20px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .pm-info { margin-bottom: 25px; }
        .pm-info h3 { margin: 0; color: #2c3e50; font-size: 1.6em; }
        .pm-info p { margin: 5px 0; color: #7f8c8d; text-transform: uppercase; font-size: 1em; font-weight: bold; letter-spacing: 1px; }
    </style>
</head>
<body>

    <div class="container" style="margin-top: 20px; opacity: 0;">
        
        <div class="master-dashboard-header">
            <div class="header-identity-wrapper">
                <img src="<?= $user_avatar ?>" alt="User Avatar" class="header-circle-logo" style="cursor: pointer;" onclick="toggleModal('profileModal', true)">
                <div style="white-space: nowrap; display: flex; align-items: baseline; gap: 8px;">
                    <div style="font-size: 0.9em; opacity: 0.8;"><?= get_time_greeting() ?>,</div>
                    <h2 style="margin: 0; display: inline-flex; align-items: center; gap: 8px;">
                        <?= htmlspecialchars($_SESSION['full_name']) ?>
                        <span class="role-label"><?= htmlspecialchars($current_role) ?></span>
                    </h2>
                </div>
            </div>
            <div style="text-align: right;">
                <div id="digital-clock" style="font-family: 'Cool Jazz', 'Samsung Sans', cursive; font-size: 1.3em; font-weight: 800; letter-spacing: 1px; white-space: nowrap; color: #ecf0f1; text-shadow: 0 2px 4px rgba(0,0,0,0.3);">00:00:00</div>
                <div style="font-size: 0.85em; opacity: 0.7; text-transform: uppercase;">Operational Portal Core</div>
            </div>
        </div>

        <div class="dashboard-nav-bar">
            <h1>
                <?php 
                    switch($current_role) {
                        case 'admin': echo "Administrative Provisioning Hub"; break;
                        case 'doctor': echo "Clinical Consultation Panel"; break;
                        case 'nurse': echo "Patient Care & Vitals Station"; break;
                        case 'receptionist': echo "Patient Registration & Triage"; break;
                        case 'pharmacist': echo "Pharmaceutical Dispensary Queue"; break;
                        case 'cashier': echo "Financial Ledger & Billing"; break;
                        case 'lab_tech': echo "Pathology Laboratory Deck"; break;
                        default: echo "Medical Workspace Hub";
                    }
                ?>
            </h1>
            <a href="chat.php" style="text-decoration: none; color: var(--primary); font-weight: bold; margin-left: auto; margin-right: 20px;">Staff Chat <span id="dash-msg-count"></span></a>
            <a href="dashboard.php?action=logout" class="nav-logout-action">Secure Logout</a>
        </div>

        <div class="workspace-viewport-content">
            <?php
            switch ($current_role) {
                case 'admin':
                    header("Location: admin_dashboard.php");
                    break;
                case 'doctor':
                    header("Location: doctor_dashboard.php");
                    break;
                case 'nurse':
                    header("Location: nurse_dashboard.php");
                    break;
                case 'receptionist':
                    header("Location: receptionist_dashboard.php");
                    break;
                case 'pharmacist':
                    header("Location: pharmacist_dashboard.php");
                    break;
                case 'cashier':
                    header("Location: cashier_dashboard.php");
                    break;
                case 'lab_tech':
                    header("Location: lab_dashboard.php");
                    break;
                default:
                    echo "<div class='error-alert-banner'>⚠️ Runtime Routing Exception: Role domain scope could not be classified.</div>";
                    break;
            }
            ?>
        </div>

    </div>

    <!-- Profile Interaction Modal -->
    <div id="profileModal" class="profile-modal">
        <div class="pm-content">
            <span class="pm-close" onclick="toggleModal('profileModal', false)">&times;</span>
            <img src="<?= $user_avatar ?>" class="pm-avatar">
            <div class="pm-info">
                <h3><?= htmlspecialchars($u['full_name']) ?></h3>
                <p><?= htmlspecialchars($u['role']) ?> • @<?= htmlspecialchars($u['username']) ?></p>
            </div>
            <div class="pm-upload">
                <form method="POST" enctype="multipart/form-data">
                    <label style="display:block; margin-bottom:10px; font-size: 0.85em; font-weight:bold; color:#7f8c8d;">UPDATE AVATAR</label>
                    <input type="file" name="new_profile_pic" accept="image/*" required style="margin-bottom: 15px; font-size: 0.8em;">
                    <button type="submit" class="btn-pro" style="width:100%; border:none;">Upload New Photo</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function toggleModal(id, show) {
            document.getElementById(id).style.display = show ? 'flex' : 'none';
        }
        
        function checkMessages() {
            fetch('ajax_unread_count.php').then(r => r.json()).then(data => {
                const span = document.getElementById('dash-msg-count');
                if (data.unread > 0) {
                    span.innerHTML = `<b style="background:#ef4444; color:white; padding:2px 7px; border-radius:10px; font-size:0.8em;">${data.unread}</b>`;
                } else {
                    span.innerHTML = '';
                }
            });
        }
        setInterval(checkMessages, 10000); checkMessages();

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