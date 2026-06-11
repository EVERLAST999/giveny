<?php
session_start();
require_once 'config/db.php';

// Fetch all bills from the database
$bills = $pdo->query("SELECT * FROM billing ORDER BY bill_date DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Billing Management</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .paid { color: #28a745; font-weight: bold; }
        .unpaid { color: #dc3545; font-weight: bold; }
    </style>
</head>
<body>
    <?php include('components/sidebar.php'); ?>
    <div class="main-content">
        <div class="card">
            <h2>Billing Records</h2>
            <table>
                <thead>
                    <tr><th>Bill ID</th><th>Date</th><th>Amount</th><th>Status</th><th>Action</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($bills as $bill): ?>
                    <tr>
                        <td><?= $bill['bill_id'] ?></td>
                        <td><?= $bill['bill_date'] ?></td>
                        <td><?= number_format($bill['total_amount_tzs'], 2) ?> TZS</td>
                        <td class="<?= strtolower($bill['payment_status']) ?>">
                            <?= htmlspecialchars($bill['payment_status']) ?>
                        </td>
                        <td><a href="view_receipt.php?bill_id=<?= $bill['bill_id'] ?>" class="btn-pro">Print</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>