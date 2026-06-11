<?php
require_once 'config/db.php';

echo "<h3>HMS Security Audit: Password Migration</h3>";

try {
    // 1. Audit Users Table
    $users = $pdo->query("SELECT user_id, password FROM users")->fetchAll();
    $user_count = 0;

    foreach ($users as $user) {
        $info = password_get_info($user['password']);
        // info['algo'] === 0 means it's not a recognized hash (plain text)
        if ($info['algo'] === 0) {
            $new_hash = password_hash($user['password'], PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?")->execute([$new_hash, $user['user_id']]);
            $user_count++;
        }
    }

    // 2. Audit Patients Table
    $patients = $pdo->query("SELECT patient_id, password FROM patients")->fetchAll();
    $patient_count = 0;

    foreach ($patients as $patient) {
        if (empty($patient['password'])) continue;
        $info = password_get_info($patient['password']);
        if ($info['algo'] === 0) {
            $new_hash = password_hash($patient['password'], PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE patients SET password = ? WHERE patient_id = ?")->execute([$new_hash, $patient['patient_id']]);
            $patient_count++;
        }
    }

    echo "Audit Complete.<br>";
    echo "Staff accounts secured: $user_count<br>";
    echo "Patient accounts secured: $patient_count<br>";
    echo "<p><a href='index.php'>Return to Nexus</a></p>";
} catch (PDOException $e) {
    die("Migration Failed: " . $e->getMessage());
}