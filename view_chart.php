<?php
session_start();
require_once 'config/db.php';

// Authorization check
if (!isset($_SESSION['user_id']) && !isset($_SESSION['patient_id'])) {
    header("Location: index.php");
    exit();
}

$role = strtolower(trim($_SESSION['role'] ?? ''));

// Assume you pass the patient_id via URL, e.g., view_chart.php?patient_id=1
$patient_id = $_GET['patient_id'] ?? 0;

try {
    // Fetch patient record and their medical history
    $stmt = $pdo->prepare("SELECT * FROM patients WHERE patient_id = ?");
    $stmt->execute([$patient_id]);
    $patient = $stmt->fetch(PDO::FETCH_ASSOC);

    $records = $pdo->prepare("SELECT * FROM medical_records WHERE patient_id = ? ORDER BY record_date DESC");
    $records->execute([$patient_id]);
    $history = $records->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Database Error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Patient Chart</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background-color: #f4f7f6; margin: 0; display: flex; }
        .sidebar { width: 250px; height: 100vh; background: #2c3e50; color: white; position: fixed; padding-top: 20px; }
        .sidebar h2 { text-align: center; color: #28a745; }
        .sidebar a { display: block; padding: 15px 25px; color: white; text-decoration: none; border-bottom: 1px solid #34495e; }
        .sidebar a:hover { background: #34495e; }
        .main-content { margin-left: 250px; padding: 20px; width: 100%; }
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background: #28a745; color: white; padding: 10px; text-align: left; }
        td { padding: 10px; border: 1px solid #ddd; }
        .header-info { margin-bottom: 20px; border-left: 4px solid #28a745; padding-left: 15px; }
    </style>
</head>
<body>

    <div class="sidebar">
        <h2>Hospital HMS</h2>
        <?php if ($role === 'admin'): ?>
            <a href="admin_dashboard.php">Admin Dashboard</a>
        <?php elseif ($role === 'doctor'): ?>
            <a href="doctor_dashboard.php">Doctor Dashboard</a>
        <?php elseif ($role === 'nurse'): ?>
            <a href="nurse_dashboard.php">Nurse Dashboard</a>
        <?php elseif ($role === 'receptionist'): ?>
            <a href="receptionist_dashboard.php">Reception Dashboard</a>
        <?php elseif (isset($_SESSION['patient_id'])): ?>
            <a href="patient_portal.php">Patient Portal</a>
        <?php endif; ?>

        <?php if (in_array($role, ['admin', 'doctor', 'nurse', 'receptionist'])): ?>
            <a href="patients.php">Patient Directory</a>
        <?php endif; ?>
        <a href="logout.php">Logout</a>
    </div>

    <div class="main-content">
        <div class="card">
            <h1>Patient Medical Chart</h1>
            <div class="header-info">
                <p><strong>Name:</strong> <?php echo htmlspecialchars($patient['full_name'] ?? 'N/A'); ?></p>
                <p><strong>Date of Birth:</strong> <?php echo htmlspecialchars($patient['dob'] ?? 'N/A'); ?></p>
            </div>

            <h3>Medical History</h3>
            <table>
                <thead>
                    <tr><th>Date</th><th>Diagnosis</th><th>Treatment</th></tr>
                </thead>
                <tbody>
                    <?php if (!empty($history)): ?>
                        <?php foreach ($history as $row): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['record_date']); ?></td>
                            <td><?php echo htmlspecialchars($row['diagnosis']); ?></td>
                            <td><?php echo htmlspecialchars($row['treatment']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="3">No history records found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>