<?php
// setup-test.php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=setup-test.php");
    exit();
}

// Include necessary files
require_once 'config.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

$pageTitle = "Setup Test - YAAF-Prep";
$pageDescription = "Configure your practice test";

// Include header
require_once 'includes/header.php';

// Get database connection
$db = Database::getInstance();
$conn = $db->getConnection();

// Fetch available subjects
$subjects = [];
$sql = "SELECT id, name, description, question_count FROM subjects WHERE status = 'active' ORDER BY name";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $subjects[] = $row;
    }
}

// Fetch test modes
$test_modes = [
    ['id' => 'practice', 'name' => 'Practice Mode', 'desc' => 'Untimed practice with explanations'],
    ['id' => 'timed', 'name' => 'Timed Test', 'desc' => 'Simulated exam with time limits'],
    ['id' => 'adaptive', 'name' => 'Adaptive Test', 'desc' => 'AI-powered difficulty adjustment'],
    ['id' => 'review', 'name' => 'Review Mode', 'desc' => 'Focus on weak areas']
];

// Fetch difficulty levels
$difficulties = [
    ['id' => 'easy', 'name' => 'Easy', 'desc' => 'Beginner level questions'],
    ['id' => 'medium', 'name' => 'Medium', 'desc' => 'Intermediate level questions'],
    ['id' => 'hard', 'name' => 'Hard', 'desc' => 'Advanced level questions'],
    ['id' => 'mixed', 'name' => 'Mixed', 'desc' => 'All difficulty levels']
];
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <!-- Progress Steps -->
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <div class="steps">
                        <div class="step active">
                            <div class="step-circle">1</div>
                            <div class="step-label">Test Setup</div>
                        </div>
                        <div class="step">
                            <div class="step-circle">2</div>
                            <div class="step-label">Confirm Details</div>
                        </div>
                        <div class="step">
                            <div class="step-circle">3</div>
                            <div class="step-label">Take Test</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Setup Form -->
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h3 class="mb-0"><i class="fas fa-cogs me-2"></i>Configure Your Test</h3>
                </div>
                
                <div class="card-body p-4">
                    <form id="testSetupForm" action="test-interface.php" method="GET">
                        <!-- Subject Selection -->
                        <div class="mb-4">
                            <h4 class="mb-3"><i class="fas fa-book me-2"></i>Select Subject</h4>
                            <div class="row">
                                <?php if (empty($subjects)): ?>
                                    <div class="col-12">
                                        <div class="alert alert-info">
                                            No subjects available. Please contact administrator.
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($subjects as $subject): ?>
                                    <div class="col-md-6 mb-3">
                                        <div class="form-check card subject-card">
                                            <input class="form-check-input" type="radio" 
                                                   name="subject_id" id="subject_<?php echo $subject['id']; ?>" 
                                                   value="<?php echo $subject['id']; ?>" required>
                                            <label class="form-check-label w-100" for="subject_<?php echo $subject['id']; ?>">
                                                <div class="card-body">
                                                    <h5 class="card-title"><?php echo htmlspecialchars($subject['name']); ?></h5>
                                                    <p class="card-text text-muted small"><?php echo htmlspecialchars($subject['description']); ?></p>
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <span class="badge bg-info">
                                                            <i class="fas fa-question-circle me-1"></i>
                                                            <?php echo $subject['question_count']; ?> Questions
                                                        </span>
                                                        <button type="button" class="btn btn-sm btn-outline-primary preview-btn" 
                                                                data-subject-id="<?php echo $subject['id']; ?>">
                                                            Preview
                                                        </button>
                                                    </div>
                                                </div>
                                            </label>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Test Mode -->
                        <div class="mb-4">
                            <h4 class="mb-3"><i class="fas fa-tachometer-alt me-2"></i>Test Mode</h4>
                            <div class="row">
                                <?php foreach ($test_modes as $mode): ?>
                                <div class="col-md-6 mb-3">
                                    <div class="form-check card mode-card">
                                        <input class="form-check-input" type="radio" 
                                               name="test_mode" id="mode_<?php echo $mode['id']; ?>" 
                                               value="<?php echo $mode['id']; ?>" required 
                                               <?php echo $mode['id'] == 'practice' ? 'checked' : ''; ?>>
                                        <label class="form-check-label w-100" for="mode_<?php echo $mode['id']; ?>">
                                            <div class="card-body">
                                                <h5 class="card-title"><?php echo $mode['name']; ?></h5>
                                                <p class="card-text text-muted small"><?php echo $mode['desc']; ?></p>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Test Configuration -->
                        <div class="row mb-4">
                            <div class="col-md-6 mb-3">
                                <label for="question_count" class="form-label">
                                    <i class="fas fa-list-ol me-2"></i>Number of Questions
                                </label>
                                <select class="form-select" id="question_count" name="question_count" required>
                                    <option value="10">10 Questions</option>
                                    <option value="20" selected>20 Questions</option>
                                    <option value="30">30 Questions</option>
                                    <option value="50">50 Questions</option>
                                    <option value="100">Full Test (100 Questions)</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="difficulty" class="form-label">
                                    <i class="fas fa-chart-line me-2"></i>Difficulty Level
                                </label>
                                <select class="form-select" id="difficulty" name="difficulty" required>
                                    <?php foreach ($difficulties as $diff): ?>
                                    <option value="<?php echo $diff['id']; ?>"><?php echo $diff['name']; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Time Settings (shown only for timed mode) -->
                        <div class="mb-4" id="timeSettings" style="display: none;">
                            <h4 class="mb-3"><i class="fas fa-clock me-2"></i>Time Settings</h4>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="time_per_question" class="form-label">
                                        Time per Question (seconds)
                                    </label>
                                    <input type="number" class="form-control" id="time_per_question" 
                                           name="time_per_question" min="30" max="300" value="60">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="total_time" class="form-label">
                                        Total Test Time (minutes)
                                    </label>
                                    <input type="number" class="form-control" id="total_time" 
                                           name="total_time" min="5" max="180" value="20">
                                </div>
                            </div>
                        </div>

                        <!-- Additional Options -->
                        <div class="mb-4">
                            <h4 class="mb-3"><i class="fas fa-sliders-h me-2"></i>Additional Options</h4>
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" id="show_explanations" 
                                       name="show_explanations" checked>
                                <label class="form-check-label" for="show_explanations">
                                    Show explanations after each question
                                </label>
                            </div>
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" id="allow_review" 
                                       name="allow_review" checked>
                                <label class="form-check-label" for="allow_review">
                                    Allow question review during test
                                </label>
                            </div>
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" id="randomize_questions" 
                                       name="randomize_questions" checked>
                                <label class="form-check-label" for="randomize_questions">
                                    Randomize question order
                                </label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="save_progress" 
                                       name="save_progress" checked>
                                <label class="form-check-label" for="save_progress">
                                    Save test progress automatically
                                </label>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                            <a href="dashboard.php" class="btn btn-outline-secondary me-md-2">
                                <i class="fas fa-times me-2"></i>Cancel
                            </a>
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-play-circle me-2"></i>Start Test
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Quick Start Options -->
            <div class="card shadow-sm mt-4">
                <div class="card-body">
                    <h5 class="card-title mb-3"><i class="fas fa-bolt me-2"></i>Quick Start Tests</h5>
                    <div class="row">
                        <div class="col-md-4 mb-2">
                            <form action="test-interface.php" method="GET">
                                <input type="hidden" name="subject_id" value="1">
                                <input type="hidden" name="question_count" value="10">
                                <input type="hidden" name="test_mode" value="practice">
                                <button type="submit" class="btn btn-outline-primary w-100">
                                    Quick 10-Question Test
                                </button>
                            </form>
                        </div>
                        <div class="col-md-4 mb-2">
                            <form action="test-interface.php" method="GET">
                                <input type="hidden" name="subject_id" value="1">
                                <input type="hidden" name="question_count" value="20">
                                <input type="hidden" name="test_mode" value="timed">
                                <input type="hidden" name="total_time" value="15">
                                <button type="submit" class="btn btn-outline-success w-100">
                                    15-Minute Timed Test
                                </button>
                            </form>
                        </div>
                        <div class="col-md-4 mb-2">
                            <form action="test-interface.php" method="GET">
                                <input type="hidden" name="subject_id" value="all">
                                <input type="hidden" name="question_count" value="30">
                                <input type="hidden" name="test_mode" value="adaptive">
                                <button type="submit" class="btn btn-outline-warning w-100">
                                    Adaptive Challenge
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.steps {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0 20px;
}
.step {
    display: flex;
    flex-direction: column;
    align-items: center;
    position: relative;
    flex: 1;
}
.step:not(:last-child)::after {
    content: '';
    position: absolute;
    top: 15px;
    right: -50%;
    width: 100%;
    height: 2px;
    background-color: #dee2e6;
    z-index: 1;
}
.step.active:not(:last-child)::after {
    background-color: #0d6efd;
}
.step-circle {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background-color: #dee2e6;
    color: #6c757d;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    position: relative;
    z-index: 2;
}
.step.active .step-circle {
    background-color: #0d6efd;
    color: white;
}
.step-label {
    margin-top: 8px;
    font-size: 0.9rem;
    color: #6c757d;
}
.step.active .step-label {
    color: #0d6efd;
    font-weight: bold;
}
.subject-card, .mode-card {
    cursor: pointer;
    transition: all 0.3s;
    border: 2px solid transparent;
}
.subject-card:hover, .mode-card:hover {
    border-color: #0d6efd;
    transform: translateY(-2px);
}
.form-check-input:checked + label .subject-card,
.form-check-input:checked + label .mode-card {
    border-color: #0d6efd;
    background-color: rgba(13, 110, 253, 0.05);
}
</style>

