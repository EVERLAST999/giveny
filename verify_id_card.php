<?php
// C:\xampp\htdocs\hospital_management_system\verify_id_card.php
require_once __DIR__ . '/config/config.php';

$entity_type = $_GET['type'] ?? null;
$entity_id = $_GET['id'] ?? null;
$verification_status = 'Invalid';
$entity_details = null;

if ($entity_type && $entity_id) {
    try {
        if ($entity_type === 'staff') {
            $stmt = $pdo->prepare("SELECT user_id as id, full_name, role, profile_pic FROM users WHERE user_id = ?");
            $stmt->execute([$entity_id]);
            $entity_details = $stmt->fetch();
            if ($entity_details) {
                $entity_details['type_label'] = 'Staff Member';
                $verification_status = 'Valid';
            }
        } elseif ($entity_type === 'patient') {
            $stmt = $pdo->prepare("SELECT patient_id as id, full_name, 'Patient' as role, profile_pic FROM patients WHERE patient_id = ?");
            $stmt->execute([$entity_id]);
            $entity_details = $stmt->fetch();
            if ($entity_details) {
                $entity_details['type_label'] = 'Registered Patient';
                $verification_status = 'Valid';
            }
        }
    } catch (PDOException $e) {
        error_log("ID Card Verification Error: " . $e->getMessage());
        $verification_status = 'Error';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>ID Card Verification - HMS Nexus</title>
    <link rel="icon" href="<?= $system_favicon ?>" sizes="any">
    <link rel="apple-touch-icon" href="<?= $system_favicon ?>">
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f1f5f9; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
        .verification-box {
            background: white; padding: 40px; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            text-align: center; max-width: 450px; width: 90%; border-top: 5px solid;
        }
        .status-valid { border-color: #22c55e; }
        .status-invalid { border-color: #ef4444; }
        .status-error { border-color: #f59e0b; }
        .status-icon { font-size: 60px; margin-bottom: 20px; }
        .valid-color { color: #22c55e; }
        .invalid-color { color: #ef4444; }
        .error-color { color: #f59e0b; }
        .details-section { text-align: left; margin-top: 25px; padding-top: 20px; border-top: 1px dashed #eee; }
        .details-section p { margin: 8px 0; font-size: 0.95em; }
        .details-section strong { display: inline-block; width: 120px; color: #555; }
        .profile-pic { width: 100px; height: 100px; border-radius: 50%; object-fit: cover; margin-bottom: 15px; border: 3px solid #eee; }
    </style>
</head>
<body>
    <div class="verification-box status-<?= strtolower($verification_status) ?>">
        <?php if ($verification_status === 'Valid'): ?>
            <div class="status-icon valid-color">✓</div>
            <h2 class="valid-color">ID Card Verified</h2>
            <p>This identification card is authentic and registered with HMS Nexus.</p>
            <div class="details-section">
                <img src="assets/images/<?= htmlspecialchars($entity_details['profile_pic'] ?? 'default_user.png') ?>" alt="Profile Picture" class="profile-pic">
                <p><strong>Type:</strong> <?= htmlspecialchars($entity_details['type_label']) ?></p>
                <p><strong>Full Name:</strong> <?= htmlspecialchars($entity_details['full_name']) ?></p>
                <p><strong>Role:</strong> <?= htmlspecialchars(ucfirst($entity_details['role'])) ?></p>
                <p><strong>ID Number:</strong> <?= htmlspecialchars($entity_details['id']) ?></p>
            </div>
        <?php else: ?>
            <div class="status-icon invalid-color">✕</div>
            <h2 class="invalid-color">Verification Failed</h2>
            <p>This ID card could not be verified or is invalid. Please contact administration.</p>
        <?php endif; ?>
        <p style="margin-top: 30px; font-size: 0.8em; color: #777;">HMS Nexus Central Command</p>
    </div>
</body>
</html>