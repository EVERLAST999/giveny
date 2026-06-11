<?php
require_once __DIR__ . '/config/config.php';

// Authorization: Admin, Cashier, or the Patient themselves
if (!isset($_SESSION['user_id']) && !isset($_SESSION['patient_id'])) {
    die("Access Denied.");
}

$bill_id = $_GET['bill_id'] ?? null;
if (!$bill_id) die("Receipt ID missing.");

try {
    // Enhanced query to fetch individual medicine items for Section C
    $stmt = $pdo->prepare("SELECT b.*, p.*, u.full_name as doctor_name
                           FROM billing b 
                           JOIN patients p ON b.patient_id = p.patient_id 
                           LEFT JOIN appointments a ON p.patient_id = a.patient_id AND DATE(a.appointment_date) = DATE(b.bill_date)
                           LEFT JOIN doctors d ON a.doctor_id = d.doctor_id
                           LEFT JOIN users u ON d.user_id = u.user_id
                           WHERE b.bill_id = ?");
    $stmt->execute([$bill_id]);
    $bill = $stmt->fetch();

    if (!$bill) die("Receipt not found.");

    // Fetch specific medicine items linked to this patient's latest prescription
    $item_stmt = $pdo->prepare("SELECT m.medicine_name, pi.quantity, m.unit_price_tzs, (pi.quantity * m.unit_price_tzs) as total 
                                FROM prescription_items pi
                                JOIN prescriptions pr ON pi.prescription_id = pr.prescription_id
                                JOIN medicines m ON pi.medicine_id = m.medicine_id
                                WHERE pr.patient_id = ? AND pr.status = 'Dispensed' AND DATE(pr.date_issued) = DATE(?)");
    $item_stmt->execute([$bill['patient_id'], $bill['bill_date']]);
    $items = $item_stmt->fetchAll();
} catch (PDOException $e) {
    die("System Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Clinical Invoice - HMS Nexus</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        body { background: #f1f5f9; padding: 20px; display: block; font-family: 'Courier New', Courier, monospace; }
        .receipt-container { max-width: 850px; margin: 0 auto; background: white; padding: 30px; border: 1px solid #ccc; }
        .inst-header { text-align: center; line-height: 1.2; margin-bottom: 20px; border-bottom: 2px solid #000; padding-bottom: 15px; }
        .section-h { background: #eee; padding: 5px 10px; font-weight: bold; border: 1px solid #000; margin: 15px 0 10px 0; font-size: 0.9em; }
        .data-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 0.85em; }
        .data-row { display: flex; justify-content: space-between; padding: 2px 0; }
        .data-label { font-weight: bold; width: 160px; }
        .item-table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 0.85em; }
        .item-table th, .item-table td { border: 1px solid #000; padding: 8px; text-align: left; }
        .qr-section { text-align: center; margin-top: 20px; }
        .channel-box { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 20px; font-size: 0.75em; border-top: 1px dashed #000; padding-top: 15px; }
        .print-btn { background: #2c3e50; color: white; padding: 10px 20px; border: none; cursor: pointer; margin-bottom: 10px; font-weight: bold; }
        @media print { .print-btn, .back-link { display: none; } body { padding: 0; background: white; } .receipt-container { border: none; } }
    </style>
</head>
<body>
    <div style="text-align: center;"><button onclick="window.print()" class="print-btn">PRINT OFFICIAL INVOICE</button></div>

    <div class="receipt-container">
        <div class="inst-header">
            <h2 style="margin:0;">GROUP NUMBER 8 HOSPITAL</h2>
            <p>P.O.Box 808 DAR ES SALAAM | TANZANIA</p>
            <p>Web: hms-nexus.hospital | Email: givenpaschal99@gmail.com</p>
            <p>VRN: 122-607-992 | TIN: 104-223-456</p>
            <h3 style="margin-top:15px; text-decoration: underline;">MEDICAL SERVICES INVOICE FOR FISCAL YEAR 2025/2026</h3>
        </div>

        <div style="display: flex; justify-content: space-between; font-weight: bold; border: 1px solid #000; padding: 10px;">
            <span>Control Number: <?= $bill['control_number'] ?? '994360359659' ?></span>
            <span>Invoice Number: HMS<?= date('ymd', strtotime($bill['bill_date'])) . $bill['bill_id'] ?></span>
        </div>

        <div class="section-h">A. PATIENT PARTICULARS</div>
        <div class="data-grid">
            <div class="data-row"><span class="data-label">FULL NAME:</span> <span><?= htmlspecialchars($bill['full_name']) ?></span></div>
            <div class="data-row"><span class="data-label">PATIENT ID:</span> <span>#<?= $bill['patient_id'] ?></span></div>
            <div class="data-row"><span class="data-label">GENDER:</span> <span><?= $bill['gender'] ?></span></div>
            <div class="data-row"><span class="data-label">CONTACT:</span> <span><?= $bill['contact_number'] ?></span></div>
        </div>

        <div class="section-h">B. INVOICE DETAILS</div>
        <div class="data-grid">
            <div class="data-row"><span class="data-label">ISSUED DATE:</span> <span><?= date('d-m-Y H:i', strtotime($bill['bill_date'])) ?></span></div>
            <div class="data-row"><span class="data-label">SPONSOR:</span> <span><?= $bill['payment_method'] === 'Insurance' ? 'NHIF / SHIB' : 'PRIVATE' ?></span></div>
            <div class="data-row"><span class="data-label">ATTENDING MD:</span> <span><?= htmlspecialchars($bill['doctor_name'] ?? 'Medical Officer') ?></span></div>
            <div class="data-row"><span class="data-label">CURRENCY:</span> <span>TZS</span></div>
        </div>

        <div class="section-h">C. ITEM(S) DETAILS</div>
        <table class="item-table">
            <thead>
                <tr><th>S/No</th><th>Description</th><th>Qty</th><th>Unit Price</th><th>Sub Total</th></tr>
            </thead>
            <tbody>
                <tr><td>1</td><td>Professional Consultation & Diagnosis</td><td>1</td><td><?= number_format($bill['diagnosis_fee']) ?></td><td><?= number_format($bill['diagnosis_fee']) ?></td></tr>
                <?php $i = 2; foreach($items as $item): ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td><?= htmlspecialchars($item['medicine_name']) ?></td>
                    <td><?= $item['quantity'] ?></td>
                    <td><?= number_format($item['unit_price_tzs']) ?></td>
                    <td><?= number_format($item['total']) ?></td>
                </tr>
                <?php endforeach; ?>
                <tr style="font-weight: bold; background: #f9f9f9;">
                    <td colspan="4" style="text-align: right;">GRAND TOTAL:</td>
                    <td><?= number_format($bill['total_amount_tzs']) ?> TZS</td>
                </tr>
            </tbody>
        </table>

        <div class="qr-section">
            <?php 
                // Create a secure verification URL for the QR code
                $verify_url = BASE_URL . "/verify_receipt.php?bill_id=" . $bill['bill_id'] . 
                              "&cn=" . ($bill['control_number'] ?? '000000000000');
                
                $qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=" . urlencode($verify_url);
            ?>
            <img src="<?= $qr_url ?>" alt="Verification QR">
            <p style="font-size: 0.6em; margin-top: 5px;">Scan to Verify Transaction</p>
        </div>

        <div class="section-h">D. PAYMENT CHANNELS</div>
        <div class="channel-box">
            <div>
                <strong>TIGO PESA / M-PESA</strong><br>
                1. Dial *150*01# or *150*00#<br>
                2. Choose "Pay Bills" (Lipia Bili)<br>
                3. Choose "Government Payment"<br>
                4. Reference Number: <strong><?= htmlspecialchars($bill['control_number'] ?? '994360359659') ?></strong>
            </div>
            <div>
                <strong>BANK DEPOSIT (CRDB/NMB)</strong><br>
                1. Visit any Agent (Wakala) or Branch<br>
                2. Present the Control Number above<br>
                3. Keep the Bank Deposit Slip as Proof
            </div>
        </div>

        <div style="margin-top: 30px; text-align: center; font-size: 0.7em;">
            <p>Printed on: <?= date('d/m/Y , H:i:s') ?> | Page 1/1</p>
            <p><strong>ONLINE BILLING AND INVOICING SYSTEM - CENTRAL COMMAND</strong></p>
        </div>
    </div>
    <div style="text-align: center; margin-top: 20px;"><a href="cashier_dashboard.php" class="back-link">Return to Dashboard</a></div>
</body>
</html>