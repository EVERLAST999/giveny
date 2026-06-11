<?php
require_once 'config/db.php';
require_once 'config/auth.php';
check_auth(['admin', 'pharmacist']);

$msg = '';
if (isset($_POST['dispense_med'])) {
    $rx_id = $_POST['prescription_id'];
    
    $pdo->beginTransaction();
    try {
        // Deduct quantities out of medication items table inventory automatically
        $items = $pdo->prepare("SELECT medicine_id, quantity FROM prescription_items WHERE prescription_id = ?");
        $items->execute([$rx_id]);
        $rows = $items->fetchAll();

        $update_stock = $pdo->prepare("UPDATE medicines SET stock_quantity = stock_quantity - ? WHERE medicine_id = ? AND stock_quantity >= ?");
        foreach($rows as $r) {
            $update_stock->execute([$r['quantity'], $r['medicine_id'], $r['quantity']]);
            if($update_stock->rowCount() === 0) {
                throw new Exception("Stock fulfillment exception: Insufficient balance available.");
            }
        }

        // Complete prescription cycle entry parameters
        $comp = $pdo->prepare("UPDATE prescriptions SET status = 'Dispensed' WHERE prescription_id = ?");
        $comp->execute([$rx_id]);
        
        $pdo->commit();
        $msg = "Order fulfillment finalized successfully.";
    } catch(Exception $e) {
        $pdo->rollBack();
        $msg = "Error processing prescription: " . $e->getMessage();
    }
}

$pending_orders = $pdo->query("
    SELECT r.*, p.full_name 
    FROM prescriptions r 
    JOIN patients p ON r.patient_id = p.patient_id 
    WHERE r.status = 'Pending'
")->fetchAll();
?>
<!DOCTYPE html>
<html><head><title>Dispensary Queue</title><style>body{font-family:Arial;margin:30px;background:#f9f9f9;} th{background:#8e44ad;color:white;} table,th,td{border:1px solid #ddd;padding:10px;text-align:left; border-collapse:collapse; width:100%;}</style></head>
<body>
    <h2>Dispensary Order Pipeline</h2>
    <?php if($msg): ?><p style="padding:10px;background:#eef;"><?= $msg ?></p><?php endif; ?>
    <table>
        <thead><tr><th>Order ID</th><th>Patient</th><th>Date Issued</th><th>Action</th></tr></thead>
        <tbody>
            <?php foreach($pending_orders as $po): ?>
            <tr>
                <td>#<?= $po['prescription_id'] ?></td>
                <td><?= htmlspecialchars($po['full_name']) ?></td>
                <td><?= $po['date_issued'] ?></td>
                <td>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="prescription_id" value="<?= $po['prescription_id'] ?>">
                        <button type="submit" name="dispense_med" style="background:#9b59b6;color:white;border:none;padding:5px 10px;cursor:pointer;">Fulfill Prescription</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body></html>