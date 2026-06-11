<?php
header('Content-Type: application/json');
require_once 'config/db.php';
try {
    // Simple query to verify connection is alive
    $pdo->query("SELECT 1");
    echo json_encode(['status' => 'Secure', 'connected' => true]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'Disconnected', 'connected' => false]);
}