<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['patient_id'])) {
    header("Location: patient_login.php");
    exit();
}
require_once __DIR__ . '/config/auth.php'; // For handle_profile_pic_upload

$patient_id = $_SESSION['patient_id'];

try {
    // Fetch Patient Profile Data
    $p_stmt = $pdo->prepare("SELECT * FROM patients WHERE patient_id = ?");
    $p_stmt->execute([$patient_id]);
    $patient_data = $p_stmt->fetch();
    $current_avatar = "assets/images/" . (!empty($patient_data['profile_pic']) ? $patient_data['profile_pic'] : 'default_user.png');

    // Handle Profile Picture Update
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['new_profile_pic'])) {
        if (handle_profile_pic_upload($pdo, 'patient', $patient_id, $_FILES['new_profile_pic'])) {
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        }
    }

    // 1. Fetch Clinical Encounters (Prescriptions)
    $stmt = $pdo->prepare("SELECT p.date_issued, p.notes as diagnosis, m.medicine_name, pi.dosage 
                           FROM prescriptions p 
                           LEFT JOIN prescription_items pi ON p.prescription_id = pi.prescription_id 
                           LEFT JOIN medicines m ON pi.medicine_id = m.medicine_id 
                           WHERE p.patient_id = ? ORDER BY p.date_issued DESC");
    $stmt->execute([$patient_id]);
    $medical_history = $stmt->fetchAll();

    // 2. Fetch Lab Results
    $stmt = $pdo->prepare("SELECT lab_test_required, results, created_at FROM lab_requests WHERE patient_id = ? AND status = 'completed' ORDER BY created_at DESC");
    $stmt->execute([$patient_id]);
    $lab_results = $stmt->fetchAll();

    // 3. Fetch Billing
    $stmt = $pdo->prepare("SELECT diagnosis_fee, medicine_fee, discount_tzs, tax_tzs, total_amount_tzs, payment_status, bill_date FROM billing WHERE patient_id = ? ORDER BY bill_date DESC");
    $stmt->execute([$patient_id]);
    $bills = $stmt->fetchAll();

} catch (PDOException $e) {
    die("Portal Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Medical Portal - HMS</title>
    <link rel="icon" href="<?= $system_favicon ?>" sizes="any">
    <link rel="apple-touch-icon" href="<?= $system_favicon ?>">
    <link rel="stylesheet" href="assets/style.css">
    <style>
        body { font-size: 18px; }
        .portal-header { background: #0891b2; color: white; padding: 30px; border-radius: 8px; margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 4px 15px rgba(8, 145, 178, 0.3); }
        .section-title { font-size: 1.4em; font-weight: bold; color: #1e293b; margin: 30px 0 15px 0; display: flex; align-items: center; gap: 10px; }
        .status-paid { background: #dcfce7; color: #166534; padding: 4px 10px; border-radius: 12px; font-size: 0.9em; font-weight: bold; }
        .status-unpaid { background: #fee2e2; color: #991b1b; padding: 4px 10px; border-radius: 12px; font-size: 0.9em; font-weight: bold; }
        .main-content { margin-left: 0; padding: 40px; max-width: 1000px; margin: 0 auto; }

        /* Profile Modal */
        .profile-modal { display: none; position: fixed; z-index: 2000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); align-items: center; justify-content: center; backdrop-filter: blur(4px); }
        .pm-content { background: white; padding: 40px; border-radius: 12px; width: 380px; text-align: center; position: relative; color: #2c3e50; }
        .pm-avatar { width: 130px; height: 130px; border-radius: 50%; object-fit: cover; border: 5px solid #f8f9fa; margin-bottom: 20px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .pm-close { position: absolute; top: 15px; right: 20px; font-size: 28px; cursor: pointer; color: #95a5a6; }
    </style>
</head>
<body>
    <div class="main-content">
        <div class="portal-header">
            <div style="display: flex; align-items: center; gap: 20px;">
                <img src="<?= $current_avatar ?>" style="width: 60px; height: 60px; border-radius: 50%; object-fit: cover; cursor: pointer; border: 3px solid rgba(255,255,255,0.3);" onclick="document.getElementById('profileModal').style.display='flex'">
                <div style="white-space: nowrap;">
                    <h1 style="margin:0; white-space: nowrap;">Welcome, <?= htmlspecialchars($_SESSION['patient_name']) ?></h1>
                    <p style="margin: 5px 0 0 0; opacity: 0.8;">Patient ID: #<?= $patient_id ?> | <?= date("F j, Y") ?></p>
                </div>
            </div>
            <a href="index.php" style="color: white; font-weight: bold;">Logout</a>
        </div>

        <div class="card" style="--accent-glow: #0891b2; --accent-rgb: 8, 145, 178;">
            <div class="section-title">🩺 Clinical Records & Prescriptions</div>
            <table class="data-table">
                <thead>
                    <tr><th>Date</th><th>Diagnosis Summary</th><th>Medication</th><th>Dosage</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($medical_history)): ?><tr><td colspan="4" style="text-align:center;">No clinical records found.</td></tr><?php endif; ?>
                    <?php foreach($medical_history as $row): ?>
                    <tr>
                        <td><?= $row['date_issued'] ?></td>
                        <td><?= htmlspecialchars($row['diagnosis']) ?></td>
                        <td style="color: #2563eb; font-weight: bold;"><?= htmlspecialchars($row['medicine_name'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($row['dosage'] ?? 'N/A') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="section-title" style="margin-top: 40px;">🔬 Laboratory Investigations</div>
            <table class="data-table">
                <thead>
                    <tr><th>Date</th><th>Test Requested</th><th>Result Findings</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($lab_results)): ?><tr><td colspan="3" style="text-align:center;">No lab results available.</td></tr><?php endif; ?>
                    <?php foreach($lab_results as $row): ?>
                    <tr>
                        <td><?= $row['created_at'] ?></td>
                        <td><?= htmlspecialchars($row['lab_test_required']) ?></td>
                        <td style="color: #10b981; font-weight: 600;"><?= nl2br(htmlspecialchars($row['results'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="section-title" style="margin-top: 40px;">💵 Financial Statements</div>
            <table class="data-table">
                <thead>
                    <tr><th>Date</th><th>Fees</th><th>Tax/Disc</th><th>Total Amount</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($bills)): ?><tr><td colspan="3" style="text-align:center;">No billing history.</td></tr><?php endif; ?>
                    <?php foreach($bills as $row): ?>
                    <tr>
                        <td><?= $row['bill_date'] ?></td>
                        <td style="font-size: 0.9em; color: #64748b;">D: <?= number_format($row['diagnosis_fee']) ?><br>M: <?= number_format($row['medicine_fee']) ?></td>
                        <td style="font-size: 0.9em; color: #64748b;">T: <?= number_format($row['tax_tzs']) ?><br>D: -<?= number_format($row['discount_tzs']) ?></td>
                        <td style="font-weight: bold;"><?= number_format($row['total_amount_tzs']) ?> TZS</td>
                        <td>
                            <span class="<?= ($row['payment_status'] == 'Paid') ? 'status-paid' : 'status-unpaid' ?>">
                                <?= strtoupper($row['payment_status']) ?>
                            </span>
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
            <span class="pm-close" onclick="document.getElementById('profileModal').style.display='none'">&times;</span>
            <img src="<?= $current_avatar ?>" class="pm-avatar">
            <div style="margin-bottom:25px;">
                <h3 style="margin:0;"><?= htmlspecialchars($patient_data['full_name']) ?></h3>
                <p style="color:#7f8c8d; font-size:0.8em; font-weight:bold;">SECURE PATIENT PORTAL</p>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <label style="display:block; margin-bottom:5px; font-size: 0.85em; font-weight:bold; color:#7f8c8d; text-align: left;">Email Address</label>
                <input type="email" name="new_email" value="<?= htmlspecialchars($patient_data['email']) ?>" required style="width: 100%; margin-bottom: 10px; border: 1px solid #ddd; padding: 8px; border-radius: 4px;">
                <label style="display:block; margin-bottom:5px; font-size: 0.85em; font-weight:bold; color:#7f8c8d; text-align: left;">New Password (empty to keep)</label>
                <input type="password" name="new_password" placeholder="••••••••" style="width: 100%; margin-bottom: 10px; border: 1px solid #ddd; padding: 8px; border-radius: 4px;">
                <label style="display:block; margin-bottom:5px; font-size: 0.85em; font-weight:bold; color:#7f8c8d; text-align: left;">Profile Photo</label>
                <input type="file" name="new_profile_pic" accept="image/*" style="margin-bottom: 15px; font-size: 0.8em; width: 100%;">
                <button type="submit" name="update_personal_details" class="btn-pro" style="width:100%; border:none; padding:10px;">Save Profile Updates</button>
            </form>
        </div>
    </div>

    <script>
        function updateClock() {
            const now = new Date();
            const timeStr = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });
            const dateStr = now.toLocaleDateString([], { weekday: 'short', day: '2-digit', month: 'short', year: 'numeric' });
            document.getElementById('digital-clock').textContent = dateStr + ' | ' + timeStr;
        }
        setInterval(updateClock, 1000); updateClock();
    </script>
</body>
</html>