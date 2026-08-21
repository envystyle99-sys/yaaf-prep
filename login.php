<?php
// login.php
session_start();

// Redirect if already logged in
if (isset($_SESSION['user'])) {
    header("Location: dashboard.php");
    exit();
}

require_once 'includes/database.php';

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    
    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user'] = $user;
        $_SESSION['user_id'] = $user['id'];
        
        // Update last login
        $conn->query("UPDATE users SET last_login = NOW() WHERE id = {$user['id']}");
        
        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Invalid email or password";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - YAAF Prep</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .auth-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%);
            padding: 20px;
        }
        
        .auth-box {
            background: white;
            border-radius: 12px;
            padding: 40px;
            width: 100%;
            max-width: 450px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        .auth-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .auth-logo {
            width: 80px;
            height: 80px;
            background: #1e40af;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            color: white;
            font-size: 32px;
        }
        
        .auth-tabs {
            display: flex;
            margin-bottom: 30px;
            border-bottom: 2px solid #e5e7eb;
        }
        
        .auth-tab {
            flex: 1;
            padding: 15px;
            text-align: center;
            font-weight: 600;
            color: #6b7280;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
        }
        
        .auth-tab.active {
            color: #1e40af;
            border-bottom-color: #1e40af;
        }
        
        .auth-form {
            display: none;
        }
        
        .auth-form.active {
            display: block;
        }
        
        .form-footer {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
            color: #6b7280;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-box">
            <div class="auth-header">
                <div class="auth-logo">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <h2>Welcome to YAAF Prep</h2>
                <p>Login to continue your exam preparation</p>
            </div>
            
            <?php if (isset($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>
            
            <div class="auth-tabs">
                <div class="auth-tab active" onclick="showForm('login')">Login</div>
                <div class="auth-tab" onclick="showForm('register')">Register</div>
            </div>
            
            <!-- Login Form -->
            <form id="login-form" class="auth-form active" method="POST" action="">
                <div class="form-group">
                    <label for="email">
                        <i class="fas fa-envelope"></i> Email Address
                    </label>
                    <input type="email" 
                           id="email" 
                           name="email" 
                           class="form-control" 
                           placeholder="student@example.com" 
                           required 
                           autofocus>
                </div>
                
                <div class="form-group">
                    <label for="password">
                        <i class="fas fa-lock"></i> Password
                    </label>
                    <input type="password" 
                           id="password" 
                           name="password" 
                           class="form-control" 
                           placeholder="Enter password" 
                           required>
                </div>
                
                <div style="text-align: right; margin-bottom: 20px;">
                    <a href="forgot-password.php" style="font-size: 14px; color: #1e40af;">
                        Forgot password?
                    </a>
                </div>
                
                <button type="submit" class="btn-primary" style="width: 100%; padding: 14px;">
                    <i class="fas fa-sign-in-alt"></i> Login
                </button>
            </form>
            
            <!-- Register Form -->
            <form id="register-form" class="auth-form" method="POST" action="register.php">
                <div class="form-group">
                    <label for="reg_full_name">
                        <i class="fas fa-user"></i> Full Name
                    </label>
                    <input type="text" 
                           id="reg_full_name" 
                           name="full_name" 
                           class="form-control" 
                           placeholder="John Doe" 
                           required>
                </div>
                
                <div class="form-group">
                    <label for="reg_email">
                        <i class="fas fa-envelope"></i> Email Address
                    </label>
                    <input type="email" 
                           id="reg_email" 
                           name="email" 
                           class="form-control" 
                           placeholder="student@example.com" 
                           required>
                </div>
                
                <div class="form-group">
                    <label for="reg_student_id">
                        <i class="fas fa-id-card"></i> Student ID (Optional)
                    </label>
                    <input type="text" 
                           id="reg_student_id" 
                           name="student_id" 
                           class="form-control" 
                           placeholder="S12345">
                </div>
                
                <div class="form-group">
                    <label for="reg_level">
                        <i class="fas fa-graduation-cap"></i> Level
                    </label>
                    <select id="reg_level" name="level" class="form-control" required>
                        <option value="">Select Level</option>
                        <option value="O-Level">O-Level</option>
                        <option value="A-Level">A-Level</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="reg_password">
                        <i class="fas fa-lock"></i> Password
                    </label>
                    <input type="password" 
                           id="reg_password" 
                           name="password" 
                           class="form-control" 
                           placeholder="Create password" 
                           required>
                </div>
                
                <div class="form-group">
                    <label for="reg_confirm_password">
                        <i class="fas fa-lock"></i> Confirm Password
                    </label>
                    <input type="password" 
                           id="reg_confirm_password" 
                           name="confirm_password" 
                           class="form-control" 
                           placeholder="Confirm password" 
                           required>
                </div>
                
                <button type="submit" class="btn-primary" style="width: 100%; padding: 14px;">
                    <i class="fas fa-user-plus"></i> Create Account
                </button>
            </form>
            
            <div class="form-footer">
                <p>By continuing, you agree to our <a href="terms.php">Terms</a> and <a href="privacy.php">Privacy Policy</a></p>
                <p>Continue as <a href="index.php">Guest</a> (limited features)</p>
            </div>
        </div>
    </div>
    
    <script>
        function showForm(formType) {
            // Update tabs
            document.querySelectorAll('.auth-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            event.target.classList.add('active');
            
            // Show selected form
            document.getElementById('login-form').classList.remove('active');
            document.getElementById('register-form').classList.remove('active');
            document.getElementById(formType + '-form').classList.add('active');
        }
        
        // Password confirmation validation
        document.getElementById('register-form').addEventListener('submit', function(e) {
            const password = document.getElementById('reg_password').value;
            const confirmPassword = document.getElementById('reg_confirm_password').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match!');
                document.getElementById('reg_confirm_password').focus();
            }
        });
    </script>
</body>
</html>