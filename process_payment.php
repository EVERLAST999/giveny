<?php
require_once __DIR__ . '/config/config.php';

// 1. Authorization: Ensure only Cashiers or Admins can process payments
if (!isset($_SESSION['user_id']) || !in_array(strtolower(trim($_SESSION['role'])), ['cashier', 'admin'])) {
    die("Access Denied: You do not have permission to perform this action.");
}

// 2. Process the POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bill_id'])) {
    $bill_id = $_POST['bill_id'];
    $payment_method = $_POST['payment_method'] ?? 'Cash';

    try {
        // 3. Update the database
        // We set the status to 'Paid', record the method used, and the exact time
        $stmt = $pdo->prepare("
            UPDATE billing 
            SET payment_status = 'Paid', 
                control_number = IFNULL(control_number, LPAD(FLOOR(RAND() * 999999999999), 12, '0')),
                payment_method = ?,
                bill_date = CURRENT_TIMESTAMP
            WHERE bill_id = ? AND payment_status = 'Unpaid'
        ");
        
        $stmt->execute([$payment_method, $bill_id]);

        // 4. Verify if the update was successful
        if ($stmt->rowCount() > 0) {
            // Redirect to the auto-generated receipt view
            header("Location: view_receipt.php?bill_id=" . $bill_id);
            exit();
        } else {
            // This happens if the bill was already paid or the ID is invalid
            header("Location: cashier_dashboard.php?error=already_paid");
            exit();
        }
    } catch (PDOException $e) {
        // Enhanced error reporting for debugging
        error_log("Payment Processing Error: " . $e->getMessage());
        $detailed_error = htmlspecialchars($e->getMessage());
        header("Location: cashier_dashboard.php?error=db_error");
        exit();
    }
} else {
    // If someone tries to access this file directly without a POST request
    header("Location: cashier_dashboard.php");
    exit();
}
?>