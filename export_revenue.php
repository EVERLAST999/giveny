<?php
session_start();
require_once 'config/db.php';

// Authorization: Only Administrators can export financial data
if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'admin') {
    die("Unauthorized Access Protocol Active.");
}

$format = $_GET['format'] ?? 'csv';

if ($format === 'csv') {
    $filename = "HMS_Revenue_Report_" . date('Y-m-d_His') . ".csv";
    
    // Force download headers
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    // Header row
    fputcsv($output, ['Bill ID', 'Patient Name', 'Transaction Date', 'Consultation Fee', 'Medicine Fee', 'Total Revenue (TZS)', 'Payment Method', 'Control Number']);
    
    try {
        $stmt = $pdo->query("SELECT b.bill_id, p.full_name, b.bill_date, b.diagnosis_fee, b.medicine_fee, b.total_amount_tzs, b.payment_method, b.control_number 
                             FROM billing b 
                             JOIN patients p ON b.patient_id = p.patient_id 
                             WHERE b.payment_status = 'Paid' 
                             ORDER BY b.bill_date DESC");
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($output, [
                $row['bill_id'], $row['full_name'], $row['bill_date'],
                $row['diagnosis_fee'], $row['medicine_fee'], $row['total_amount_tzs'],
                $row['payment_method'], $row['control_number'] ?? 'N/A'
            ]);
        }
    } catch (PDOException $e) {
        fputcsv($output, ['Error', 'Database retrieval failed: ' . $e->getMessage()]);
    }
    exit();
}