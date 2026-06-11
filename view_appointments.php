<?php
session_start();
require_once 'config/db.php';

// Fetch all appointments with joined names
$query = "SELECT a.*, p.full_name as patient_name, u.full_name as doctor_name 
          FROM appointments a
          JOIN patients p ON a.patient_id = p.patient_id
          JOIN doctors d ON a.doctor_id = d.doctor_id
          JOIN users u ON d.user_id = u.user_id";
$appointments = $pdo->query($query)->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Appointment Schedule</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .status-badge { padding: 5px 10px; border-radius: 12px; font-size: 12px; background: #e9ecef; }
    </style>
</head>
<body>
    <?php include('components/sidebar.php'); ?>
    <div class="main-content">
        <div class="card">
            <h2>Appointment Schedule</h2>
            <table>
                <thead>
                    <tr><th>Patient</th><th>Doctor</th><th>Date</th><th>Time</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($appointments as $app): ?>
                    <tr>
                        <td><?= htmlspecialchars($app['patient_name']) ?></td>
                        <td>Dr. <?= htmlspecialchars($app['doctor_name']) ?></td>
                        <td><?= $app['appointment_date'] ?></td>
                        <td><?= $app['appointment_time'] ?></td>
                        <td><span class="status-badge"><?= $app['status'] ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>