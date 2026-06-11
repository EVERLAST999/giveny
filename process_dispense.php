<?php
session_start();
require_once 'config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $prescription_id = $_POST['id'];

    try {
        $pdo->beginTransaction();

        // 1. Deduct Stock from Inventory
        // Fetch items linked to this prescription
        $stmt_items = $pdo->prepare("SELECT medicine_id, quantity FROM prescription_items WHERE prescription_id = ?");
        $stmt_items->execute([$prescription_id]);
        $items = $stmt_items->fetchAll();

        foreach ($items as $item) {
            $upd_stock = $pdo->prepare("UPDATE medicines SET stock_quantity = stock_quantity - ? WHERE medicine_id = ? AND stock_quantity >= ?");
            $upd_stock->execute([$item['quantity'], $item['medicine_id'], $item['quantity']]);
            if ($upd_stock->rowCount() === 0) {
                throw new Exception("Insufficient stock for Medicine ID: " . $item['medicine_id']);
            }
        }

        // 2. Mark the prescription as Dispensed with Audit Data
        $stmt = $pdo->prepare("UPDATE prescriptions SET status = 'Dispensed', pharmacist_id = ?, date_dispensed = NOW() WHERE prescription_id = ?");
        $stmt->execute([$_SESSION['user_id'], $prescription_id]);

        // 3. Fetch the patient ID and calculate medicine costs for billing
        $stmt = $pdo->prepare("
            SELECT pre.patient_id, SUM(pi.quantity * m.unit_price_tzs) as med_total 
            FROM prescriptions pre
            JOIN prescription_items pi ON pre.prescription_id = pi.prescription_id
            JOIN medicines m ON pi.medicine_id = m.medicine_id
            WHERE pre.prescription_id = ?
        ");
        $stmt->execute([$prescription_id]);
        $billing_data = $stmt->fetch();

        if ($billing_data) {
            $patient_id = $billing_data['patient_id'];
            $med_fee    = $billing_data['med_total'] ?? 0;
            
            // PROFESSIONAL REVENUE POLICY:
            // Consultation/Diagnosis Fee (Standard: 15,000 TZS) + Medicine Total
            $cons_fee = 15000; 
            $grand_total = $med_fee + $cons_fee;

            // 4. Create the Billing record for the Cashier (includes current timestamp)
            $ins_bill = $pdo->prepare("INSERT INTO billing (patient_id, diagnosis_fee, medicine_fee, total_amount_tzs, payment_status, bill_date) VALUES (?, ?, ?, ?, 'Unpaid', NOW())");
            $ins_bill->execute([$patient_id, $cons_fee, $med_fee, $grand_total]);
        }

        $pdo->commit();

        // Redirect back to dashboard with success message
        header("Location: pharmacist_dashboard.php?msg=success");
        exit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        die("Error updating prescription: " . $e->getMessage());
    } catch (Exception $e) {
        $pdo->rollBack();
        die("Dispensing Aborted: " . $e->getMessage());
    }
} else {
    header("Location: pharmacist_dashboard.php");
    exit();
}