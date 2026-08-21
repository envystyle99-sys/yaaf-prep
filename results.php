<?php
// results.php
session_start();
require_once 'includes/database.php';
require_once 'includes/ai-engine.php';

// Check if we have results
if (!isset($_SESSION['test_results'])) {
    header("Location: index.php");
    exit();
}

$db = Database::getInstance();
$conn = $db->getConnection();
$aiEngine = new AIExplanationEngine();

$results = $_SESSION['test_results'];
$session_code = $results['session_code'];

// Get detailed results from database
$testSession = $conn->query("
    SELECT ts.*, s.name as subject_name 
    FROM test_sessions ts
    JOIN subjects s ON ts.subject_id = s.id
    WHERE ts.session_code = '$session_code'
")->fetch_assoc();

// Get all questions with user responses
$responses = $conn->query("
    SELECT q.*, qr.user_answer, qr.flagged
    FROM question_responses qr
    JOIN questions q ON qr.question_id = q.id
    WHERE qr.session_id = {$testSession['id']}
    ORDER BY qr.id
")->fetch_all(MYSQLI_ASSOC);

// Calculate score
$score = 0;
$total = count($responses);

foreach ($responses as $response) {
    if ($response['user_answer'] === $response['correct_answer']) {
        $score += $response['marks'];
    }
}

$percentage = ($score / $total) * 100;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Results - YAAF Prep</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/bluebook.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .results-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px;
        }
        
        .score-summary {
            background: white;
            border-radius: 12px;
            padding: 40px;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            border: 2px solid #1e40af;
        }
        
        .score-circle {
            width: 200px;
            height: 200px;
            border-radius: 50%;
            background: conic-gradient(#10b981 0% <?= $percentage ?>%, #f0f0f0 <?= $percentage ?>% 100%);
            margin: 0 auto 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }
        
        .score-inner {
            width: 160px;
            height: 160px;
            background: white;
            border-radius: 50%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        
        .score-percentage {
            font-size: 42px;
            font-weight: bold;
            color: #1e40af;
        }
        
        .score-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }
        
        .detail-card {
            background: #f8fafc;
            padding: 20px;
            border-radius: 8px;
            border-left: 4px solid #1e40af;
        }
        
        .question-review {
            margin-top: 50px;
        }
        
        .question-item {
            background: white;
            border-radius: 8px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            border: 1px solid #e2e8f0;
        }
        
        .question-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f1f5f9;
        }
        
        .question-status {
            padding: 6px 15px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 14px;
        }
        
        .status-correct {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-incorrect {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .options-review {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin: 20px 0;
        }
        
        .option-review {
            padding: 15px;
            border-radius: 6px;
            border: 2px solid #e2e8f0;
        }
        
        .option-correct {
            border-color: #10b981;
            background: #f0fdf4;
        }
        
        .option-user {
            border-color: #3b82f6;
            background: #eff6ff;
        }
        
        .option-wrong {
            border-color: #ef4444;
            background: #fef2f2;
        }
        
        .ai-explanation {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            border-radius: 8px;
            margin-top: 25px;
        }
        
        .explanation-tabs {
            display: flex;
            border-bottom: 1px solid rgba(255,255,255,0.3);
            margin-bottom: 20px;
        }
        
        .explanation-tab {
            padding: 10px 20px;
            cursor: pointer;
            border-bottom: 3px solid transparent;
        }
        
        .explanation-tab.active {
            border-bottom-color: white;
            font-weight: bold;
        }
        
        .explanation-content {
            display: none;
        }
        
        .explanation-content.active {
            display: block;
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 40px;
        }
    </style>
</head>
<body>
    <div class="results-container">
        <!-- Score Summary -->
        <div class="score-summary">
            <h1>Test Results</h1>
            <p class="subject-name"><?= $testSession['subject_name'] ?></p>
            
            <div class="score-circle">
                <div class="score-inner">
                    <div class="score-percentage"><?= round($percentage, 1) ?>%</div>
                    <div>Score</div>
                </div>
            </div>
            
            <h2><?= $score ?> out of <?= $total ?> correct</h2>
            <p>Test completed on <?= date('F j, Y \a\t g:i A', strtotime($testSession['end_time'])) ?></p>
            
            <div class="score-details">
                <div class="detail-card">
                    <h3>Accuracy</h3>
                    <p class="detail-value"><?= round(($score / $total) * 100, 1) ?>%</p>
                </div>
                <div class="detail-card">
                    <h3>Time Taken</h3>
                    <p class="detail-value">
                        <?php
                        $duration = strtotime($testSession['end_time']) - strtotime($testSession['start_time']);
                        echo gmdate("H:i:s", $duration);
                        ?>
                    </p>
                </div>
                <div class="detail-card">
                    <h3>Difficulty</h3>
                    <p class="detail-value">
                        <?php
                        $avgDiff = array_reduce($responses, function($carry, $item) {
                            $values = ['Easy' => 1, 'Medium' => 2, 'Hard' => 3];
                            return $carry + ($values[$item['difficulty']] ?? 2);
                        }, 0) / count($responses);
                        
                        echo $avgDiff < 1.5 ? 'Easy' : ($avgDiff < 2.5 ? 'Medium' : 'Hard');
                        ?>
                    </p>
                </div>
                <div class="detail-card">
                    <h3>Performance</h3>
                    <p class="detail-value">
                        <?= $percentage >= 80 ? 'Excellent' : ($percentage >= 60 ? 'Good' : 'Needs Improvement') ?>
                    </p>
                </div>
            </div>
        </div>
        
        <!-- Question Review -->
        <div class="question-review">
            <h2><i class="fas fa-list-check"></i> Question Review</h2>
            <p>Review each question with AI-powered explanations</p>
            
            <?php foreach ($responses as $index => $response): 
                $isCorrect = $response['user_answer'] === $response['correct_answer'];
                $aiExplanation = $aiEngine->generateExplanation($response);
            ?>
            <div class="question-item">
                <div class="question-header">
                    <div>
                        <h3>Question <?= $index + 1 ?></h3>
                        <small>Marks: <?= $response['marks'] ?> | Difficulty: <?= $response['difficulty'] ?></small>
                    </div>
                    <div class="question-status <?= $isCorrect ? 'status-correct' : 'status-incorrect' ?>">
                        <?= $isCorrect ? '✓ Correct' : '✗ Incorrect' ?>
                    </div>
                </div>
                
                <div class="question-text">
                    <?= nl2br(htmlspecialchars($response['question_text'])) ?>
                </div>
                
                <?php if ($response['question_image']): ?>
                <img src="<?= $response['question_image'] ?>" 
                     style="max-width: 300px; margin: 15px 0; border: 1px solid #ddd;">
                <?php endif; ?>
                
                <div class="options-review">
                    <?php foreach (['A', 'B', 'C', 'D'] as $letter): 
                        $optionText = $response['option_' . strtolower($letter)];
                        $isUserAnswer = $response['user_answer'] === $letter;
                        $isCorrectAnswer = $response['correct_answer'] === $letter;
                        
                        $optionClass = 'option-review';
                        if ($isCorrectAnswer) $optionClass .= ' option-correct';
                        if ($isUserAnswer && !$isCorrectAnswer) $optionClass .= ' option-wrong';
                        if ($isUserAnswer) $optionClass .= ' option-user';
                    ?>
                    <div class="<?= $optionClass ?>">
                        <strong>Option <?= $letter ?>:</strong>
                        <p><?= nl2br(htmlspecialchars($optionText)) ?></p>
                        
                        <?php if ($isUserAnswer): ?>
                        <small><i class="fas fa-user"></i> Your answer</small>
                        <?php endif; ?>
                        
                        <?php if ($isCorrectAnswer): ?>
                        <small><i class="fas fa-check-circle"></i> Correct answer</small>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- AI Explanation -->
                <div class="ai-explanation">
                    <h3><i class="fas fa-robot"></i> AI Explanation</h3>
                    
                    <div class="explanation-tabs">
                        <div class="explanation-tab active" onclick="showExplanation(<?= $index ?>, 'why-correct')">
                            Why Correct
                        </div>
                        <div class="explanation-tab" onclick="showExplanation(<?= $index ?>, 'why-wrong')">
                            Why Others Are Wrong
                        </div>
                    </div>
                    
                    <div id="explanation-<?= $index ?>-why-correct" class="explanation-content active">
                        <p><?= nl2br(htmlspecialchars($aiExplanation['why_correct'])) ?></p>
                    </div>
                    
                    <div id="explanation-<?= $index ?>-why-wrong" class="explanation-content">
                        <div style="display: grid; gap: 10px;">
                            <?php foreach ($aiExplanation['why_wrong'] as $letter => $reason): ?>
                            <div>
                                <strong>Option <?= $letter ?>:</strong>
                                <p><?= nl2br(htmlspecialchars($reason)) ?></p>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Action Buttons -->
        <div class="action-buttons">
            <a href="setup-test.php" class="btn-primary">
                <i class="fas fa-redo"></i> Take Another Test
            </a>
            <a href="dashboard.php" class="btn-secondary">
                <i class="fas fa-tachometer-alt"></i> Go to Dashboard
            </a>
            <button onclick="window.print()" class="btn-secondary">
                <i class="fas fa-print"></i> Print Results
            </button>
        </div>
    </div>
    
    <script>
        function showExplanation(questionIndex, tabName) {
            // Hide all tabs for this question
            document.querySelectorAll(`[id^="explanation-${questionIndex}-"]`).forEach(el => {
                el.classList.remove('active');
            });
            
            // Show selected tab
            document.getElementById(`explanation-${questionIndex}-${tabName}`).classList.add('active');
            
            // Update tab headers
            const tabContainer = event.target.closest('.ai-explanation');
            tabContainer.querySelectorAll('.explanation-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            event.target.classList.add('active');
        }
        
        // Print-friendly styling
        function beforePrint() {
            document.querySelectorAll('.ai-explanation').forEach(el => {
                el.style.background = '#f8fafc';
                el.style.color = '#000';
            });
        }
        
        function afterPrint() {
            document.querySelectorAll('.ai-explanation').forEach(el => {
                el.style.background = 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)';
                el.style.color = 'white';
            });
        }
        
        if (window.matchMedia) {
            const mediaQueryList = window.matchMedia('print');
            mediaQueryList.addListener(mql => {
                if (mql.matches) {
                    beforePrint();
                } else {
                    afterPrint();
                }
            });
        }
        
        window.onbeforeprint = beforePrint;
        window.onafterprint = afterPrint;
    </script>
</body>
</html>