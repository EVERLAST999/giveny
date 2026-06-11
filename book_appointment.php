<?php
session_start();
require_once 'config/db.php';

// Fetch doctors for the dropdown
$doctors = $pdo->query("SELECT doctor_id, first_name, last_name FROM doctors")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Book Appointment</title>
    <style>
        /* Reusing your pro styles */
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
    </style>
</head>
<body>
    <?php include('components/sidebar.php'); ?>
    <div class="main-content">
        <div class="card">
            <h2>Book New Appointment</h2>
            <form action="process_booking.php" method="POST">
                <div class="form-group">
                    <label>Select Doctor</label>
                    <select name="doctor_id" required>
                        <?php foreach ($doctors as $doc): ?>
                            <option value="<?= $doc['doctor_id'] ?>"><?= $doc['first_name'] . ' ' . $doc['last_name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Date & Time</label>
                    <input type="date" name="date" required>
                    <input type="time" name="time" required>
                </div>
                <button type="submit" class="btn-pro">Confirm Booking</button>
            </form>
        </div>
    </div>
</body>
</html>