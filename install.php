<?php
// install.php
session_start();

// Prevent installation if already installed
if (file_exists('config.php') && filesize('config.php') > 0) {
    die('Application is already installed. Delete config.php to reinstall.');
}

// Handle installation form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db_host = $_POST['db_host'];
    $db_name = $_POST['db_name'];
    $db_user = $_POST['db_user'];
    $db_pass = $_POST['db_pass'];
    $admin_email = $_POST['admin_email'];
    $admin_password = $_POST['admin_password'];
    
    // Test database connection
    try {
        $conn = new mysqli($db_host, $db_user, $db_pass);
        
        if ($conn->connect_error) {
            throw new Exception("Connection failed: " . $conn->connect_error);
        }
        
        // Create database if not exists
        $conn->query("CREATE DATABASE IF NOT EXISTS `$db_name`");
        $conn->select_db($db_name);
        
        // Create config file
        $config_content = "<?php\n";
        $config_content .= "define('DB_HOST', '$db_host');\n";
        $config_content .= "define('DB_NAME', '$db_name');\n";
        $config_content .= "define('DB_USER', '$db_user');\n";
        $config_content .= "define('DB_PASS', '$db_pass');\n";
        $config_content .= "define('BASE_URL', 'http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . "');\n";
        $config_content .= "define('APP_NAME', 'YAAF Prep');\n";
        $config_content .= "define('USE_LOCAL_AI', true);\n";
        $config_content .= "?>";
        
        file_put_contents('config.php', $config_content);
        
        // Include the database file to create tables
        require_once 'includes/database.php';
        
        // Create admin user
        $admin_hash = password_hash($admin_password, PASSWORD_DEFAULT);
        $conn->query("INSERT INTO admins (username, password_hash, full_name, role) 
                     VALUES ('admin', '$admin_hash', 'System Administrator', 'super')");
        
        // Success message
        $success = true;
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Install YAAF Prep</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .install-container {
            background: white;
            border-radius: 12px;
            padding: 40px;
            width: 100%;
            max-width: 600px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        .install-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .install-header h1 {
            color: #1e40af;
            margin-bottom: 10px;
        }
        
        .install-header p {
            color: #666;
        }
        
        .step {
            background: #f8fafc;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #1e40af;
        }
        
        .step h3 {
            color: #1e40af;
            margin-bottom: 15px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #374151;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #d1d5db;
            border-radius: 6px;
            font-size: 16px;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #1e40af;
            box-shadow: 0 0 0 3px rgba(30, 64, 175, 0.1);
        }
        
        .alert {
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        
        .btn-install {
            width: 100%;
            padding: 15px;
            background: #1e40af;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .btn-install:hover {
            background: #1e3a8a;
        }
        
        .requirements {
            background: #fffbeb;
            border: 1px solid #f59e0b;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
        }
        
        .requirements ul {
            margin: 10px 0 10px 20px;
        }
        
        .requirements li {
            margin-bottom: 5px;
        }
    </style>
</head>
<body>
    <div class="install-container">
        <div class="install-header">
            <h1><i class="fas fa-graduation-cap"></i> YAAF Prep Installation</h1>
            <p>Complete the installation wizard to set up your exam practice system</p>
        </div>
        
        <?php if (isset($error)): ?>
        <div class="alert alert-error">
            <strong>Error:</strong> <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>
        
        <?php if (isset($success)): ?>
        <div class="alert alert-success">
            <strong>Success!</strong> Installation completed successfully.
            <p>Admin credentials:</p>
            <ul>
                <li>Username: admin</li>
                <li>Password: [Your chosen password]</li>
            </ul>
            <p style="margin-top: 15px;">
                <a href="admin/login.php" class="btn-install" style="display: inline-block; width: auto;">
                    Go to Admin Panel
                </a>
                <a href="index.php" class="btn-secondary" style="display: inline-block; width: auto; margin-left: 10px;">
                    View Frontend
                </a>
            </p>
            <p style="margin-top: 10px; font-size: 14px; color: #666;">
                <strong>Important:</strong> Delete install.php for security
            </p>
        </div>
        <?php else: ?>
        
        <div class="requirements">
            <h3>System Requirements</h3>
            <ul>
                <li>PHP 7.4 or higher</li>
                <li>MySQL 5.7 or higher</li>
                <li>Apache/Nginx with mod_rewrite</li>
                <li>At least 100MB free disk space</li>
            </ul>
        </div>
        
        <form method="POST" action="">
            <div class="step">
                <h3>Step 1: Database Configuration</h3>
                
                <div class="form-group">
                    <label for="db_host">Database Host</label>
                    <input type="text" id="db_host" name="db_host" 
                           value="localhost" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="db_name">Database Name</label>
                    <input type="text" id="db_name" name="db_name" 
                           value="yaaf_prep" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="db_user">Database Username</label>
                    <input type="text" id="db_user" name="db_user" 
                           value="root" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="db_pass">Database Password</label>
                    <input type="password" id="db_pass" name="db_pass" 
                           class="form-control">
                </div>
            </div>
            
            <div class="step">
                <h3>Step 2: Administrator Account</h3>
                
                <div class="form-group">
                    <label for="admin_email">Admin Email</label>
                    <input type="email" id="admin_email" name="admin_email" 
                           class="form-control" required 
                           placeholder="admin@example.com">
                </div>
                
                <div class="form-group">
                    <label for="admin_password">Admin Password</label>
                    <input type="password" id="admin_password" name="admin_password" 
                           class="form-control" required minlength="6">
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" 
                           class="form-control" required>
                </div>
            </div>
            
            <button type="submit" class="btn-install">
                <i class="fas fa-cogs"></i> Install YAAF Prep
            </button>
        </form>
        <?php endif; ?>
    </div>
    
    <script>
        // Password confirmation validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const password = document.getElementById('admin_password');
            const confirmPassword = document.getElementById('confirm_password');
            
            if (password && confirmPassword && password.value !== confirmPassword.value) {
                e.preventDefault();
                alert('Passwords do not match!');
                confirmPassword.focus();
            }
        });
    </script>
</body>
</html>