<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$my_id = $_SESSION['user_id'];
$target_id = $_GET['user'] ?? null;

// Fetch current user data (including full details for the modal)
$stmt_me = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt_me->execute([$my_id]);
$u = $stmt_me->fetch();
$user_avatar = "assets/images/" . (!empty($u['profile_pic']) ? $u['profile_pic'] : 'default_user.png');

// Fetch all system users with their last message and timestamp for the sidebar
$users_stmt = $pdo->prepare("
    SELECT 
        u.user_id, 
        u.full_name, 
        u.role, 
        u.profile_pic,
        (SELECT message FROM messages 
         WHERE (sender_id = u.user_id AND receiver_id = ?) 
            OR (sender_id = ? AND receiver_id = u.user_id) 
         ORDER BY created_at DESC LIMIT 1) as last_msg,
        (SELECT created_at FROM messages 
         WHERE (sender_id = u.user_id AND receiver_id = ?) 
            OR (sender_id = ? AND receiver_id = u.user_id) 
         ORDER BY created_at DESC LIMIT 1) as last_time
    FROM users u 
    WHERE u.user_id != ? 
    ORDER BY last_time DESC, u.full_name ASC
");
$users_stmt->execute([$my_id, $my_id, $my_id, $my_id, $my_id]);
$all_users = $users_stmt->fetchAll();

// Mark messages as read when conversation is opened (Moved up to ensure UI accuracy)
if ($target_id) {
    $pdo->prepare("UPDATE messages SET is_read = 1 WHERE receiver_id = ? AND sender_id = ? AND is_read = 0")->execute([$my_id, $target_id]);
}

// Get unread counts per user for the list
$unread_stmt = $pdo->prepare("SELECT sender_id, COUNT(*) as count FROM messages WHERE receiver_id = ? AND is_read = 0 GROUP BY sender_id");
$unread_stmt->execute([$my_id]);
$unread_per_user = $unread_stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Handle Message Sending
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['message']) && $target_id) {
    $ins = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
    $ins->execute([$my_id, $target_id, $_POST['message']]);
    header("Location: chat.php?user=" . $target_id);
    exit();
}

// Handle Profile Picture Update (using the new centralized function)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['new_profile_pic']) && isset($_POST['update_profile_pic'])) {
    if (handle_profile_pic_upload($pdo, 'user', $my_id, $_FILES['new_profile_pic'])) {
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}

