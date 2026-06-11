<?php
// No need for require_once 'config/db.php' - dashboard.php handles this globally.

// Fetching pending invoices
$stmt = $pdo->query("
    SELECT v.*, p.full_name 
    FROM visits v 
    JOIN patients p ON v.patient_id = p.patient_id 
    WHERE v.billing_status = 'Pending'
");
$invoices = $stmt->fetchAll();
?>

<div class="hub-card">
    <h2>Financial Billing Portal</h2>
    <table class="data-table">
        <thead>
            <tr>
                <th>Patient Name</th>
                <th>Prescribed Medication</th>
                <th>Diagnostic Request</th>
                <th>Grand Total (Tsh)</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($invoices as $row): 
                $total = (float)$row['medication_price'] + (float)$row['diagnostic_price'];
            ?>
            <tr>
                <td><?= htmlspecialchars($row['full_name']) ?></td>
                <td><?= htmlspecialchars($row['prescribed_medication']) ?></td>
                <td><?= htmlspecialchars($row['lab_request']) ?></td>
                <td><strong><?= number_format($total, 2) ?></strong></td>
                <td>
                    <form method="POST" action="process_payment.php">
                        <input type="hidden" name="visit_id" value="<?= htmlspecialchars($row['id']) ?>">
                        <button type="submit" name="mark_paid" class="btn-primary">Process Payment</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>