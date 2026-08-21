<?php
// admin/view-results.php
session_start();
require_once '../includes/database.php';
require_once '../includes/auth.php';

if (!isAdminLoggedIn()) {
    header("Location: login.php");
    exit();
}

$db = Database::getInstance();
$conn = $db->getConnection();

// Get filter parameters
$subject_filter = $_GET['subject'] ?? '';
$user_filter = $_GET['user'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

// Build query
$where = "WHERE ts.completed = 1";
$params = [];

if (!empty($subject_filter)) {
    $where .= " AND ts.subject_id = ?";
    $params[] = $subject_filter;
}

if (!empty($user_filter)) {
    $where .= " AND (u.full_name LIKE ? OR u.email LIKE ?)";
    $user_param = "%$user_filter%";
    $params[] = $user_param;
    $params[] = $user_param;
}

if (!empty($date_from)) {
    $where .= " AND DATE(ts.start_time) >= ?";
    $params[] = $date_from;
}

if (!empty($date_to)) {
    $where .= " AND DATE(ts.start_time) <= ?";
    $params[] = $date_to;
}

// Get total count
$count_sql = "
    SELECT COUNT(*) as total 
    FROM test_sessions ts
    LEFT JOIN users u ON ts.user_id = u.id
    $where
";

$stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$total_count = $stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_count / $limit);

// Get results
$sql = "
    SELECT ts.*, s.name as subject_name, 
           u.full_name, u.email, u.level as user_level,
           TIMESTAMPDIFF(SECOND, ts.start_time, ts.end_time) as duration_seconds
    FROM test_sessions ts
    LEFT JOIN subjects s ON ts.subject_id = s.id
    LEFT JOIN users u ON ts.user_id = u.id
    $where
    ORDER BY ts.end_time DESC
    LIMIT ? OFFSET ?
";

$params[] = $limit;
$params[] = $offset;

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $types = str_repeat('s', count($params) - 2) . 'ii';
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get subjects for filter
$subjects = $conn->query("SELECT * FROM subjects WHERE is_active = 1 ORDER BY name")->fetch_all(MYSQLI_ASSOC);

