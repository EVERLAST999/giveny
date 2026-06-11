<?php
session_start();
require_once 'config/db.php';
require_once 'config/security.php';

// 1. Force Login
if (!isset($_SESSION['user_id'])) {
    header("Location: pharmacist_login.php");
    exit();
}

// 2. Authorization
$user_role = strtolower(trim($_SESSION['role'] ?? ''));
if ($user_role !== 'pharmacist' && $user_role !== 'admin') {
    die("Access Denied: You do not have permission to view this page.");
}

$orders = [];
$inventory = [];
$low_stock = [];
$error = '';

// --- Logic: Restock Medicine ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['restock_id'])) {
    try {
        $restock_id = intval($_POST['restock_id']);
        $add_qty = intval($_POST['add_qty'] ?? 0);
        if ($add_qty > 0) {
            $stmt_stock = $pdo->prepare("UPDATE medicines SET stock_quantity = stock_quantity + ? WHERE medicine_id = ?");
            $stmt_stock->execute([$add_qty, $restock_id]);
            header("Location: pharmacist_dashboard.php?msg=restocked");
            exit();
        }
    } catch (PDOException $e) {
        $error = "Restock Failed: " . $e->getMessage();
    }
}

try {
    $sql = "SELECT 
                p.full_name, 
                COALESCE(m.medicine_name, 'Unknown/Generic') as medicine_name, 
                COALESCE(pi.dosage, 'As directed') as dosage, 
                pre.prescription_id 
            FROM prescriptions pre
            JOIN patients p ON pre.patient_id = p.patient_id
            LEFT JOIN prescription_items pi ON pre.prescription_id = pi.prescription_id
            LEFT JOIN medicines m ON pi.medicine_id = m.medicine_id
            WHERE pre.status = 'Pending'";
    
    $stmt = $pdo->query($sql);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch Low Stock Medicines (threshold < 10)
    $low_stock_stmt = $pdo->query("SELECT medicine_name, stock_quantity FROM medicines WHERE stock_quantity < 10 ORDER BY stock_quantity ASC");
    $low_stock = $low_stock_stmt->fetchAll();

    // Fetch full inventory for the Stock Control table
    $inventory = $pdo->query("SELECT * FROM medicines ORDER BY medicine_name ASC")->fetchAll();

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
} catch (PDOException $e) {
    $error = "Database Error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Pharmaceutical Dispensary - HMS</title>
    <link rel="icon" href="<?= $system_favicon ?>" sizes="any">
    <link rel="apple-touch-icon" href="<?= $system_favicon ?>">
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .main-content { animation: slideUp 0.5s ease-out; }

        .sidebar { width: 60px; height: 100vh; background: #2c3e50; color: white; position: fixed; padding-top: 20px; transition: width 0.3s; overflow-x: hidden; z-index: 1000; }
        .sidebar:hover { width: 250px; }
        .sidebar h2 { font-size: 1.2em; padding: 10px 15px; white-space: nowrap; border-bottom: 2px solid #28a745; margin-bottom: 10px; }
        .sidebar a { display: block; padding: 15px 20px; color: white; text-decoration: none; border-bottom: 1px solid #34495e; white-space: nowrap; }
        .sidebar a.active { background: #10b981; border-left: 4px solid white; font-weight: bold; }
        .sidebar .link-text { display: none; }
        .sidebar:hover .link-text { display: inline; margin-left: 10px; }
        .sidebar .symbol { font-size: 1.2em; width: 25px; display: inline-block; text-align: center; }
        .main-content { margin-left: 60px; padding: 20px; transition: margin-left 0.3s; }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        /* Profile Modal */
        .profile-modal { display: none; position: fixed; z-index: 2000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); align-items: center; justify-content: center; backdrop-filter: blur(4px); }
        .pm-content { background: white; padding: 40px; border-radius: 12px; width: 380px; text-align: center; position: relative; animation: slideUp 0.4s ease; box-shadow: 0 20px 40px rgba(0,0,0,0.2); color: #2c3e50; }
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
        <?php if (isset($_GET['msg']) && $_GET['msg'] === 'restocked'): ?>
            <div class="card" style="margin-bottom: 25px; border-left: 5px solid var(--success); background: #f0fdf4; padding: 15px;">
                <p style="color: #166534; font-weight: bold; margin: 0;">✅ Inventory successfully replenished.</p>
            </div>
        <?php endif; ?>

        <?php if (!empty($low_stock)): ?>
            <div class="card" style="margin-bottom: 25px; border-left: 5px solid var(--danger); background: #fff5f5;">
                <h3 style="margin-top:0; color: var(--danger); font-size: 1em;">Inventory Depletion Alert</h3>
                <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                    <?php foreach ($low_stock as $item): ?>
                        <span style="background: #fee2e2; color: #991b1b; padding: 4px 10px; border-radius: 4px; font-size: 0.85em; font-weight: bold; border: 1px solid #fecaca;">
                            <?= htmlspecialchars($item['medicine_name']) ?>: Only <?= (int)$item['stock_quantity'] ?> left
                        </span>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="card" style="--accent-glow: #8e44ad; --accent-rgb: 142, 68, 173;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <div style="display:flex; align-items:center; gap:15px;">
                    <img src="<?= $current_avatar ?>" style="width:50px; height:50px; border-radius:50%; object-fit:cover; cursor:pointer; border:2px solid var(--primary); flex-shrink: 0;" onclick="toggleModal('profileModal', true)">
                    <h2 style="margin:0; color: var(--secondary);">Pharmaceutical Order Pipeline</h2>
                </div>
                <div id="digital-clock" style="font-family: 'Cool Jazz', 'Samsung Sans', cursive; font-size: 1.2em; font-weight: 800; color: var(--primary); white-space: nowrap;">00:00:00</div>
            </div>
            <p><span style="white-space: nowrap;"><?= get_time_greeting() ?>, <strong><?= htmlspecialchars($_SESSION['full_name'] ?? 'Pharmacist') ?></strong>.</span> Process pending prescriptions below.</p>

            <?php if (isset($error)): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

            <table class="data-table">
                <thead>
                    <tr>
                        <th>Patient Name</th>
                        <th>Prescribed Medicine</th>
                        <th>Dosage Instructions</th>
                        <th style="text-align: center;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr><td colspan="4" style="text-align:center; padding: 20px; color: #7f8c8d;">No unfulfilled prescriptions waiting in the pipeline.</td></tr>
                    <?php else: ?>
                        <?php foreach ($orders as $order): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($order['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($order['medicine_name']); ?></td>
                        <td style="font-style: italic; color: #555;"><?php echo htmlspecialchars($order['dosage']); ?></td>
                        <td style="text-align: center;">
                            <form action="process_dispense.php" method="POST">
                                <?php csrf_field(); ?>
                                <input type="hidden" name="id" value="<?php echo $order['prescription_id']; ?>">
                                <button type="submit" class="btn-pro">Disburse Meds →</button>
                            </form>
                        </td>
                    </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Inventory Management Section -->
        <div class="card" style="margin-top: 30px; border-top: 4px solid #8e44ad;">
            <h2 style="margin-top:0; color: var(--secondary);">Stock Control & Ledger</h2>
            <p>Manage medicine inventory levels and institutional drug availability.</p>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Medicine Name</th>
                        <th>Category</th>
                        <th>Current Stock</th>
                        <th>Unit Price</th>
                        <th style="text-align: center;">Stock Adjustment</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($inventory as $item): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($item['medicine_name']) ?></strong></td>
                        <td><?= htmlspecialchars($item['category']) ?></td>
                        <td><span style="font-weight: bold; color: <?= $item['stock_quantity'] < 10 ? '#ef4444' : '#27ae60' ?>;"><?= $item['stock_quantity'] ?> Units</span></td>
                        <td><?= number_format($item['unit_price_tzs']) ?> TZS</td>
                        <td style="text-align: center;">
                            <form method="POST" style="display: flex; gap: 5px; justify-content: center; margin: 0;">
                                <input type="hidden" name="restock_id" value="<?= $item['medicine_id'] ?>">
                                <input type="number" name="add_qty" value="50" min="1" style="width: 70px; padding: 5px; margin: 0;">
                                <button type="submit" class="btn-pro" style="padding: 5px 10px; font-size: 0.8em; background: #8e44ad;">Restock</button>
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
                    <button type="submit" class="btn-pro" style="width:100%;">Upload New Photo</button>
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