<script>
// Show/hide time settings based on test mode
document.querySelectorAll('input[name="test_mode"]').forEach(radio => {
    radio.addEventListener('change', function() {
        const timeSettings = document.getElementById('timeSettings');
        if (this.value === 'timed') {
            timeSettings.style.display = 'block';
        } else {
            timeSettings.style.display = 'none';
        }
    });
});

// Set initial state
document.addEventListener('DOMContentLoaded', function() {
    const timedRadio = document.querySelector('input[name="test_mode"][value="timed"]');
    if (timedRadio && timedRadio.checked) {
        document.getElementById('timeSettings').style.display = 'block';
    }
});

// Calculate total time based on question count
document.getElementById('question_count').addEventListener('change', function() {
    const questionCount = parseInt(this.value);
    const timePerQuestion = document.getElementById('time_per_question');
    const totalTime = document.getElementById('total_time');
    
    if (timePerQuestion && totalTime) {
        const totalSeconds = questionCount * parseInt(timePerQuestion.value);
        totalTime.value = Math.ceil(totalSeconds / 60);
    }
});

// Preview subject button
document.querySelectorAll('.preview-btn').forEach(button => {
    button.addEventListener('click', function() {
        const subjectId = this.getAttribute('data-subject-id');
        // You can implement AJAX preview here
        alert('Preview for subject ID: ' + subjectId);
    });
});

// Form validation
document.getElementById('testSetupForm').addEventListener('submit', function(e) {
    const subjectSelected = document.querySelector('input[name="subject_id"]:checked');
    const modeSelected = document.querySelector('input[name="test_mode"]:checked');
    
    if (!subjectSelected) {
        e.preventDefault();
        alert('Please select a subject.');
        return false;
    }
    
    if (!modeSelected) {
        e.preventDefault();
        alert('Please select a test mode.');
        return false;
    }
    
    return true;
});
</script>

<?php
require_once 'includes/footer.php';
?>