<?php
// test-history.php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=test-history.php");
    exit();
}

// Include necessary files
require_once 'config.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

$pageTitle = "Test History - YAAF-Prep";
$pageDescription = "View your test history and performance analytics";

// Include header
require_once 'includes/header.php';

// Get database connection
$db = Database::getInstance();
$conn = $db->getConnection();
$user_id = $_SESSION['user_id'];

// Fetch test history
$test_history = [];
$sql = "SELECT tr.*, s.name as subject_name, pp.paper_name 
        FROM test_results tr 
        LEFT JOIN subjects s ON tr.subject_id = s.id 
        LEFT JOIN past_papers pp ON tr.paper_id = pp.id 
        WHERE tr.user_id = ? 
        ORDER BY tr.completed_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $test_history[] = $row;
    }
}

// Calculate statistics
$total_tests = count($test_history);
$total_score = 0;
$total_time = 0;
$best_score = 0;
$worst_score = 100;

foreach ($test_history as $test) {
    $total_score += $test['score'];
    $total_time += $test['time_taken'];
    
    if ($test['score'] > $best_score) {
        $best_score = $test['score'];
    }
    if ($test['score'] < $worst_score) {
        $worst_score = $test['score'];
    }
}

$average_score = $total_tests > 0 ? $total_score / $total_tests : 0;
$average_time = $total_tests > 0 ? $total_time / $total_tests : 0;

// Get recent activity
$recent_activity = array_slice($test_history, 0, 5);
?>

