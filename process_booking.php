<?php
require_once 'config/db.php';
session_start();

if (!isset($_SESSION['patient_id'])) {
    header("Location: patient_login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $stmt = $pdo->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time) VALUES (?, ?, ?, ?)");
    $stmt->execute([$_SESSION['patient_id'], $_POST['doctor_id'], $_POST['date'], $_POST['time']]);
    header("Location: view_appointments.php?status=success");
    exit();
}
?>