<?php
require_once 'config/db.php';

// Debug: Check if data is arriving from the form
if(isset($_POST['diagnostic_price'])) {
    $stmt = $pdo->prepare("UPDATE visits SET lab_request = ?, diagnostic_price = ? WHERE id = ?");
    $stmt->execute([$_POST['lab_request'], $_POST['diagnostic_price'], $_POST['visit_id']]);
    echo "Saved! Price: " . $_POST['diagnostic_price'];
} else {
    echo "Error: No price received.";
}
?>