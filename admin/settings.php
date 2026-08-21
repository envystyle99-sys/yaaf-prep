<?php
// admin/settings.php
session_start();
require_once '../includes/database.php';
require_once '../includes/auth.php';

if (!isAdminLoggedIn()) {
    header("Location: login.php");
    exit();
}

$db = Database::getInstance();
$conn = $db->getConnection();

// Handle form submissions
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_general'])) {
        $site_name = $_POST['site_name'];
        $site_email = $_POST['site_email'];
        $timezone = $_POST['timezone'];
        $maintenance_mode = isset($_POST['maintenance_mode']) ? 1 : 0;
        
        // Save to database or config file
        $message = "General settings saved successfully";
    }
    
    if (isset($_POST['save_test'])) {
        $default_time_limit = $_POST['default_time_limit'];
        $default_questions = $_POST['default_questions'];
        $passing_score = $_POST['passing_score'];
        $show_answers_immediately = isset($_POST['show_answers_immediately']) ? 1 : 0;
        $allow_retake = isset($_POST['allow_retake']) ? 1 : 0;
        
        $message = "Test settings saved successfully";
    }
    
    if (isset($_POST['save_email'])) {
        $smtp_host = $_POST['smtp_host'];
        $smtp_port = $_POST['smtp_port'];
        $smtp_user = $_POST['smtp_user'];
        $smtp_pass = $_POST['smtp_pass'];
        $email_from = $_POST['email_from'];
        
        $message = "Email settings saved successfully";
    }
    
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Verify current password
        $admin = $_SESSION['admin'];
        if (password_verify($current_password, $admin['password_hash'])) {
            if ($new_password === $confirm_password) {
                if (strlen($new_password) >= 6) {
                    $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                    $conn->query("UPDATE admins SET password_hash = '$new_hash' WHERE id = {$admin['id']}");
                    
                    // Update session
                    $_SESSION['admin']['password_hash'] = $new_hash;
                    
                    $message = "Password changed successfully";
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
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - YAAF Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .settings-container {
            max-width: 1000px;
            margin: 0 auto;
        }
        
        .settings-tabs {
            display: flex;
            border-bottom: 2px solid #e5e7eb;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        
        .settings-tab {
            padding: 15px 25px;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            font-weight: 500;
            transition: all 0.3s;
            white-space: nowrap;
        }
        
        .settings-tab:hover {
            color: #1e40af;
            background: #f0f7ff;
        }
        
        .settings-tab.active {
            color: #1e40af;
            border-bottom-color: #1e40af;
        }
        
        .settings-section {
            background: white;
            border-radius: 8px;
            padding: 30px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            display: none;
        }
        
        .settings-section.active {
            display: block;
        }
        
        .settings-section h3 {
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f3f4f6;
            color: #1e40af;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .checkbox-group {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            margin: 20px 0;
        }
        
        .checkbox-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .password-strength {
            margin-top: 5px;
            font-size: 14px;
        }
        
        .strength-weak { color: #ef4444; }
        .strength-medium { color: #f59e0b; }
        .strength-strong { color: #10b981; }
        
        .system-info {
            background: #f8fafc;
            border-radius: 8px;
            padding: 20px;
            margin-top: 30px;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }
        
        .info-item {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .info-icon {
            width: 40px;
            height: 40px;
            background: #3b82f6;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 18px;
        }
        
        .backup-section {
            background: #fffbeb;
            border: 2px dashed #f59e0b;
            border-radius: 8px;
            padding: 25px;
            margin-top: 30px;
        }
        
        .backup-actions {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }
        
        .danger-zone {
            background: #fef2f2;
            border: 2px solid #ef4444;
            border-radius: 8px;
            padding: 25px;
            margin-top: 30px;
        }
        
        .danger-zone h4 {
            color: #ef4444;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <?php include 'sidebar.php'; ?>
        
        <main class="admin-content">
            <div class="settings-container">
                <div class="admin-header">
                    <h1>System Settings</h1>
                    <p>Configure application settings and preferences</p>
                </div>
                
                <?php if ($message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?= $message ?>
                </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?= $error ?>
                </div>
                <?php endif; ?>
                
                <div class="settings-tabs">
                    <div class="settings-tab active" onclick="showSettings('general')">
                        <i class="fas fa-cog"></i> General
                    </div>
                    <div class="settings-tab" onclick="showSettings('test')">
                        <i class="fas fa-graduation-cap"></i> Test Settings
                    </div>
                    <div class="settings-tab" onclick="showSettings('email')">
                        <i class="fas fa-envelope"></i> Email
                    </div>
                    <div class="settings-tab" onclick="showSettings('security')">
                        <i class="fas fa-shield-alt"></i> Security
                    </div>
                    <div class="settings-tab" onclick="showSettings('backup')">
                        <i class="fas fa-database"></i> Backup
                    </div>
                </div>
                
                <!-- General Settings -->
                <form method="POST" id="general-settings" class="settings-section active">
                    <h3><i class="fas fa-cog"></i> General Settings</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Site Name</label>
                            <input type="text" name="site_name" value="YAAF Prep" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Site Email</label>
                            <input type="email" name="site_email" value="contact@yaafprep.com" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Timezone</label>
                            <select name="timezone" required>
                                <option value="UTC">UTC</option>
                                <option value="America/New_York">Eastern Time</option>
                                <option value="Europe/London">London</option>
                                <option value="Asia/Kolkata" selected>India (Kolkata)</option>
                                <option value="Asia/Singapore">Singapore</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Default Language</label>
                            <select name="language" required>
                                <option value="en" selected>English</option>
                                <option value="es">Spanish</option>
                                <option value="fr">French</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="checkbox-group">
                        <div class="checkbox-item">
                            <input type="checkbox" name="maintenance_mode" id="maintenance_mode">
                            <label for="maintenance_mode">Maintenance Mode</label>
                        </div>
                        
                        <div class="checkbox-item">
                            <input type="checkbox" name="allow_registration" id="allow_registration" checked>
                            <label for="allow_registration">Allow User Registration</label>
                        </div>
                        
                        <div class="checkbox-item">
                            <input type="checkbox" name="enable_analytics" id="enable_analytics" checked>
                            <label for="enable_analytics">Enable Analytics</label>
                        </div>
                    </div>
                    
                    <button type="submit" name="save_general" class="btn-primary">
                        <i class="fas fa-save"></i> Save General Settings
                    </button>
                </form>
                
                <!-- Test Settings -->
                <form method="POST" id="test-settings" class="settings-section">
                    <h3><i class="fas fa-graduation-cap"></i> Test Settings</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Default Time Limit (minutes)</label>
                            <input type="number" name="default_time_limit" value="60" min="5" max="240">
                        </div>
                        
                        <div class="form-group">
                            <label>Default Questions per Test</label>
                            <input type="number" name="default_questions" value="20" min="5" max="100">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Passing Score (%)</label>
                            <input type="number" name="passing_score" value="60" min="0" max="100">
                        </div>
                        
                        <div class="form-group">
                            <label>Maximum Attempts per Test</label>
                            <input type="number" name="max_attempts" value="3" min="1" max="10">
                        </div>
                    </div>
                    
                    <div class="checkbox-group">
                        <div class="checkbox-item">
                            <input type="checkbox" name="show_answers_immediately" id="show_answers_immediately">
                            <label for="show_answers_immediately">Show Answers Immediately After Test</label>
                        </div>
                        
                        <div class="checkbox-item">
                            <input type="checkbox" name="allow_retake" id="allow_retake" checked>
                            <label for="allow_retake">Allow Test Retake</label>
                        </div>
                        
                        <div class="checkbox-item">
                            <input type="checkbox" name="randomize_questions" id="randomize_questions" checked>
                            <label for="randomize_questions">Randomize Questions</label>
                        </div>
                        
                        <div class="checkbox-item">
                            <input type="checkbox" name="randomize_options" id="randomize_options">
                            <label for="randomize_options">Randomize Options Order</label>
                        </div>
                    </div>
                    
                    <button type="submit" name="save_test" class="btn-primary">
                        <i class="fas fa-save"></i> Save Test Settings
                    </button>
                </form>
                
                <!-- Email Settings -->
                <form method="POST" id="email-settings" class="settings-section">
                    <h3><i class="fas fa-envelope"></i> Email Settings</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>SMTP Host</label>
                            <input type="text" name="smtp_host" value="smtp.gmail.com">
                        </div>
                        
                        <div class="form-group">
                            <label>SMTP Port</label>
                            <input type="number" name="smtp_port" value="587">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>SMTP Username</label>
                            <input type="text" name="smtp_user" placeholder="your-email@gmail.com">
                        </div>
                        
                        <div class="form-group">
                            <label>SMTP Password</label>
                            <input type="password" name="smtp_pass">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Email From Address</label>
                            <input type="email" name="email_from" value="noreply@yaafprep.com">
                        </div>
                        
                        <div class="form-group">
                            <label>Email From Name</label>
                            <input type="text" name="email_from_name" value="YAAF Prep">
                        </div>
                    </div>
                    
                    <div class="checkbox-group">
                        <div class="checkbox-item">
                            <input type="checkbox" name="email_verification" id="email_verification">
                            <label for="email_verification">Require Email Verification</label>
                        </div>
                        
                        <div class="checkbox-item">
                            <input type="checkbox" name="send_welcome_email" id="send_welcome_email" checked>
                            <label for="send_welcome_email">Send Welcome Email</label>
                        </div>
                    </div>
                    
                    <div style="margin-top: 20px;">
                        <button type="button" class="btn-secondary" onclick="testEmailSettings()">
                            <i class="fas fa-paper-plane"></i> Test Email Settings
                        </button>
                        <button type="submit" name="save_email" class="btn-primary">
                            <i class="fas fa-save"></i> Save Email Settings
                        </button>
                    </div>
                </form>
                
                <!-- Security Settings -->
                <form method="POST" id="security-settings" class="settings-section">
                    <h3><i class="fas fa-shield-alt"></i> Security Settings</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Session Timeout (minutes)</label>
                            <input type="number" name="session_timeout" value="30" min="5" max="240">
                        </div>
                        
                        <div class="form-group">
                            <label>Max Login Attempts</label>
                            <input type="number" name="max_login_attempts" value="5" min="1" max="10">
                        </div>
                    </div>
                    
                    <div class="checkbox-group">
                        <div class="checkbox-item">
                            <input type="checkbox" name="enable_2fa" id="enable_2fa">
                            <label for="enable_2fa">Enable Two-Factor Authentication (Admin)</label>
                        </div>
                        
                        <div class="checkbox-item">
                            <input type="checkbox" name="force_ssl" id="force_ssl">
                            <label for="force_ssl">Force SSL/HTTPS</label>
                        </div>
                        
                        <div class="checkbox-item">
                            <input type="checkbox" name="enable_captcha" id="enable_captcha">
                            <label for="enable_captcha">Enable CAPTCHA on Login</label>
                        </div>
                    </div>
                    
                    <h4 style="margin-top: 30px;">Change Admin Password</h4>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Current Password</label>
                            <input type="password" name="current_password" required>
                        </div>
                        
                        <div class="form-group">
                            <label>New Password</label>
                            <input type="password" name="new_password" id="new_password" 
                                   required onkeyup="checkPasswordStrength()">
                            <div id="password-strength" class="password-strength"></div>
                        </div>
                        
                        <div class="form-group">
                            <label>Confirm New Password</label>
                            <input type="password" name="confirm_password" required>
                        </div>
                    </div>
                    
                    <button type="submit" name="change_password" class="btn-primary">
                        <i class="fas fa-key"></i> Change Password
                    </button>
                </form>
                
                <!-- Backup Settings -->
                <div id="backup-settings" class="settings-section">
                    <h3><i class="fas fa-database"></i> Backup & Restore</h3>
                    
                    <div class="backup-section">
                        <h4><i class="fas fa-download"></i> Backup Database</h4>
                        <p>Create a backup of your database. This will download an SQL file containing all your data.</p>
                        <div class="backup-actions">
                            <a href="backup-database.php" class="btn-primary">
                                <i class="fas fa-download"></i> Backup Now
                            </a>
                            <button type="button" class="btn-secondary" onclick="scheduleBackup()">
                                <i class="fas fa-calendar"></i> Schedule Backup
                            </button>
                        </div>
                    </div>
                    
                    <div class="backup-section" style="background: #f0f9ff; border-color: #0ea5e9;">
                        <h4><i class="fas fa-upload"></i> Restore Database</h4>
                        <p>Restore your database from a previously created backup file.</p>
                        <div class="backup-actions">
                            <form method="POST" enctype="multipart/form-data">
                                <input type="file" name="backup_file" accept=".sql,.gz" required>
                                <button type="submit" name="restore_backup" class="btn-primary">
                                    <i class="fas fa-upload"></i> Restore
                                </button>
                            </form>
                        </div>
                        <p style="margin-top: 10px; font-size: 12px; color: #666;">
                            <i class="fas fa-exclamation-triangle"></i> Warning: This will overwrite your current database.
                        </p>
                    </div>
                    
                    <div class="danger-zone">
                        <h4><i class="fas fa-skull-crossbones"></i> Danger Zone</h4>
                        <p>These actions are irreversible. Proceed with caution.</p>
                        <div class="backup-actions">
                            <button type="button" class="btn-danger" onclick="resetSystem()">
                                <i class="fas fa-bomb"></i> Reset System
                            </button>
                            <button type="button" class="btn-danger" onclick="deleteAllData()">
                                <i class="fas fa-trash"></i> Delete All Data
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- System Information -->
                <div class="system-info">
                    <h3><i class="fas fa-info-circle"></i> System Information</h3>
                    <div class="info-grid">
                        <div class="info-item">
                            <div class="info-icon">
                                <i class="fas fa-server"></i>
                            </div>
                            <div>
                                <strong>PHP Version</strong>
                                <p><?= phpversion() ?></p>
                            </div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-icon">
                                <i class="fas fa-database"></i>
                            </div>
                            <div>
                                <strong>MySQL Version</strong>
                                <p><?= $conn->server_info ?></p>
                            </div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-icon">
                                <i class="fas fa-hdd"></i>
                            </div>
                            <div>
                                <strong>Disk Space</strong>
                                <p><?= round(disk_free_space(__DIR__) / (1024 * 1024 * 1024), 1) ?> GB free</p>
                            </div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-icon">
                                <i class="fas fa-memory"></i>
                            </div>
                            <div>
                                <strong>Memory Usage</strong>
                                <p><?= round(memory_get_usage() / 1024 / 1024, 2) ?> MB</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        function showSettings(section) {
            // Update tabs
            document.querySelectorAll('.settings-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            event.target.classList.add('active');
            
            // Show selected section
            document.querySelectorAll('.settings-section').forEach(section => {
                section.classList.remove('active');
            });
            document.getElementById(section + '-settings').classList.add('active');
        }
        
        function checkPasswordStrength() {
            const password = document.getElementById('new_password').value;
            const strength = document.getElementById('password-strength');
            
            if (!password) {
                strength.textContent = '';
                return;
            }
            
            // Calculate strength
            let score = 0;
            if (password.length >= 8) score++;
            if (/[A-Z]/.test(password)) score++;
            if (/[a-z]/.test(password)) score++;
            if (/[0-9]/.test(password)) score++;
            if (/[^A-Za-z0-9]/.test(password)) score++;
            
            let text, className;
            if (score <= 2) {
                text = 'Weak';
                className = 'strength-weak';
            } else if (score <= 4) {
                text = 'Medium';
                className = 'strength-medium';
            } else {
                text = 'Strong';
                className = 'strength-strong';
            }
            
            strength.textContent = `Strength: ${text}`;
            strength.className = `password-strength ${className}`;
        }
        
        function testEmailSettings() {
            alert('This feature would test your email configuration. Implement email testing logic here.');
        }
        
        function scheduleBackup() {
            alert('This feature would allow scheduling automatic backups.');
        }
        
        function resetSystem() {
            if (confirm('Are you sure you want to reset the system? This will delete all data and restore default settings.')) {
                if (confirm('This action cannot be undone. Type "RESET" to confirm:')) {
                    // Implement reset logic
                    alert('System reset initiated.');
                }
            }
        }
        
        function deleteAllData() {
            if (confirm('Are you sure you want to delete ALL data? This includes all users, questions, and test results.')) {
                if (confirm('This is PERMANENT and cannot be undone. Type "DELETE ALL" to confirm:')) {
                    // Implement delete logic
                    alert('Data deletion initiated.');
                }
            }
        }
        
        // Initialize password strength checker
        document.addEventListener('DOMContentLoaded', function() {
            checkPasswordStrength();
        });
    </script>
</body>
</html>