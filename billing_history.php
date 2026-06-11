<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: cashier_login.php");
    exit();
}

$user_role = strtolower(trim($_SESSION['role'] ?? ''));
if ($user_role !== 'cashier' && $user_role !== 'admin') {
    die("Access Denied.");
}

// Fetch only PAID bills
$history = [];
try {
    $sql = "SELECT b.bill_id, p.full_name, b.total_amount_tzs, b.payment_status, b.bill_date 
            FROM billing b
            JOIN patients p ON b.patient_id = p.patient_id
            WHERE b.payment_status = 'Paid'
            ORDER BY b.bill_date DESC";
    
    $stmt = $pdo->query($sql);
    $history = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Database Error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Billing History</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background-color: #f4f7f6; margin: 0; display: flex; }
        .sidebar { width: 60px; height: 100vh; background: #2c3e50; color: white; position: fixed; padding-top: 20px; transition: width 0.3s; overflow-x: hidden; z-index: 1000; }
        .sidebar:hover { width: 250px; }
        .sidebar h2 { text-align: center; color: #28a745; }
        .sidebar a { display: block; padding: 15px 20px; color: white; text-decoration: none; border-bottom: 1px solid #34495e; white-space: nowrap; }
        .sidebar a:hover { background: #34495e; }
        .sidebar a.active { background: #10b981; border-left: 4px solid white; font-weight: bold; }
        .sidebar .link-text { display: none; }
        .sidebar:hover .link-text { display: inline; margin-left: 10px; }
        .sidebar .symbol { font-size: 1.2em; width: 25px; display: inline-block; text-align: center; }
        .main-content { margin-left: 60px; padding: 20px; width: 100%; transition: margin-left 0.3s; }
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { background: #28a745; color: white; padding: 12px; text-align: left; }
        td { padding: 12px; border: 1px solid #ddd; }
        tr:nth-child(even) { background-color: #f9f9f9; }
    </style>
</head>
<body>

    <div class="sidebar">
        <h2><span class="symbol">&#9733;</span><span class="link-text">HMS Cashier</span></h2>
        <a href="cashier_dashboard.php"><span class="symbol">&#36;</span><span class="link-text">Pending Payments</span></a>
        <a href="billing_history.php" class="active"><span class="symbol">&#10064;</span><span class="link-text">Payment Receipts</span></a>
        <a href="chat.php"><span class="symbol">&#9993;</span><span class="link-text">Staff Chat</span></a>
        <a href="logout.php" style="color: #ff6b6b;"><span class="symbol">&#10150;</span><span class="link-text">Logout</span></a>
    </div>

    <div class="main-content">
        <div class="card">
            <h1>Billing History</h1>
            <p>Completed payments records.</p>
            
            <table>
                <thead>
                    <tr><th>Patient</th><th>Amount (TZS)</th><th>Date</th><th>Status</th><th>Action</th></tr>
                </thead>
                <tbody>
                    <?php if (!empty($history)): ?>
                        <?php foreach ($history as $bill): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($bill['full_name']); ?></td>
                            <td><?php echo number_format($bill['total_amount_tzs'], 2); ?></td>
                            <td><?php echo htmlspecialchars($bill['bill_date']); ?></td>
                            <td style="color: #28a745; font-weight: bold;"><?php echo htmlspecialchars($bill['payment_status']); ?></td>
                            <td><a href="view_receipt.php?bill_id=<?= $bill['bill_id'] ?>" class="btn-pro">View Receipt</a></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4">No payment history found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>