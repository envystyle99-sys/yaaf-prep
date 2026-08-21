<?php
// register.php
session_start();

// Redirect if already logged in
if (isset($_SESSION['user'])) {
    header("Location: dashboard.php");
    exit();
}

require_once 'includes/database.php';

// Handle registration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = $_POST['full_name'] ?? '';
    $email = $_POST['email'] ?? '';
    $student_id = $_POST['student_id'] ?? NULL;
    $level = $_POST['level'] ?? 'A-Level';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    $errors = [];
    
    if (empty($full_name)) {
        $errors[] = "Full name is required";
    }
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Valid email is required";
    }
    
    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }
    
    // Check if email exists
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $errors[] = "Email already registered";
    }
    
    // If no errors, create user
    if (empty($errors)) {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $conn->prepare("
            INSERT INTO users (username, email, password_hash, full_name, student_id, level)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        // Generate username from email
        $username = explode('@', $email)[0];
        $username = preg_replace('/[^a-zA-Z0-9]/', '', $username);
        
        $stmt->bind_param(
            "ssssss",
            $username,
            $email,
            $password_hash,
            $full_name,
            $student_id,
            $level
        );
        
        if ($stmt->execute()) {
            // Auto login after registration
            $user_id = $stmt->insert_id;
            
            $user_result = $conn->query("SELECT * FROM users WHERE id = $user_id");
            $_SESSION['user'] = $user_result->fetch_assoc();
            $_SESSION['user_id'] = $user_id;
            
            // Redirect to dashboard
            header("Location: dashboard.php?welcome=1");
            exit();
        } else {
            $errors[] = "Registration failed. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - YAAF Prep</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container" style="max-width: 500px; margin: 40px auto;">
        <div class="card">
            <h2 style="text-align: center; margin-bottom: 30px;">
                <i class="fas fa-user-plus"></i> Create Account
            </h2>
            
            <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php foreach ($errors as $error): ?>
                <div><?= htmlspecialchars($error) ?></div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="full_name">Full Name *</label>
                    <input type="text" id="full_name" name="full_name" 
                           value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" 
                           required class="form-control" placeholder="John Doe">
                </div>
                
                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input type="email" id="email" name="email" 
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" 
                           required class="form-control" placeholder="student@example.com">
                </div>
                
                <div class="form-group">
                    <label for="student_id">Student ID (Optional)</label>
                    <input type="text" id="student_id" name="student_id" 
                           value="<?= htmlspecialchars($_POST['student_id'] ?? '') ?>" 
                           class="form-control" placeholder="S12345">
                </div>
                
                <div class="form-group">
                    <label for="level">Level *</label>
                    <select id="level" name="level" required class="form-control">
                        <option value="">Select Level</option>
                        <option value="O-Level" <?= ($_POST['level'] ?? '') == 'O-Level' ? 'selected' : '' ?>>O-Level</option>
                        <option value="A-Level" <?= ($_POST['level'] ?? '') == 'A-Level' ? 'selected' : '' ?>>A-Level</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="password">Password *</label>
                    <input type="password" id="password" name="password" 
                           required class="form-control" placeholder="At least 6 characters">
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm Password *</label>
                    <input type="password" id="confirm_password" name="confirm_password" 
                           required class="form-control" placeholder="Re-enter password">
                </div>
                
                <button type="submit" class="btn-primary" style="width: 100%; padding: 14px;">
                    <i class="fas fa-user-plus"></i> Create Account
                </button>
            </form>
            
            <div style="text-align: center; margin-top: 20px;">
                <p>Already have an account? <a href="login.php">Login here</a></p>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>