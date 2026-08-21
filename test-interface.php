<?php
// test-interface.php
session_start();
require_once 'includes/database.php';
require_once 'includes/auth.php';

// Check if test is configured
if (!isset($_SESSION['test_config'])) {
    header("Location: setup-test.php");
    exit();
}

$db = Database::getInstance();
$conn = $db->getConnection();
$config = $_SESSION['test_config'];

// Start test session if not already started
if (!isset($_SESSION['test_session_id'])) {
    $session_code = bin2hex(random_bytes(16));
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : NULL;
    
    $stmt = $conn->prepare("
        INSERT INTO test_sessions 
        (user_id, session_code, subject_id, section_id, num_questions, time_limit, start_time)
        VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");
    
    $stmt->bind_param(
        "isiiii",
        $user_id,
        $session_code,
        $config['subject_id'],
        $config['section_id'] ?? NULL,
        $config['num_questions'],
        $config['time_limit']
    );
    
    $stmt->execute();
    $_SESSION['test_session_id'] = $stmt->insert_id;
    $_SESSION['test_session_code'] = $session_code;
    $_SESSION['test_start_time'] = time();
    $_SESSION['test_answers'] = [];
}

// Get questions for the test
$questions = [];
$question_ids = [];

// Simple random question selection
$query = "
    SELECT q.*, s.name as subject_name 
    FROM questions q 
    JOIN subjects s ON q.subject_id = s.id 
    WHERE q.subject_id = ? AND q.is_active = 1 
    ORDER BY RAND() 
    LIMIT ?
";

$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $config['subject_id'], $config['num_questions']);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $questions[] = $row;
    $question_ids[] = $row['id'];
}

// Store question order in session
$_SESSION['test_question_ids'] = $question_ids;
$_SESSION['test_total_questions'] = count($questions);

// Handle answer submission via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'save_answer') {
        $question_id = $_POST['question_id'];
        $answer = $_POST['answer'];
        
        // Save in session
        $_SESSION['test_answers'][$question_id] = $answer;
        
        // Save in database if user is logged in
        if (isset($_SESSION['user_id'])) {
            $stmt = $conn->prepare("
                INSERT INTO question_responses 
                (session_id, question_id, user_answer, answered_at)
                VALUES (?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE 
                user_answer = VALUES(user_answer), answered_at = NOW()
            ");
            
            $stmt->bind_param("iis", 
                $_SESSION['test_session_id'],
                $question_id,
                $answer
            );
            $stmt->execute();
        }
        
        echo json_encode(['success' => true]);
        exit();
    }
    
    if ($_POST['action'] === 'flag_question') {
        $question_id = $_POST['question_id'];
        
        // Toggle flag
        $_SESSION['test_flagged'][$question_id] = 
            !($_SESSION['test_flagged'][$question_id] ?? false);
        
        echo json_encode(['flagged' => $_SESSION['test_flagged'][$question_id]]);
        exit();
    }
}

