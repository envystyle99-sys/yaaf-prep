<?php
// admin/index.php
session_start();
require_once '../includes/database.php';
require_once '../includes/auth.php';

// Redirect if not admin
if (!isAdminLoggedIn()) {
    header("Location: login.php");
    exit();
}

$admin = $_SESSION['admin'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - YAAF Prep</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/bluebook.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .admin-container {
            display: grid;
            grid-template-columns: 250px 1fr;
            min-height: 100vh;
        }
        
        .admin-sidebar {
            background: #1e40af;
            color: white;
            padding: 20px 0;
        }
        
        .admin-logo {
            text-align: center;
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .admin-nav {
            padding: 20px 0;
        }
        
        .nav-item {
            display: block;
            padding: 12px 25px;
            color: white;
            text-decoration: none;
            transition: all 0.3s;
            border-left: 4px solid transparent;
        }
        
        .nav-item:hover {
            background: rgba(255,255,255,0.1);
            border-left-color: white;
        }
        
        .nav-item.active {
            background: rgba(255,255,255,0.15);
            border-left-color: white;
        }
        
        .nav-item i {
            width: 25px;
            margin-right: 10px;
        }
        
        .admin-content {
            padding: 30px;
            background: #f8fafc;
        }
        
        .admin-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .stat-card h3 {
            color: #64748b;
            font-size: 14px;
            margin-bottom: 10px;
        }
        
        .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: #1e40af;
        }
        
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        
        .action-card {
            background: white;
            padding: 25px;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        
        .action-card:hover {
            transform: translateY(-5px);
        }
        
        .action-icon {
            font-size: 48px;
            color: #1e40af;
            margin-bottom: 15px;
        }
        
        .logout-btn {
            position: fixed;
            bottom: 20px;
            left: 20px;
            background: rgba(255,255,255,0.1);
            color: white;
            border: 1px solid rgba(255,255,255,0.3);
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <aside class="admin-sidebar">
            <div class="admin-logo">
                <h2><i class="fas fa-shield-alt"></i> YAAF Admin</h2>
                <p>Control Panel</p>
            </div>
            
            <nav class="admin-nav">
                <a href="dashboard.php" class="nav-item active">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="manage-subjects.php" class="nav-item">
                    <i class="fas fa-book"></i> Manage Subjects
                </a>
                <a href="manage-questions.php" class="nav-item">
                    <i class="fas fa-question-circle"></i> Manage Questions
                </a>
                <a href="add-question.php" class="nav-item">
                    <i class="fas fa-plus-circle"></i> Add Questions
                </a>
                <a href="view-results.php" class="nav-item">
                    <i class="fas fa-chart-bar"></i> View Results
                </a>
                <a href="manage-users.php" class="nav-item">
                    <i class="fas fa-users"></i> Manage Users
                </a>
            </nav>
            
            <button class="logout-btn" onclick="location.href='logout.php'">
                <i class="fas fa-sign-out-alt"></i> Logout
            </button>
        </aside>
        
        <!-- Main Content -->
        <main class="admin-content">
            <div class="admin-header">
                <h1>Welcome, <?= htmlspecialchars($admin['full_name']) ?>!</h1>
                <p>Administrator Dashboard</p>
            </div>
            
            <?php
            $db = Database::getInstance();
            $conn = $db->getConnection();
            
            // Get statistics
            $totalQuestions = $conn->query("SELECT COUNT(*) as total FROM questions")->fetch_assoc()['total'];
            $totalSubjects = $conn->query("SELECT COUNT(*) as total FROM subjects")->fetch_assoc()['total'];
            $totalUsers = $conn->query("SELECT COUNT(*) as total FROM users")->fetch_assoc()['total'];
            $totalTests = $conn->query("SELECT COUNT(*) as total FROM test_sessions WHERE completed = 1")->fetch_assoc()['total'];
            ?>
            
            <div class="admin-stats">
                <div class="stat-card">
                    <h3>Total Questions</h3>
                    <div class="stat-number"><?= $totalQuestions ?></div>
                </div>
                <div class="stat-card">
                    <h3>Subjects</h3>
                    <div class="stat-number"><?= $totalSubjects ?></div>
                </div>
                <div class="stat-card">
                    <h3>Registered Users</h3>
                    <div class="stat-number"><?= $totalUsers ?></div>
                </div>
                <div class="stat-card">
                    <h3>Tests Completed</h3>
                    <div class="stat-number"><?= $totalTests ?></div>
                </div>
            </div>
            
            <h2>Quick Actions</h2>
            <div class="quick-actions">
                <a href="add-question.php" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-plus-circle"></i>
                    </div>
                    <h3>Add New Questions</h3>
                    <p>Add MCQs with explanations</p>
                </a>
                
                <a href="manage-subjects.php" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-book-medical"></i>
                    </div>
                    <h3>Manage Subjects</h3>
                    <p>Add/Edit subjects & sections</p>
                </a>
                
                <a href="view-results.php" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h3>View Analytics</h3>
                    <p>See student performance</p>
                </a>
                
                <a href="import-questions.php" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-file-import"></i>
                    </div>
                    <h3>Bulk Import</h3>
                    <p>Import questions from CSV</p>
                </a>
            </div>
            
            <!-- Recent Activity -->
            <div style="margin-top: 40px; background: white; padding: 25px; border-radius: 8px;">
                <h3>Recent Activity</h3>
                <?php
                $recentQuestions = $conn->query("
                    SELECT q.*, s.name as subject_name, a.full_name as admin_name 
                    FROM questions q 
                    JOIN subjects s ON q.subject_id = s.id 
                    JOIN admins a ON q.created_by = a.id 
                    ORDER BY q.created_at DESC LIMIT 5
                ");
                
                if ($recentQuestions->num_rows > 0):
                ?>
                <table style="width: 100%; border-collapse: collapse; margin-top: 15px;">
                    <thead>
                        <tr style="background: #f1f5f9;">
                            <th style="padding: 12px; text-align: left;">Question</th>
                            <th style="padding: 12px; text-align: left;">Subject</th>
                            <th style="padding: 12px; text-align: left;">Added By</th>
                            <th style="padding: 12px; text-align: left;">Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $recentQuestions->fetch_assoc()): ?>
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 12px;"><?= substr(strip_tags($row['question_text']), 0, 80) ?>...</td>
                            <td style="padding: 12px;"><?= $row['subject_name'] ?></td>
                            <td style="padding: 12px;"><?= $row['admin_name'] ?></td>
                            <td style="padding: 12px;"><?= date('M d, Y', strtotime($row['created_at'])) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p style="color: #64748b; text-align: center; padding: 20px;">No recent activity</p>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>