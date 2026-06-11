<?php
// 🔐 SESSION SECURITY GUARD: Initialize session cleanly if not already fired by dashboard.php
if (session_status() === PHP_SESSION_NONE) { 
    session_start(); 
}
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') { 
    exit("Unauthorized Access Attempt."); 
}

// 🗄️ DATABASE CONNECTIVITY GUARD: Safely pull in core configuration parameters if running standalone
if (!isset($pdo)) {
    if (file_exists('config/db.php')) {
        require_once 'config/db.php';
    } elseif (file_exists('../config/db.php')) {
        require_once '../config/db.php';
    } else {
        exit("System Error: Critical file 'config/db.php' could not be located on this server layout.");
    }
}

$msg = '';
$err_msg = '';

// ➕ HANDLE: Staff Account Provisioning Form Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_user'])) {
    $user_name = trim($_POST['username']);
    $pwd = password_hash(trim($_POST['password']), PASSWORD_DEFAULT);
    $f_name = trim($_POST['full_name']);
    $sys_role = $_POST['role'];

    try {
        $ins = $pdo->prepare("INSERT INTO users (username, password, full_name, role, profile_pic) VALUES (?, ?, ?, ?, 'default_user.png')");
        if ($ins->execute([$user_name, $pwd, $f_name, $sys_role])) {
            $msg = "System User Account Registered Successfully.";
            
            // 🩺 DOCTOR LINKAGE: If the new account is a medical practitioner, 
            // initialize their record in the doctors table so they appear in assignment lists.
            if ($sys_role === 'doctor') {
                $new_id = $pdo->lastInsertId();
                $ins_doc = $pdo->prepare("INSERT INTO doctors (user_id, department_id, specialization) VALUES (?, 1, 'General Medicine')");
                $ins_doc->execute([$new_id]);
            }
        }
    } catch (\PDOException $e) {
        $err_msg = "Registration Error: Username might already exist. Details: " . $e->getMessage();
    }
}

// 📝 HANDLE: Staff Profile Updates (Including Image Uploads)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_user'])) {
    $edit_id = intval($_POST['user_id']);
    $f_name = trim($_POST['full_name']);
    $sys_role = $_POST['role'];
    
    // Fetch the current user record to retain old values if nothing changes
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->execute([$edit_id]);
    $existing_user = $stmt->fetch();

    if ($existing_user) {
        $profile_pic_filename = $existing_user['profile_pic'];

        // Check if a new file is being uploaded
        if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] == 0) {
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
            $file_info = pathinfo($_FILES['profile_pic']['name']);
            $extension = strtolower($file_info['extension']);

            if (in_array($extension, $allowed_extensions)) {
                // Generate a unique filename using username to keep assets organized
                $profile_pic_filename = $existing_user['username'] . '_' . time() . '.' . $extension;
                $target_directory = 'assets/images/' . $profile_pic_filename;

                // Move file from temporary space to local assets folder
                if (!move_uploaded_file($_FILES['profile_pic']['tmp_name'], $target_directory)) {
                    $err_msg = "Warning: Failed to save uploaded file to directory disk path.";
                }
            } else {
                $err_msg = "Invalid file extension format. Only JPG, JPEG, PNG, and GIF allowed.";
            }
        }

        // If no file error blocked the process, update the database record
        if (empty($err_msg)) {
            $upd = $pdo->prepare("UPDATE users SET full_name = ?, role = ?, profile_pic = ? WHERE user_id = ?");
            if ($upd->execute([$f_name, $sys_role, $profile_pic_filename, $edit_id])) {
                
                // 🩺 ENSURE DOCTOR REGISTRY: If the role is set to 'doctor', verify a record exists in the doctors table.
                if ($sys_role === 'doctor') {
                    $check_doc = $pdo->prepare("SELECT doctor_id FROM doctors WHERE user_id = ?");
                    $check_doc->execute([$edit_id]);
                    if (!$check_doc->fetch()) {
                        $pdo->prepare("INSERT INTO doctors (user_id, department_id, specialization) VALUES (?, 1, 'General Medicine')")->execute([$edit_id]);
                    }
                }

                $msg = "User structural matrix updated successfully.";
                
                // If editing your own logged-in admin account, sync the session name instantly
                if ($edit_id === intval($_SESSION['user_id'])) {
                    $_SESSION['full_name'] = $f_name;
                }
            } else {
                $err_msg = "Failed to run update statement routine.";
            }
        }
    }
}