<div class="container py-5">
    <!-- Page Header -->
    <div class="row mb-5">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="display-6 fw-bold text-primary">
                        <i class="fas fa-history me-2"></i>Test History
                    </h1>
                    <p class="lead mb-0">Track your progress and analyze your performance over time</p>
                </div>
                <div>
                    <button class="btn btn-outline-primary" id="exportHistory">
                        <i class="fas fa-download me-2"></i>Export History
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-5">
        <div class="col-md-3 col-6 mb-3">
            <div class="card bg-primary text-white shadow">
                <div class="card-body text-center py-4">
                    <h2 class="display-4 fw-bold"><?php echo $total_tests; ?></h2>
                    <p class="mb-0">Total Tests</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <div class="card bg-success text-white shadow">
                <div class="card-body text-center py-4">
                    <h2 class="display-4 fw-bold"><?php echo number_format($average_score, 1); ?>%</h2>
                    <p class="mb-0">Average Score</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <div class="card bg-info text-white shadow">
                <div class="card-body text-center py-4">
                    <h2 class="display-4 fw-bold"><?php echo number_format($best_score, 1); ?>%</h2>
                    <p class="mb-0">Best Score</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <div class="card bg-warning text-white shadow">
                <div class="card-body text-center py-4">
                    <h2 class="display-4 fw-bold"><?php echo gmdate("H:i:s", $average_time); ?></h2>
                    <p class="mb-0">Avg. Time</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h5 class="card-title mb-3"><i class="fas fa-filter me-2"></i>Filter History</h5>
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label for="dateRange" class="form-label">Date Range</label>
                            <select class="form-select" id="dateRange">
                                <option value="all">All Time</option>
                                <option value="today">Today</option>
                                <option value="week">This Week</option>
                                <option value="month">This Month</option>
                                <option value="year">This Year</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="subjectFilter" class="form-label">Subject</label>
                            <select class="form-select" id="subjectFilter">
                                <option value="all">All Subjects</option>
                                <?php
                                $subject_sql = "SELECT DISTINCT s.id, s.name FROM subjects s 
                                               JOIN test_results tr ON s.id = tr.subject_id 
                                               WHERE tr.user_id = ? ORDER BY s.name";
                                $subject_stmt = $conn->prepare($subject_sql);
                                $subject_stmt->bind_param("i", $user_id);
                                $subject_stmt->execute();
                                $subject_result = $subject_stmt->get_result();
                                
                                if ($subject_result && $subject_result->num_rows > 0) {
                                    while ($subject = $subject_result->fetch_assoc()) {
                                        echo '<option value="' . $subject['id'] . '">' . htmlspecialchars($subject['name']) . '</option>';
                                    }
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="scoreFilter" class="form-label">Score Range</label>
                            <select class="form-select" id="scoreFilter">
                                <option value="all">All Scores</option>
                                <option value="90-100">90% - 100%</option>
                                <option value="80-89">80% - 89%</option>
                                <option value="70-79">70% - 79%</option>
                                <option value="60-69">60% - 69%</option>
                                <option value="0-59">Below 60%</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="testType" class="form-label">Test Type</label>
                            <select class="form-select" id="testType">
                                <option value="all">All Types</option>
                                <option value="practice">Practice</option>
                                <option value="timed">Timed</option>
                                <option value="adaptive">Adaptive</option>
                                <option value="past_paper">Past Paper</option>
                            </select>
                        </div>
                    </div>
                    <div class="mt-3 d-flex justify-content-between">
                        <button class="btn btn-outline-secondary" id="resetHistoryFilters">
                            <i class="fas fa-redo me-2"></i>Reset Filters
                        </button>
                        <button class="btn btn-primary" id="applyHistoryFilters">
                            <i class="fas fa-check me-2"></i>Apply Filters
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Test History Table -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-header bg-light">
                    <div class="d-flex justify-content-between align-items-center">
                        <h4 class="mb-0"><i class="fas fa-list-alt me-2"></i>Recent Tests</h4>
                        <span class="badge bg-primary"><?php echo $total_tests; ?> tests</span>
                    </div>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($test_history)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-clipboard-list fa-4x text-muted mb-3"></i>
                            <h3>No Test History</h3>
                            <p class="text-muted mb-4">You haven't taken any tests yet.</p>
                            <a href="setup-test.php" class="btn btn-primary btn-lg">
                                <i class="fas fa-play-circle me-2"></i>Take Your First Test
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0" id="testHistoryTable">
                                <thead class="table-light">
                                    <tr>
                                        <th>Test Details</th>
                                        <th>Score</th>
                                        <th>Time Taken</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($test_history as $test): 
                                        $score_class = getScoreClass($test['score']);
                                        $time_taken = gmdate("H:i:s", $test['time_taken']);
                                        $test_date = date('M d, Y H:i', strtotime($test['completed_at']));
                                    ?>
                                    <tr class="test-row" 
                                        data-subject="<?php echo $test['subject_id']; ?>"
                                        data-date="<?php echo date('Y-m-d', strtotime($test['completed_at'])); ?>"
                                        data-score="<?php echo $test['score']; ?>"
                                        data-type="<?php echo $test['test_type']; ?>">
                                        <td>
                                            <div class="d-flex">
                                                <div class="flex-shrink-0">
                                                    <div class="icon-circle bg-<?php echo $score_class; ?> text-white">
                                                        <i class="fas fa-file-alt"></i>
                                                    </div>
                                                </div>
                                                <div class="flex-grow-1 ms-3">
                                                    <h6 class="mb-1">
                                                        <?php echo htmlspecialchars($test['paper_name'] ?: 'Custom Test'); ?>
                                                    </h6>
                                                    <p class="text-muted small mb-0">
                                                        <i class="fas fa-book me-1"></i>
                                                        <?php echo htmlspecialchars($test['subject_name']); ?>
                                                        • 
                                                        <i class="fas fa-tag me-1"></i>
                                                        <?php echo ucfirst($test['test_type']); ?>
                                                    </p>
                                                    <small class="text-muted">
                                                        <?php echo $test['question_count']; ?> questions • 
                                                        <?php echo $test['correct_answers']; ?> correct
                                                    </small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="score-display">
                                                <span class="badge bg-<?php echo $score_class; ?> fs-6">
                                                    <?php echo number_format($test['score'], 1); ?>%
                                                </span>
                                                <div class="progress mt-1" style="height: 5px; width: 80px;">
                                                    <div class="progress-bar bg-<?php echo $score_class; ?>" 
                                                         role="progressbar" 
                                                         style="width: <?php echo $test['score']; ?>%"></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="time-display">
                                                <i class="fas fa-clock text-muted me-1"></i>
                                                <?php echo $time_taken; ?>
                                            </div>
                                            <?php if ($test['time_limit'] > 0): ?>
                                            <small class="text-muted">
                                                Limit: <?php echo gmdate("H:i:s", $test['time_limit']); ?>
                                            </small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div><?php echo $test_date; ?></div>
                                            <small class="text-muted">
                                                <?php echo time_ago($test['completed_at']); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <a href="results.php?result_id=<?php echo $test['id']; ?>" 
                                                   class="btn btn-outline-primary" title="View Details">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="test-interface.php?retake=<?php echo $test['id']; ?>" 
                                                   class="btn btn-outline-success" title="Retake Test">
                                                    <i class="fas fa-redo"></i>
                                                </a>
                                                <button type="button" 
                                                        class="btn btn-outline-info compare-btn" 
                                                        data-test-id="<?php echo $test['id']; ?>"
                                                        title="Compare">
                                                    <i class="fas fa-chart-bar"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="card-footer bg-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="text-muted">
                            Showing <?php echo min(10, $total_tests); ?> of <?php echo $total_tests; ?> tests
                        </div>
                        <?php if ($total_tests > 10): ?>
                        <nav>
                            <ul class="pagination pagination-sm mb-0">
                                <li class="page-item disabled">
                                    <a class="page-link" href="#" tabindex="-1">Previous</a>
                                </li>
                                <li class="page-item active"><a class="page-link" href="#">1</a></li>
                                <li class="page-item"><a class="page-link" href="#">2</a></li>
                                <li class="page-item"><a class="page-link" href="#">3</a></li>
                                <li class="page-item">
                                    <a class="page-link" href="#">Next</a>
                                </li>
                            </ul>
                        </nav>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Performance Charts -->
    <?php if (!empty($test_history)): ?>
    <div class="row mt-5">
        <div class="col-md-6 mb-4">
            <div class="card shadow h-100">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>Score Trend</h5>
                </div>
                <div class="card-body">
                    <canvas id="scoreTrendChart" height="250"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-4">
            <div class="card shadow h-100">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Performance by Subject</h5>
                </div>
                <div class="card-body">
                    <canvas id="subjectPerformanceChart" height="250"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Detailed Analytics -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Detailed Analytics</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <div class="card border-0 bg-light">
                                <div class="card-body text-center">
                                    <div class="display-6 fw-bold text-primary">
                                        <?php echo number_format($best_score, 1); ?>%
                                    </div>
                                    <p class="text-muted mb-0">Best Performance</p>
                                    <small class="text-muted">
                                        <?php
                                        $best_test = null;
                                        foreach ($test_history as $test) {
                                            if ($test['score'] == $best_score) {
                                                $best_test = $test;
                                                break;
                                            }
                                        }
                                        if ($best_test) {
                                            echo htmlspecialchars($best_test['paper_name'] ?: 'Custom Test');
                                        }
                                        ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="card border-0 bg-light">
                                <div class="card-body text-center">
                                    <div class="display-6 fw-bold text-info">
                                        <?php echo gmdate("H:i:s", $total_time); ?>
                                    </div>
                                    <p class="text-muted mb-0">Total Practice Time</p>
                                    <small class="text-muted">Across all tests</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="card border-0 bg-light">
                                <div class="card-body text-center">
                                    <?php
                                    $improvement = 0;
                                    if ($total_tests >= 2) {
                                        $first_score = end($test_history)['score'];
                                        $last_score = $test_history[0]['score'];
                                        $improvement = $last_score - $first_score;
                                    }
                                    ?>
                                    <div class="display-6 fw-bold <?php echo $improvement >= 0 ? 'text-success' : 'text-danger'; ?>">
                                        <?php echo $improvement >= 0 ? '+' : ''; ?><?php echo number_format($improvement, 1); ?>%
                                    </div>
                                    <p class="text-muted mb-0">Overall Improvement</p>
                                    <small class="text-muted">First to last test</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
.icon-circle {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}
.test-row:hover {
    background-color: #f8f9fa;
}
.score-display .badge {
    min-width: 70px;
}
</style>

<script>
// Helper function to get score class
function getScoreClass(score) {
    if (score >= 90) return 'success';
    if (score >= 80) return 'info';
    if (score >= 70) return 'primary';
    if (score >= 60) return 'warning';
    return 'danger';
}

// Filter functionality
document.getElementById('applyHistoryFilters').addEventListener('click', function() {
    const dateRange = document.getElementById('dateRange').value;
    const subjectFilter = document.getElementById('subjectFilter').value;
    const scoreFilter = document.getElementById('scoreFilter').value;
    const testType = document.getElementById('testType').value;
    
    document.querySelectorAll('.test-row').forEach(row => {
        const subject = row.getAttribute('data-subject');
        const date = row.getAttribute('data-date');
        const score = parseFloat(row.getAttribute('data-score'));
        const type = row.getAttribute('data-type');
        
        let show = true;
        
        // Date filter
        if (dateRange !== 'all') {
            const today = new Date();
            const testDate = new Date(date);
            
            switch (dateRange) {
                case 'today':
                    show = testDate.toDateString() === today.toDateString();
                    break;
                case 'week':
                    const weekAgo = new Date(today.getTime() - 7 * 24 * 60 * 60 * 1000);
                    show = testDate >= weekAgo;
                    break;
                case 'month':
                    const monthAgo = new Date(today.getTime() - 30 * 24 * 60 * 60 * 1000);
                    show = testDate >= monthAgo;
                    break;
                case 'year':
                    const yearAgo = new Date(today.getTime() - 365 * 24 * 60 * 60 * 1000);
                    show = testDate >= yearAgo;
                    break;
            }
        }
        
        // Subject filter
        if (show && subjectFilter !== 'all' && subject !== subjectFilter) {
            show = false;
        }
        
        // Score filter
        if (show && scoreFilter !== 'all') {
            const [min, max] = scoreFilter.split('-').map(Number);
            if (score < min || score > max) show = false;
        }
        
        // Test type filter
        if (show && testType !== 'all' && type !== testType) {
            show = false;
        }
        
        row.style.display = show ? '' : 'none';
    });
});

// Reset filters
document.getElementById('resetHistoryFilters').addEventListener('click', function() {
    document.getElementById('dateRange').value = 'all';
    document.getElementById('subjectFilter').value = 'all';
    document.getElementById('scoreFilter').value = 'all';
    document.getElementById('testType').value = 'all';
    
    document.querySelectorAll('.test-row').forEach(row => {
        row.style.display = '';
    });
});

// Export history
document.getElementById('exportHistory').addEventListener('click', function() {
    // Create CSV content
    let csv = 'Test Name,Subject,Score,Time Taken,Date,Questions,Correct Answers\n';
    
    document.querySelectorAll('.test-row').forEach(row => {
        if (row.style.display !== 'none') {
            const testName = row.querySelector('h6').textContent.trim();
            const subject = row.querySelector('.text-muted.small').textContent.split('•')[0].replace('📚', '').trim();
            const score = row.querySelector('.badge').textContent.trim();
            const timeTaken = row.querySelector('.time-display').textContent.trim();
            const date = row.querySelector('td:nth-child(4) div').textContent.trim();
            const questions = row.querySelector('small').textContent.split('•')[0].trim();
            const correct = row.querySelector('small').textContent.split('•')[1].trim();
            
            csv += `"${testName}","${subject}",${score},"${timeTaken}","${date}","${questions}","${correct}"\n`;
        }
    });
    
    // Create download link
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `test-history-${new Date().toISOString().split('T')[0]}.csv`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    window.URL.revokeObjectURL(url);
});

// Compare button functionality
document.querySelectorAll('.compare-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const testId = this.getAttribute('data-test-id');
        alert('Compare feature for test ID: ' + testId + ' would open comparison modal.');
        // You would implement AJAX to load comparison data here
    });
});

