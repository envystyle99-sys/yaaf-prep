<?php
// dashboard.php
session_start();

// Redirect to login if not logged in (optional)
if (!isset($_SESSION['user'])) {
    // Allow guest access to dashboard
    // header("Location: login.php");
    // exit();
}

require_once 'includes/database.php';
$db = Database::getInstance();
$conn = $db->getConnection();

$user = $_SESSION['user'] ?? null;
$user_id = $_SESSION['user_id'] ?? null;

// Get user stats if logged in
if ($user_id) {
    // Total tests taken
    $total_tests = $conn->query("
        SELECT COUNT(*) as total FROM test_sessions 
        WHERE user_id = $user_id AND completed = 1
    ")->fetch_assoc()['total'];
    
    // Average score
    $avg_score = $conn->query("
        SELECT AVG(percentage) as avg FROM test_sessions 
        WHERE user_id = $user_id AND completed = 1
    ")->fetch_assoc()['avg'];
    
    // Recent tests
    $recent_tests = $conn->query("
        SELECT ts.*, s.name as subject_name 
        FROM test_sessions ts
        JOIN subjects s ON ts.subject_id = s.id
        WHERE ts.user_id = $user_id AND ts.completed = 1
        ORDER BY ts.end_time DESC LIMIT 5
    ")->fetch_all(MYSQLI_ASSOC);
    
    // Most practiced subject
    $common_subject = $conn->query("
        SELECT s.name, COUNT(*) as count 
        FROM test_sessions ts
        JOIN subjects s ON ts.subject_id = s.id
        WHERE ts.user_id = $user_id
        GROUP BY ts.subject_id 
        ORDER BY count DESC LIMIT 1
    ")->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - YAAF Prep</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .dashboard-header {
            background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%);
            color: white;
            padding: 40px 0;
            border-radius: 0 0 20px 20px;
            margin-bottom: 30px;
        }
        
        .welcome-message h1 {
            color: white;
            margin-bottom: 10px;
        }
        
        .user-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            font-size: 36px;
            color: #1e40af;
            margin-bottom: 15px;
        }
        
        .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: #1e40af;
            margin-bottom: 10px;
        }
        
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .action-card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid transparent;
        }
        
        .action-card:hover {
            border-color: #1e40af;
            transform: translateY(-3px);
        }
        
        .action-icon {
            width: 70px;
            height: 70px;
            background: #eff6ff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            color: #1e40af;
            font-size: 28px;
        }
        
        .recent-tests {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .test-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #e5e7eb;
            transition: background 0.3s;
        }
        
        .test-item:hover {
            background: #f9fafb;
        }
        
        .test-score {
            font-weight: bold;
            font-size: 18px;
            color: #1e40af;
        }
        
        .test-score.good { color: #10b981; }
        .test-score.average { color: #f59e0b; }
        .test-score.poor { color: #ef4444; }
        
        .guest-notice {
            background: #fffbeb;
            border: 2px solid #f59e0b;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
            text-align: center;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <!-- Dashboard Header -->
    <div class="dashboard-header">
        <div class="container">
            <div class="welcome-message">
                <?php if ($user): ?>
                <h1>Welcome back, <?= htmlspecialchars($user['full_name']) ?>!</h1>
                <p>Continue your exam preparation journey</p>
                <?php else: ?>
                <h1>Welcome to YAAF Prep!</h1>
                <p>Start practicing for your exams</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="container">
        <?php if (!$user): ?>
        <div class="guest-notice">
            <h3><i class="fas fa-info-circle"></i> You're browsing as a Guest</h3>
            <p>Create a free account to save your progress, track performance, and access all features!</p>
            <a href="register.php" class="btn-primary" style="margin-top: 15px;">
                <i class="fas fa-user-plus"></i> Create Free Account
            </a>
        </div>
        <?php endif; ?>
        
        <!-- Quick Actions -->
        <h2 style="margin-bottom: 20px;">Quick Start</h2>
        <div class="quick-actions">
            <div class="action-card" onclick="location.href='setup-test.php'">
                <div class="action-icon">
                    <i class="fas fa-play-circle"></i>
                </div>
                <h3>Start Practice Test</h3>
                <p>Take a timed MCQ test with instant results</p>
            </div>
            
            <div class="action-card" onclick="location.href='browse-subjects.php'">
                <div class="action-icon">
                    <i class="fas fa-book-open"></i>
                </div>
                <h3>Browse Subjects</h3>
                <p>Explore questions by subject and topic</p>
            </div>
            
            <div class="action-card" onclick="location.href='past-papers.php'">
                <div class="action-icon">
                    <i class="fas fa-file-alt"></i>
                </div>
                <h3>Past Papers</h3>
                <p>Practice with actual exam papers</p>
            </div>
            
            <div class="action-card" onclick="location.href='progress.php'">
                <div class="action-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <h3>View Progress</h3>
                <p>Track your improvement over time</p>
            </div>
        </div>
        
        <?php if ($user): ?>
        <!-- User Stats -->
        <h2 style="margin-bottom: 20px;">Your Statistics</h2>
        <div class="user-stats">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-number">
                    <?= $total_tests ?? 0 ?>
                </div>
                <p>Tests Completed</p>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-percentage"></i>
                </div>
                <div class="stat-number">
                    <?= $avg_score ? round($avg_score, 1) . '%' : 'N/A' ?>
                </div>
                <p>Average Score</p>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-star"></i>
                </div>
                <div class="stat-number">
                    <?= $common_subject['name'] ?? 'None' ?>
                </div>
                <p>Most Practiced Subject</p>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-trophy"></i>
                </div>
                <div class="stat-number">
                    <?php
                    $streak = $conn->query("
                        SELECT COUNT(DISTINCT DATE(start_time)) as streak 
                        FROM test_sessions 
                        WHERE user_id = $user_id 
                        AND start_time >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                    ")->fetch_assoc()['streak'];
                    echo $streak ?? 0;
                    ?>
                </div>
                <p>Day Streak</p>
            </div>
        </div>
        
        <!-- Recent Tests -->
        <?php if (!empty($recent_tests)): ?>
        <div class="recent-tests">
            <h3 style="margin-bottom: 20px;">Recent Tests</h3>
            <?php foreach ($recent_tests as $test): 
                $scoreClass = $test['percentage'] >= 80 ? 'good' : 
                             ($test['percentage'] >= 60 ? 'average' : 'poor');
            ?>
            <div class="test-item">
                <div>
                    <h4><?= htmlspecialchars($test['subject_name']) ?></h4>
                    <p style="color: #6b7280; font-size: 14px;">
                        <?= date('M d, Y \a\t g:i A', strtotime($test['end_time'])) ?>
                    </p>
                </div>
                <div>
                    <span class="test-score <?= $scoreClass ?>">
                        <?= round($test['percentage'], 1) ?>%
                    </span>
                    <a href="results.php?session=<?= $test['session_code'] ?>" 
                       class="btn-small" style="margin-left: 15px;">
                        View Details
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
            
            <?php if (count($recent_tests) >= 5): ?>
            <div style="text-align: center; margin-top: 20px;">
                <a href="test-history.php" class="btn-secondary">
                    View All Tests
                </a>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>
        
        <!-- Featured Subjects -->
        <div style="margin-top: 40px;">
            <h2 style="margin-bottom: 20px;">Featured Subjects</h2>
            <div class="grid grid-4">
                <?php
                $featured_subjects = $conn->query("
                    SELECT * FROM subjects 
                    WHERE is_active = 1 
                    ORDER BY RAND() LIMIT 4
                ");
                
                while ($subject = $featured_subjects->fetch_assoc()):
                ?>
                <div class="card" style="text-align: center;">
                    <div style="width: 60px; height: 60px; background: <?= $subject['color_code'] ?>; 
                         border-radius: 50%; display: flex; align-items: center; justify-content: center; 
                         margin: 0 auto 15px; color: white; font-size: 24px;">
                        <i class="fas fa-<?= $subject['icon'] ?? 'book' ?>"></i>
                    </div>
                    <h3><?= htmlspecialchars($subject['name']) ?></h3>
                    <p style="color: #6b7280; margin-bottom: 15px;"><?= $subject['level'] ?></p>
                    <a href="setup-test.php?subject=<?= $subject['id'] ?>" class="btn-small">
                        Practice Now
                    </a>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>