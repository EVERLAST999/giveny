<?php
session_start();
require_once 'config/db.php';

if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
    $stmt->execute([$_SESSION['user_id']]);
    $count = $stmt->fetchColumn();
    echo json_encode(['unread' => $count]);
} else {
    echo json_encode(['unread' => 0]);
}