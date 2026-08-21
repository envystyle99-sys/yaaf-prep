<?php
// admin/edit-question.php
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

$question_id = intval($_GET['id'] ?? 0);

// Get question details
$question = $conn->query("
    SELECT q.*, s.name as subject_name 
    FROM questions q
    JOIN subjects s ON q.subject_id = s.id
    WHERE q.id = $question_id
")->fetch_assoc();

if (!$question) {
    header("Location: manage-questions.php");
    exit();
}

// Get subjects and sections
$subjects = $conn->query("SELECT * FROM subjects WHERE is_active = 1 ORDER BY level, name");
$sections = $conn->query("
    SELECT * FROM subject_sections 
    WHERE subject_id = {$question['subject_id']} AND is_active = 1 
    ORDER BY display_order
")->fetch_all(MYSQLI_ASSOC);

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
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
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
    $question_image = $question['question_image'];
    if (isset($_FILES['question_image']) && $_FILES['question_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/questions/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        // Delete old image if exists
        if ($question_image && file_exists('../' . $question_image)) {
            unlink('../' . $question_image);
        }
        
        $ext = pathinfo($_FILES['question_image']['name'], PATHINFO_EXTENSION);
        $filename = 'q_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $target_path = $upload_dir . $filename;
        
        if (move_uploaded_file($_FILES['question_image']['tmp_name'], $target_path)) {
            $question_image = 'uploads/questions/' . $filename;
        }
    }
    
    // Remove image if requested
    if (isset($_POST['remove_image'])) {
        if ($question_image && file_exists('../' . $question_image)) {
            unlink('../' . $question_image);
        }
        $question_image = NULL;
    }
    
    // Update question
    $stmt = $conn->prepare("
        UPDATE questions SET
            subject_id = ?,
            section_id = ?,
            question_text = ?,
            question_image = ?,
            option_a = ?,
            option_b = ?,
            option_c = ?,
            option_d = ?,
            correct_answer = ?,
            explanation = ?,
            difficulty = ?,
            marks = ?,
            year = ?,
            source = ?,
            is_active = ?,
            updated_at = NOW()
        WHERE id = ?
    ");
    
    $stmt->bind_param(
        "iisssssssssiisii",
        $subject_id,
        $section_id,
        $question_text,
        $question_image,
        $option_a,
        $option_b,
        $option_c,
        $option_d,
        $correct_answer,
        $explanation,
        $difficulty,
        $marks,
        $year,
        $source,
        $is_active,
        $question_id
    );
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Question updated successfully!";
        header("Location: manage-questions.php");
        exit();
    } else {
        $error = "Error updating question: " . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Question - YAAF Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .edit-container {
            max-width: 1000px;
            margin: 0 auto;
        }
        
        .question-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #e5e7eb;
        }
        
        .question-meta {
            display: flex;
            gap: 15px;
            font-size: 14px;
            color: #6b7280;
        }
        
        .form-tabs {
            display: flex;
            border-bottom: 2px solid #e5e7eb;
            margin-bottom: 30px;
        }
        
        .form-tab {
            padding: 15px 30px;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .form-tab:hover {
            color: #1e40af;
            background: #f0f7ff;
        }
        
        .form-tab.active {
            color: #1e40af;
            border-bottom-color: #1e40af;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .image-preview-container {
            margin: 20px 0;
            text-align: center;
        }
        
        .image-preview {
            max-width: 400px;
            max-height: 300px;
            border: 2px dashed #d1d5db;
            border-radius: 8px;
            padding: 10px;
        }
        
        .remove-image-btn {
            margin-top: 10px;
            background: #ef4444;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
        }
        
        .ai-actions {
            display: flex;
            gap: 15px;
            margin: 20px 0;
        }
        
        .ai-btn {
            padding: 12px 24px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
        }
        
        .ai-btn:hover {
            opacity: 0.9;
        }
        
        .preview-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .preview-content {
            background: white;
            padding: 30px;
            border-radius: 12px;
            max-width: 800px;
            max-height: 80vh;
            overflow-y: auto;
        }
        
        .form-actions {
            display: flex;
            justify-content: space-between;
            margin-top: 40px;
            padding-top: 20px;
            border-top: 2px solid #e5e7eb;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <?php include 'sidebar.php'; ?>
        
        <main class="admin-content">
            <div class="edit-container">
                <div class="question-header">
                    <div>
                        <h1>Edit Question</h1>
                        <div class="question-meta">
                            <span>ID: <?= $question['id'] ?></span>
                            <span>Subject: <?= htmlspecialchars($question['subject_name']) ?></span>
                            <span>Created: <?= date('M d, Y', strtotime($question['created_at'])) ?></span>
                        </div>
                    </div>
                    <div>
                        <a href="manage-questions.php" class="btn-secondary">
                            <i class="fas fa-arrow-left"></i> Back to List
                        </a>
                    </div>
                </div>
                
                <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?= $error ?>
                </div>
                <?php endif; ?>
                
                <div class="form-tabs">
                    <div class="form-tab active" onclick="showTab('basic')">Basic Info</div>
                    <div class="form-tab" onclick="showTab('question')">Question & Options</div>
                    <div class="form-tab" onclick="showTab('explanation')">Explanation</div>
                    <div class="form-tab" onclick="showTab('advanced')">Advanced</div>
                </div>
                
                <form method="POST" enctype="multipart/form-data" id="editForm">
                    <!-- Basic Info Tab -->
                    <div id="basic-tab" class="tab-content active">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Subject *</label>
                                <select name="subject_id" id="subject_id" required 
                                        onchange="loadSections(this.value)">
                                    <option value="">Select Subject</option>
                                    <?php 
                                    $subjects->data_seek(0);
                                    while($subject = $subjects->fetch_assoc()): 
                                    ?>
                                    <option value="<?= $subject['id'] ?>" 
                                            <?= $question['subject_id'] == $subject['id'] ? 'selected' : '' ?>>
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
                                    <option value="<?= $section['id'] ?>" 
                                            <?= $question['section_id'] == $section['id'] ? 'selected' : '' ?>>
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
                                    <option value="Easy" <?= $question['difficulty'] == 'Easy' ? 'selected' : '' ?>>Easy</option>
                                    <option value="Medium" <?= $question['difficulty'] == 'Medium' ? 'selected' : '' ?>>Medium</option>
                                    <option value="Hard" <?= $question['difficulty'] == 'Hard' ? 'selected' : '' ?>>Hard</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>Marks</label>
                                <input type="number" name="marks" value="<?= $question['marks'] ?>" 
                                       min="1" max="10">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Year (Optional)</label>
                                <input type="number" name="year" value="<?= $question['year'] ?>" 
                                       min="2000" max="<?= date('Y') ?>" 
                                       placeholder="e.g., 2023">
                            </div>
                            
                            <div class="form-group">
                                <label>Source (Optional)</label>
                                <input type="text" name="source" value="<?= htmlspecialchars($question['source'] ?? '') ?>" 
                                       placeholder="e.g., Past Paper 2023">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>
                                <input type="checkbox" name="is_active" value="1" 
                                       <?= $question['is_active'] ? 'checked' : '' ?>>
                                Active (Question is visible to students)
                            </label>
                        </div>
                    </div>
                    
                    <!-- Question Tab -->
                    <div id="question-tab" class="tab-content">
                        <div class="form-group">
                            <label>Question Text *</label>
                            <textarea name="question_text" id="question_text" 
                                      rows="6" required 
                                      placeholder="Enter the question..."><?= htmlspecialchars($question['question_text']) ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>Question Image (Optional)</label>
                            <input type="file" name="question_image" id="question_image" 
                                   accept="image/*" onchange="previewImage(this)">
                            
                            <?php if ($question['question_image']): ?>
                            <div class="image-preview-container">
                                <img src="../<?= $question['question_image'] ?>" 
                                     alt="Current Image" class="image-preview" id="currentImage">
                                <div>
                                    <button type="button" class="remove-image-btn" 
                                            onclick="removeImage()">
                                        <i class="fas fa-trash"></i> Remove Image
                                    </button>
                                    <input type="hidden" name="remove_image" id="remove_image" value="0">
                                </div>
                            </div>
                            <?php else: ?>
                            <img id="imagePreview" class="image-preview" 
                                 style="display: none;" alt="Preview">
                            <?php endif; ?>
                        </div>
                        
                        <h3>Options</h3>
                        <p>Select the correct answer by clicking the radio button</p>
                        
                        <?php foreach (['A', 'B', 'C', 'D'] as $letter): 
                            $option_text = $question['option_' . strtolower($letter)];
                            $is_correct = $question['correct_answer'] == $letter;
                        ?>
                        <div class="option-group" id="option-group-<?= $letter ?>">
                            <div class="option-header">
                                <span class="option-letter"><?= $letter ?></span>
                                <label style="flex-grow: 1; margin: 0;">
                                    <input type="radio" name="correct_answer" value="<?= $letter ?>" 
                                           required <?= $is_correct ? 'checked' : '' ?>
                                           onclick="markCorrect('<?= $letter ?>')">
                                    <strong>Option <?= $letter ?> *</strong>
                                    <small style="color: #64748b; margin-left: 10px;">
                                        Click to mark as correct
                                    </small>
                                </label>
                            </div>
                            <textarea name="option_<?= strtolower($letter) ?>" 
                                      class="option-textarea" 
                                      placeholder="Enter option <?= $letter ?> text..." 
                                      required><?= htmlspecialchars($option_text) ?></textarea>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Explanation Tab -->
                    <div id="explanation-tab" class="tab-content">
                        <div class="ai-actions">
                            <button type="button" class="ai-btn" onclick="generateAIExplanation()">
                                <i class="fas fa-robot"></i> Generate AI Explanation
                            </button>
                            <button type="button" class="ai-btn" style="background: #10b981;" 
                                    onclick="enhanceExplanation()">
                                <i class="fas fa-magic"></i> Enhance Existing
                            </button>
                            <button type="button" class="ai-btn" style="background: #f59e0b;" 
                                    onclick="clearExplanation()">
                                <i class="fas fa-eraser"></i> Clear
                            </button>
                        </div>
                        
                        <div class="form-group">
                            <label>Explanation (Optional)</label>
                            <textarea name="explanation" id="explanation" rows="12" 
                                      placeholder="Explain why the correct answer is right and why others are wrong..."><?= htmlspecialchars($question['explanation'] ?? '') ?></textarea>
                        </div>
                        
                        <input type="hidden" name="generate_ai_explanation" id="generate_ai_explanation" value="0">
                    </div>
                    
                    <!-- Advanced Tab -->
                    <div id="advanced-tab" class="tab-content">
                        <div class="form-group">
                            <label>Question ID</label>
                            <input type="text" value="<?= $question['id'] ?>" readonly 
                                   class="form-control" style="background: #f3f4f6;">
                        </div>
                        
                        <div class="form-group">
                            <label>Created By</label>
                            <input type="text" value="<?= htmlspecialchars($question['created_by_name'] ?? 'Unknown') ?>" 
                                   readonly class="form-control" style="background: #f3f4f6;">
                        </div>
                        
                        <div class="form-group">
                            <label>Created At</label>
                            <input type="text" value="<?= $question['created_at'] ?>" 
                                   readonly class="form-control" style="background: #f3f4f6;">
                        </div>
                        
                        <div class="form-group">
                            <label>Times Used in Tests</label>
                            <?php
                            $usage_count = $conn->query("
                                SELECT COUNT(*) as count FROM question_responses 
                                WHERE question_id = $question_id
                            ")->fetch_assoc()['count'];
                            ?>
                            <input type="text" value="<?= $usage_count ?> times" 
                                   readonly class="form-control" style="background: #f3f4f6;">
                        </div>
                        
                        <div class="form-group">
                            <label>Correct Answer Rate</label>
                            <?php
                            $correct_rate = $conn->query("
                                SELECT 
                                    COUNT(CASE WHEN user_answer = correct_answer THEN 1 END) as correct,
                                    COUNT(*) as total
                                FROM question_responses qr
                                JOIN questions q ON qr.question_id = q.id
                                WHERE qr.question_id = $question_id
                            ")->fetch_assoc();
                            
                            $rate = $correct_rate['total'] > 0 
                                  ? round(($correct_rate['correct'] / $correct_rate['total']) * 100, 1) 
                                  : 0;
                            ?>
                            <input type="text" value="<?= $rate ?>%" 
                                   readonly class="form-control" style="background: #f3f4f6;">
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <div>
                            <button type="submit" name="save_changes" class="btn-primary">
                                <i class="fas fa-save"></i> Save Changes
                            </button>
                            <button type="button" class="btn-secondary" onclick="previewQuestion()">
                                <i class="fas fa-eye"></i> Preview
                            </button>
                        </div>
                        
                        <div>
                            <a href="?delete=<?= $question['id'] ?>" 
                               class="btn-danger"
                               onclick="return confirm('Are you sure you want to delete this question? This action cannot be undone.')">
                                <i class="fas fa-trash"></i> Delete Question
                            </a>
                        </div>
                    </div>
                </form>
                
                <!-- Preview Modal -->
                <div id="previewModal" class="preview-modal">
                    <div class="preview-content">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                            <h2>Question Preview</h2>
                            <button type="button" onclick="closePreview()" 
                                    style="background: none; border: none; font-size: 24px; cursor: pointer;">
                                &times;
                            </button>
                        </div>
                        <div id="previewContent"></div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        // Tab management
        function showTab(tabName) {
            // Update tabs
            document.querySelectorAll('.form-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            event.target.classList.add('active');
            
            // Show selected tab content
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            document.getElementById(tabName + '-tab').classList.add('active');
        }
        
        // Load sections based on subject
        function loadSections(subjectId) {
            if (subjectId) {
                fetch(`get-sections.php?subject_id=${subjectId}`)
                    .then(response => response.json())
                    .then(sections => {
                        const sectionSelect = document.getElementById('section_id');
                        sectionSelect.innerHTML = '<option value="">Select Section</option>';
                        sections.forEach(section => {
                            const option = document.createElement('option');
                            option.value = section.id;
                            option.textContent = section.section_name;
                            sectionSelect.appendChild(option);
                        });
                    });
            }
        }
        
        // Mark correct option
        function markCorrect(letter) {
            document.querySelectorAll('.option-group').forEach(group => {
                group.classList.remove('correct-option');
            });
            document.getElementById('option-group-' + letter).classList.add('correct-option');
        }
        
        // Image preview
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
        
        // Remove image
        function removeImage() {
            if (confirm('Remove the current image?')) {
                document.getElementById('remove_image').value = '1';
                document.getElementById('currentImage').style.display = 'none';
                document.querySelector('.remove-image-btn').style.display = 'none';
            }
        }
        
        // Generate AI explanation
        function generateAIExplanation() {
            if (!validateQuestionForm()) {
                alert('Please fill in all required fields first');
                return;
            }
            
            if (confirm('Generate AI explanation for this question? This will replace the current explanation.')) {
                document.getElementById('generate_ai_explanation').value = '1';
                document.getElementById('editForm').submit();
            }
        }
        
        // Enhance existing explanation
        function enhanceExplanation() {
            const currentExplanation = document.getElementById('explanation').value;
            if (!currentExplanation.trim()) {
                alert('Please enter an explanation first');
                return;
            }
            
            // Simple enhancement - add formatting
            const enhanced = "📚 **Enhanced Explanation:**\n\n" + 
                           currentExplanation + 
                           "\n\n🔍 **Key Takeaways:**\n" +
                           "• This question tests fundamental concepts\n" +
                           "• Common mistakes include [specific errors]\n" +
                           "• Remember to [key strategy]\n\n" +
                           "💡 **Exam Tip:** Always read all options carefully before selecting.";
            
            document.getElementById('explanation').value = enhanced;
        }
        
        // Clear explanation
        function clearExplanation() {
            if (confirm('Clear the explanation field?')) {
                document.getElementById('explanation').value = '';
            }
        }
        
        // Preview question
        function previewQuestion() {
            if (!validateQuestionForm()) {
                alert('Please fill in all required fields first');
                return;
            }
            
            const form = document.getElementById('editForm');
            const formData = new FormData(form);
            
            let previewHTML = `
                <div style="background: #f9fafb; padding: 30px; border-radius: 8px; border: 2px solid #e5e7eb;">
                    <div style="background: white; padding: 25px; border-radius: 6px; border: 1px solid #d1d5db;">
                        <h3 style="color: #1e40af; border-bottom: 2px solid #e5e7eb; padding-bottom: 15px; margin-bottom: 20px;">
                            Question Preview
                        </h3>
                        
                        <div style="margin-bottom: 25px;">
                            <strong style="color: #374151; display: block; margin-bottom: 10px;">Question:</strong>
                            <div style="background: #f8fafc; padding: 15px; border-radius: 4px; border: 1px solid #e2e8f0;">
                                ${formData.get('question_text').replace(/\n/g, '<br>')}
                            </div>
                        </div>
                        
                        <div style="margin-bottom: 25px;">
                            <strong style="color: #374151; display: block; margin-bottom: 10px;">Options:</strong>
                            <div style="display: grid; gap: 10px;">
                                ${['A', 'B', 'C', 'D'].map(letter => `
                                    <div style="padding: 12px; border: 2px solid ${formData.get('correct_answer') === letter ? '#10b981' : '#e5e7eb'}; 
                                         border-radius: 4px; background: ${formData.get('correct_answer') === letter ? '#f0fdf4' : 'white'};">
                                        <strong>${letter}.</strong> ${formData.get('option_' + letter.toLowerCase()).replace(/\n/g, '<br>')}
                                        ${formData.get('correct_answer') === letter ? '<span style="color: #10b981; margin-left: 10px;">✓ Correct</span>' : ''}
                                    </div>
                                `).join('')}
                            </div>
                        </div>
                        
                        ${formData.get('explanation') ? `
                            <div style="margin-top: 25px; padding-top: 20px; border-top: 2px solid #e5e7eb;">
                                <strong style="color: #374151; display: block; margin-bottom: 10px;">Explanation:</strong>
                                <div style="background: #f0f9ff; padding: 15px; border-radius: 4px; border: 1px solid #bae6fd;">
                                    ${formData.get('explanation').replace(/\n/g, '<br>')}
                                </div>
                            </div>
                        ` : ''}
                    </div>
                    
                    <div style="margin-top: 20px; display: flex; gap: 10px; justify-content: center;">
                        <button type="button" onclick="closePreview()" style="padding: 10px 20px; background: #6b7280; color: white; border: none; border-radius: 4px; cursor: pointer;">
                            Close Preview
                        </button>
                    </div>
                </div>
            `;
            
            document.getElementById('previewContent').innerHTML = previewHTML;
            document.getElementById('previewModal').style.display = 'flex';
        }
        
        // Close preview
        function closePreview() {
            document.getElementById('previewModal').style.display = 'none';
        }
        
        // Validate form
        function validateQuestionForm() {
            const subject = document.getElementById('subject_id').value;
            const question = document.getElementById('question_text').value;
            const options = ['a', 'b', 'c', 'd'];
            
            if (!subject || !question.trim()) return false;
            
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
        
        // Close modal on ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closePreview();
            }
        });
        
        // Close modal on click outside
        document.getElementById('previewModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closePreview();
            }
        });
        
        // Initialize correct option styling
        document.addEventListener('DOMContentLoaded', function() {
            const correctAnswer = '<?= $question["correct_answer"] ?>';
            if (correctAnswer) {
                markCorrect(correctAnswer);
            }
        });
    </script>
</body>
</html>