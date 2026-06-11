<?php
// C:\xampp\htdocs\hospital_management_system\hospital_management_system\admin_id_card_generator.php
require_once __DIR__ . '/config/config.php';
require_role(['admin']);

$selected_type = $_GET['entity_type'] ?? ($_POST['entity_type'] ?? 'staff');
$selected_id = $_GET['entity_id'] ?? ($_POST['entity_id'] ?? null);
$entity_data = null;
$qr_data = '';

// Fetch current user info for header (for components/header.php)
$stmt_me = $pdo->prepare("SELECT profile_pic, full_name, role, username FROM users WHERE user_id = ?");
$stmt_me->execute([$_SESSION['user_id']]);
$u = $stmt_me->fetch();

// Fetch all entities for the selectors
$staff_users = $pdo->query("SELECT user_id, full_name, role FROM users ORDER BY full_name ASC")->fetchAll();
$patients = $pdo->query("SELECT patient_id, full_name FROM patients ORDER BY full_name ASC")->fetchAll();

// Resolve data if an ID is provided
if ($selected_id) {
    if ($selected_type === 'staff') {
        $stmt = $pdo->prepare("SELECT user_id as id, full_name, role, profile_pic FROM users WHERE user_id = ?");
        $stmt->execute([$selected_id]);
        $entity_data = $stmt->fetch();
        if ($entity_data) {
            $qr_data = BASE_URL . "/verify_id_card.php?type=staff&id=" . $entity_data['id'];
        }
    } else {
        $stmt = $pdo->prepare("SELECT patient_id as id, full_name, 'Patient' as role, profile_pic FROM patients WHERE patient_id = ?");
        $stmt->execute([$selected_id]);
        $entity_data = $stmt->fetch();
        if ($entity_data) {
            $qr_data = BASE_URL . "/verify_id_card.php?type=patient&id=" . $entity_data['id'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>ID Card Generator - HMS Nexus</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .sidebar { width: 60px !important; height: 100vh; background: #2c3e50; color: white; position: fixed; padding-top: 20px; transition: width 0.3s; overflow-x: hidden; z-index: 1000; }
        .sidebar:hover { width: 250px !important; }
        .sidebar h2 { font-size: 1.2em; padding: 10px 15px; white-space: nowrap; border-bottom: 2px solid var(--primary); margin-bottom: 10px; }
        .sidebar a { display: block; padding: 15px 20px; color: white; text-decoration: none; border-bottom: 1px solid #34495e; white-space: nowrap; }
        .sidebar a.active { background: #10b981; border-left: 4px solid white; font-weight: bold; }
        .sidebar .link-text { display: none; }
        .sidebar:hover .link-text { display: inline !important; margin-left: 10px; }
        .sidebar .symbol { font-size: 1.2em; width: 25px; display: inline-block; text-align: center; }
        .main-content { margin-left: 60px !important; padding: 20px; transition: margin-left 0.3s; }

        .id-card-viewport {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 40px 0;
        }

        /* 🛡️ PVC ID Card Layout */
        .id-card {
            width: 350px;
            height: 220px;
            background: linear-gradient(135deg, #ffffff 0%, #f1f5f9 100%);
            border-radius: 12px;
            border: 1px solid #cbd5e1;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            position: relative;
            overflow: hidden;
            font-family: 'Segoe UI', sans-serif;
            color: #1e293b;
            display: flex;
            padding: 15px;
            box-sizing: border-box;
        }

        .card-accent {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 8px;
            background: var(--primary);
        }

        .card-left { flex: 0 0 100px; display: flex; flex-direction: column; align-items: center; }
        .card-right { flex: 1; padding-left: 15px; display: flex; flex-direction: column; }

        .id-photo {
            width: 90px;
            height: 110px;
            object-fit: cover;
            border-radius: 6px;
            border: 2px solid #fff;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-top: 10px;
        }

        .hospital-brand { font-size: 0.7em; font-weight: 800; color: var(--primary); text-transform: uppercase; margin-bottom: 10px; border-bottom: 1px solid #e2e8f0; padding-bottom: 5px; }
        .id-name { font-size: 1.1em; font-weight: bold; margin: 5px 0 2px 0; }
        .id-role { font-size: 0.8em; color: var(--success); font-weight: 700; text-transform: uppercase; letter-spacing: 1px; }
        .id-number { font-size: 0.75em; color: #64748b; margin-top: 5px; }
        
        .card-footer { margin-top: auto; display: flex; justify-content: space-between; align-items: flex-end; }
        .qr-code { width: 55px; height: 55px; }
        .issue-date { font-size: 0.6em; color: #94a3b8; }

        /* 🖨️ Print Settings */
        @media print {
            body * { visibility: hidden; }
            .id-card, .id-card * { visibility: visible; }
            .id-card { 
                position: absolute; 
                left: 0; top: 0; 
                box-shadow: none; 
                border: 1px solid #000;
                width: 85.6mm; height: 53.98mm; /* Standard Credit Card Size */
            }
            .sidebar, .dashboard-header, .btn-pro, form { display: none !important; }
        }
    </style>
</head>
<body>
    <?php include 'components/sidebar.php'; ?>

    <div class="main-content">
        <?php 
            $header_title = "Identification Provisioning";
            include 'components/header.php'; 
        ?>

        <div class="card">
            <h2>Generate Identification Card</h2>
            <p style="color: #64748b;">Select a staff member or patient to initialize the card generation sequence.</p>

            <form method="GET" style="display: flex; gap: 15px; margin-top: 20px;">
                <div style="flex: 1;">
                    <label>Entity Type</label>
                    <select name="entity_type" onchange="this.form.submit()">
                        <option value="staff" <?= $selected_type === 'staff' ? 'selected' : '' ?>>Staff Personnel</option>
                        <option value="patient" <?= $selected_type === 'patient' ? 'selected' : '' ?>>Registered Patient</option>
                    </select>
                </div>

                <div style="flex: 2;">
                    <label>Select Identity</label>
                    <select name="entity_id" onchange="this.form.submit()">
                        <option value="">-- Choose Name --</option>
                        <?php if ($selected_type === 'staff'): ?>
                            <?php foreach ($staff_users as $s): ?>
                                <option value="<?= $s['user_id'] ?>" <?= $selected_id == $s['user_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($s['full_name']) ?> (<?= ucfirst($s['role']) ?>)
                                </option>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <?php foreach ($patients as $p): ?>
                                <option value="<?= $p['patient_id'] ?>" <?= $selected_id == $p['patient_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($p['full_name']) ?> (ID: #<?= $p['patient_id'] ?>)
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
            </form>

            <?php if ($entity_data): ?>
                <div class="id-card-viewport">
                    <div class="id-card">
                        <div class="card-accent" style="background: <?= $selected_type === 'staff' ? 'var(--primary)' : 'var(--warning)' ?>;"></div>
                        <div class="card-left">
                            <img src="assets/images/<?= !empty($entity_data['profile_pic']) ? $entity_data['profile_pic'] : 'default_user.png' ?>" class="id-photo">
                        </div>
                        <div class="card-right">
                            <div class="hospital-brand">Group Number 8 Hospital</div>
                            <div class="id-name"><?= htmlspecialchars($entity_data['full_name']) ?></div>
                            <div class="id-role"><?= htmlspecialchars(strtoupper($entity_data['role'])) ?></div>
                            <div class="id-number">REF NO: <?= str_pad($entity_data['id'], 6, '0', STR_PAD_LEFT) ?></div>
                            
                            <div class="card-footer">
                                <div class="issue-date">
                                    EXPIRES: <?= date('m/Y', strtotime('+2 years')) ?><br>
                                    ISSUED: <?= date('d/m/Y') ?>
                                </div>
                                <img src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=<?= urlencode($qr_data) ?>" class="qr-code">
                            </div>
                        </div>
                    </div>

                    <div style="margin-top: 30px; display: flex; gap: 10px;">
                        <button onclick="window.print()" class="btn-pro" style="background: var(--secondary);">🖨️ Print Card</button>
                        <a href="admin_dashboard.php" class="btn-pro btn-blue">Back to Directory</a>
                    </div>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 60px; color: #94a3b8; font-style: italic;">
                    No identity selected. Use the dropdowns above or the "Generate ID" link in the directory to begin.
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function updateClock() {
            const now = new Date();
            const clock = document.getElementById('digital-clock');
            if (clock) {
                clock.textContent = now.toLocaleDateString([], { weekday: 'short', day: '2-digit', month: 'short', year: 'numeric' }) + 
                                    ' | ' + now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });
            }
        }
        setInterval(updateClock, 1000);
        updateClock();
    </script>
</body>
</html>