<?php
// submit-test.php
session_start();
require_once 'includes/database.php';
require_once 'includes/ai-engine.php';

// Check if test is in progress
if (!isset($_SESSION['test_session_code'])) {
    header("Location: setup-test.php");
    exit();
}

$db = Database::getInstance();
$conn = $db->getConnection();
$aiEngine = new AIExplanationEngine();

$session_code = $_SESSION['test_session_code'];
$user_id = $_SESSION['user_id'] ?? null;

// Get test session
$testSession = $conn->query("
    SELECT * FROM test_sessions 
    WHERE session_code = '$session_code'
")->fetch_assoc();

if (!$testSession) {
    header("Location: setup-test.php");
    exit();
}

// Calculate score
$responses = $conn->query("
    SELECT qr.*, q.correct_answer, q.marks 
    FROM question_responses qr
    JOIN questions q ON qr.question_id = q.id
    WHERE qr.session_id = {$testSession['id']}
")->fetch_all(MYSQLI_ASSOC);

$score = 0;
$total_marks = 0;

foreach ($responses as $response) {
    $total_marks += $response['marks'];
    if ($response['user_answer'] === $response['correct_answer']) {
        $score += $response['marks'];
    }
}

$percentage = ($score / $total_marks) * 100;

// Update test session
$conn->query("
    UPDATE test_sessions 
    SET score = $score, 
        percentage = $percentage, 
        completed = 1, 
        end_time = NOW()
    WHERE id = {$testSession['id']}
");

// Generate AI explanations for each question
$questions = $conn->query("
    SELECT q.*, qr.user_answer
    FROM questions q
    JOIN question_responses qr ON q.id = qr.question_id
    WHERE qr.session_id = {$testSession['id']}
")->fetch_all(MYSQLI_ASSOC);

$explanations = [];
foreach ($questions as $question) {
    $explanations[$question['id']] = $aiEngine->generateExplanation($question);
}

// Store results in session for results page
$_SESSION['test_results'] = [
    'session_code' => $session_code,
    'score' => $score,
    'total_marks' => $total_marks,
    'percentage' => $percentage,
    'responses' => $responses,
    'explanations' => $explanations,
    'test_data' => $testSession
];

// Clear test session data (optional)
unset($_SESSION['test_config']);
unset($_SESSION['test_answers']);
unset($_SESSION['test_flagged']);

// Redirect to results page
header("Location: results.php");
exit();
?>