<?php
// C:\xampp\htdocs\hospital_management_system\patient_chart.php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/mail_handler.php';
require_role(['doctor']);
require_once __DIR__ . '/config/auth.php';

$patient_id = isset($_GET['id']) ? (int)$_GET['id'] : null;

if (!$patient_id) {
    die("Error: No Patient ID selected. <a href='doctor_dashboard.php'>Go back</a>");
}

// Resolve the latest vitals recorded by the nurse for this patient's current visit
$vitals_stmt = $pdo->prepare("SELECT * FROM clinical_encounters WHERE patient_id = ? AND DATE(encounter_date) = CURDATE() ORDER BY encounter_id DESC LIMIT 1");
$vitals_stmt->execute([$patient_id]);
$vitals = $vitals_stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF Validation
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        die("Security Validation Failed: Potential CSRF attack detected.");
    }

    // Resolve the actual doctor_id linked to this user session to satisfy foreign key constraints
    $doc_lookup = $pdo->prepare("SELECT doctor_id FROM doctors WHERE user_id = ?");
    $doc_lookup->execute([$_SESSION['user_id']]);
    $doc_data = $doc_lookup->fetch();
    $doctor_id = $doc_data['doctor_id'] ?? null;

    // Safety Check: Ensure the user is actually registered in the 'doctors' table
    if (!$doctor_id) {
        die("Critical Error: Your user account is not registered in the 'doctors' registry. Please contact the administrator to link your account to a medical practitioner profile.");
    }

    // Sanitize and check inputs using null coalescing to prevent undefined key warnings
    $diagnosis   = $_POST['diagnosis'] ?? '';
    $lab_test    = $_POST['lab_test'] ?? '';
    $medicine_id = $_POST['medicine_id'] ?? '';
    $dosage      = $_POST['dosage'] ?? '';
    $quantity    = $_POST['quantity'] ?? 1;

    // 1. Log Laboratory Investigation Request (Only if a test is actually requested)
    if (!empty($lab_test)) {
        $stmt = $pdo->prepare("INSERT INTO lab_requests (patient_id, doctor_id, diagnosis, lab_test_required, status) VALUES (?, ?, ?, ?, 'pending')");
        $stmt->execute([$patient_id, $doctor_id, $diagnosis, $lab_test]);
    }

    // 2. Log Prescription and Medication Items
    if (!empty($medicine_id)) {
        // Create the main prescription header
        $p_stmt = $pdo->prepare("INSERT INTO prescriptions (doctor_id, patient_id, date_issued, status, notes) VALUES (?, ?, CURDATE(), 'Pending', ?)");
        $p_stmt->execute([$doctor_id, $patient_id, $diagnosis]);
        $prescription_id = $pdo->lastInsertId();

        // Link the medicine to the prescription
        $item_stmt = $pdo->prepare("INSERT INTO prescription_items (prescription_id, medicine_id, quantity, dosage) VALUES (?, ?, ?, ?)");
        $item_stmt->execute([$prescription_id, $medicine_id, $quantity, $dosage]);

        // 3. Notify Patient via Email (Triggered Logic)
        $email_stmt = $pdo->prepare("SELECT email FROM patients WHERE patient_id = ?");
        $email_stmt->execute([$patient_id]);
        $patient = $email_stmt->fetch();

        if ($patient && !empty($patient['email'])) {
            $subject = "HMS Notification: Prescription and Billing Ready";
            $body = "Dr. " . $_SESSION['full_name'] . " has finalized your treatment. Your prescription is ready at the pharmacy and your bill has been generated for the cashier.";
            send_and_log_mail($pdo, $patient['email'], $subject, $body, $patient_id);
        }
        
        // Mark appointment as completed
        $fin_stmt = $pdo->prepare("UPDATE appointments SET status = 'Completed' WHERE patient_id = ? AND appointment_date = CURDATE()");
        $fin_stmt->execute([$patient_id]);
        
        // Archive the lab request so it doesn't show in analysis results anymore
        $arch_stmt = $pdo->prepare("UPDATE lab_requests SET status = 'archived' WHERE patient_id = ? AND status = 'completed'");
        $arch_stmt->execute([$patient_id]);
    }

    header("Location: doctor_dashboard.php?msg=submitted");
    exit();
}

// Fetch previous lab results for this specific patient
$history_stmt = $pdo->prepare("SELECT * FROM lab_requests WHERE patient_id = ? AND status = 'completed' ORDER BY created_at DESC");
$history_stmt->execute([$patient_id]);
$history_results = $history_stmt->fetchAll();

// Fetch available medicines for the prescription dropdown
$meds_list = $pdo->query("SELECT medicine_id, medicine_name, stock_quantity FROM medicines WHERE stock_quantity > 0")->fetchAll();

