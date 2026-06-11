<?php
require_once __DIR__ . '/config/config.php';
require_role(['nurse', 'admin']);

$appt_id = $_GET['appt_id'] ?? null;
if (!$appt_id) redirect('nurse_dashboard.php');

// Fetch appointment and patient details
$stmt = $pdo->prepare("
    SELECT a.*, p.full_name, p.patient_id 
    FROM appointments a 
    JOIN patients p ON a.patient_id = p.patient_id 
    WHERE a.appointment_id = ?
");
$stmt->execute([$appt_id]);
$data = $stmt->fetch();

if (!$data) redirect('nurse_dashboard.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bp    = $_POST['blood_pressure'];
    $temp  = $_POST['temperature'];
    $pulse = $_POST['pulse'];
    $weight = $_POST['weight'];

    try {
        $pdo->beginTransaction();

        // Create clinical encounter record with vitals
        $ins = $pdo->prepare("
            INSERT INTO clinical_encounters (appointment_id, patient_id, doctor_id, blood_pressure, temperature_celsius, pulse_rate, weight_kg, symptoms, doctor_notes) 
            VALUES (?, ?, ?, ?, ?, ?, ?, '', '')
        ");
        $ins->execute([$appt_id, $data['patient_id'], $data['doctor_id'], $bp, $temp, $pulse, $weight]);

        // Update appointment status to 'Checked-In'
        $upd = $pdo->prepare("UPDATE appointments SET status = 'Checked-In' WHERE appointment_id = ?");
        $upd->execute([$appt_id]);

        $pdo->commit();
        set_flash('success', 'Vitals recorded successfully for ' . $data['full_name']);
        redirect('nurse_dashboard.php');
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Error saving vitals: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Record Vitals - HMS</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .vitals-form { max-width: 600px; margin: 0 auto; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: 600; color: #1e293b; }
        input { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; }
        .header-box { background: #f8fafc; padding: 20px; border-radius: 8px; border: 1px solid #e2e8f0; margin-bottom: 30px; }
    </style>
</head>
<body>
    <?php include 'components/sidebar.php'; ?>

    <div class="main-content" style="margin-left: 60px; width: calc(100% - 60px);">
        <div class="card vitals-form">
            <h2 style="margin-top:0; color: #6366f1;">Clinical Triage: Collect Vitals</h2>
            
            <div class="header-box">
                <div style="font-size: 0.9em; color: #64748b; text-transform: uppercase; font-weight: bold; letter-spacing: 1px;">Patient Identity</div>
                <div style="font-size: 1.4em; font-weight: bold; color: #1e293b; margin-top: 5px;"><?= htmlspecialchars($data['full_name']) ?></div>
                <div style="font-size: 0.85em; color: #7f8c8d; margin-top: 5px;">Patient ID: #<?= $data['patient_id'] ?> | Appointment ID: #<?= $appt_id ?></div>
            </div>

            <?php if(isset($error)): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

            <form method="POST">
                <div class="form-grid">
                    <div>
                        <label>Blood Pressure (mmHg)</label>
                        <input type="text" name="blood_pressure" placeholder="e.g. 120/80" required>
                    </div>
                    <div>
                        <label>Temperature (°C)</label>
                        <input type="number" step="0.1" name="temperature" placeholder="e.g. 36.5" required>
                    </div>
                    <div>
                        <label>Pulse Rate (BPM)</label>
                        <input type="number" name="pulse" placeholder="e.g. 72" required>
                    </div>
                    <div>
                        <label>Weight (kg)</label>
                        <input type="number" step="0.1" name="weight" placeholder="e.g. 70.0" required>
                    </div>
                </div>

                <div style="display: flex; gap: 15px; justify-content: flex-end; margin-top: 20px;">
                    <a href="nurse_dashboard.php" style="padding: 12px 20px; color: #64748b; text-decoration: none; font-weight: 600;">Cancel</a>
                    <button type="submit" class="btn-pro" style="background: #6366f1;">Finalize & Queue for Doctor →</button>
                </div>
            </form>
        </div>
    </div>
    <script>
        function updateClock() {
            const now = new Date();
            const clock = document.getElementById('digital-clock');
            if (clock) clock.textContent = now.toLocaleTimeString();
        }
        setInterval(updateClock, 1000);
    </script>
</body>
</html>