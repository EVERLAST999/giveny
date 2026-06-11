<?php
require_once 'config/db.php';
$msgs = $pdo->query("SELECT * FROM staff_chat ORDER BY created_at DESC LIMIT 10");
foreach ($msgs as $m) {
    echo "<div><strong>" . htmlspecialchars($m['sender_name']) . ":</strong> " . htmlspecialchars($m['message']) . "</div>";
}
?>