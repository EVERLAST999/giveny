<?php
require_once 'config/db.php';
$username = 'admin'; // Change if your test account is named differently

$stmt = $pdo->prepare("SELECT username, password, role FROM users WHERE username = ?");
$stmt->execute([$username]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("CRITICAL: User '$username' does not exist in the database.");
}

echo "<h3>Database Truth Dump:</h3>";
echo "Username: " . $user['username'] . "<br>";
echo "Role found in DB: [" . $user['role'] . "]<br>";
echo "Password Hash in DB: " . $user['password'] . "<br>";

$role_match = ($user['role'] === 'lab_tech');
echo "Is role exactly 'lab_tech'? " . ($role_match ? "YES" : "NO");
?>