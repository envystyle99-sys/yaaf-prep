<?php
// progress.php
session_start();
require_once 'includes/database.php';
require_once 'includes/auth.php';

if (!isUserLoggedIn()) {
    header("Location: login.php?redirect=progress");
    exit();
}

$db = Database::getInstance();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

// Get user stats
$stats = $conn->query("
    SELECT 
        COUNT(*) as total_tests,
        AVG(percentage) as avg_score,
        MAX(percentage) as best_score,
        MIN(percentage) as worst_score,
        SUM(num_questions) as total_questions,
        AVG(TIMESTAMPDIFF(SECOND, start_time, end_time)) as avg_time
    FROM test_sessions 
    WHERE user_id = $user_id AND completed = 1
")->fetch_assoc();

// Get subject-wise performance
$subject_performance = $conn->query("
    SELECT s.name, s.color_code,
           COUNT(ts.id) as test_count,
           AVG(ts.percentage) as avg_score,
           MAX(ts.percentage) as best_score,
           COUNT(DISTINCT ts.id) as total_tests
    FROM test_sessions ts
    JOIN subjects s ON ts.subject_id = s.id
    WHERE ts.user_id = $user_id AND ts.completed = 1
    GROUP BY ts.subject_id
    ORDER BY avg_score DESC
")->fetch_all(MYSQLI_ASSOC);

// Get weekly activity
$weekly_activity = $conn->query("
    SELECT DATE(start_time) as date, COUNT(*) as test_count
    FROM test_sessions 
    WHERE user_id = $user_id 
      AND start_time >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY DATE(start_time)
    ORDER BY date
")->fetch_all(MYSQLI_ASSOC);

// Get improvement over time
$improvement_data = $conn->query("
    SELECT DATE(start_time) as date, AVG(percentage) as avg_score
    FROM test_sessions 
    WHERE user_id = $user_id AND completed = 1
    GROUP BY DATE(start_time)
    ORDER BY date
    LIMIT 30
")->fetch_all(MYSQLI_ASSOC);

// Get recent tests
$recent_tests = $conn->query("
    SELECT ts.*, s.name as subject_name, s.color_code
    FROM test_sessions ts
    JOIN subjects s ON ts.subject_id = s.id
    WHERE ts.user_id = $user_id AND ts.completed = 1
    ORDER BY ts.end_time DESC
    LIMIT 10
")->fetch_all(MYSQLI_ASSOC);

// Calculate streaks
$current_streak = $conn->query("
    SELECT COUNT(DISTINCT DATE(start_time)) as streak
    FROM test_sessions 
    WHERE user_id = $user_id 
      AND start_time >= DATE_SUB(NOW(), INTERVAL 7 DAY)
")->fetch_assoc()['streak'];

$longest_streak = $conn->query("
    SELECT MAX(streak) as longest_streak FROM (
        SELECT COUNT(DISTINCT DATE(start_time)) as streak
        FROM test_sessions 
        WHERE user_id = $user_id
        GROUP BY YEARWEEK(start_time)
    ) as streaks
")->fetch_assoc()['longest_streak'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Progress - YAAF Prep</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .progress-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px 20px;
        }
        
        .progress-header {
            background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%);
            color: white;
            padding: 40px;
            border-radius: 15px;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .streak-counter {
            display: flex;
            justify-content: center;
            gap: 40px;
            margin: 30px 0;
        }
        
        .streak-item {
            text-align: center;
        }
        
        .streak-number {
            font-size: 36px;
            font-weight: bold;
            color: #fbbf24;
            text-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            background: #eff6ff;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            color: #1e40af;
            font-size: 24px;
        }
        
        .stat-number {
            font-size: 36px;
            font-weight: bold;
            color: #1e40af;
            margin-bottom: 10px;
        }
        
        .subject-performance {
            background: white;
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 40px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .subject-row {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr;
            gap: 20px;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .subject-row.header {
            font-weight: 600;
            color: #374151;
            background: #f8fafc;
            border-radius: 8px 8px 0 0;
        }
        
        .subject-name {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .subject-color {
            width: 20px;
            height: 20px;
            border-radius: 4px;
        }
        
        .score-bar {
            height: 10px;
            background: #e5e7eb;
            border-radius: 5px;
            overflow: hidden;
        }
        
        .score-fill {
            height: 100%;
            border-radius: 5px;
        }
        
        .charts-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 40px;
        }
        
        @media (max-width: 768px) {
            .charts-section {
                grid-template-columns: 1fr;
            }
        }
        
        .chart-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .activity-calendar {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 5px;
            margin-top: 20px;
        }
        
        .calendar-day {
            aspect-ratio: 1;
            background: #f3f4f6;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            position: relative;
        }
        
        .calendar-day.active {
            background: #10b981;
            color: white;
        }
        
        .day-tooltip {
            position: absolute;
            bottom: 100%;
            left: 50%;
            transform: translateX(-50%);
            background: #374151;
            color: white;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 12px;
            white-space: nowrap;
            display: none;
            z-index: 10;
        }
        
        .calendar-day:hover .day-tooltip {
            display: block;
        }
        
        .recent-tests {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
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
            background: #f8fafc;
        }
        
        .test-score {
            font-size: 20px;
            font-weight: bold;
        }
        
        .score-excellent { color: #10b981; }
        .score-good { color: #3b82f6; }
        .score-average { color: #f59e0b; }
        .score-poor { color: #ef4444; }
        
        .export-section {
            text-align: center;
            margin-top: 40px;
            padding-top: 30px;
            border-top: 2px solid #e5e7eb;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="progress-container">
        <!-- Progress Header -->
        <div class="progress-header">
            <h1>My Learning Progress</h1>
            <p>Track your performance and improvement over time</p>
            
            <div class="streak-counter">
                <div class="streak-item">
                    <div class="streak-number"><?= $current_streak ?></div>
                    <div>Current Streak (days)</div>
                </div>
                <div class="streak-item">
                    <div class="streak-number"><?= $longest_streak ?></div>
                    <div>Longest Streak (days)</div>
                </div>
            </div>
        </div>
        
        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-number"><?= $stats['total_tests'] ?? 0 ?></div>
                <div>Tests Completed</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-percentage"></i>
                </div>
                <div class="stat-number"><?= round($stats['avg_score'] ?? 0, 1) ?>%</div>
                <div>Average Score</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-trophy"></i>
                </div>
                <div class="stat-number"><?= round($stats['best_score'] ?? 0, 1) ?>%</div>
                <div>Best Score</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-number">
                    <?= $stats['avg_time'] ? gmdate("i:s", $stats['avg_time']) : 'N/A' ?>
                </div>
                <div>Avg. Time per Test</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-question-circle"></i>
                </div>
                <div class="stat-number"><?= $stats['total_questions'] ?? 0 ?></div>
                <div>Questions Attempted</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-number">
                    <?php 
                    $improvement = 0;
                    if (count($improvement_data) > 1) {
                        $first = $improvement_data[0]['avg_score'];
                        $last = end($improvement_data)['avg_score'];
                        $improvement = round($last - $first, 1);
                    }
                    echo $improvement > 0 ? '+' . $improvement . '%' : $improvement . '%';
                    ?>
                </div>
                <div>Improvement</div>
            </div>
        </div>
        
        <!-- Subject Performance -->
        <div class="subject-performance">
            <h2 style="margin-bottom: 25px;">Subject-wise Performance</h2>
            
            <?php if (count($subject_performance) > 0): ?>
            <div class="subject-row header">
                <div>Subject</div>
                <div>Average Score</div>
                <div>Best Score</div>
                <div>Tests Taken</div>
            </div>
            
            <?php foreach ($subject_performance as $subject): 
                $avg_score = round($subject['avg_score'], 1);
                $best_score = round($subject['best_score'], 1);
            ?>
            <div class="subject-row">
                <div class="subject-name">
                    <span class="subject-color" style="background: <?= $subject['color_code'] ?>"></span>
                    <span><?= htmlspecialchars($subject['name']) ?></span>
                </div>
                
                <div>
                    <div style="margin-bottom: 5px;"><?= $avg_score ?>%</div>
                    <div class="score-bar">
                        <div class="score-fill" style="width: <?= $avg_score ?>%; background: <?= $subject['color_code'] ?>;"></div>
                    </div>
                </div>
                
                <div><?= $best_score ?>%</div>
                
                <div><?= $subject['test_count'] ?></div>
            </div>
            <?php endforeach; ?>
            <?php else: ?>
            <div style="text-align: center; padding: 40px; color: #6b7280;">
                <i class="fas fa-chart-bar" style="font-size: 48px; margin-bottom: 20px;"></i>
                <h3>No test data yet</h3>
                <p>Take your first test to see your performance here!</p>
                <a href="setup-test.php" class="btn-primary" style="margin-top: 20px;">
                    <i class="fas fa-play-circle"></i> Start Your First Test
                </a>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Charts Section -->
        <div class="charts-section">
            <!-- Activity Calendar -->
            <div class="chart-card">
                <h3 style="margin-bottom: 20px;">30-Day Activity</h3>
                <div class="activity-calendar" id="activity-calendar">
                    <!-- Calendar will be generated by JavaScript -->
                </div>
            </div>
            
            <!-- Improvement Chart -->
            <div class="chart-card">
                <h3 style="margin-bottom: 20px;">Score Improvement</h3>
                <div style="height: 200px; position: relative;">
                    <canvas id="improvementChart"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Recent Tests -->
        <div class="recent-tests">
            <h2 style="margin-bottom: 25px;">Recent Tests</h2>
            
            <?php if (count($recent_tests) > 0): ?>
            <?php foreach ($recent_tests as $test): 
                $score = round($test['percentage'], 1);
                $scoreClass = $score >= 80 ? 'score-excellent' : 
                             ($score >= 60 ? 'score-good' : 
                             ($score >= 40 ? 'score-average' : 'score-poor'));
            ?>
            <div class="test-item">
                <div>
                    <h4 style="color: <?= $test['color_code'] ?>;">
                        <?= htmlspecialchars($test['subject_name']) ?>
                    </h4>
                    <p style="color: #6b7280; font-size: 14px;">
                        <?= date('M d, Y \a\t g:i A', strtotime($test['end_time'])) ?> • 
                        <?= $test['num_questions'] ?> questions
                    </p>
                </div>
                
                <div style="text-align: right;">
                    <div class="test-score <?= $scoreClass ?>"><?= $score ?>%</div>
                    <div style="font-size: 14px; color: #6b7280;">
                        Score: <?= $test['score'] ?>/<?= $test['num_questions'] ?>
                    </div>
                    <a href="results.php?session=<?= $test['session_code'] ?>" 
                       class="btn-small" style="margin-top: 10px;">
                        View Details
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
            
            <div style="text-align: center; margin-top: 25px;">
                <a href="test-history.php" class="btn-primary">
                    <i class="fas fa-history"></i> View All Tests
                </a>
            </div>
            <?php else: ?>
            <div style="text-align: center; padding: 40px; color: #6b7280;">
                <i class="fas fa-clock-rotate-left" style="font-size: 48px; margin-bottom: 20px;"></i>
                <h3>No tests yet</h3>
                <p>You haven't taken any tests yet. Start practicing!</p>
                <a href="setup-test.php" class="btn-primary" style="margin-top: 20px;">
                    <i class="fas fa-play-circle"></i> Take First Test
                </a>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Export Section -->
        <div class="export-section">
            <h3>Export Your Progress</h3>
            <p>Download your test history and performance data</p>
            <div style="display: flex; gap: 15px; justify-content: center; margin-top: 20px;">
                <a href="export-progress.php?type=csv" class="btn-secondary">
                    <i class="fas fa-file-csv"></i> Export as CSV
                </a>
                <a href="export-progress.php?type=pdf" class="btn-secondary">
                    <i class="fas fa-file-pdf"></i> Export as PDF
                </a>
                <a href="print-progress.php" class="btn-secondary">
                    <i class="fas fa-print"></i> Print Progress
                </a>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <!-- Chart.js Library -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <script>
        // Generate activity calendar
        function generateActivityCalendar() {
            const calendar = document.getElementById('activity-calendar');
            const today = new Date();
            
            // Generate last 30 days
            for (let i = 29; i >= 0; i--) {
                const date = new Date();
                date.setDate(today.getDate() - i);
                
                const dayElement = document.createElement('div');
                dayElement.className = 'calendar-day';
                dayElement.textContent = date.getDate();
                
                // Check if this date has activity
                const dateStr = date.toISOString().split('T')[0];
                <?php 
                $activityMap = [];
                foreach ($weekly_activity as $activity) {
                    echo "if ('{$activity['date']}' === dateStr) { dayElement.classList.add('active'); }";
                }
                ?>
                
                // Add tooltip
                const tooltip = document.createElement('div');
                tooltip.className = 'day-tooltip';
                tooltip.textContent = date.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' });
                dayElement.appendChild(tooltip);
                
                calendar.appendChild(dayElement);
            }
        }
        
        // Create improvement chart
        function createImprovementChart() {
            const ctx = document.getElementById('improvementChart').getContext('2d');
            
            const labels = [];
            const scores = [];
            
            <?php foreach ($improvement_data as $data): ?>
            labels.push('<?= date("M d", strtotime($data['date'])) ?>');
            scores.push(<?= round($data['avg_score'], 1) ?>);
            <?php endforeach; ?>
            
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Average Score',
                        data: scores,
                        borderColor: '#1e40af',
                        backgroundColor: 'rgba(30, 64, 175, 0.1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100,
                            ticks: {
                                callback: function(value) {
                                    return value + '%';
                                }
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return 'Score: ' + context.parsed.y + '%';
                                }
                            }
                        }
                    }
                }
            });
        }
        
        // Initialize everything
        document.addEventListener('DOMContentLoaded', function() {
            generateActivityCalendar();
            createImprovementChart();
        });
    </script>
</body>
</html>