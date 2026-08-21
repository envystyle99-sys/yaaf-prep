<?php
// profile.php
session_start();
require_once 'includes/database.php';
require_once 'includes/auth.php';

if (!isUserLoggedIn()) {
    header("Location: login.php?redirect=profile");
    exit();
}

$db = Database::getInstance();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

// Get user data
$user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $full_name = $_POST['full_name'];
        $email = $_POST['email'];
        $student_id = $_POST['student_id'] ?: NULL;
        $level = $_POST['level'];
        
        // Check if email is changed and available
        if ($email !== $user['email']) {
            $check = $conn->query("SELECT id FROM users WHERE email = '$email' AND id != $user_id");
            if ($check->num_rows > 0) {
                $error = "Email already taken by another user";
            } else {
                $stmt = $conn->prepare("UPDATE users SET email = ? WHERE id = ?");
                $stmt->bind_param("si", $email, $user_id);
                $stmt->execute();
            }
        }
        
        if (!isset($error)) {
            $stmt = $conn->prepare("
                UPDATE users SET 
                    full_name = ?, 
                    student_id = ?, 
                    level = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            
            $stmt->bind_param("sssi", $full_name, $student_id, $level, $user_id);
            
            if ($stmt->execute()) {
                $_SESSION['message'] = "Profile updated successfully";
                // Update session
                $_SESSION['user']['full_name'] = $full_name;
                $_SESSION['user']['email'] = $email;
                $_SESSION['user']['student_id'] = $student_id;
                $_SESSION['user']['level'] = $level;
                
                header("Location: profile.php");
                exit();
            } else {
                $error = "Error updating profile: " . $conn->error;
            }
        }
    }
    
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Verify current password
        if (password_verify($current_password, $user['password_hash'])) {
            if ($new_password === $confirm_password) {
                if (strlen($new_password) >= 6) {
                    $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                    $conn->query("UPDATE users SET password_hash = '$new_hash' WHERE id = $user_id");
                    
                    $success = "Password changed successfully";
                } else {
                    $error = "New password must be at least 6 characters";
                }
            } else {
                $error = "New passwords do not match";
            }
        } else {
            $error = "Current password is incorrect";
        }
    }
    
    // Handle profile picture upload
    if (isset($_POST['upload_photo']) && isset($_FILES['profile_picture'])) {
        if ($_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/profile/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // Validate image
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $file_type = $_FILES['profile_picture']['type'];
            
            if (in_array($file_type, $allowed_types)) {
                // Delete old profile picture if exists
                if ($user['profile_picture'] && file_exists($user['profile_picture'])) {
                    unlink($user['profile_picture']);
                }
                
                // Generate unique filename
                $ext = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
                $filename = 'user_' . $user_id . '_' . time() . '.' . $ext;
                $target_path = $upload_dir . $filename;
                
                if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $target_path)) {
                    $profile_picture = $upload_dir . $filename;
                    $conn->query("UPDATE users SET profile_picture = '$profile_picture' WHERE id = $user_id");
                    $_SESSION['user']['profile_picture'] = $profile_picture;
                    $success = "Profile picture updated successfully";
                } else {
                    $error = "Error uploading file";
                }
            } else {
                $error = "Only JPG, PNG, and GIF files are allowed";
            }
        }
    }
}

