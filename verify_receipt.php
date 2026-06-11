<?php
require_once __DIR__ . '/config/db.php';

$bill_id = $_GET['bill_id'] ?? null;
$control_num = $_GET['cn'] ?? null;

$verified = false;
$record = null;

if ($bill_id && $control_num) {
    $stmt = $pdo->prepare("SELECT b.*, p.full_name 
                           FROM billing b 
                           JOIN patients p ON b.patient_id = p.patient_id 
                           WHERE b.bill_id = ? AND b.control_number = ? AND b.payment_status = 'Paid'");
    $stmt->execute([$bill_id, $control_num]);
    $record = $stmt->fetch();
    
    if ($record) {
        $verified = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice Verification - HMS Nexus</title>
    <style>
        body { font-family: sans-serif; background: #f1f5f9; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .verify-card { background: white; padding: 40px; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); text-align: center; max-width: 400px; width: 90%; }
        .status-icon { font-size: 60px; margin-bottom: 20px; }
        .valid { color: #10b981; }
        .invalid { color: #ef4444; }
        .details { text-align: left; background: #f8fafc; padding: 15px; border-radius: 8px; margin-top: 20px; border: 1px solid #e2e8f0; }
        .details div { margin-bottom: 8px; font-size: 0.9em; }
        .label { font-weight: bold; color: #64748b; }
    </style>
</head>
<body>
    <div class="verify-card">
        <?php if ($verified): ?>
            <div class="status-icon valid">✓</div>
            <h2 class="valid">Authentic Invoice</h2>
            <p>This medical document is verified and recorded in the HMS Nexus Central Command Ledger.</p>
            
            <div class="details">
                <div><span class="label">Patient:</span> <?= htmlspecialchars($record['full_name']) ?></div>
                <div><span class="label">Control No:</span> <?= htmlspecialchars($record['control_number']) ?></div>
                <div><span class="label">Paid Amount:</span> <?= number_format($record['total_amount_tzs']) ?> TZS</div>
                <div><span class="label">Timestamp:</span> <?= $record['bill_date'] ?></div>
            </div>
        <?php else: ?>
            <div class="status-icon invalid">✕</div>
            <h2 class="invalid">Invalid Document</h2>
            <p>The system could not find a matching paid record for this reference. Please report this to the Revenue Hub.</p>
        <?php endif; ?>
        
        <div style="margin-top: 30px; font-size: 0.8em; color: #94a3b8;">
            Group Number 8 Hospital Management System
        </div>
    </div>
</body>
</html>