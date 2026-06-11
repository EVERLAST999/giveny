<?php
// 1. Core Environment: Use the central db connection
require_once __DIR__ . '/config/db.php';

// Handle self-deletion request
if (isset($_POST['self_destruct'])) {
    if (unlink(__FILE__)) {
        die("<h2>Security Protocol Complete</h2><p>This deployment script has been removed. <a href='index.php'>Go to Home</a></p>");
    } else {
        die("Error: Could not remove the file. Please delete it manually.");
    }
}

// 2. Configuration Parameters
$user = 'admin01';
$pass = 'password123';
$name = 'Mohamed Ally Mkaboga';
$role = 'admin';
$rank = 10; // Admin level

// 3. Deployment Logic
try {
    $hash = password_hash($pass, PASSWORD_DEFAULT);

    // Remove existing to ensure a clean state
    $pdo->prepare("DELETE FROM users WHERE username = ?")->execute([$user]);

    // Insert with new clearance_level column
    $stmt = $pdo->prepare("
        INSERT INTO users (username, password, full_name, role, clearance_level, profile_pic) 
        VALUES (?, ?, ?, ?, ?, 'default_user.png')
    ");
    
    $stmt->execute([$user, $hash, $name, $role, $rank]);

    // 4. Clean Interface
    echo "<h2>Admin Account Deployed Successfully</h2>";
    echo "<p>Credential: <strong>$user</strong> / <strong>$pass</strong></p>";
    echo "<a href='index.php'>Go to Login</a>";
    
    // Secure Deletion Mechanism
    echo "<div style='margin-top:30px; padding:20px; border:2px solid red;'>";
    echo "<p style='color:red; font-weight:bold;'>Security Warning: This file is a major security risk if left on the server.</p>";
    echo "<form method='POST'><button type='submit' name='self_destruct' style='background:red; color:white; padding:10px; border:none; cursor:pointer; font-weight:bold;'>Delete This Setup Script Permanently</button></form>";
    echo "</div>";

} catch (\PDOException $e) {
    die("Deployment Failed: " . $e->getMessage());
}
?>