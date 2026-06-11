<?php
require_once 'config/db.php';

// Check for success message
$message = isset($_GET['status']) && $_GET['status'] == 'success' 
           ? "<p style='color:green; font-weight:bold;'>Medication successfully marked as Dispensed!</p>" 
           : "";

$query = "SELECT v.id AS visit_id, p.full_name, v.prescribed_medication 
          FROM visits v 
          JOIN patients p ON v.patient_id = p.id 
          WHERE v.pharmacy_status = 'Pending'";
$pending_list = $pdo->query($query)->fetchAll();
?>

<div style="max-width:800px; margin:auto; padding:20px; font-family: sans-serif;">
    <h3>💊 Pharmacy Triage Queue</h3>
    <?= $message ?>
    <table border="1" style="width:100%; border-collapse: collapse; text-align: left;">
        <tr style="background-color: #f2f2f2;">
            <th style="padding: 10px;">Patient Name</th>
            <th style="padding: 10px;">Prescribed Medication</th>
            <th style="padding: 10px;">Action</th>
        </tr>
        <?php foreach ($pending_list as $row): ?>
        <tr>
            <td style="padding: 10px;"><?= htmlspecialchars($row['full_name']) ?></td>
            <td style="padding: 10px;"><?= htmlspecialchars($row['prescribed_medication'] ?? 'None assigned') ?></td>
            <td style="padding: 10px;">
                <form method="POST" action="process_pharmacy.php">
                    <input type="hidden" name="visit_id" value="<?= $row['visit_id'] ?>">
                    <button type="submit" name="dispense" style="padding:5px 10px; cursor:pointer;">Dispense</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>