// ❌ HANDLE: Secure Account Deletion Action
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $target_id = intval($_GET['id']);
    
    if ($target_id === intval($_SESSION['user_id'])) {
        $err_msg = "Security Restriction: You cannot delete your own active administrator account.";
    } else {
        try {
            $del = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
            $del->execute([$target_id]);
            $msg = "User record successfully removed from the system hierarchy.";
        } catch (\PDOException $e) {
            if ($e->getCode() == '23000') {
                $err_msg = "Database Integrity Guard: Cannot remove this user. This personnel account is actively linked to historical clinical records.";
            } else {
                $err_msg = "Database Deletion Error: " . $e->getMessage();
            }
        }
    }
}

// Fetch user profile values if the edit link is triggered
$user_to_edit = null;
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $edit_target_id = intval($_GET['id']);
    $edit_stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
    $edit_stmt->execute([$edit_target_id]);
    $user_to_edit = $edit_stmt->fetch();
}

// Fetch Counters Metrics safely using existing open connection
$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_patients = $pdo->query("SELECT COUNT(*) FROM patients")->fetchColumn();

// Fetch current administrator profile picture
$stmt_me = $pdo->prepare("SELECT profile_pic FROM users WHERE user_id = ?");
$stmt_me->execute([$_SESSION['user_id']]);
$me_data = $stmt_me->fetch();
$current_avatar = "assets/images/" . (!empty($me_data['profile_pic']) ? $me_data['profile_pic'] : 'default_user.png');

