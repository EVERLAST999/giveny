<?php
// 🔐 SESSION SECURITY GUARD: Initialize session cleanly if not already fired by dashboard.php
if (session_status() === PHP_SESSION_NONE) { 
    session_start(); 
}
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'pharmacist') { 
    exit("Unauthorized Access Attempt."); 
}

// 🗄️ DATABASE CONNECTIVITY GUARD: Pull in open connection parameters smoothly
if (!isset($pdo)) { 
    if (file_exists('config/db.php')) {
        require_once 'config/db.php'; 
    } else {
        exit("System Setup Error: Database link file 'config/db.php' is missing.");
    }
}

// 💊 HANDLE: Process Prescription Disbursal Form Actions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['dispense_meds'])) {
    $v_id = $_POST['visit_id'];
    $med_ids = $_POST['medicine_ids'] ?? [];

    if (!empty($med_ids)) {
        foreach ($med_ids as $m_id) {
            $ins = $pdo->prepare("INSERT INTO prescriptions (visit_id, medicine_id, quantity) VALUES (?, ?, 1)");
            $ins->execute([$v_id, $m_id]);
        }
        $upd = $pdo->prepare("UPDATE visits SET pharmacy_status = 'Approved' WHERE id = ?");
        $upd->execute([$v_id]);
    }
}

// Fetch active clinical records queue awaiting prescription allocations
$pharma_queue = $pdo->query("SELECT v.*, p.full_name as p_name FROM visits v JOIN patients p ON v.patient_id = p.patient_id WHERE v.pharmacy_status = 'Pending' AND v.diagnosis IS NOT NULL AND v.diagnosis != ''")->fetchAll();
$med_stock = $pdo->query("SELECT * FROM medicines")->fetchAll();
?>

<style>
    .medicine-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: 10px; margin-bottom: 15px; max-height: 230px; overflow-y: auto; border: 1px solid #e2e8f0; padding:10px; border-radius: 4px; background:#fff; }
    .medicine-card { border:1px solid #edf2f7; border-radius:4px; padding:8px; text-align:center; background:#f7fafc; cursor:pointer; transition: transform 0.15s; }
    .medicine-card:hover { transform: scale(1.02); border-color: #cbd5e0; }
    .medicine-card img { width:45px; height:45px; object-fit:cover; display:block; margin:0 auto 5px auto; border-radius:4px; border: 1px solid #e2e8f0; }
    .medicine-card label { font-size:0.8em; display:block; margin:5px 0 0 0; cursor:pointer; color: #4a5568; line-height: 1.2; }
</style>

<div style="background: #fff; padding: 25px; border-radius: 6px; box-shadow: 0 4px 6px rgba(0,0,0,0.02); border: 1px solid #eef2f7;">
    <h3 style="margin-top:0; color: #2c3e50; border-bottom: 2px solid #f1f2f6; padding-bottom: 10px;">
        💊 Awaiting Prescription Approvals Queue
    </h3>
    
    <?php if(empty($pharma_queue)): ?>
        <p style="margin: 0; padding: 30px 0; color:#7f8c8d; text-align: center; font-style: italic;">
            No unfulfilled prescriptions waiting in the pipeline.
        </p>
    <?php else: ?>
        <table style="width: 100%; border-collapse: collapse; margin-top: 15px;">
            <thead>
                <tr style="background: #f8f9fa; border-bottom: 2px solid #ddd;">
                    <th style="padding: 10px; text-align: left;">Visit Reference</th>
                    <th style="padding: 10px; text-align: left;">Patient Name</th>
                    <th style="padding: 10px; text-align: left;">Clinical Diagnosis Notes</th>
                    <th style="padding: 10px; text-align: left;">Select Stock Items & Allocate Cost</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($pharma_queue as $pq): ?>
                <tr style="border-bottom: 1px solid #eee;">
                    <td style="padding: 12px 10px; vertical-align: top;"><strong>VISIT-00<?= $pq['id'] ?></strong></td>
                    <td style="padding: 12px 10px; vertical-align: top;"><strong><?= htmlspecialchars($pq['p_name']) ?></strong></td>
                    <td style="padding: 12px 10px; vertical-align: top;"><em style="color:#e74c3c; font-weight: 500;"><?= htmlspecialchars($pq['diagnosis']) ?></em></td>
                    <td style="padding: 12px 10px;">
                        <form method="POST" style="margin:0;">
                            <input type="hidden" name="visit_id" value="<?= $pq['id'] ?>">
                            <div class="medicine-grid">
                                <?php foreach($med_stock as $ms): 
                                    $img_src = "assets/images/" . (!empty($ms['image_url']) ? $ms['image_url'] : 'default_medicine.png');
                                ?>
                                    <div class="medicine-card">
                                        <img src="<?= $img_src ?>" alt="Medicine Asset Thumbnail">
                                        <input type="checkbox" name="medicine_ids[]" value="<?= $ms['id'] ?>" id="med_<?= $pq['id'] ?>_<?= $ms['id'] ?>">
                                        <label for="med_<?= $pq['id'] ?>_<?= $ms['id'] ?>">
                                            <strong><?= htmlspecialchars($ms['medicine_name']) ?></strong><br>
                                            <span style="color:#e53e3e; font-weight: bold;"><?= number_format($ms['price'], 0) ?> Tsh</span>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <button type="submit" name="dispense_meds" style="background-color:#3498db; color: white; border: none; padding: 8px 15px; border-radius: 4px; font-weight: bold; width: 100%; cursor: pointer;">
                                Approve Stock & Generate Bill Invoice
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>