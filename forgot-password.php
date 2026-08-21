<?php
// forgot-password.php
session_start();

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

// Include necessary files
require_once 'config.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';

$pageTitle = "Forgot Password - YAAF-Prep";
$pageDescription = "Reset your YAAF-Prep account password";

// Include header
require_once 'includes/header.php';

// Handle form submission
$success = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    
    if (empty($email)) {
        $error = "Please enter your email address.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        // Check if email exists
        $db = Database::getInstance();
        $conn = $db->getConnection();
        
        $sql = "SELECT id, username, email FROM users WHERE email = ? AND status = 'active'";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Generate reset token
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Store token in database
            $sql = "INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)
                    ON DUPLICATE KEY UPDATE token = ?, expires_at = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssss", $email, $token, $expires, $token, $expires);
            
            if ($stmt->execute()) {
                // Send reset email (in production)
                $reset_link = SITE_URL . "reset-password.php?token=" . $token;
                
                // For demo purposes, show the link
                $success = true;
                $_SESSION['reset_token_demo'] = $token;
                $_SESSION['reset_email'] = $email;
                
                // In production, you would send an actual email:
                // send_password_reset_email($email, $reset_link);
            } else {
                $error = "Failed to process your request. Please try again.";
            }
        } else {
            $error = "No account found with that email address.";
        }
    }
}
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <!-- Forgot Password Card -->
            <div class="card shadow-lg">
                <div class="card-header bg-warning text-dark text-center py-4">
                    <h3 class="mb-0">
                        <i class="fas fa-key me-2"></i>Reset Your Password
                    </h3>
                    <p class="mb-0 mt-2">Enter your email to receive a reset link</p>
                </div>
                
                <div class="card-body p-4">
                    <?php if ($success): ?>
                        <!-- Success Message -->
                        <div class="alert alert-success" role="alert">
                            <h4 class="alert-heading">
                                <i class="fas fa-check-circle me-2"></i>Reset Link Sent!
                            </h4>
                            <p>
                                If an account exists with <strong><?php echo htmlspecialchars($_SESSION['reset_email']); ?></strong>, 
                                you will receive a password reset link shortly.
                            </p>
                            <hr>
                            <p class="mb-0">
                                <strong>Demo Mode:</strong> For testing, your reset token is:<br>
                                <code class="d-block mt-2 p-2 bg-light"><?php echo $_SESSION['reset_token_demo']; ?></code><br>
                                <a href="reset-password.php?token=<?php echo $_SESSION['reset_token_demo']; ?>" class="btn btn-sm btn-primary mt-2">
                                    Click here to reset password
                                </a>
                            </p>
                            <div class="mt-3">
                                <a href="login.php" class="text-decoration-none">
                                    <i class="fas fa-arrow-left me-1"></i>Back to Login
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Display error if any -->
                        <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Forgot Password Form -->
                        <form id="forgotPasswordForm" method="POST" action="">
                            <div class="mb-4">
                                <div class="text-center mb-3">
                                    <i class="fas fa-lock fa-3x text-warning mb-3"></i>
                                    <p class="text-muted">
                                        Enter the email address associated with your account and we'll send you a link to reset your password.
                                    </p>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="email" class="form-label">
                                        <i class="fas fa-envelope me-1"></i>Email Address
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text">
                                            <i class="fas fa-user"></i>
                                        </span>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               placeholder="Enter your registered email" required
                                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                                    </div>
                                </div>
                                
                                <!-- Security Check -->
                                <div class="mb-3">
                                    <label for="security_check" class="form-label">
                                        What is 3 + 5? (Security Check)
                                    </label>
                                    <input type="number" class="form-control" id="security_check" 
                                           name="security_check" placeholder="Enter the sum" required>
                                </div>
                                
                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-warning btn-lg">
                                        <i class="fas fa-paper-plane me-2"></i>Send Reset Link
                                    </button>
                                </div>
                            </div>
                        </form>
                        
                        <!-- Additional Help -->
                        <div class="text-center mt-4">
                            <div class="mb-3">
                                <a href="login.php" class="text-decoration-none">
                                    <i class="fas fa-arrow-left me-1"></i>Back to Login
                                </a>
                            </div>
                            <div>
                                Don't have an account? 
                                <a href="register.php" class="text-decoration-none fw-bold">
                                    <i class="fas fa-user-plus me-1"></i>Sign up here
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="card-footer text-center py-3 bg-light">
                    <div class="alert alert-info small mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        The reset link will expire in 1 hour for security reasons.
                    </div>
                </div>
            </div>
            
            <!-- Security Tips -->
            <div class="card shadow-sm mt-4">
                <div class="card-body">
                    <h5 class="card-title mb-3">
                        <i class="fas fa-shield-alt me-2"></i>Security Tips
                    </h5>
                    <ul class="list-unstyled small text-muted">
                        <li class="mb-2">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            Check your spam folder if you don't see the email
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            Use a strong, unique password for your account
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            Never share your password with anyone
                        </li>
                        <li>
                            <i class="fas fa-check-circle text-success me-2"></i>
                            Contact support if you suspect unauthorized access
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Form validation
document.getElementById('forgotPasswordForm').addEventListener('submit', function(e) {
    const email = document.getElementById('email').value;
    const securityCheck = document.getElementById('security_check').value;
    
    if (!email) {
        e.preventDefault();
        alert('Please enter your email address.');
        return false;
    }
    
    // Basic email validation
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        e.preventDefault();
        alert('Please enter a valid email address.');
        return false;
    }
    
    // Security check
    if (securityCheck !== '8') {
        e.preventDefault();
        alert('Security check failed. Please answer the math question correctly.');
        return false;
    }
    
    return true;
});

// Auto-focus email field
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('email').focus();
});
</script>

<?php
require_once 'includes/footer.php';
?>