<?php
// No database connection needed here: dashboard.php provides the $pdo instance globally.

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['medication_data'], $_POST['visit_id'])) {
    
    // 1. Data Processing
    $data = explode('|', $_POST['medication_data']);
    $med_name  = $data[0] ?? 'Unknown';
    $med_price = $data[1] ?? 0;
    $visit_id  = intval($_POST['visit_id']);

    // 2. Database Update
    $stmt = $pdo->prepare("
        UPDATE visits 
        SET prescribed_medication = ?, 
            medication_price = ?, 
            pharmacy_status = 'Dispensed', 
            billing_status = 'Pending' 
        WHERE id = ?
    ");
    
    if ($stmt->execute([$med_name, $med_price, $visit_id])) {
        // Redirect back to the dashboard's pharmacy module
        header("Location: dashboard.php?module=pharmacy&status=success");
        exit;
    } else {
        die("Error: Could not update the prescription record.");
    }
}
?>