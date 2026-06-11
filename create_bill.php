<?php
session_start();
require_once 'config/db.php';

$success_msg = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Insert into BILLING table
    $stmt = $pdo->prepare("INSERT INTO billing (bill_date, total_amount, payment_status) VALUES (NOW(), ?, 'Unpaid')");
    $stmt->execute([$_POST['amount']]);
    $bill_id = $pdo->lastInsertId();

    // Insert into BILL_DETAILS table
    $stmt = $pdo->prepare("INSERT INTO bill_details (bill_id, description, amount) VALUES (?, ?, ?)");
    if($stmt->execute([$bill_id, $_POST['description'], $_POST['amount']])) {
        $success_msg = "Bill created successfully! Bill ID: " . $bill_id;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="assets/style.css">
    <title>Create Bill</title>
</head>
<body>
    <?php include('components/sidebar.php'); ?>
    <div class="main-content">
        <?php if ($success_msg): ?>
            <div class='card' style="background: #d4edda; color: #155724; border-color: #c3e6cb;"><?= $success_msg ?></div>
        <?php endif; ?>
        <div class="card">
            <h2>Generate New Bill</h2>
            <form method="POST">
                <input type="number" name="amount" placeholder="Total Amount" required>
                <textarea name="description" placeholder="Service Description" required></textarea>
                <button type="submit" class="btn-pro">Create Bill</button>
            </form>
        </div>
    </div>
</body>
</html>