// Initialize charts if Chart.js is available
document.addEventListener('DOMContentLoaded', function() {
    if (typeof Chart !== 'undefined' && <?php echo !empty($test_history) ? 'true' : 'false'; ?>) {
        // Score Trend Chart
        const scoreTrendCtx = document.getElementById('scoreTrendChart').getContext('2d');
        const scoreTrendData = {
            labels: <?php echo json_encode(array_map(function($t) { 
                return date('M d', strtotime($t['completed_at'])); 
            }, array_slice($test_history, 0, 10))); ?>,
            datasets: [{
                label: 'Score (%)',
                data: <?php echo json_encode(array_map(function($t) { 
                    return $t['score']; 
                }, array_slice($test_history, 0, 10))); ?>,
                borderColor: '#0d6efd',
                backgroundColor: 'rgba(13, 110, 253, 0.1)',
                tension: 0.4,
                fill: true
            }]
        };
        
        new Chart(scoreTrendCtx, {
            type: 'line',
            data: scoreTrendData,
            options: {
                responsive: true,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        ticks: { callback: value => value + '%' }
                    }
                }
            }
        });
        
        // Subject Performance Chart
        const subjectCtx = document.getElementById('subjectPerformanceChart').getContext('2d');
        // Group scores by subject
        const subjectScores = {};
        <?php foreach ($test_history as $test): ?>
            if (!subjectScores['<?php echo $test['subject_name']; ?>']) {
                subjectScores['<?php echo $test['subject_name']; ?>'] = [];
            }
            subjectScores['<?php echo $test['subject_name']; ?>'].push(<?php echo $test['score']; ?>);
        <?php endforeach; ?>
        
        const subjects = Object.keys(subjectScores);
        const avgScores = subjects.map(subject => {
            const scores = subjectScores[subject];
            return scores.reduce((a, b) => a + b, 0) / scores.length;
        });
        
        const subjectChartData = {
            labels: subjects,
            datasets: [{
                data: avgScores,
                backgroundColor: [
                    '#0d6efd', '#198754', '#ffc107', '#dc3545', 
                    '#6f42c1', '#20c997', '#fd7e14', '#e83e8c'
                ]
            }]
        };
        
        new Chart(subjectCtx, {
            type: 'doughnut',
            data: subjectChartData,
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'right' }
                }
            }
        });
    }
});
</script>

<?php
// Helper function for time ago
function time_ago($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff/60) . ' minutes ago';
    if ($diff < 86400) return floor($diff/3600) . ' hours ago';
    if ($diff < 604800) return floor($diff/86400) . ' days ago';
    if ($diff < 2592000) return floor($diff/604800) . ' weeks ago';
    if ($diff < 31536000) return floor($diff/2592000) . ' months ago';
    return floor($diff/31536000) . ' years ago';
}

require_once 'includes/footer.php';
?>