// Calculate statistics
$stats = $conn->query("
    SELECT 
        COUNT(*) as total_tests,
        AVG(percentage) as avg_score,
        MIN(percentage) as min_score,
        MAX(percentage) as max_score,
        AVG(TIMESTAMPDIFF(SECOND, start_time, end_time)) as avg_duration
    FROM test_sessions 
    WHERE completed = 1
")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Results - YAAF Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .results-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #e5e7eb;
        }
        
        .stats-cards {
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
            text-align: center;
        }
        
        .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: #1e40af;
            margin-bottom: 10px;
        }
        
        .stat-label {
            color: #6b7280;
            font-size: 14px;
        }
        
        .filters-section {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .filter-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
        }
        
        .result-item {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr auto;
            gap: 20px;
            align-items: center;
        }
        
        .result-header {
            font-weight: 600;
            color: #374151;
            background: #f8fafc;
            padding: 15px 20px;
            border-radius: 8px 8px 0 0;
        }
        
        .score-circle {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: conic-gradient(
                #10b981 0% var(--percentage),
                #e5e7eb var(--percentage) 100%
            );
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }
        
        .score-inner {
            width: 46px;
            height: 46px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 14px;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 16px;
        }
        
        .user-details h4 {
            margin-bottom: 5px;
        }
        
        .user-details p {
            color: #6b7280;
            font-size: 14px;
        }
        
        .test-info {
            font-size: 14px;
            color: #6b7280;
        }
        
        .test-info strong {
            display: block;
            color: #374151;
            margin-bottom: 5px;
        }
        
        .result-actions {
            display: flex;
            gap: 10px;
        }
        
        .action-btn {
            padding: 8px 15px;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-view { background: #3b82f6; color: white; }
        .btn-export { background: #10b981; color: white; }
        .btn-delete { background: #ef4444; color: white; }
        
        .chart-container {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-top: 30px;
        }
        
        .score-distribution {
            display: flex;
            height: 200px;
            align-items: flex-end;
            gap: 10px;
            margin-top: 20px;
        }
        
        .score-bar {
            flex: 1;
            background: #3b82f6;
            border-radius: 4px 4px 0 0;
            position: relative;
        }
        
        .score-label {
            position: absolute;
            bottom: -25px;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 12px;
            color: #6b7280;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <?php include 'sidebar.php'; ?>
        
        <main class="admin-content">
            <div class="results-header">
                <div>
                    <h1>Test Results & Analytics</h1>
                    <p>View and analyze student performance</p>
                </div>
                <div>
                    <a href="export-all-results.php" class="btn-primary">
                        <i class="fas fa-download"></i> Export All Results
                    </a>
                </div>
            </div>
            
            <!-- Statistics Cards -->
            <div class="stats-cards">
                <div class="stat-card">
                    <div class="stat-number"><?= number_format($stats['total_tests']) ?></div>
                    <div class="stat-label">Total Tests Taken</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-number"><?= round($stats['avg_score'], 1) ?>%</div>
                    <div class="stat-label">Average Score</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-number"><?= round($stats['min_score'], 1) ?>%</div>
                    <div class="stat-label">Lowest Score</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-number"><?= round($stats['max_score'], 1) ?>%</div>
                    <div class="stat-label">Highest Score</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-number">
                        <?= gmdate("H:i:s", round($stats['avg_duration'])) ?>
                    </div>
                    <div class="stat-label">Average Duration</div>
                </div>
            </div>
            
            <!-- Filters -->
            <div class="filters-section">
                <h3>Filter Results</h3>
                <form method="GET" class="filter-form">
                    <div class="filter-grid">
                        <div class="form-group">
                            <label>Subject</label>
                            <select name="subject">
                                <option value="">All Subjects</option>
                                <?php foreach ($subjects as $subject): ?>
                                <option value="<?= $subject['id'] ?>" 
                                        <?= $subject_filter == $subject['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($subject['name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Student Name/Email</label>
                            <input type="text" name="user" value="<?= htmlspecialchars($user_filter) ?>" 
                                   placeholder="Search student...">
                        </div>
                        
                        <div class="form-group">
                            <label>Date From</label>
                            <input type="date" name="date_from" value="<?= htmlspecialchars($date_from) ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Date To</label>
                            <input type="date" name="date_to" value="<?= htmlspecialchars($date_to) ?>">
                        </div>
                    </div>
                    
                    <div class="filter-actions">
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-filter"></i> Apply Filters
                        </button>
                        <a href="view-results.php" class="btn-secondary">
                            <i class="fas fa-times"></i> Clear Filters
                        </a>
                    </div>
                </form>
            </div>
            
            <!-- Results List -->
            <div class="result-header">
                Found <?= number_format($total_count) ?> test results
            </div>
            
            <?php foreach ($results as $result): ?>
            <div class="result-item">
                <div class="user-info">
                    <div class="user-avatar">
                        <?= strtoupper(substr($result['full_name'] ?? 'G', 0, 1)) ?>
                    </div>
                    <div class="user-details">
                        <h4><?= htmlspecialchars($result['full_name'] ?? 'Guest User') ?></h4>
                        <p><?= htmlspecialchars($result['email'] ?? 'No email') ?></p>
                        <p style="font-size: 12px; color: #6b7280;">
                            Session: <?= substr($result['session_code'], 0, 8) ?>...
                        </p>
                    </div>
                </div>
                
                <div class="test-info">
                    <strong><?= htmlspecialchars($result['subject_name']) ?></strong>
                    <?= $result['user_level'] ? '(' . $result['user_level'] . ')' : '' ?><br>
                    <?= date('M d, Y', strtotime($result['end_time'])) ?>
                </div>
                
                <div class="test-info">
                    <strong>Duration</strong>
                    <?= gmdate("H:i:s", $result['duration_seconds']) ?><br>
                    <strong>Questions</strong>
                    <?= $result['num_questions'] ?>
                </div>
                
                <div>
                    <div class="score-circle" style="--percentage: <?= $result['percentage'] ?>%">
                        <div class="score-inner">
                            <?= round($result['percentage'], 1) ?>%
                        </div>
                    </div>
                </div>
                
                <div class="result-actions">
                    <a href="../results.php?session=<?= $result['session_code'] ?>" 
                       target="_blank" class="action-btn btn-view">
                        <i class="fas fa-eye"></i> View
                    </a>
                    <a href="export-result.php?session=<?= $result['session_code'] ?>" 
                       class="action-btn btn-export">
                        <i class="fas fa-download"></i>
                    </a>
                    <a href="delete-result.php?session=<?= $result['session_code'] ?>" 
                       class="action-btn btn-delete"
                       onclick="return confirm('Delete this test result?')">
                        <i class="fas fa-trash"></i>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
            
            <?php if (empty($results)): ?>
            <div style="text-align: center; padding: 40px; color: #6b7280;">
                <i class="fas fa-chart-bar" style="font-size: 48px; margin-bottom: 20px;"></i>
                <h3>No test results found</h3>
                <p>Try changing your filters</p>
            </div>
            <?php endif; ?>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" 
                   class="page-link">
                    <i class="fas fa-chevron-left"></i> Previous
                </a>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" 
                   class="page-link <?= $i == $page ? 'active' : '' ?>">
                    <?= $i ?>
                </a>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" 
                   class="page-link">
                    Next <i class="fas fa-chevron-right"></i>
                </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <!-- Score Distribution Chart -->
            <?php
            $score_dist = $conn->query("
                SELECT 
                    CASE 
                        WHEN percentage >= 90 THEN '90-100'
                        WHEN percentage >= 80 THEN '80-89'
                        WHEN percentage >= 70 THEN '70-79'
                        WHEN percentage >= 60 THEN '60-69'
                        WHEN percentage >= 50 THEN '50-59'
                        ELSE 'Below 50'
                    END as score_range,
                    COUNT(*) as count
                FROM test_sessions 
                WHERE completed = 1
                GROUP BY score_range
                ORDER BY score_range DESC
            ")->fetch_all(MYSQLI_ASSOC);
            
            $max_count = max(array_column($score_dist, 'count'));
            ?>
            
            <div class="chart-container">
                <h3>Score Distribution</h3>
                <div class="score-distribution">
                    <?php foreach ($score_dist as $dist): 
                        $height = ($dist['count'] / $max_count) * 100;
                    ?>
                    <div class="score-bar" style="height: <?= $height ?>%;">
                        <div class="score-label">
                            <?= $dist['score_range'] ?><br>
                            (<?= $dist['count'] ?>)
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        // Auto-submit filter form on change
        document.querySelectorAll('.filter-form select').forEach(select => {
            select.addEventListener('change', function() {
                this.form.submit();
            });
        });
        
        // Initialize date pickers
        document.addEventListener('DOMContentLoaded', function() {
            const today = new Date().toISOString().split('T')[0];
            const dateFrom = document.querySelector('input[name="date_from"]');
            const dateTo = document.querySelector('input[name="date_to"]');
            
            if (dateFrom && !dateFrom.value) {
                // Set default to 30 days ago
                const thirtyDaysAgo = new Date();
                thirtyDaysAgo.setDate(thirtyDaysAgo.getDate() - 30);
                dateFrom.value = thirtyDaysAgo.toISOString().split('T')[0];
            }
            
            if (dateTo && !dateTo.value) {
                dateTo.value = today;
            }
        });
    </script>
</body>
</html>