// Fetch doctor info for the header
$stmt_me = $pdo->prepare("SELECT profile_pic FROM users WHERE user_id = ?");
$stmt_me->execute([$_SESSION['user_id']]);
$me = $stmt_me->fetch();
$current_avatar = "assets/images/" . (!empty($me['profile_pic']) ? $me['profile_pic'] : 'default_user.png');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Clinical Patient Chart - HMS</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .sidebar { width: 60px; height: 100vh; background: #2c3e50; color: white; position: fixed; padding-top: 20px; transition: width 0.3s; overflow-x: hidden; z-index: 1000; }
        .sidebar:hover { width: 250px; }
        .sidebar h2 { font-size: 1.2em; padding: 10px 15px; white-space: nowrap; border-bottom: 2px solid var(--primary); margin-bottom: 10px; }
        .sidebar a { display: block; padding: 15px 20px; color: white; text-decoration: none; border-bottom: 1px solid #34495e; white-space: nowrap; }
        .sidebar a.active { background: #10b981; border-left: 4px solid white; font-weight: bold; }
        .sidebar .link-text { display: none; }
        .sidebar:hover .link-text { display: inline; margin-left: 10px; }
        .sidebar .symbol { font-size: 1.2em; width: 25px; display: inline-block; text-align: center; }
        .main-content { margin-left: 60px; padding: 20px; transition: margin-left 0.3s; width: calc(100% - 60px); }

        textarea {
            width: 100%;
            height: 150px;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            margin-bottom: 20px;
            font-family: inherit;
            resize: vertical;
            box-sizing: border-box;
        }
        #medicine-search {
            box-sizing: border-box;
        }
        input[type="text"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            margin-bottom: 20px;
            box-sizing: border-box;
        }
        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--secondary);
        }
        .form-section {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px dashed #eee;
        }
        .main-content { animation: chartEntrance 0.7s ease-out; }
        @keyframes chartEntrance {
            from { opacity: 0; filter: blur(5px); transform: scale(0.98); }
            to { opacity: 1; filter: blur(0); transform: scale(1); }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2><span class="symbol">&#9733;</span><span class="link-text">HMS Clinical</span></h2>
        <a href="doctor_dashboard.php"><span class="symbol">&#10066;</span><span class="link-text">Patient Registry</span></a>
        <a href="clinical_view.php"><span class="symbol">&#10010;</span><span class="link-text">Clinical View</span></a>
        <a href="chat.php"><span class="symbol">&#9993;</span><span class="link-text">Staff Chat</span></a>
        <a href="logout.php" style="color: #ff6b6b; margin-top: 40px;"><span class="symbol">&#10150;</span><span class="link-text">Logout</span></a>
    </div>

    <div class="main-content">
        <div class="dashboard-header" style="display: flex; justify-content: space-between; align-items: center; background: #fff; padding: 15px 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-bottom: 25px;">
            <div style="display: flex; align-items: center; gap: 15px;">
                <img src="<?= $current_avatar ?>" alt="Profile" style="width: 45px; height: 45px; border-radius: 50%; border: 2px solid var(--primary); object-fit: cover; flex-shrink: 0;">
                <div style="white-space: nowrap; display: flex; align-items: baseline; gap: 5px;">
                    <div style="font-size: 0.8em; color: #7f8c8d;"><?= get_time_greeting() ?>,</div>
                    <div style="font-weight: bold; color: #2c3e50;">Dr. <?= htmlspecialchars($_SESSION['full_name']) ?></div>
                </div>
            </div>
            <div style="display: flex; align-items: center; gap: 20px;">
                <div id="digital-clock" style="font-family: 'Cool Jazz', 'Samsung Sans', cursive; font-size: 1.1em; font-weight: bold; color: var(--primary); white-space: nowrap;">00:00:00</div>
                <div style="background: #f8fafc; padding: 5px 12px; border-radius: 6px; border: 1px solid #e2e8f0; display: flex; align-items: center; gap: 8px;">
                    <span id="db-status-dot" style="width: 8px; height: 8px; background: #22c55e; border-radius: 50%; display: inline-block; animation: blink 2s infinite;"></span>
                    <span id="db-status-text" style="font-size: 0.7em; font-weight: bold; color: #166534; text-transform: uppercase;">Central Command Secure</span>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="chart-header">
                <div>
                    <h2 style="margin:0; color: var(--secondary);">Clinical Patient Chart</h2>
                </div>
                <span style="background: var(--primary); color: white; padding: 5px 15px; border-radius: 20px; font-weight: bold; font-size: 0.8em;">PATIENT ID: #<?= htmlspecialchars($patient_id) ?></span>
            </div>
            
            <hr style="border: 0; border-top: 1px solid #eee; margin: 20px 0;">

            <!-- Triage Vitals Data Feed -->
            <?php if ($vitals): ?>
                <div style="display: flex; gap: 20px; background: #f0f7ff; padding: 15px; border-radius: 8px; border: 1px solid #cfe2ff; margin-bottom: 25px;">
                    <div style="flex: 1; text-align: center; border-right: 1px solid #cfe2ff;">
                        <small style="color: #6c757d; font-weight: bold; text-transform: uppercase;">Blood Pressure</small><br><strong><?= $vitals['blood_pressure'] ?></strong> <small>mmHg</small>
                    </div>
                    <div style="flex: 1; text-align: center; border-right: 1px solid #cfe2ff;">
                        <small style="color: #6c757d; font-weight: bold; text-transform: uppercase;">Temperature</small><br><strong><?= $vitals['temperature_celsius'] ?></strong> <small>°C</small>
                    </div>
                    <div style="flex: 1; text-align: center; border-right: 1px solid #cfe2ff;">
                        <small style="color: #6c757d; font-weight: bold; text-transform: uppercase;">Pulse Rate</small><br><strong><?= $vitals['pulse_rate'] ?></strong> <small>BPM</small>
                    </div>
                    <div style="flex: 1; text-align: center;">
                        <small style="color: #6c757d; font-weight: bold; text-transform: uppercase;">Weight</small><br><strong><?= $vitals['weight_kg'] ?></strong> <small>kg</small>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Display Laboratory History if it exists -->
            <?php if (!empty($history_results)): ?>
                <div style="background: #f8fafc; padding: 25px; border-radius: 8px; margin-bottom: 30px; border: 1px solid #e2e8f0;">
                    <h3 style="margin-top:0; color: var(--secondary); font-size: 1.1em; display: flex; align-items: center; gap: 8px;">
                        Historical Diagnostic Records
                    </h3>
                    <table class="data-table" style="margin-top:15px; background: white; border-radius: 6px; overflow: hidden; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                        <thead>
                            <tr>
                                <th>Test Performed</th>
                                <th>Results / Findings</th>
                                <th>Date Completed</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($history_results as $row): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['lab_test_required']) ?></td>
                                <td style="color: #27ae60; font-weight: bold;"><?= nl2br(htmlspecialchars($row['results'])) ?></td>
                                <td style="font-size: 0.85em; color: #7f8c8d;"><?= $row['created_at'] ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                <label>Physician Consultation Notes</label>
                <textarea name="diagnosis" placeholder="Record symptoms, clinical observations, and final disease identification..." required></textarea>

                <?php if (empty($history_results)): ?>
                <div class="form-section">
                    <h3 style="color: var(--primary); margin-top:0;">Step 2: Laboratory Investigation Request</h3>
                    <p style="font-size: 0.85em; color: #7f8c8d; margin-bottom: 15px;">A pathology report is required before a prescription can be issued.</p>
                    <label>Diagnostic Test Required</label>
                    <input type="text" name="lab_test" placeholder="e.g. Full Blood Picture, Malaria mRDT, BS for MPS" required>
                </div>
                <?php else: ?>

                <div class="form-section">
                    <h3 style="color: var(--success); margin-top:0;">Step 4: Pharmaceutical Treatment</h3>
                    <p style="font-size: 0.85em; color: #7f8c8d; margin-bottom: 15px;">Based on laboratory findings, specify the medications to be dispensed by the pharmacist.</p>
                    <div style="display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 15px;">
                        <div>
                            <label>Select Medicine</label>
                            <input type="search" id="medicine-search" placeholder="Search medicine..." style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px; margin-bottom: 10px;">
                            <select name="medicine_id" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px;">
                                <option value="">-- No Medication --</option>
                                <?php foreach ($meds_list as $m): ?>
                                    <option value="<?= $m['medicine_id'] ?>"><?= htmlspecialchars($m['medicine_name']) ?> (Stock: <?= $m['stock_quantity'] ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label>Dosage</label>
                            <input type="text" name="dosage" placeholder="e.g. 1x3 for 5 days">
                        </div>
                        <div>
                            <label>Quantity</label>
                            <input type="number" name="quantity" value="1" min="1">
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <div style="display: flex; justify-content: flex-end; align-items: center; gap: 20px; margin-top: 10px;">
                    <a href="doctor_dashboard.php" style="text-decoration: none; color: #7f8c8d; font-weight: 600;">Cancel</a>
                    <button type="submit" class="btn-pro">Finalize Consultation & Submit →</button>
                </div>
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
        setInterval(updateClock, 1000);
        updateClock();

        function checkSystemSecurity() {
            fetch('check_db_status.php')
                .then(r => r.json())
                .then(data => {
                    const indicator = document.getElementById('db-status-dot');
                    const text = document.getElementById('db-status-text');
                    if (data.connected) {
                        indicator.style.background = '#22c55e';
                        text.textContent = 'CENTRAL COMMAND SECURE';
                    } else {
                        indicator.style.background = '#ef4444';
                        text.textContent = 'CENTRAL COMMAND OFFLINE';
                    }
                }).catch(() => {});
        }
        setInterval(checkSystemSecurity, 15000); checkSystemSecurity();
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const medicineSearchInput = document.getElementById('medicine-search');
            const medicineSelect = document.querySelector('select[name="medicine_id"]');
            const allOptions = Array.from(medicineSelect.options); // Get all options once

            medicineSearchInput.addEventListener('input', function() {
                const searchTerm = this.value.toLowerCase();

                allOptions.forEach(function(option) {
                    if (option.value === "" || option.text.toLowerCase().includes(searchTerm)) {
                        option.style.display = ''; // Show option
                    } else {
                        option.style.display = 'none'; // Hide option
                    }
                });
            });
        });
    </script>
</body>
</html>