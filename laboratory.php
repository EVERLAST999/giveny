<?php
require_once 'config/db.php';
require_once 'config/auth.php';
check_auth(['admin', 'lab_tech']);

$msg = '';
if (isset($_POST['upload_results'])) {
    $test_id = $_POST['test_id'];
    $results = trim($_POST['results']);

    $stmt = $pdo->prepare("UPDATE lab_requests SET results = ?, status = 'completed', updated_at = CURRENT_TIMESTAMP WHERE id = ?");
    if($stmt->execute([$results, $test_id])) {
        $msg = "Diagnostic findings uploaded successfully.";
    }
}

$requests = $pdo->query("
    SELECT l.*, p.full_name 
    FROM lab_requests l 
    JOIN patients p ON l.patient_id = p.patient_id 
    WHERE l.status = 'pending'
")->fetchAll();
?>
<!DOCTYPE html>
<html><head><title>Pathology Workstream</title><style>body{font-family:Arial;margin:30px;} th{background:#d35400;color:white;} table,th,td{border:1px solid #ddd;padding:10px;text-align:left; border-collapse:collapse; width:100%;}</style></head>
<body>
    <h2>Diagnostic Evaluation Demands</h2>
    <?php if($msg): ?><p style="padding:10px;background:#ffe;"><?= $msg ?></p><?php endif; ?>
    <table>
        <thead><tr><th>Test Request ID</th><th>Patient</th><th>Evaluation Requested</th><th>Update Results</th></tr></thead>
        <tbody>
            <?php foreach($requests as $r): ?>
            <tr>
                <td>#<?= $r['id'] ?></td>
                <td><?= htmlspecialchars($r['full_name']) ?></td>
                <td><strong><?= htmlspecialchars($r['lab_test_required']) ?></strong></td>
                <td>
                    <form method="POST">
                        <input type="hidden" name="test_id" value="<?= $r['id'] ?>">
                        <input type="text" name="results" placeholder="Enter findings (e.g., Plasmodium falciparum Positive)" style="width:70%;padding:5px;" required>
                        <button type="submit" name="upload_results" style="background:#e67e22;color:white;border:none;padding:5px 10px;cursor:pointer;">Publish Results</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body></html>