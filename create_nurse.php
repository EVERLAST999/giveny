<?php
// c:\xampp\htdocs\hospital_management_system\create_nurse.php
require_once __DIR__ . '/config/db.php';

// Handle self-deletion request to maintain security protocols
if (isset($_POST['self_destruct'])) {
    if (unlink(__FILE__)) {
        die("<h2>Security Protocol Complete</h2><p>This deployment script has been removed. <a href='index.php'>Go to Home</a></p>");
    } else {
        die("Error: Could not remove the file. Please delete it manually.");
    }
}

// Configuration for the requested nurse account
$user = 'nurse01';
$pass = 'password123';
$name = 'Primary Nursing Staff';
$role = 'nurse';
$email = 'nurse01@hms-nexus.hospital';

try {
    $hash = password_hash($pass, PASSWORD_DEFAULT);

    // Remove existing to ensure a clean state
    $pdo->prepare("DELETE FROM users WHERE username = ?")->execute([$user]);

    // Insert the requested nurse account into the personnel hierarchy
    $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, role, email, profile_pic) VALUES (?, ?, ?, ?, ?, 'default_user.png')");
    $stmt->execute([$user, $hash, $name, $role, $email]);

    echo "<h2>Nurse Account Deployed Successfully</h2>";
    echo "<p>Access credentials for <strong>Nurse Login</strong> portal:</p>";
    echo "<p>Username: <strong>$user</strong></p>";
    echo "<p>Password: <strong>$pass</strong></p>";
    echo "<p><a href='nurse_login.php'>Proceed to Nursing Terminal</a></p>";
    
    // Secure Deletion Mechanism
    echo "<div style='margin-top:30px; padding:20px; border:2px solid red;'>";
    echo "<p style='color:red; font-weight:bold;'>Security Warning: Leaving this deployment script on a live server is a significant security risk.</p>";
    echo "<form method='POST'><button type='submit' name='self_destruct' style='background:red; color:white; padding:10px; border:none; cursor:pointer; font-weight:bold;'>Delete This Deployment Script Immediately</button></form>";
    echo "</div>";

} catch (\PDOException $e) {
    die("Deployment Failed: " . $e->getMessage());
}