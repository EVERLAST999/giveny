<?php
session_start();
require_once 'config/db.php';

// Fetch patients using the correct column name 'patient_id'
$patients = $pdo->query("SELECT patient_id, full_name, created_at FROM patients WHERE status = 'Active' ORDER BY patient_id ASC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Patient Directory</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f7f6; padding: 40px; }
        .card { max-width: 900px; margin: auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        h2 { color: #2c3e50; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background: #16a085; color: white; padding: 15px; text-align: left; }
        td { padding: 15px; border-bottom: 1px solid #eee; }
        .btn { 
            display: inline-block; padding: 12px 24px; background-color: #2980b9; 
            color: white; text-decoration: none; border-radius: 5px; font-weight: bold; 
            margin-top: 20px; transition: 0.3s; text-align: center;
        }
        .btn:hover { background-color: #1c5980; }
    </style>
</head>
<body>

<div class="card">
    <h2>📋 Registered Patients List</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Full Name</th>
                <th>Registration Date</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($patients as $p): ?>
            <tr>
                <td><?= htmlspecialchars($p['patient_id']) ?></td>
                <td><?= htmlspecialchars($p['full_name']) ?></td>
                <td><?= htmlspecialchars($p['created_at']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div style="text-align: center;">
        <a href="receptionist_dashboard.php" class="btn">← Back to Dashboard</a>
    </div>
</div>

</body>
</html>