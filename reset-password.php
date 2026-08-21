<?php
// reset-password.php
session_start();

// Include necessary files
require_once 'config.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';

$pageTitle = "Reset Password - YAAF-Prep";
$pageDescription = "Set your new password";

// Include header
require_once 'includes/header.php';

// Get token from URL
$token = filter_input(INPUT_GET, 'token', FILTER_SANITIZE_STRING);
$valid_token = false;
$email = '';
$error = '';
$success = false;

// Validate token
if ($token) {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    $sql = "SELECT email FROM password_resets WHERE token = ? AND expires_at > NOW() AND used = 0";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $valid_token = true;
        $reset_data = $result->fetch_assoc();
        $email = $reset_data['email'];
        
        // Store in session for verification
        $_SESSION['reset_email'] = $email;
        $_SESSION['reset_token'] = $token;
    } else {
        $error = "Invalid or expired reset token. Please request a new password reset link.";
    }
} else {
    $error = "No reset token provided. Please use the link from your email.";
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid_token) {
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validate passwords
    if (empty($password) || empty($confirm_password)) {
        $error = "Please fill in all password fields.";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long.";
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $error = "Password must contain at least one uppercase letter.";
    } elseif (!preg_match('/[a-z]/', $password)) {
        $error = "Password must contain at least one lowercase letter.";
    } elseif (!preg_match('/[0-9]/', $password)) {
        $error = "Password must contain at least one number.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        // Hash the new password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Update user password
        $sql = "UPDATE users SET password = ? WHERE email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $hashed_password, $email);
        
        if ($stmt->execute()) {
            // Mark token as used
            $sql = "UPDATE password_resets SET used = 1 WHERE token = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $token);
            $stmt->execute();
            
            // Clear session data
            unset($_SESSION['reset_email']);
            unset($_SESSION['reset_token']);
            
            $success = true;
            
            // Log activity (you would implement this)
            // logActivity($user_id, 'password_reset', 'Password reset successful');
        } else {
            $error = "Failed to update password. Please try again.";
        }
    }
}
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <?php if (!$valid_token && $error): ?>
                <!-- Invalid Token Message -->
                <div class="card shadow-lg">
                    <div class="card-header bg-danger text-white text-center py-4">
                        <h3 class="mb-0">
                            <i class="fas fa-exclamation-triangle me-2"></i>Invalid Reset Link
                        </h3>
                    </div>
                    <div class="card-body p-4 text-center">
                        <div class="mb-4">
                            <i class="fas fa-link-slash fa-4x text-danger mb-3"></i>
                            <h4 class="text-danger mb-3">Reset Link Problem</h4>
                            <p class="text-muted"><?php echo $error; ?></p>
                        </div>
                        <div class="d-grid gap-2">
                            <a href="forgot-password.php" class="btn btn-primary btn-lg">
                                <i class="fas fa-redo me-2"></i>Request New Reset Link
                            </a>
                            <a href="login.php" class="btn btn-outline-secondary">
                                <i class="fas fa-sign-in-alt me-2"></i>Back to Login
                            </a>
                        </div>
                    </div>
                </div>
            <?php elseif ($success): ?>
                <!-- Success Message -->
                <div class="card shadow-lg">
                    <div class="card-header bg-success text-white text-center py-4">
                        <h3 class="mb-0">
                            <i class="fas fa-check-circle me-2"></i>Password Reset Successful!
                        </h3>
                    </div>
                    <div class="card-body p-4 text-center">
                        <div class="mb-4">
                            <i class="fas fa-lock-open fa-4x text-success mb-3"></i>
                            <h4 class="text-success mb-3">Password Updated</h4>
                            <p class="text-muted">
                                Your password has been successfully reset. You can now log in with your new password.
                            </p>
                        </div>
                        <div class="d-grid gap-2">
                            <a href="login.php" class="btn btn-success btn-lg">
                                <i class="fas fa-sign-in-alt me-2"></i>Go to Login
                            </a>
                        </div>
                    </div>
                    <div class="card-footer text-center bg-light">
                        <p class="text-muted small mb-0">
                            <i class="fas fa-info-circle me-1"></i>
                            For security, please log out from all other devices.
                        </p>
                    </div>
                </div>
            <?php else: ?>
                <!-- Reset Password Form -->
                <div class="card shadow-lg">
                    <div class="card-header bg-primary text-white text-center py-4">
                        <h3 class="mb-0">
                            <i class="fas fa-lock me-2"></i>Set New Password
                        </h3>
                        <p class="mb-0 mt-2">Create a new password for your account</p>
                    </div>
                    
                    <div class="card-body p-4">
                        <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php endif; ?>
                        
                        <form id="resetPasswordForm" method="POST" action="">
                            <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                            
                            <div class="mb-4">
                                <div class="text-center mb-3">
                                    <div class="alert alert-info">
                                        <i class="fas fa-user-circle me-2"></i>
                                        Resetting password for: <strong><?php echo htmlspecialchars($email); ?></strong>
                                    </div>
                                </div>
                                
                                <!-- New Password -->
                                <div class="mb-3">
                                    <label for="password" class="form-label">
                                        <i class="fas fa-key me-1"></i>New Password
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text">
                                            <i class="fas fa-lock"></i>
                                        </span>
                                        <input type="password" class="form-control" id="password" 
                                               name="password" placeholder="Enter new password" required>
                                        <button class="btn btn-outline-secondary" type="button" 
                                                id="togglePassword">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <div class="form-text">
                                        Must be at least 8 characters with uppercase, lowercase, and numbers.
                                    </div>
                                </div>
                                
                                <!-- Confirm Password -->
                                <div class="mb-4">
                                    <label for="confirm_password" class="form-label">
                                        <i class="fas fa-key me-1"></i>Confirm New Password
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text">
                                            <i class="fas fa-lock"></i>
                                        </span>
                                        <input type="password" class="form-control" id="confirm_password" 
                                               name="confirm_password" placeholder="Confirm new password" required>
                                        <button class="btn btn-outline-secondary" type="button" 
                                                id="toggleConfirmPassword">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                
                                <!-- Password Strength Meter -->
                                <div class="mb-4">
                                    <div class="password-strength-meter mb-2">
                                        <div class="strength-bar">
                                            <div class="strength-fill" id="strengthFill"></div>
                                        </div>
                                        <small class="text-muted" id="strengthText">Password strength</small>
                                    </div>
                                    <div class="password-requirements">
                                        <small class="text-muted">Requirements:</small>
                                        <ul class="list-unstyled mb-0">
                                            <li class="requirement" data-requirement="length">
                                                <i class="fas fa-circle me-1"></i>
                                                At least 8 characters
                                            </li>
                                            <li class="requirement" data-requirement="uppercase">
                                                <i class="fas fa-circle me-1"></i>
                                                One uppercase letter
                                            </li>
                                            <li class="requirement" data-requirement="lowercase">
                                                <i class="fas fa-circle me-1"></i>
                                                One lowercase letter
                                            </li>
                                            <li class="requirement" data-requirement="number">
                                                <i class="fas fa-circle me-1"></i>
                                                One number
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                                
                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="fas fa-save me-2"></i>Reset Password
                                    </button>
                                </div>
                            </div>
                        </form>
                        
                        <div class="text-center mt-4">
                            <a href="login.php" class="text-decoration-none">
                                <i class="fas fa-arrow-left me-1"></i>Back to Login
                            </a>
                        </div>
                    </div>
                    
                    <div class="card-footer text-center py-3 bg-light">
                        <div class="alert alert-warning small mb-0">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            This page will expire after password reset for security.
                        </div>
                    </div>
                </div>
                
                <!-- Password Tips -->
                <div class="card shadow-sm mt-4">
                    <div class="card-body">
                        <h5 class="card-title mb-3">
                            <i class="fas fa-lightbulb me-2"></i>Password Tips
                        </h5>
                        <ul class="list-unstyled small text-muted">
                            <li class="mb-2">
                                <i class="fas fa-check text-success me-2"></i>
                                Use a mix of letters, numbers, and symbols
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-check text-success me-2"></i>
                                Avoid using personal information
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-check text-success me-2"></i>
                                Don't reuse passwords from other sites
                            </li>
                            <li>
                                <i class="fas fa-check text-success me-2"></i>
                                Consider using a password manager
                            </li>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.password-strength-meter {
    margin-top: 10px;
}
.strength-bar {
    height: 5px;
    background-color: #e9ecef;
    border-radius: 3px;
    overflow: hidden;
    margin-bottom: 5px;
}
.strength-fill {
    height: 100%;
    width: 0%;
    transition: width 0.3s, background-color 0.3s;
    border-radius: 3px;
}
.requirement {
    font-size: 0.85rem;
    margin-bottom: 3px;
    color: #6c757d;
}
.requirement.met {
    color: #198754;
}
.requirement.met i {
    color: #198754;
}
.requirement:not(.met) i {
    color: #6c757d;
}
</style>