// Get user stats
$stats = $conn->query("
    SELECT 
        COUNT(*) as total_tests,
        AVG(percentage) as avg_score,
        SUM(num_questions) as total_questions,
        MAX(percentage) as best_score
    FROM test_sessions 
    WHERE user_id = $user_id AND completed = 1
")->fetch_assoc();

// Get recent achievements
$achievements = $conn->query("
    SELECT * FROM user_achievements 
    WHERE user_id = $user_id 
    ORDER BY achieved_at DESC 
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - YAAF Prep</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .profile-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px 20px;
        }
        
        .profile-header {
            display: flex;
            gap: 40px;
            margin-bottom: 40px;
            align-items: center;
        }
        
        .profile-avatar {
            position: relative;
        }
        
        .avatar-circle {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            overflow: hidden;
            border: 4px solid white;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .avatar-circle img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .avatar-upload {
            position: absolute;
            bottom: 10px;
            right: 10px;
            background: #1e40af;
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
        }
        
        .profile-info h1 {
            margin-bottom: 10px;
        }
        
        .profile-level {
            display: inline-block;
            padding: 6px 15px;
            background: #1e40af;
            color: white;
            border-radius: 20px;
            font-size: 14px;
            margin-bottom: 15px;
        }
        
        .profile-stats {
            display: flex;
            gap: 30px;
            margin-top: 20px;
        }
        
        .stat-item {
            text-align: center;
        }
        
        .stat-number {
            font-size: 24px;
            font-weight: bold;
            color: #1e40af;
            margin-bottom: 5px;
        }
        
        .profile-tabs {
            display: flex;
            border-bottom: 2px solid #e5e7eb;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        
        .profile-tab {
            padding: 15px 30px;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .profile-tab:hover {
            color: #1e40af;
            background: #f0f7ff;
        }
        
        .profile-tab.active {
            color: #1e40af;
            border-bottom-color: #1e40af;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .profile-section {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
        
        .password-strength {
            margin-top: 5px;
            font-size: 14px;
        }
        
        .strength-weak { color: #ef4444; }
        .strength-medium { color: #f59e0b; }
        .strength-strong { color: #10b981; }
        
        .achievement-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 20px;
        }
        
        .achievement-card {
            background: #f8fafc;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            border: 2px solid #e5e7eb;
        }
        
        .achievement-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            color: white;
            font-size: 24px;
        }
        
        .achievement-date {
            font-size: 12px;
            color: #6b7280;
            margin-top: 10px;
        }
        
        .danger-zone {
            background: #fef2f2;
            border: 2px solid #ef4444;
            border-radius: 12px;
            padding: 25px;
            margin-top: 30px;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 12px;
            max-width: 500px;
            width: 90%;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="profile-container">
        <!-- Profile Header -->
        <div class="profile-header">
            <div class="profile-avatar">
                <div class="avatar-circle">
                    <?php if ($user['profile_picture']): ?>
                    <img src="<?= htmlspecialchars($user['profile_picture']) ?>" alt="Profile Picture">
                    <?php else: ?>
                    <div style="width: 100%; height: 100%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
                         display: flex; align-items: center; justify-content: center; color: white; font-size: 48px;">
                        <?= strtoupper(substr($user['full_name'], 0, 1)) ?>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="avatar-upload" onclick="showUploadModal()">
                    <i class="fas fa-camera"></i>
                </div>
            </div>
            
            <div class="profile-info">
                <h1><?= htmlspecialchars($user['full_name']) ?></h1>
                <div class="profile-level"><?= $user['level'] ?> Student</div>
                <p><i class="fas fa-envelope"></i> <?= htmlspecialchars($user['email']) ?></p>
                <?php if ($user['student_id']): ?>
                <p><i class="fas fa-id-card"></i> Student ID: <?= htmlspecialchars($user['student_id']) ?></p>
                <?php endif; ?>
                <p><i class="fas fa-calendar"></i> Member since: <?= date('F Y', strtotime($user['created_at'])) ?></p>
                
                <div class="profile-stats">
                    <div class="stat-item">
                        <div class="stat-number"><?= $stats['total_tests'] ?? 0 ?></div>
                        <div>Tests Taken</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?= round($stats['avg_score'] ?? 0, 1) ?>%</div>
                        <div>Avg. Score</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?= $stats['total_questions'] ?? 0 ?></div>
                        <div>Questions</div>
                    </div>
                </div>
            </div>
        </div>
        
        <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-success">
            <?= $_SESSION['message'] ?>
            <?php unset($_SESSION['message']); ?>
        </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i> <?= $error ?>
        </div>
        <?php endif; ?>
        
        <?php if (isset($success)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?= $success ?>
        </div>
        <?php endif; ?>
        
        <!-- Profile Tabs -->
        <div class="profile-tabs">
            <div class="profile-tab active" onclick="showTab('profile')">
                <i class="fas fa-user"></i> Profile Info
            </div>
            <div class="profile-tab" onclick="showTab('password')">
                <i class="fas fa-key"></i> Change Password
            </div>
            <div class="profile-tab" onclick="showTab('achievements')">
                <i class="fas fa-trophy"></i> Achievements
            </div>
            <div class="profile-tab" onclick="showTab('preferences')">
                <i class="fas fa-cog"></i> Preferences
            </div>
        </div>
        
        <!-- Profile Info Tab -->
        <div id="profile-tab" class="tab-content active">
            <div class="profile-section">
                <h2 style="margin-bottom: 25px;">Personal Information</h2>
                
                <form method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Full Name *</label>
                            <input type="text" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Email Address *</label>
                            <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Student ID (Optional)</label>
                            <input type="text" name="student_id" value="<?= htmlspecialchars($user['student_id'] ?? '') ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Level *</label>
                            <select name="level" required>
                                <option value="O-Level" <?= $user['level'] == 'O-Level' ? 'selected' : '' ?>>O-Level</option>
                                <option value="A-Level" <?= $user['level'] == 'A-Level' ? 'selected' : '' ?>>A-Level</option>
                            </select>
                        </div>
                    </div>
                    
                    <button type="submit" name="update_profile" class="btn-primary">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Change Password Tab -->
        <div id="password-tab" class="tab-content">
            <div class="profile-section">
                <h2 style="margin-bottom: 25px;">Change Password</h2>
                
                <form method="POST">
                    <div class="form-group">
                        <label>Current Password *</label>
                        <input type="password" name="current_password" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>New Password *</label>
                            <input type="password" name="new_password" id="new_password" 
                                   required onkeyup="checkPasswordStrength()">
                            <div id="password-strength" class="password-strength"></div>
                        </div>
                        
                        <div class="form-group">
                            <label>Confirm New Password *</label>
                            <input type="password" name="confirm_password" required>
                        </div>
                    </div>
                    
                    <div style="margin-top: 20px;">
                        <button type="submit" name="change_password" class="btn-primary">
                            <i class="fas fa-key"></i> Change Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Achievements Tab -->
        <div id="achievements-tab" class="tab-content">
            <div class="profile-section">
                <h2 style="margin-bottom: 25px;">Your Achievements</h2>
                
                <?php if (count($achievements) > 0): ?>
                <div class="achievement-grid">
                    <?php foreach ($achievements as $achievement): ?>
                    <div class="achievement-card">
                        <div class="achievement-icon">
                            <i class="fas fa-<?= $achievement['icon'] ?? 'trophy' ?>"></i>
                        </div>
                        <h4><?= htmlspecialchars($achievement['title']) ?></h4>
                        <p style="font-size: 14px; color: #4b5563;">
                            <?= htmlspecialchars($achievement['description']) ?>
                        </p>
                        <div class="achievement-date">
                            <?= date('M d, Y', strtotime($achievement['achieved_at'])) ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div style="text-align: center; padding: 40px; color: #6b7280;">
                    <i class="fas fa-trophy" style="font-size: 48px; margin-bottom: 20px;"></i>
                    <h3>No achievements yet</h3>
                    <p>Take more tests to unlock achievements!</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Preferences Tab -->
        <div id="preferences-tab" class="tab-content">
            <div class="profile-section">
                <h2 style="margin-bottom: 25px;">Account Preferences</h2>
                
                <form method="POST">
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="email_notifications" checked>
                            Receive email notifications
                        </label>
                    </div>
                    
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="show_progress" checked>
                            Show my progress on leaderboard
                        </label>
                    </div>
                    
                    <div class="form-group">
                        <label>Default test time limit</label>
                        <select name="default_time">
                            <option value="30">30 minutes</option>
                            <option value="45">45 minutes</option>
                            <option value="60" selected>60 minutes</option>
                            <option value="90">90 minutes</option>
                            <option value="120">120 minutes</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Questions per test</label>
                        <select name="questions_per_test">
                            <option value="10">10 questions</option>
                            <option value="20" selected>20 questions</option>
                            <option value="30">30 questions</option>
                            <option value="40">40 questions</option>
                            <option value="50">50 questions</option>
                        </select>
                    </div>
                    
                    <button type="submit" name="save_preferences" class="btn-primary">
                        <i class="fas fa-save"></i> Save Preferences
                    </button>
                </form>
            </div>
            
            <!-- Danger Zone -->
            <div class="danger-zone">
                <h3 style="color: #ef4444; margin-bottom: 15px;">
                    <i class="fas fa-exclamation-triangle"></i> Danger Zone
                </h3>
                <p style="margin-bottom: 20px;">
                    These actions are irreversible. Please proceed with caution.
                </p>
                
                <div style="display: flex; gap: 15px;">
                    <button type="button" class="btn-danger" onclick="showDeleteModal()">
                        <i class="fas fa-trash"></i> Delete Account
                    </button>
                    <button type="button" class="btn-danger" onclick="exportData()">
                        <i class="fas fa-download"></i> Export All Data
                    </button>
                    <button type="button" class="btn-secondary" onclick="clearHistory()">
                        <i class="fas fa-eraser"></i> Clear Test History
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Profile Picture Upload Modal -->
    <div id="uploadModal" class="modal">
        <div class="modal-content">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h3>Update Profile Picture</h3>
                <button type="button" onclick="closeUploadModal()" 
                        style="background: none; border: none; font-size: 24px; cursor: pointer;">
                    &times;
                </button>
            </div>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Select Image</label>
                    <input type="file" name="profile_picture" accept="image/*" required>
                    <p style="font-size: 14px; color: #6b7280; margin-top: 5px;">
                        Max size: 2MB. JPG, PNG, GIF allowed.
                    </p>
                </div>
                
                <div style="display: flex; gap: 15px; margin-top: 25px;">
                    <button type="button" class="btn-secondary" onclick="closeUploadModal()">
                        Cancel
                    </button>
                    <button type="submit" name="upload_photo" class="btn-primary">
                        <i class="fas fa-upload"></i> Upload
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Delete Account Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <div style="text-align: center;">
                <div style="width: 80px; height: 80px; background: #fee2e2; border-radius: 50%; 
                     display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                    <i class="fas fa-exclamation-triangle" style="font-size: 36px; color: #ef4444;"></i>
                </div>
                
                <h3 style="color: #ef4444;">Delete Account</h3>
                <p style="margin: 20px 0; line-height: 1.6;">
                    Are you sure you want to delete your account? This action cannot be undone.
                    All your test history, progress, and data will be permanently deleted.
                </p>
                
                <div style="margin: 25px 0;">
                    <label style="display: block; margin-bottom: 10px;">
                        <input type="checkbox" id="confirmDelete">
                        I understand this action is irreversible
                    </label>
                    
                    <div class="form-group" style="margin-top: 20px;">
                        <label>Enter your password to confirm:</label>
                        <input type="password" id="confirmPassword">
                    </div>
                </div>
                
                <div style="display: flex; gap: 15px; justify-content: center;">
                    <button type="button" class="btn-secondary" onclick="closeDeleteModal()">
                        Cancel
                    </button>
                    <button type="button" class="btn-danger" id="deleteButton" disabled
                            onclick="deleteAccount()">
                        <i class="fas fa-trash"></i> Delete Account Permanently
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Tab management
        function showTab(tabName) {
            // Update tabs
            document.querySelectorAll('.profile-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            event.target.classList.add('active');
            
            // Show selected tab content
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            document.getElementById(tabName + '-tab').classList.add('active');
        }
        
        // Password strength checker
        function checkPasswordStrength() {
            const password = document.getElementById('new_password').value;
            const strength = document.getElementById('password-strength');
            
            if (!password) {
                strength.textContent = '';
                return;
            }
            
            let score = 0;
            if (password.length >= 8) score++;
            if (/[A-Z]/.test(password)) score++;
            if (/[a-z]/.test(password)) score++;
            if (/[0-9]/.test(password)) score++;
            if (/[^A-Za-z0-9]/.test(password)) score++;
            
            let text, className;
            if (score <= 2) {
                text = 'Weak password';
                className = 'strength-weak';
            } else if (score <= 4) {
                text = 'Medium strength';
                className = 'strength-medium';
            } else {
                text = 'Strong password';
                className = 'strength-strong';
            }
            
            strength.textContent = text;
            strength.className = `password-strength ${className}`;
        }
        
        // Modal functions
        function showUploadModal() {
            document.getElementById('uploadModal').style.display = 'flex';
        }
        
        function closeUploadModal() {
            document.getElementById('uploadModal').style.display = 'none';
        }
        
        function showDeleteModal() {
            document.getElementById('deleteModal').style.display = 'flex';
        }
        
        function closeDeleteModal() {
            document.getElementById('deleteModal').style.display = 'none';
        }
        
        // Delete account confirmation
        document.getElementById('confirmDelete').addEventListener('change', function() {
            const deleteBtn = document.getElementById('deleteButton');
            deleteBtn.disabled = !this.checked || !document.getElementById('confirmPassword').value;
        });
        
        document.getElementById('confirmPassword').addEventListener('input', function() {
            const deleteBtn = document.getElementById('deleteButton');
            deleteBtn.disabled = !document.getElementById('confirmDelete').checked || !this.value;
        });
        
        function deleteAccount() {
            if (confirm('Are you absolutely sure? This cannot be undone!')) {
                // Submit delete request
                window.location.href = 'delete-account.php';
            }
        }
        
        function exportData() {
            if (confirm('This will generate a ZIP file with all your data. Continue?')) {
                window.location.href = 'export-data.php';
            }
        }
        
        function clearHistory() {
            if (confirm('Clear all your test history? This cannot be undone.')) {
                window.location.href = 'clear-history.php';
            }
        }
        
        // Close modals on click outside
        window.addEventListener('click', function(e) {
            if (e.target.classList.contains('modal')) {
                e.target.style.display = 'none';
            }
        });
        
        // Close modals on ESC key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal').forEach(modal => {
                    modal.style.display = 'none';
                });
            }
        });
        
        // Initialize password strength checker
        document.addEventListener('DOMContentLoaded', function() {
            checkPasswordStrength();
        });
    </script>
</body>
</html>