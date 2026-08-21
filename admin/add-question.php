<?php
// admin/add-question.php
session_start();
require_once '../includes/database.php';
require_once '../includes/auth.php';
require_once '../includes/ai-engine.php';

if (!isAdminLoggedIn()) {
    header("Location: login.php");
    exit();
}

$db = Database::getInstance();
$conn = $db->getConnection();
$aiEngine = new AIExplanationEngine();

// Get subjects and sections
$subjects = $conn->query("SELECT * FROM subjects WHERE is_active = 1 ORDER BY level, name");
$sections = [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject_id = $_POST['subject_id'];
    $section_id = $_POST['section_id'] ?: NULL;
    $question_text = $_POST['question_text'];
    $option_a = $_POST['option_a'];
    $option_b = $_POST['option_b'];
    $option_c = $_POST['option_c'];
    $option_d = $_POST['option_d'];
    $correct_answer = $_POST['correct_answer'];
    $explanation = $_POST['explanation'];
    $difficulty = $_POST['difficulty'];
    $marks = $_POST['marks'] ?: 1;
    $year = $_POST['year'] ?: NULL;
    $source = $_POST['source'] ?: NULL;
    $admin_id = $_SESSION['admin']['id'];
    
    // Generate AI explanation if requested
    if (isset($_POST['generate_ai_explanation'])) {
        $questionData = [
            'subject_id' => $subject_id,
            'question_text' => $question_text,
            'option_a' => $option_a,
            'option_b' => $option_b,
            'option_c' => $option_c,
            'option_d' => $option_d,
            'correct_answer' => $correct_answer
        ];
        
        $aiExplanation = $aiEngine->generateExplanation($questionData);
        $explanation = "AI-Generated Explanation:\n\n" .
                      "Why correct: " . $aiExplanation['why_correct'] . "\n\n" .
                      "Why others are wrong:\n" .
                      "A: " . ($aiExplanation['why_wrong']['A'] ?? '') . "\n" .
                      "B: " . ($aiExplanation['why_wrong']['B'] ?? '') . "\n" .
                      "C: " . ($aiExplanation['why_wrong']['C'] ?? '') . "\n" .
                      "D: " . ($aiExplanation['why_wrong']['D'] ?? '');
    }
    
    // Handle image upload
    $question_image = NULL;
    if (isset($_FILES['question_image']) && $_FILES['question_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/questions/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $ext = pathinfo($_FILES['question_image']['name'], PATHINFO_EXTENSION);
        $filename = 'q_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $target_path = $upload_dir . $filename;
        
        if (move_uploaded_file($_FILES['question_image']['tmp_name'], $target_path)) {
            $question_image = 'uploads/questions/' . $filename;
        }
    }
    
    // Insert question
    $stmt = $conn->prepare("INSERT INTO questions (
        subject_id, section_id, question_text, question_image, 
        option_a, option_b, option_c, option_d, correct_answer,
        explanation, difficulty, marks, year, source, created_by
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    $stmt->bind_param(
        "iisssssssssiisi",
        $subject_id, $section_id, $question_text, $question_image,
        $option_a, $option_b, $option_c, $option_d, $correct_answer,
        $explanation, $difficulty, $marks, $year, $source, $admin_id
    );
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Question added successfully!";
        // Clear form or redirect
        header("Location: add-question.php?success=1");
        exit();
    } else {
        $error = "Error adding question: " . $conn->error;
    }
}

// Get sections for selected subject
if (isset($_GET['subject_id'])) {
    $subject_id = intval($_GET['subject_id']);
    $sections_result = $conn->query("
        SELECT * FROM subject_sections 
        WHERE subject_id = $subject_id AND is_active = 1 
        ORDER BY display_order
    ");
    $sections = $sections_result->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Questions - YAAF Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .question-form-container {
            max-width: 900px;
            margin: 0 auto;
        }
        
        .form-section {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 25px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .option-group {
            margin: 15px 0;
            padding: 15px;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
        }
        
        .option-header {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .option-letter {
            width: 30px;
            height: 30px;
            background: #1e40af;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 10px;
            font-weight: bold;
        }
        
        .correct-option {
            background: #10b981;
            border-color: #10b981;
        }
        
        .correct-option .option-letter {
            background: #059669;
        }
        
        .option-textarea {
            width: 100%;
            min-height: 80px;
            padding: 10px;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            font-family: inherit;
        }
        
        .preview-panel {
            background: #f8fafc;
            padding: 20px;
            border-radius: 8px;
            margin-top: 30px;
            border: 1px dashed #cbd5e1;
        }
        
        .ai-button {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 15px 0;
        }
        
        .ai-button:hover {
            opacity: 0.9;
        }
        
        .image-preview {
            max-width: 300px;
            max-height: 200px;
            margin: 10px 0;
            display: none;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <?php include 'sidebar.php'; ?>
        
        <main class="admin-content">
            <div class="admin-header">
                <h1><i class="fas fa-plus-circle"></i> Add New Question</h1>
                <p>Create MCQs with AI-powered explanations</p>
            </div>
            
            <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> Question added successfully!
                <a href="add-question.php" style="float: right;">Add Another</a>
            </div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?= $error ?>
            </div>
            <?php endif; ?>
            
            <div class="question-form-container">
                <form method="POST" enctype="multipart/form-data" id="questionForm">
                    
                    <!-- Basic Information Section -->
                    <div class="form-section">
                        <h3><i class="fas fa-info-circle"></i> Basic Information</h3>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Subject *</label>
                                <select name="subject_id" id="subject_id" required 
                                        onchange="loadSections(this.value)">
                                    <option value="">Select Subject</option>
                                    <?php while($subject = $subjects->fetch_assoc()): ?>
                                    <option value="<?= $subject['id'] ?>" 
                                            <?= ($_GET['subject_id'] ?? '') == $subject['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($subject['name']) ?> (<?= $subject['level'] ?>)
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>Section (Optional)</label>
                                <select name="section_id" id="section_id">
                                    <option value="">Select Section</option>
                                    <?php foreach ($sections as $section): ?>
                                    <option value="<?= $section['id'] ?>">
                                        <?= htmlspecialchars($section['section_name']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Difficulty *</label>
                                <select name="difficulty" required>
                                    <option value="Easy">Easy</option>
                                    <option value="Medium" selected>Medium</option>
                                    <option value="Hard">Hard</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>Marks</label>
                                <input type="number" name="marks" value="1" min="1" max="10">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Year (Optional)</label>
                                <input type="number" name="year" placeholder="e.g., 2023" 
                                       min="2000" max="<?= date('Y') ?>">
                            </div>
                            
                            <div class="form-group">
                                <label>Source (Optional)</label>
                                <input type="text" name="source" placeholder="e.g., Past Paper 2023">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Question Text Section -->
                    <div class="form-section">
                        <h3><i class="fas fa-question-circle"></i> Question Text</h3>
                        
                        <div class="form-group">
                            <label>Question Text *</label>
                            <textarea name="question_text" id="question_text" 
                                      rows="4" required 
                                      placeholder="Enter the question..."></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>Question Image (Optional)</label>
                            <input type="file" name="question_image" id="question_image" 
                                   accept="image/*" onchange="previewImage(this)">
                            <img id="imagePreview" class="image-preview" alt="Preview">
                        </div>
                    </div>
                    
                    <!-- Options Section -->
                    <div class="form-section">
                        <h3><i class="fas fa-list-ol"></i> Options</h3>
                        <p>Select the correct answer by clicking the radio button</p>
                        
                        <?php foreach (['A', 'B', 'C', 'D'] as $letter): ?>
                        <div class="option-group" id="option-group-<?= $letter ?>">
                            <div class="option-header">
                                <span class="option-letter"><?= $letter ?></span>
                                <label style="flex-grow: 1; margin: 0;">
                                    <input type="radio" name="correct_answer" value="<?= $letter ?>" 
                                           required onclick="markCorrect('<?= $letter ?>')">
                                    <strong>Option <?= $letter ?> *</strong>
                                    <small style="color: #64748b; margin-left: 10px;">Click to mark as correct</small>
                                </label>
                            </div>
                            <textarea name="option_<?= strtolower($letter) ?>" 
                                      class="option-textarea" 
                                      placeholder="Enter option <?= $letter ?> text..." 
                                      required></textarea>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Explanation Section -->
                    <div class="form-section">
                        <h3><i class="fas fa-lightbulb"></i> Explanation</h3>
                        
                        <button type="button" class="ai-button" onclick="generateAIExplanation()">
                            <i class="fas fa-robot"></i> Generate AI Explanation
                        </button>
                        
                        <div class="form-group">
                            <label>Explanation (Optional)</label>
                            <textarea name="explanation" id="explanation" rows="6" 
                                      placeholder="Explain why the correct answer is right and why others are wrong..."></textarea>
                        </div>
                    </div>
                    
                    <!-- Form Actions -->
                    <div class="form-section" style="text-align: center;">
                        <button type="submit" name="save_question" class="btn-primary" style="padding: 15px 40px;">
                            <i class="fas fa-save"></i> Save Question
                        </button>
                        
                        <button type="button" class="btn-secondary" onclick="previewQuestion()" 
                                style="margin-left: 15px;">
                            <i class="fas fa-eye"></i> Preview
                        </button>
                        
                        <input type="hidden" name="generate_ai_explanation" id="generate_ai_explanation" value="0">
                    </div>
                </form>
                
                <!-- Preview Panel -->
                <div id="previewPanel" class="preview-panel" style="display: none;">
                    <h3><i class="fas fa-eye"></i> Preview</h3>
                    <div id="previewContent"></div>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        function loadSections(subjectId) {
            if (subjectId) {
                window.location.href = 'add-question.php?subject_id=' + subjectId;
            }
        }
        
        function markCorrect(letter) {
            // Remove correct class from all options
            document.querySelectorAll('.option-group').forEach(group => {
                group.classList.remove('correct-option');
            });
            // Add correct class to selected option
            document.getElementById('option-group-' + letter).classList.add('correct-option');
        }
        
        function previewImage(input) {
            const preview = document.getElementById('imagePreview');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                }
                reader.readAsDataURL(input.files[0]);
            }
        }
        
        function generateAIExplanation() {
            if (!validateForm()) {
                alert('Please fill in all required fields first');
                return;
            }
            
            if (confirm('Generate AI explanation for this question?')) {
                document.getElementById('generate_ai_explanation').value = '1';
                document.getElementById('questionForm').submit();
            }
        }
        
        function validateForm() {
            const subject = document.getElementById('subject_id').value;
            const question = document.getElementById('question_text').value;
            const options = ['a', 'b', 'c', 'd'];
            
            if (!subject || !question) return false;
            
            for (let opt of options) {
                if (!document.getElementsByName('option_' + opt)[0].value.trim()) {
                    return false;
                }
            }
            
            if (!document.querySelector('input[name="correct_answer"]:checked')) {
                return false;
            }
            
            return true;
        }
        
        function previewQuestion() {
            if (!validateForm()) {
                alert('Please fill in all required fields first');
                return;
            }
            
            const form = document.getElementById('questionForm');
            const formData = new FormData(form);
            
            let previewHTML = `
                <div style="background: white; padding: 20px; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <h4>Question Preview</h4>
                    <p><strong>${formData.get('question_text')}</strong></p>
                    
                    ${formData.get('question_image') ? 
                      '<p><em>[Image would appear here]</em></p>' : ''}
                    
                    <div style="margin: 20px 0;">
                        <div style="margin: 10px 0; padding: 10px; border: 1px solid #e2e8f0; border-radius: 4px;">
                            <strong>A.</strong> ${formData.get('option_a')}
                        </div>
                        <div style="margin: 10px 0; padding: 10px; border: 1px solid #e2e8f0; border-radius: 4px;">
                            <strong>B.</strong> ${formData.get('option_b')}
                        </div>
                        <div style="margin: 10px 0; padding: 10px; border: 1px solid #e2e8f0; border-radius: 4px;">
                            <strong>C.</strong> ${formData.get('option_c')}
                        </div>
                        <div style="margin: 10px 0; padding: 10px; border: 1px solid #e2e8f0; border-radius: 4px;">
                            <strong>D.</strong> ${formData.get('option_d')}
                        </div>
                    </div>
                    
                    <p><strong>Correct Answer:</strong> ${formData.get('correct_answer')}</p>
                    
                    ${formData.get('explanation') ? `
                        <div style="margin-top: 20px; padding: 15px; background: #f0f9ff; border-radius: 4px;">
                            <strong>Explanation:</strong><br>
                            ${formData.get('explanation').replace(/\n/g, '<br>')}
                        </div>
                    ` : ''}
                </div>
            `;
            
            document.getElementById('previewContent').innerHTML = previewHTML;
            document.getElementById('previewPanel').style.display = 'block';
        }
        
        // Auto-save draft (optional feature)
        let saveTimeout;
        function autoSaveDraft() {
            clearTimeout(saveTimeout);
            saveTimeout = setTimeout(() => {
                const formData = new FormData(document.getElementById('questionForm'));
                localStorage.setItem('question_draft', JSON.stringify(Object.fromEntries(formData)));
                console.log('Draft saved');
            }, 2000);
        }
        
        // Load draft on page load
        window.onload = function() {
            const draft = localStorage.getItem('question_draft');
            if (draft) {
                if (confirm('Load saved draft?')) {
                    // Load draft data into form
                    // Implementation depends on your form structure
                }
            }
            
            // Add auto-save listeners
            document.querySelectorAll('#questionForm input, #questionForm textarea, #questionForm select')
                .forEach(element => {
                    element.addEventListener('input', autoSaveDraft);
                    element.addEventListener('change', autoSaveDraft);
                });
        };
    </script>
</body>
</html>