// Fetch Message History
$messages = [];
if ($target_id) {
    $msg_stmt = $pdo->prepare("SELECT * FROM messages WHERE 
        (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?) 
        ORDER BY created_at ASC");
    $msg_stmt->execute([$my_id, $target_id, $target_id, $my_id]);
    $messages = $msg_stmt->fetchAll();
}

// Resolve Dynamic Dashboard Link based on Role
$role = strtolower($_SESSION['role'] ?? '');
$dash_link = 'dashboard.php'; $dash_text = 'Dashboard'; $dash_symbol = '&#8862;';
if ($role === 'admin') { $dash_link = 'admin_dashboard.php'; $dash_text = 'Admin Dashboard'; $dash_symbol = '&#8862;'; }
elseif ($role === 'doctor') { $dash_link = 'doctor_dashboard.php'; $dash_text = 'Patient Registry'; $dash_symbol = '&#10066;'; }
elseif ($role === 'receptionist') { $dash_link = 'receptionist_dashboard.php'; $dash_text = 'View All Patients'; $dash_symbol = '&#10066;'; }
elseif ($role === 'pharmacist') { $dash_link = 'pharmacist_dashboard.php'; $dash_text = 'Dispensary Queue'; $dash_symbol = '&#9876;'; }
elseif ($role === 'cashier') { $dash_link = 'cashier_dashboard.php'; $dash_text = 'Pending Payments'; $dash_symbol = '&#36;'; }
elseif ($role === 'lab_tech') { $dash_link = 'lab_dashboard.php'; $dash_text = 'Active Test Queue'; $dash_symbol = '&#9883;'; }

$sidebar_title = ($role === 'admin') ? 'HMS Admin' : 'HMS Portal';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>HMS WhatsApp Hub</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        :root {
            --wa-teal: #075e54;
            --wa-green: #128c7e;
            --wa-light-green: #dcf8c6;
            --wa-bg: #e5ddd5;
            --wa-chat-bg: #f0f2f5;
        }
        .chat-container { display: flex; height: 85vh; background: #fff; border-radius: 0; overflow: hidden; box-shadow: 0 1px 1px 0 rgba(0,0,0,.06),0 2px 5px 0 rgba(0,0,0,.2); margin-top: 10px; }
        .chat-container { display: flex; height: 80vh; background: #fff; border-radius: 0; overflow: hidden; box-shadow: 0 1px 1px 0 rgba(0,0,0,.06),0 2px 5px 0 rgba(0,0,0,.2); margin-top: 10px; }
        
        /* Sidebar Styling */
        .user-list { width: 30%; border-right: 1px solid #e9edef; overflow-y: auto; background: #fff; }
        .sidebar-header { background: #f0f2f5; padding: 10px 16px; display: flex; align-items: center; gap: 15px; border-bottom: 1px solid #e9edef; }
        .user-item { padding: 12px 16px; cursor: pointer; transition: 0.2s; display: flex; align-items: center; gap: 15px; text-decoration: none; color: inherit; border-bottom: 1px solid #f0f2f5; }
        .user-item:hover { background: #f5f6f6; }
        .user-item.active { background: #ebebeb; }
        .user-item img { width: 49px; height: 49px; border-radius: 50%; object-fit: cover; }
        .user-meta { flex: 1; overflow: hidden; }
        .user-name-row { display: flex; justify-content: space-between; align-items: center; }
        .last-msg-preview { font-size: 0.85em; color: #667781; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        
        /* Chat Window Styling */
        .chat-window { flex: 1; display: flex; flex-direction: column; background-color: var(--wa-bg); background-image: url('https://user-images.githubusercontent.com/15075759/28719144-86dc0f70-73b1-11e7-911d-60d70fcded21.png'); background-repeat: repeat; }
        .chat-header { padding: 10px 16px; background: #f0f2f5; border-bottom: 1px solid #e9edef; display: flex; align-items: center; gap: 15px; height: 59px; box-sizing: border-box; }
        .messages-area { flex: 1; padding: 20px 7%; overflow-y: auto; display: flex; flex-direction: column; gap: 4px; }
        
        /* Bubble Styling */
        .msg { position: relative; max-width: 65%; padding: 6px 7px 8px 9px; font-size: 0.9em; box-shadow: 0 1px 0.5px rgba(0,0,0,0.13); margin-bottom: 4px; border-radius: 7.5px; line-height: 1.5; }
        .msg-sent { align-self: flex-end; background: var(--wa-light-green); border-top-right-radius: 0; }
        .msg-received { align-self: flex-start; background: #fff; border-top-left-radius: 0; }
        
        .msg-footer { display: flex; justify-content: flex-end; align-items: center; gap: 4px; margin-top: -4px; margin-left: 10px; }
        .msg-time { font-size: 0.65em; color: #667781; text-transform: uppercase; }
        .wa-check { font-size: 1.1em; color: #8696a0; line-height: 1; }
        .wa-check.read { color: #53bdeb; }
        
        /* Input Area */
        .chat-input { padding: 10px 16px; background: #f0f2f5; display: flex; align-items: center; gap: 10px; }
        .chat-input input { flex: 1; border-radius: 8px; padding: 9px 12px; border: none; outline: none; font-size: 15px; }
        .btn-send { background: none; border: none; font-size: 24px; cursor: pointer; color: #54656f; }
        
        .badge-count { background: #25d366; color: white; border-radius: 12px; min-width: 20px; height: 20px; padding: 0 6px; font-size: 0.7em; font-weight: bold; display: flex; align-items: center; justify-content: center; }

        .sidebar { width: 60px; height: 100vh; background: #2c3e50; color: white; position: fixed; padding-top: 20px; transition: width 0.3s; overflow-x: hidden; z-index: 1000; }
        .sidebar:hover { width: 250px; }
        .sidebar h2 { font-size: 1.2em; padding: 10px 15px; white-space: nowrap; border-bottom: 2px solid #28a745; margin-bottom: 10px; }
        .sidebar a { display: block; padding: 15px 20px; color: white; text-decoration: none; border-bottom: 1px solid #34495e; white-space: nowrap; }
        .sidebar a.active { background: #10b981; border-left: 4px solid white; font-weight: bold; }
        .sidebar .link-text { display: none; }
        .sidebar:hover .link-text { display: inline; margin-left: 10px; }
        .sidebar .symbol { font-size: 1.2em; width: 25px; display: inline-block; text-align: center; }
        .main-content { margin-left: 60px; padding: 20px; transition: margin-left 0.3s; width: calc(100% - 60px); }

        /* Profile Modal Styles */
        .profile-modal { display: none; position: fixed; z-index: 2000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); align-items: center; justify-content: center; backdrop-filter: blur(4px); }
        .pm-content { background: white; padding: 40px; border-radius: 12px; width: 380px; text-align: center; position: relative; animation: slideUp 0.4s ease; box-shadow: 0 20px 40px rgba(0,0,0,0.2); color: #2c3e50; }
        .pm-close { position: absolute; top: 15px; right: 20px; font-size: 28px; cursor: pointer; color: #95a5a6; }
        .pm-avatar { width: 130px; height: 130px; border-radius: 50%; object-fit: cover; border: 5px solid #f8f9fa; margin-bottom: 20px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .pm-info { margin-bottom: 25px; }
        .pm-info h3 { margin: 0; color: #2c3e50; font-size: 1.4em; }
        .pm-info p { margin: 5px 0; color: #7f8c8d; text-transform: uppercase; font-size: 0.8em; font-weight: bold; letter-spacing: 1px; }
        @keyframes slideUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body>
    <?php include 'components/sidebar.php'; ?>

    <div class="main-content">
        <div class="dashboard-header" style="display: flex; justify-content: space-between; align-items: center; background: #fff; padding: 15px 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-bottom: 25px; border: 1px solid var(--accent-glow);">
            <div style="display: flex; align-items: center; gap: 15px;">
                <img src="<?= $user_avatar ?>" alt="Profile" style="width: 45px; height: 45px; border-radius: 50%; border: 2px solid var(--primary); object-fit: cover; cursor: pointer; flex-shrink: 0;" onclick="toggleModal('profileModal', true)">
                <div style="white-space: nowrap; display: flex; align-items: baseline; gap: 5px;">
                    <div style="font-size: 0.8em; color: #7f8c8d;"><?= get_time_greeting() ?>,</div>
                    <div style="font-weight: bold; color: #2c3e50;"><?= htmlspecialchars($u['full_name']) ?></div>
                </div>
            </div>
            <div style="text-align: right;">
                <div id="digital-clock" style="font-family: 'Cool Jazz', 'Samsung Sans', cursive; font-size: 1.1em; font-weight: bold; color: var(--primary); white-space: nowrap;">00:00:00</div>
                <div style="font-size: 0.7em; color: #7f8c8d; text-transform: uppercase; letter-spacing: 1px;">Secure Communication Hub</div>
            </div>
        </div>

        <div class="chat-container">
            <div class="user-list">
                <div class="sidebar-header">
                    <img src="<?= $user_avatar ?>" style="width: 40px; height: 40px; border-radius: 50%; cursor: pointer;" onclick="toggleModal('profileModal', true)">
                    <b style="font-size: 0.9em;">Internal Staff Chats</b>
                </div>
                <?php foreach ($all_users as $user): ?>
                    <a href="?user=<?= $user['user_id'] ?>" class="user-item <?= ($target_id == $user['user_id']) ? 'active' : '' ?>">
                        <img src="assets/images/<?= !empty($user['profile_pic']) ? $user['profile_pic'] : 'default_user.png' ?>">
                        <div class="user-meta">
                            <div class="user-name-row">
                                <span style="font-weight: 500; font-size: 1.05em;"><?= htmlspecialchars($user['full_name']) ?></span>
                                <span style="font-size: 0.7em; color: #667781;"><?= $user['last_time'] ? date('H:i', strtotime($user['last_time'])) : '' ?></span>
                            </div>
                            <div class="user-name-row" style="margin-top: 2px;">
                                <span class="last-msg-preview"><?= htmlspecialchars($user['last_msg'] ?? 'Tap to chat...') ?></span>
                                <?php if (isset($unread_per_user[$user['user_id']])): ?>
                                    <span class="badge-count"><?= $unread_per_user[$user['user_id']] ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="chat-window">
                <?php if ($target_id): 
                    $target_user = null;
                    foreach($all_users as $colleague) if($colleague['user_id'] == $target_id) $target_user = $colleague;
                ?>
                    <div class="chat-header">
                        <img src="assets/images/<?= !empty($target_user['profile_pic']) ? $target_user['profile_pic'] : 'default_user.png' ?>" style="width: 40px; height: 40px; border-radius: 50%; cursor: pointer;" onclick="toggleModal('colleagueModal', true)">
                        <div>
                            <div style="font-weight: 500;"><?= htmlspecialchars($target_user['full_name'] ?? 'Staff Member') ?></div>
                            <div style="font-size: 0.7em; color: #667781;">online</div>
                        </div>
                    </div>
                    <div class="messages-area" id="msgBox">
                        <?php foreach ($messages as $m): ?>
                            <div class="msg <?= ($m['sender_id'] == $my_id) ? 'msg-sent' : 'msg-received' ?>">
                                <div class="msg-text"><?= htmlspecialchars($m['message']) ?></div>
                                <div class="msg-footer">
                                    <span class="msg-time"><?= date('h:i A', strtotime($m['created_at'])) ?></span>
                                    <?php if($m['sender_id'] == $my_id): ?>
                                        <?php if($m['is_read'] == 1): ?>
                                            <span class="wa-check read">✓✓</span>
                                        <?php else: ?>
                                            <span class="wa-check">✓</span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <form class="chat-input" method="POST">
                        <input type="text" name="message" placeholder="Type a message" autocomplete="off" required>
                        <button type="submit" class="btn-send">➤</button>
                    </form>
                <?php else: ?>
                    <div style="flex:1; display:flex; flex-direction:column; align-items:center; justify-content:center; color: #667781; background: #f8f9fa;">
                        <img src="https://whatsapp-clone-react-js.netlify.app/static/media/intro-connection-light.569a0ad3.jpg" style="width: 300px; margin-bottom: 20px; opacity: 0.7;">
                        <h2 style="font-weight: 300;">HMS Command Center</h2>
                        <p style="font-size: 0.9em;">Send and receive clinical messages within Central Command.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Personal Profile Modal -->
    <div id="profileModal" class="profile-modal">
        <div class="pm-content">
            <span class="pm-close" onclick="toggleModal('profileModal', false)">&times;</span>
            <img src="<?= $user_avatar ?>" class="pm-avatar">
            <div class="pm-info">
                <h3><?= htmlspecialchars($u['full_name']) ?></h3>
                <p><?= htmlspecialchars($u['role']) ?> • @<?= htmlspecialchars($u['username']) ?></p>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <label style="display:block; margin-bottom:10px; font-size: 0.85em; font-weight:bold; color:#7f8c8d;">UPDATE AVATAR</label>
                <input type="file" name="new_profile_pic" accept="image/*" required style="margin-bottom: 15px; font-size: 0.8em; width: 100%;">
                <button type="submit" name="update_profile_pic" class="btn-pro" style="width:100%; border:none;">Upload Photo</button>
            </form>
        </div>
    </div>

    <!-- Colleague Details Modal -->
    <div id="colleagueModal" class="profile-modal">
        <div class="pm-content">
            <span class="pm-close" onclick="toggleModal('colleagueModal', false)">&times;</span>
            <?php if ($target_user): ?>
                <img src="assets/images/<?= !empty($target_user['profile_pic']) ? $target_user['profile_pic'] : 'default_user.png' ?>" class="pm-avatar">
                <div class="pm-info">
                    <h3><?= htmlspecialchars($target_user['full_name']) ?></h3>
                    <p><?= htmlspecialchars($target_user['role']) ?></p>
                </div>
                <p style="font-size: 0.85em; color: #667781;">Secure Central Command Professional Profile</p>
            <?php endif; ?>
        </div>
    </div>

    <script>
        const msgBox = document.getElementById('msgBox');
        if(msgBox) msgBox.scrollTop = msgBox.scrollHeight;

        function toggleModal(id, show) {
            const modal = document.getElementById(id);
            if (modal) modal.style.display = show ? 'flex' : 'none';
        }

        function updateClock() {
            const clock = document.getElementById('digital-clock');
            if (clock) clock.textContent = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });
        }
        setInterval(updateClock, 1000); updateClock();

        // Global Unread Checker
        function checkGlobalUnread() {
            fetch('ajax_unread_count.php')
                .then(response => response.json())
                .then(data => {
                    const badge = document.getElementById('sidebar-msg-badge');
                    if (data.unread > 0) {
                        badge.innerHTML = `<span style="background:#ef4444; color:white; border-radius:50%; padding:1px 6px; font-size:0.8em; margin-left:5px;">${data.unread}</span>`;
                    } else {
                        badge.innerHTML = '';
                    }
                });
        }
        setInterval(checkGlobalUnread, 10000); checkGlobalUnread();
    </script>
</body>
</html>