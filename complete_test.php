<?php
require_once __DIR__ . '/config/config.php';
require_role(['lab_tech', 'admin']);

$id = $_GET['id'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Changed 'result' to 'results' to match likely schema
    $stmt = $pdo->prepare("UPDATE lab_requests SET results = ?, status = 'completed' WHERE id = ?");
    $stmt->execute([$_POST['result'], $id]);
    
    set_flash('success', 'Results posted back to doctor.');
    redirect(BASE_URL . '/lab_dashboard.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Complete Test - HMS</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        textarea { width: 100%; height: 150px; padding: 12px; margin: 15px 0; border: 1px solid #ddd; border-radius: 6px; }

        .sidebar { width: 60px; height: 100vh; background: #2c3e50; color: white; position: fixed; padding-top: 20px; transition: width 0.3s; overflow-x: hidden; z-index: 1000; }
        .sidebar:hover { width: 250px; }
        .sidebar h2 { font-size: 1.2em; padding: 10px 15px; white-space: nowrap; border-bottom: 2px solid #28a745; margin-bottom: 10px; }
        .sidebar a { display: block; padding: 15px 20px; color: white; text-decoration: none; border-bottom: 1px solid #34495e; white-space: nowrap; }
        .sidebar a.active { background: #10b981; border-left: 4px solid white; font-weight: bold; }
        .sidebar .link-text { display: none; }
        .sidebar:hover .link-text { display: inline; margin-left: 10px; }
        .sidebar .symbol { font-size: 1.2em; width: 25px; display: inline-block; text-align: center; }
        .main-content { margin-left: 60px; padding: 20px; transition: margin-left 0.3s; }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2><span class="symbol">&#9733;</span><span class="link-text">HMS Laboratory</span></h2>
        <a href="lab_dashboard.php"><span class="symbol">&#9883;</span><span class="link-text">Active Test Queue</span></a>
        <a href="chat.php"><span class="symbol">&#9993;</span><span class="link-text">Staff Chat</span></a>
        <a href="logout.php" style="color: #ff6b6b; margin-top: 40px;"><span class="symbol">&#10150;</span><span class="link-text">Logout</span></a>
    </div>
    <div class="main-content">
        <div class="card">
            <h2>Record Test Findings</h2>
            <p>Entering results for Request ID: #<?= htmlspecialchars($id) ?></p>
<form method="POST">
                <textarea name="result" placeholder="Enter detailed diagnostic findings here..." required></textarea>
                <div style="display:flex; gap:10px; justify-content: flex-end;">
                    <a href="lab_dashboard.php" style="padding:10px; text-decoration:none; color:#777;">Cancel</a>
                    <button type="submit" class="btn-pro">Complete & Post to Doctor</button>
                </div>
</form>
        </div>
    </div>
</body>
</html>