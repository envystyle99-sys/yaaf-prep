<?php
// admin/dashboard.php
session_start();
require_once '../includes/database.php';
require_once '../includes/auth.php';

if (!isAdminLoggedIn()) {
    header("Location: login.php");
    exit();
}

$db = Database::getInstance();
$conn = $db->getConnection();

// Get statistics
$stats = [
    'total_questions' => $conn->query("SELECT COUNT(*) as total FROM questions")->fetch_assoc()['total'],
    'total_subjects' => $conn->query("SELECT COUNT(*) as total FROM subjects")->fetch_assoc()['total'],
    'total_users' => $conn->query("SELECT COUNT(*) as total FROM users")->fetch_assoc()['total'],
    'total_tests' => $conn->query("SELECT COUNT(*) as total FROM test_sessions WHERE completed = 1")->fetch_assoc()['total'],
    'today_tests' => $conn->query("SELECT COUNT(*) as total FROM test_sessions WHERE DATE(start_time) = CURDATE()")->fetch_assoc()['total'],
    'avg_score' => $conn->query("SELECT AVG(percentage) as avg FROM test_sessions WHERE completed = 1")->fetch_assoc()['avg']
];

// Get recent activity
$recent_questions = $conn->query("
    SELECT q.*, s.name as subject_name, a.full_name as admin_name 
    FROM questions q 
    JOIN subjects s ON q.subject_id = s.id 
    JOIN admins a ON q.created_by = a.id 
    ORDER BY q.created_at DESC LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// Get popular subjects
$popular_subjects = $conn->query("
    SELECT s.name, COUNT(ts.id) as test_count 
    FROM test_sessions ts
    JOIN subjects s ON ts.subject_id = s.id
    WHERE ts.completed = 1
    GROUP BY ts.subject_id 
    ORDER BY test_count DESC LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// Get recent users
$recent_users = $conn->query("
    SELECT * FROM users 
    ORDER BY created_at DESC LIMIT 5
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - YAAF Prep</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="admin-container">
        <?php include 'sidebar.php'; ?>
        
        <main class="admin-content">
            <div class="admin-header">
                <h1>Dashboard</h1>
                <p>Welcome back, <?= htmlspecialchars($_SESSION['admin']['full_name']) ?>!</p>
            </div>
            
            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="background: #3b82f6;">
                        <i class="fas fa-question-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= number_format($stats['total_questions']) ?></h3>
                        <p>Total Questions</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: #10b981;">
                        <i class="fas fa-book"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= number_format($stats['total_subjects']) ?></h3>
                        <p>Subjects</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: #8b5cf6;">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= number_format($stats['total_users']) ?></h3>
                        <p>Registered Users</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: #f59e0b;">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= number_format($stats['total_tests']) ?></h3>
                        <p>Tests Taken</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: #ef4444;">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= number_format($stats['today_tests']) ?></h3>
                        <p>Tests Today</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: #ec4899;">
                        <i class="fas fa-percentage"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= round($stats['avg_score'], 1) ?>%</h3>
                        <p>Average Score</p>
                    </div>
                </div>
            </div>
            
            <!-- Charts Section -->
            <div class="charts-section">
                <div class="chart-card">
                    <h3>Test Activity (Last 7 Days)</h3>
                    <div class="chart-container">
                        <?php
                        $weekly_data = $conn->query("
                            SELECT DATE(start_time) as date, COUNT(*) as count 
                            FROM test_sessions 
                            WHERE start_time >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                            GROUP BY DATE(start_time) 
                            ORDER BY date
                        ")->fetch_all(MYSQLI_ASSOC);
                        ?>
                        <div class="bar-chart">
                            <?php for ($i = 6; $i >= 0; $i--): 
                                $date = date('Y-m-d', strtotime("-$i days"));
                                $count = 0;
                                foreach ($weekly_data as $data) {
                                    if ($data['date'] == $date) {
                                        $count = $data['count'];
                                        break;
                                    }
                                }
                                $height = $count > 0 ? ($count / max(array_column($weekly_data, 'count')) * 100) : 5;
                            ?>
                            <div class="bar-group">
                                <div class="bar" style="height: <?= $height ?>%;"></div>
                                <div class="bar-label"><?= date('D', strtotime($date)) ?></div>
                                <div class="bar-value"><?= $count ?></div>
                            </div>
                            <?php endfor; ?>
                        </div>
                    </div>
                </div>
                
                <div class="chart-card">
                    <h3>Popular Subjects</h3>
                    <div class="chart-container">
                        <div class="pie-chart">
                            <?php 
                            $total = array_sum(array_column($popular_subjects, 'test_count'));
                            $startAngle = 0;
                            foreach ($popular_subjects as $subject):
                                $percentage = ($subject['test_count'] / $total) * 100;
                                $angle = ($percentage / 100) * 360;
                            ?>
                            <div class="pie-segment" 
                                 style="--start: <?= $startAngle ?>deg; --end: <?= $startAngle + $angle ?>deg; 
                                        background: <?= getRandomColor($subject['name']) ?>;">
                                <span class="segment-label"><?= $subject['name'] ?> (<?= round($percentage, 1) ?>%)</span>
                            </div>
                            <?php 
                                $startAngle += $angle;
                            endforeach; 
                            ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Activity -->
            <div class="activity-section">
                <div class="activity-card">
                    <h3>Recent Questions Added</h3>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Question</th>
                                <th>Subject</th>
                                <th>Added By</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_questions as $question): ?>
                            <tr>
                                <td>
                                    <div class="question-preview">
                                        <?= substr(strip_tags($question['question_text']), 0, 60) ?>...
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($question['subject_name']) ?></td>
                                <td><?= htmlspecialchars($question['admin_name']) ?></td>
                                <td><?= date('M d, Y', strtotime($question['created_at'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <div class="table-footer">
                        <a href="manage-questions.php" class="btn-small">View All Questions</a>
                    </div>
                </div>
                
                <div class="activity-card">
                    <h3>Recent User Registrations</h3>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Level</th>
                                <th>Joined</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_users as $user): ?>
                            <tr>
                                <td><?= htmlspecialchars($user['full_name']) ?></td>
                                <td><?= htmlspecialchars($user['email']) ?></td>
                                <td>
                                    <span class="badge badge-<?= $user['level'] == 'A-Level' ? 'primary' : 'success' ?>">
                                        <?= $user['level'] ?>
                                    </span>
                                </td>
                                <td><?= date('M d', strtotime($user['created_at'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <div class="table-footer">
                        <a href="manage-users.php" class="btn-small">View All Users</a>
                    </div>
                </div>
            </div>
            
            <!-- Quick Stats -->
            <div class="quick-stats">
                <div class="stat-item">
                    <i class="fas fa-clock"></i>
                    <div>
                        <h4>Server Time</h4>
                        <p><?= date('F j, Y g:i A') ?></p>
                    </div>
                </div>
                
                <div class="stat-item">
                    <i class="fas fa-database"></i>
                    <div>
                        <h4>Database Size</h4>
                        <p><?= getDatabaseSize($conn) ?> MB</p>
                    </div>
                </div>
                
                <div class="stat-item">
                    <i class="fas fa-hdd"></i>
                    <div>
                        <h4>Disk Space</h4>
                        <p><?= getFreeDiskSpace() ?> GB free</p>
                    </div>
                </div>
                
                <div class="stat-item">
                    <i class="fas fa-code-branch"></i>
                    <div>
                        <h4>System Version</h4>
                        <p>YAAF Prep v1.0</p>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <?php
    function getRandomColor($seed) {
        $colors = ['#3b82f6', '#10b981', '#8b5cf6', '#f59e0b', '#ef4444', '#ec4899'];
        $index = crc32($seed) % count($colors);
        return $colors[$index];
    }
    
    function getDatabaseSize($conn) {
        $result = $conn->query("
            SELECT SUM(data_length + index_length) / 1024 / 1024 as size 
            FROM information_schema.tables 
            WHERE table_schema = DATABASE()
        ");
        $row = $result->fetch_assoc();
        return round($row['size'] ?? 0, 2);
    }
    
    function getFreeDiskSpace() {
        $free = disk_free_space(__DIR__);
        return round($free / (1024 * 1024 * 1024), 1);
    }
    ?>
    
    <script src="../assets/js/admin.js"></script>
</body>
</html>