<script>
// Toggle password visibility
document.getElementById('togglePassword').addEventListener('click', function() {
    const passwordInput = document.getElementById('password');
    const icon = this.querySelector('i');
    togglePasswordVisibility(passwordInput, icon);
});

document.getElementById('toggleConfirmPassword').addEventListener('click', function() {
    const confirmInput = document.getElementById('confirm_password');
    const icon = this.querySelector('i');
    togglePasswordVisibility(confirmInput, icon);
});

function togglePasswordVisibility(input, icon) {
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// Password strength checker
document.getElementById('password').addEventListener('input', function() {
    const password = this.value;
    checkPasswordStrength(password);
});

function checkPasswordStrength(password) {
    let strength = 0;
    const requirements = {
        length: password.length >= 8,
        uppercase: /[A-Z]/.test(password),
        lowercase: /[a-z]/.test(password),
        number: /[0-9]/.test(password)
    };
    
    // Update requirement indicators
    Object.keys(requirements).forEach(req => {
        const element = document.querySelector(`[data-requirement="${req}"]`);
        if (requirements[req]) {
            element.classList.add('met');
            element.querySelector('i').className = 'fas fa-check-circle me-1 text-success';
            strength++;
        } else {
            element.classList.remove('met');
            element.querySelector('i').className = 'fas fa-circle me-1';
        }
    });
    
    // Update strength meter
    const strengthFill = document.getElementById('strengthFill');
    const strengthText = document.getElementById('strengthText');
    
    let percentage = (strength / 4) * 100;
    let color = '#dc3545'; // Red
    let text = 'Weak';
    
    if (strength >= 4) {
        color = '#198754'; // Green
        text = 'Strong';
    } else if (strength >= 3) {
        color = '#ffc107'; // Yellow
        text = 'Good';
    } else if (strength >= 2) {
        color = '#fd7e14'; // Orange
        text = 'Fair';
    }
    
    strengthFill.style.width = percentage + '%';
    strengthFill.style.backgroundColor = color;
    strengthText.textContent = 'Password strength: ' + text;
    strengthText.style.color = color;
}

// Form validation
document.getElementById('resetPasswordForm').addEventListener('submit', function(e) {
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    
    // Check password requirements
    const requirements = {
        length: password.length >= 8,
        uppercase: /[A-Z]/.test(password),
        lowercase: /[a-z]/.test(password),
        number: /[0-9]/.test(password)
    };
    
    let requirementsMet = Object.values(requirements).every(req => req === true);
    
    if (!requirementsMet) {
        e.preventDefault();
        alert('Please ensure your password meets all the requirements.');
        return false;
    }
    
    if (password !== confirmPassword) {
        e.preventDefault();
        alert('Passwords do not match.');
        return false;
    }
    
    return true;
});

// Auto-focus password field
document.addEventListener('DOMContentLoaded', function() {
    if (document.getElementById('password')) {
        document.getElementById('password').focus();
    }
});
</script>

<?php
require_once 'includes/footer.php';
?>