// Calculate remaining time
$elapsed_time = time() - $_SESSION['test_start_time'];
$remaining_time = max(0, $config['time_limit'] - $elapsed_time);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Session - YAAF Prep</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/bluebook.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Bluebook-specific styles */
        .bluebook-container {
            font-family: 'Times New Roman', Times, serif;
            background: #f8f6f3;
            color: #000;
            min-height: 100vh;
        }
        
        .bluebook-header {
            background: #002147; /* Oxford Blue */
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 3px solid #c00;
        }
        
        .bluebook-logo {
            font-weight: bold;
            font-size: 20px;
            letter-spacing: 1px;
        }
        
        .bluebook-timer {
            font-family: 'Courier New', monospace;
            font-size: 24px;
            background: rgba(0,0,0,0.2);
            padding: 10px 20px;
            border-radius: 4px;
        }
        
        .bluebook-main {
            display: grid;
            grid-template-columns: 250px 1fr 250px;
            gap: 20px;
            padding: 20px;
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .question-nav {
            background: white;
            border: 1px solid #ccc;
            border-radius: 4px;
            padding: 15px;
        }
        
        .question-nav h3 {
            margin-bottom: 15px;
            color: #002147;
            border-bottom: 1px solid #ccc;
            padding-bottom: 10px;
        }
        
        .question-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 8px;
        }
        
        .grid-number {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #ccc;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
        }
        
        .grid-number.answered {
            background: #28a745;
            color: white;
            border-color: #28a745;
        }
        
        .grid-number.current {
            background: #007bff;
            color: white;
            border-color: #007bff;
        }
        
        .grid-number.flagged {
            background: #ffc107;
            color: #000;
            border-color: #ffc107;
        }
        
        .question-panel {
            background: white;
            border: 1px solid #ccc;
            border-radius: 4px;
            padding: 30px;
            min-height: 500px;
        }
        
        .question-number {
            color: #666;
            font-size: 14px;
            margin-bottom: 20px;
        }
        
        .question-text {
            font-size: 18px;
            line-height: 1.6;
            margin-bottom: 30px;
            min-height: 100px;
        }
        
        .question-image {
            max-width: 100%;
            max-height: 300px;
            margin: 20px 0;
            border: 1px solid #ddd;
        }
        
        .options-list {
            margin: 30px 0;
        }
        
        .option-item {
            margin: 15px 0;
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .option-item:hover {
            border-color: #999;
            background: #f9f9f9;
        }
        
        .option-item.selected {
            border-color: #007bff;
            background: #f0f7ff;
        }
        
        .option-letter {
            display: inline-block;
            width: 30px;
            font-weight: bold;
            margin-right: 15px;
        }
        
        .control-panel {
            background: white;
            border: 1px solid #ccc;
            border-radius: 4px;
            padding: 15px;
        }
        
        .control-btn {
            display: block;
            width: 100%;
            padding: 12px;
            margin: 8px 0;
            text-align: left;
            border: 1px solid #ccc;
            background: white;
            cursor: pointer;
            border-radius: 4px;
            transition: all 0.2s;
        }
        
        .control-btn:hover {
            background: #f0f0f0;
        }
        
        .control-btn.primary {
            background: #002147;
            color: white;
            border-color: #002147;
        }
        
        .flag-btn {
            color: #ffc107;
        }
        
        .test-footer {
            background: #f0f0f0;
            padding: 15px 30px;
            border-top: 1px solid #ccc;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .warning-box {
            background: #fff3cd;
            border: 1px solid #ffc107;
            color: #856404;
            padding: 15px;
            border-radius: 4px;
            margin: 20px 0;
        }
    </style>
</head>
<body class="bluebook-container">
    <!-- Bluebook Header -->
    <header class="bluebook-header">
        <div class="bluebook-logo">
            <i class="fas fa-graduation-cap"></i> YAAF PREP - EXAM MODE
        </div>
        <div class="student-info">
            <?php if (isset($_SESSION['user'])): ?>
            Candidate: <?= htmlspecialchars($_SESSION['user']['full_name']) ?>
            <?php else: ?>
            Candidate: Guest
            <?php endif; ?>
        </div>
        <div class="bluebook-timer" id="timer">
            <i class="fas fa-clock"></i> 
            <span id="time-display"><?= gmdate("H:i:s", $remaining_time) ?></span>
        </div>
    </header>
    
    <!-- Test Instructions Warning -->
    <div class="warning-box" style="margin: 20px 30px;">
        <i class="fas fa-exclamation-triangle"></i>
        <strong>EXAM CONDITIONS:</strong> This is a timed test. Answers are saved automatically. 
        Do not refresh the page or navigate away. Use the question grid to navigate.
    </div>
    
    <!-- Main Test Area -->
    <div class="bluebook-main">
        <!-- Left: Question Navigation -->
        <aside class="question-nav">
            <h3>Question Navigation</h3>
            <p><strong>Subject:</strong> <?= $questions[0]['subject_name'] ?? 'General' ?></p>
            <p><strong>Questions:</strong> <?= count($questions) ?></p>
            
            <div class="question-grid" id="question-grid">
                <?php for ($i = 1; $i <= count($questions); $i++): ?>
                <div class="grid-number" 
                     id="grid-<?= $i ?>" 
                     onclick="goToQuestion(<?= $i ?>)">
                    <?= $i ?>
                </div>
                <?php endfor; ?>
            </div>
            
            <div style="margin-top: 20px; padding-top: 15px; border-top: 1px solid #ccc;">
                <p style="font-size: 12px; color: #666;">
                    <span style="display: inline-block; width: 15px; height: 15px; background: #28a745; margin-right: 5px;"></span>
                    Answered
                </p>
                <p style="font-size: 12px; color: #666;">
                    <span style="display: inline-block; width: 15px; height: 15px; background: #ffc107; margin-right: 5px;"></span>
                    Flagged
                </p>
                <p style="font-size: 12px; color: #666;">
                    <span style="display: inline-block; width: 15px; height: 15px; background: #007bff; margin-right: 5px;"></span>
                    Current
                </p>
            </div>
        </aside>
        
        <!-- Center: Question Display -->
        <main class="question-panel">
            <div id="question-container">
                <!-- Question will be loaded here via JavaScript -->
            </div>
            
            <div style="margin-top: 40px; padding-top: 20px; border-top: 1px solid #ccc;">
                <button onclick="submitTest()" class="control-btn primary" 
                        style="font-size: 16px; padding: 15px;">
                    <i class="fas fa-paper-plane"></i> SUBMIT TEST
                </button>
            </div>
        </main>
        
        <!-- Right: Controls -->
        <aside class="control-panel">
            <h3>Test Controls</h3>
            
            <button onclick="previousQuestion()" class="control-btn">
                <i class="fas fa-arrow-left"></i> Previous Question
            </button>
            
            <button onclick="nextQuestion()" class="control-btn">
                Next Question <i class="fas fa-arrow-right"></i>
            </button>
            
            <button onclick="toggleFlag()" class="control-btn flag-btn" id="flag-btn">
                <i class="fas fa-flag"></i> <span id="flag-text">Flag Question</span>
            </button>
            
            <button onclick="clearAnswer()" class="control-btn">
                <i class="fas fa-eraser"></i> Clear Answer
            </button>
            
            <div style="margin: 20px 0; padding: 15px; background: #f8f9fa; border-radius: 4px;">
                <h4>Progress</h4>
                <p>Answered: <span id="answered-count">0</span>/<?= count($questions) ?></p>
                <p>Flagged: <span id="flagged-count">0</span></p>
            </div>
            
            <div class="warning-box" style="font-size: 12px;">
                <i class="fas fa-info-circle"></i>
                <strong>Note:</strong> All answers are saved automatically. 
                You can return to any question before submitting.
            </div>
        </aside>
    </div>
    
    <!-- Footer -->
    <footer class="test-footer">
        <div>
            <strong>YAAF Prep Exam System</strong> | Bluebook Interface v1.0
        </div>
        <div id="save-status" style="color: #28a745;">
            <i class="fas fa-check-circle"></i> All answers saved
        </div>
    </footer>
    
    <script>
        // Global variables
        let currentQuestionIndex = 1;
        let totalQuestions = <?= count($questions) ?>;
        let questions = <?= json_encode($questions) ?>;
        let userAnswers = <?= json_encode($_SESSION['test_answers'] ?? []) ?>;
        let flaggedQuestions = <?= json_encode($_SESSION['test_flagged'] ?? []) ?>;
        let remainingTime = <?= $remaining_time ?>;
        
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadQuestion(1);
            updateNavigationGrid();
            startTimer();
            updateProgress();
        });
        
        // Timer function
        function startTimer() {
            const timerElement = document.getElementById('time-display');
            const timerInterval = setInterval(() => {
                remainingTime--;
                
                if (remainingTime <= 0) {
                    clearInterval(timerInterval);
                    submitTest();
                    return;
                }
                
                // Format time
                const hours = Math.floor(remainingTime / 3600);
                const minutes = Math.floor((remainingTime % 3600) / 60);
                const seconds = remainingTime % 60;
                
                let timeString = '';
                if (hours > 0) {
                    timeString += hours.toString().padStart(2, '0') + ':';
                }
                timeString += minutes.toString().padStart(2, '0') + ':' + 
                             seconds.toString().padStart(2, '0');
                
                timerElement.textContent = timeString;
                
                // Color warnings
                if (remainingTime < 300) { // 5 minutes
                    timerElement.style.color = '#dc2626';
                } else if (remainingTime < 600) { // 10 minutes
                    timerElement.style.color = '#ea580c';
                }
            }, 1000);
        }
        
        // Load question
        function loadQuestion(index) {
            if (index < 1 || index > totalQuestions) return;
            
            currentQuestionIndex = index;
            const question = questions[index - 1];
            
            // Build question HTML
            let html = `
                <div class="question-number">
                    Question ${index} of ${totalQuestions}
                </div>
                <div class="question-text">
                    ${escapeHtml(question.question_text)}
                </div>
            `;
            
            // Add image if exists
            if (question.question_image) {
                html += `<img src="${question.question_image}" class="question-image" 
                           alt="Question Image">`;
            }
            
            // Add options
            html += `<div class="options-list">`;
            
            const options = [
                {letter: 'A', text: question.option_a},
                {letter: 'B', text: question.option_b},
                {letter: 'C', text: question.option_c},
                {letter: 'D', text: question.option_d}
            ];
            
            options.forEach(option => {
                const isSelected = userAnswers[question.id] === option.letter;
                html += `
                    <div class="option-item ${isSelected ? 'selected' : ''}" 
                         onclick="selectOption('${option.letter}', ${question.id})">
                        <span class="option-letter">${option.letter}</span>
                        ${escapeHtml(option.text)}
                    </div>
                `;
            });
            
            html += `</div>`;
            
            document.getElementById('question-container').innerHTML = html;
            
            // Update flag button
            const isFlagged = flaggedQuestions[question.id] || false;
            document.getElementById('flag-btn').className = 
                `control-btn ${isFlagged ? 'flag-btn' : ''}`;
            document.getElementById('flag-text').textContent = 
                isFlagged ? 'Remove Flag' : 'Flag Question';
            
            // Update navigation grid
            updateNavigationGrid();
        }
        
        // Select option
        function selectOption(optionLetter, questionId) {
            // Update UI
            document.querySelectorAll('.option-item').forEach(item => {
                item.classList.remove('selected');
            });
            event.target.closest('.option-item').classList.add('selected');
            
            // Save answer
            userAnswers[questionId] = optionLetter;
            saveAnswer(questionId, optionLetter);
            
            // Update progress
            updateProgress();
        }
        
        // Save answer via AJAX
        function saveAnswer(questionId, answer) {
            fetch('test-interface.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=save_answer&question_id=${questionId}&answer=${answer}`
            })
            .then(response => response.json())
            .then(data => {
                // Show save confirmation
                const saveStatus = document.getElementById('save-status');
                saveStatus.innerHTML = '<i class="fas fa-check-circle"></i> Answer saved';
                saveStatus.style.color = '#28a745';
                
                setTimeout(() => {
                    saveStatus.innerHTML = '<i class="fas fa-check-circle"></i> All answers saved';
                }, 2000);
            })
            .catch(error => {
                console.error('Error saving answer:', error);
                // Store in localStorage as backup
                localStorage.setItem(`answer_${questionId}`, answer);
            });
        }
        
        // Toggle flag
        function toggleFlag() {
            const questionId = questions[currentQuestionIndex - 1].id;
            const isFlagged = !(flaggedQuestions[questionId] || false);
            flaggedQuestions[questionId] = isFlagged;
            
            // Update UI
            document.getElementById('flag-text').textContent = 
                isFlagged ? 'Remove Flag' : 'Flag Question';
            
            // Save flag via AJAX
            fetch('test-interface.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=flag_question&question_id=${questionId}`
            });
            
            // Update navigation grid
            updateNavigationGrid();
            updateProgress();
        }
        
        // Clear answer
        function clearAnswer() {
            const questionId = questions[currentQuestionIndex - 1].id;
            delete userAnswers[questionId];
            
            // Update UI
            document.querySelectorAll('.option-item').forEach(item => {
                item.classList.remove('selected');
            });
            
            // Save empty answer
            saveAnswer(questionId, '');
            updateProgress();
        }
        
        // Navigation
        function previousQuestion() {
            if (currentQuestionIndex > 1) {
                loadQuestion(currentQuestionIndex - 1);
            }
        }
        
        function nextQuestion() {
            if (currentQuestionIndex < totalQuestions) {
                loadQuestion(currentQuestionIndex + 1);
            }
        }
        
        function goToQuestion(index) {
            loadQuestion(index);
        }
        
        // Update navigation grid
        function updateNavigationGrid() {
            // Reset all grid items
            for (let i = 1; i <= totalQuestions; i++) {
                const gridItem = document.getElementById(`grid-${i}`);
                gridItem.className = 'grid-number';
                
                const questionId = questions[i - 1].id;
                
                // Check if answered
                if (userAnswers[questionId]) {
                    gridItem.classList.add('answered');
                }
                
                // Check if flagged
                if (flaggedQuestions[questionId]) {
                    gridItem.classList.add('flagged');
                }
                
                // Check if current
                if (i === currentQuestionIndex) {
                    gridItem.classList.add('current');
                }
            }
        }
        
        // Update progress counters
        function updateProgress() {
            const answeredCount = Object.keys(userAnswers).length;
            const flaggedCount = Object.values(flaggedQuestions).filter(v => v).length;
            
            document.getElementById('answered-count').textContent = answeredCount;
            document.getElementById('flagged-count').textContent = flaggedCount;
        }
        
        // Submit test
        function submitTest() {
            if (confirm('Are you sure you want to submit the test? You cannot return after submission.')) {
                // Submit form
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'submit-test.php';
                
                // Add answers
                Object.keys(userAnswers).forEach(questionId => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = `answers[${questionId}]`;
                    input.value = userAnswers[questionId];
                    form.appendChild(input);
                });
                
                // Add session data
                const sessionInput = document.createElement('input');
                sessionInput.type = 'hidden';
                sessionInput.name = 'session_code';
                sessionInput.value = '<?= $_SESSION['test_session_code'] ?>';
                form.appendChild(sessionInput);
                
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        // Utility function to escape HTML
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // Auto-save warning
        window.addEventListener('beforeunload', function (e) {
            if (remainingTime > 0) {
                e.preventDefault();
                e.returnValue = 'Your test progress will be lost if you leave this page. Are you sure?';
            }
        });
    </script>
</body>
</html>