// Fetch live user rows
$usersList = $pdo->query("SELECT user_id, username, full_name, role, profile_pic FROM users ORDER BY user_id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Portal - Hierarchy Management</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        body { display: block; } /* Standardize block layout for admin dashboard components */
        header { display: flex; align-items: center; justify-content: space-between; background: #2c3e50; color: white; padding: 15px 40px; margin-bottom: 20px; border-radius: 6px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        .header-avatar { width: 50px; height: 50px; border-radius: 50%; border: 2px solid rgba(255,255,255,0.8); object-fit: cover; }
        .metrics-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }
        .metric-card {
            background: #fff;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            border-top: 4px solid var(--primary);
        }
        .metric-card.patients-card { border-top-color: var(--secondary); }
        .metric-number { font-size: 2.5em; font-weight: bold; color: var(--dark); margin-top: 5px; }
        .metric-label { font-size: 1em; color: #7f8c8d; text-transform: uppercase; letter-spacing: 1px; }
        
        .grid-2 { display: grid; grid-template-columns: 1fr 1.2fr; gap: 30px; align-items: start; }
        
        .badge { padding: 4px 8px; border-radius: 12px; font-size: 0.75em; font-weight: bold; text-transform: uppercase; }
        .bg-approved { background: #e8f5e9; color: #2e7d32; border: 1px solid #c8e6c9; }

        form label { display: block; margin: 10px 0 5px; font-weight: 600; color: var(--secondary); font-size: 0.85em; text-transform: uppercase; }
        form input, form select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; font-family: inherit; margin-bottom: 5px; }
        form button { width: 100%; padding: 12px; background: var(--primary); color: white; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; transition: 0.3s; font-size: 1em; }
        form button:hover { background: #2980b9; }

        .btn-action {
            padding: 6px 12px;
            text-decoration: none;
            border-radius: 4px;
            font-size: 0.75em;
            font-weight: bold;
            display: inline-block;
            margin: 2px;
        }
        .btn-edit-link { background-color: var(--secondary); color: white; }
        .btn-delete-link { background-color: var(--danger); color: white; }
        .btn-id-link { background-color: var(--success); color: #ffffff !important; }
        
        .staff-avatar-cell { display: flex; align-items: center; gap: 12px; }
        .staff-profile-img { width: 40px; height: 40px; object-fit: cover; border-radius: 50%; border: 2px solid #ddd; background-color: #f1f2f6; }
        .form-container-box { background: #fff; padding: 20px; border-radius: 6px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); margin-bottom: 20px; }
    </style>
</head>
<body>
    <?php if (basename($_SERVER['PHP_SELF']) === 'admin.php'): ?>
    <header>
        <div>
            <h1 style="margin:0; font-size: 1.6em;">ADMINISTRATIVE PROVISIONING HUB</h1>
            <p style="margin:5px 0 0 0; opacity: 0.8;">Active Manager: <?= htmlspecialchars($_SESSION['full_name'] ?? 'System Admin') ?></p>
        </div>
        <img src="<?= $current_avatar ?>" alt="Admin Profile" class="header-avatar">
    </header>
    <nav style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
        <a href="admin_dashboard.php" class="btn-pro" style="background: var(--secondary);">← Back to Master Dashboard</a>
        <a href="logout.php" style="background: var(--danger); color: white; text-decoration: none; padding: 10px 20px; border-radius: 4px; font-weight: bold;">Secure Logout</a>
    </nav>
    <?php endif; ?>

    <div class="container">
        <?php if($msg): ?>
            <div style="background-color: #d4edda; color: #155724; padding: 12px; margin-bottom: 20px; border-radius: 4px; border-left: 5px solid var(--success); font-weight: bold;">
                ✅ <?= htmlspecialchars($msg) ?>
            </div>
        <?php endif; ?>
        
        <?php if($err_msg): ?>
            <div style="background-color: #f8d7da; color: #721c24; padding: 12px; margin-bottom: 20px; border-radius: 4px; border-left: 5px solid var(--danger); font-weight: bold;">
                ⚠️ <?= htmlspecialchars($err_msg) ?>
            </div>
        <?php endif; ?>
        
        <div class="metrics-row">
            <div class="metric-card">
                <span class="metric-label">Total Registered Personnel</span>
                <span class="metric-number"><?= $total_users ?></span>
            </div>
            <div class="metric-card patients-card">
                <span class="metric-label">Total Admitted Patients</span>
                <span class="metric-number"><?= $total_patients ?></span>
            </div>
        </div>

        <div class="grid-2">
            <div>
                <?php if ($user_to_edit): ?>
                    <div class="form-container-box" style="border: 2px solid var(--secondary);">
                        <h3 style="color:var(--secondary); margin-top:0;">Modify Personnel Profile</h3>
                        <p style="font-size:0.85em; color:#7f8c8d; margin-bottom:15px;">Modifying account settings for: <strong>@<?= htmlspecialchars($user_to_edit['username']) ?></strong></p>
                        
                        <form method="POST" enctype="multipart/form-data" autocomplete="off">
                            <input type="hidden" name="user_id" value="<?= $user_to_edit['user_id'] ?>">

                            <label>Full Structural Name</label>
                            <input type="text" name="full_name" value="<?= htmlspecialchars($user_to_edit['full_name']) ?>" required>
                            
                            <label>Domain Assignment</label>
                            <select name="role" required>
                                <option value="admin" <?= $user_to_edit['role'] == 'admin' ? 'selected' : '' ?>>Admin</option>
                                <option value="receptionist" <?= $user_to_edit['role'] == 'receptionist' ? 'selected' : '' ?>>Receptionist</option>
                                <option value="doctor" <?= $user_to_edit['role'] == 'doctor' ? 'selected' : '' ?>>Doctor</option>
                                <option value="nurse" <?= $user_to_edit['role'] == 'nurse' ? 'selected' : '' ?>>Nurse</option>
                                <option value="lab_tech" <?= $user_to_edit['role'] == 'lab_tech' ? 'selected' : '' ?>>Lab Technician</option>
                                <option value="pharmacist" <?= $user_to_edit['role'] == 'pharmacist' ? 'selected' : '' ?>>Pharmacist</option>
                                <option value="cashier" <?= $user_to_edit['role'] == 'cashier' ? 'selected' : '' ?>>Cashier</option>
                            </select>

                            <label>Profile Picture</label>
                            <input type="file" name="profile_pic" accept="image/*" style="padding:5px; border:1px solid #ddd; width:100%; margin-bottom:10px; background:#fff;">
                            
                            <div style="display:flex; gap:10px; margin-top:15px;">
                                <button type="submit" name="update_user" style="background:var(--success); flex:2;">Save Profile Updates</button>
                                <a href="admin.php" style="background:#7f8c8d; color:#fff; text-decoration:none; display:inline-block; padding:10px; text-align:center; border-radius:4px; font-weight:bold; flex:1; font-size:0.9em;">Cancel</a>
                            </div>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="form-container-box">
                        <h3 style="margin-top:0;">Provision New Staff Account</h3>
                        <form method="POST" autocomplete="off">
                            <label>Username</label>
                            <input type="text" name="username" required>
                            
                            <label>Password</label>
                            <input type="password" name="password" required>
                            
                            <label>Full Structural Name</label>
                            <input type="text" name="full_name" required placeholder="e.g. Mohamed Ally">
                            
                            <label>Domain Assignment</label>
                            <select name="role">
                                <option value="admin">Admin</option>
                                <option value="receptionist">Receptionist</option>
                                <option value="doctor">Doctor</option>
                                <option value="nurse">Nurse</option>
                                <option value="lab_tech">Lab Technician</option>
                                <option value="pharmacist">Pharmacist</option>
                                <option value="cashier">Cashier</option>
                            </select>
                            <button type="submit" name="create_user" style="margin-top:10px;">Register & Deploy Account</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
            
            <div>
                <h3 style="margin-top: 0;">Active Registered Personnel</h3>
                <div style="max-height: 600px; overflow-y: auto; border: 1px solid #ddd; border-radius: 8px; background: #fff;">
                    <table class="data-table" style="margin-top: 0;">
                        <thead>
                            <tr>
                                <th>Personnel Profile</th>
                                <th>Domain</th>
                                <th style="text-align: center; width: 130px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($usersList as $u): 
                                $user_img = "assets/images/" . (!empty($u['profile_pic']) ? $u['profile_pic'] : 'default_user.png');
                            ?>
                            <tr>
                                <td>
                                    <div class="staff-avatar-cell">
                                        <img src="<?= $user_img ?>" alt="Avatar" class="staff-profile-img">
                                        <div>
                                            <strong><?= htmlspecialchars($u['full_name']) ?></strong><br>
                                            <span style="font-size:0.85em; color:#7f8c8d;">@<?= htmlspecialchars($u['username']) ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge bg-approved"><?= htmlspecialchars($u['role']) ?></span></td>
                                <td style="text-align: center; white-space: nowrap;">
                                    <a href="admin.php?action=edit&id=<?= $u['user_id'] ?>" class="btn-action btn-edit-link">Edit</a>
                                    <a href="admin.php?action=delete&id=<?= $u['user_id'] ?>" 
                                       class="btn-action btn-delete-link" 
                                       onclick="return confirm('Are you sure you want to completely remove this user record from the system layout?');">
                                        Delete
                                    </a>
                                    <a href="admin_id_card_generator.php?entity_type=staff&entity_id=<?= $u['user_id'] ?>" class="btn-action btn-id-link">Generate ID</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</body>
</html>