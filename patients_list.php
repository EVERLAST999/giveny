<?php
require_once 'config/db.php';

// Fetch patients in ascending order (Oldest to Newest)
$stmt = $pdo->query("SELECT * FROM patients ORDER BY id ASC");
$patients = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Patient List</title>
</head>
<body style="font-family:sans-serif; padding:20px;">
    <h3>📋 Registered Patients List</h3>
    <table border="1" style="width:100%; border-collapse:collapse;">
        <tr style="background:#f4f4f4;">
            <th>ID</th>
            <th>Full Name</th>
            <th>Gender</th>
        </tr>
        <?php foreach ($patients as $p): ?>
        <tr>
            <td style="padding:10px;"><?= htmlspecialchars($p['id']) ?></td>
            <td style="padding:10px;"><?= htmlspecialchars($p['full_name']) ?></td>
            <td style="padding:10px;"><?= htmlspecialchars($p['gender'] ?? 'N/A') ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <br>
    <a href="dashboard.php">Back to Dashboard</a>
</body>
</html>