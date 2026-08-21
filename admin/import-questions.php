<?php
// admin/import-questions.php
session_start();
require_once '../includes/database.php';
require_once '../includes/auth.php';

if (!isAdminLoggedIn()) {
    header("Location: login.php");
    exit();
}

$db = Database::getInstance();
$conn = $db->getConnection();

$import_result = null;
$errors = [];

// Handle CSV import
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    if ($_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['csv_file']['tmp_name'];
        $handle = fopen($file, 'r');
        
        if ($handle !== false) {
            // Read header
            $header = fgetcsv($handle);
            $expected_header = ['subject_id', 'question_text', 'option_a', 'option_b', 'option_c', 'option_d', 'correct_answer', 'difficulty', 'marks', 'explanation'];
            
            // Validate header
            if ($header !== $expected_header) {
                $errors[] = "Invalid CSV format. Expected columns: " . implode(', ', $expected_header);
            } else {
                $imported = 0;
                $skipped = 0;
                $admin_id = $_SESSION['admin']['id'];
                
                // Prepare statement
                $stmt = $conn->prepare("
                    INSERT INTO questions (
                        subject_id, question_text, option_a, option_b, option_c, option_d,
                        correct_answer, difficulty, marks, explanation, created_by
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                while (($row = fgetcsv($handle)) !== false) {
                    if (count($row) !== count($expected_header)) {
                        $skipped++;
                        continue;
                    }
                    
                    // Validate data
                    $subject_id = intval($row[0]);
                    $question_text = trim($row[1]);
                    $option_a = trim($row[2]);
                    $option_b = trim($row[3]);
                    $option_c = trim($row[4]);
                    $option_d = trim($row[5]);
                    $correct_answer = strtoupper(trim($row[6]));
                    $difficulty = ucfirst(strtolower(trim($row[7])));
                    $marks = intval($row[8]);
                    $explanation = trim($row[9]);
                    
                    // Validate correct answer
                    if (!in_array($correct_answer, ['A', 'B', 'C', 'D'])) {
                        $skipped++;
                        continue;
                    }
                    
                    // Validate difficulty
                    if (!in_array($difficulty, ['Easy', 'Medium', 'Hard'])) {
                        $difficulty = 'Medium';
                    }
                    
                    // Check if subject exists
                    $subject_check = $conn->query("SELECT id FROM subjects WHERE id = $subject_id");
                    if ($subject_check->num_rows === 0) {
                        $skipped++;
                        continue;
                    }
                    
                    // Insert question
                    $stmt->bind_param(
                        "isssssssisi",
                        $subject_id, $question_text, $option_a, $option_b, $option_c, $option_d,
                        $correct_answer, $difficulty, $marks, $explanation, $admin_id
                    );
                    
                    if ($stmt->execute()) {
                        $imported++;
                    } else {
                        $skipped++;
                    }
                }
                
                fclose($handle);
                
                $import_result = [
                    'success' => true,
                    'imported' => $imported,
                    'skipped' => $skipped
                ];
                
                $_SESSION['message'] = "Successfully imported $imported questions. $skipped rows were skipped.";
                header("Location: manage-questions.php");
                exit();
            }
        } else {
            $errors[] = "Could not read CSV file.";
        }
    } else {
        $errors[] = "Error uploading file. Please try again.";
    }
}

// Get subjects for template
$subjects = $conn->query("SELECT * FROM subjects WHERE is_active = 1 ORDER BY name")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import Questions - YAAF Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .import-container {
            max-width: 1000px;
            margin: 0 auto;
        }
        
        .import-steps {
            display: flex;
            margin-bottom: 30px;
            border-bottom: 2px solid #e5e7eb;
        }
        
        .import-step {
            flex: 1;
            padding: 15px;
            text-align: center;
            border-bottom: 3px solid transparent;
            font-weight: 500;
            color: #6b7280;
        }
        
        .import-step.active {
            color: #1e40af;
            border-bottom-color: #1e40af;
        }
        
        .step-content {
            display: none;
        }
        
        .step-content.active {
            display: block;
        }
        
        .upload-area {
            border: 3px dashed #d1d5db;
            border-radius: 12px;
            padding: 60px 30px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            background: #f9fafb;
            margin: 30px 0;
        }
        
        .upload-area:hover {
            border-color: #1e40af;
            background: #f0f7ff;
        }
        
        .upload-area.dragover {
            border-color: #1e40af;
            background: #e0f2fe;
        }
        
        .upload-icon {
            font-size: 48px;
            color: #6b7280;
            margin-bottom: 20px;
        }
        
        .csv-template {
            background: #f8fafc;
            border-radius: 8px;
            padding: 25px;
            margin: 30px 0;
        }
        
        .template-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        
        .template-table th,
        .template-table td {
            border: 1px solid #e5e7eb;
            padding: 12px;
            text-align: left;
            font-size: 14px;
        }
        
        .template-table th {
            background: #f3f4f6;
            font-weight: 600;
        }
        
        .template-table td {
            background: white;
        }
        
        .required {
            color: #ef4444;
        }
        
        .subject-selector {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }
        
        .subject-option {
            padding: 15px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
        }
        
        .subject-option:hover {
            border-color: #1e40af;
            background: #f0f7ff;
        }
        
        .subject-option.selected {
            border-color: #1e40af;
            background: #e0f2fe;
        }
        
        .subject-color {
            width: 20px;
            height: 20px;
            border-radius: 4px;
            display: inline-block;
            margin-right: 10px;
        }
        
        .preview-table {
            max-height: 400px;
            overflow-y: auto;
            margin: 20px 0;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <?php include 'sidebar.php'; ?>
        
        <main class="admin-content">
            <div class="import-container">
                <div class="admin-header">
                    <h1>Import Questions</h1>
                    <p>Bulk import questions from CSV file</p>
                    <a href="manage-questions.php" class="btn-secondary" style="margin-left: auto;">
                        <i class="fas fa-arrow-left"></i> Back to Questions
                    </a>
                </div>
                
                <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php foreach ($errors as $error): ?>
                    <div><?= $error ?></div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
                <?php if ($import_result): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    Successfully imported <?= $import_result['imported'] ?> questions.
                    <?php if ($import_result['skipped'] > 0): ?>
                    <?= $import_result['skipped'] ?> rows were skipped due to errors.
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                
                <div class="import-steps">
                    <div class="import-step active" onclick="showStep(1)">1. Select Subject</div>
                    <div class="import-step" onclick="showStep(2)">2. Upload CSV</div>
                    <div class="import-step" onclick="showStep(3)">3. Review & Import</div>
                </div>
                
                <!-- Step 1: Select Subject -->
                <div id="step-1" class="step-content active">
                    <div class="card">
                        <h3>Select Subject</h3>
                        <p>Choose the subject for the questions you want to import:</p>
                        
                        <div class="subject-selector">
                            <?php foreach ($subjects as $subject): ?>
                            <div class="subject-option" onclick="selectSubject(<?= $subject['id'] ?>, '<?= addslashes($subject['name']) ?>')">
                                <span class="subject-color" style="background: <?= $subject['color_code'] ?>"></span>
                                <strong><?= htmlspecialchars($subject['name']) ?></strong>
                                <div style="font-size: 12px; color: #6b7280; margin-top: 5px;">
                                    <?= $subject['level'] ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <input type="hidden" name="subject_id" id="subject_id" value="">
                        
                        <div style="text-align: center; margin-top: 30px;">
                            <button type="button" class="btn-primary" onclick="nextStep()" id="next-step-1" disabled>
                                Next: Upload CSV <i class="fas fa-arrow-right"></i>
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Step 2: Upload CSV -->
                <div id="step-2" class="step-content">
                    <div class="card">
                        <h3>Upload CSV File</h3>
                        <p>Download the template and fill it with your questions, then upload it here.</p>
                        
                        <div class="csv-template">
                            <h4>CSV Format Requirements:</h4>
                            <ul>
                                <li>File must be in CSV format (comma-separated values)</li>
                                <li>First row must contain the column headers exactly as shown below</li>
                                <li>Use double quotes for text containing commas</li>
                                <li>Correct answer must be A, B, C, or D</li>
                                <li>Difficulty must be Easy, Medium, or Hard</li>
                            </ul>
                            
                            <a href="download-template.php" class="btn-small" style="margin-top: 15px;">
                                <i class="fas fa-download"></i> Download Template
                            </a>
                            
                            <div style="margin-top: 20px;">
                                <table class="template-table">
                                    <thead>
                                        <tr>
                                            <th>Column</th>
                                            <th>Description</th>
                                            <th>Example</th>
                                            <th>Required</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td>subject_id</td>
                                            <td>ID of the subject (from database)</td>
                                            <td>1</td>
                                            <td><span class="required">Yes</span></td>
                                        </tr>
                                        <tr>
                                            <td>question_text</td>
                                            <td>The question text</td>
                                            <td>What is 2+2?</td>
                                            <td><span class="required">Yes</span></td>
                                        </tr>
                                        <tr>
                                            <td>option_a</td>
                                            <td>Option A text</td>
                                            <td>3</td>
                                            <td><span class="required">Yes</span></td>
                                        </tr>
                                        <tr>
                                            <td>option_b</td>
                                            <td>Option B text</td>
                                            <td>4</td>
                                            <td><span class="required">Yes</span></td>
                                        </tr>
                                        <tr>
                                            <td>option_c</td>
                                            <td>Option C text</td>
                                            <td>5</td>
                                            <td><span class="required">Yes</span></td>
                                        </tr>
                                        <tr>
                                            <td>option_d</td>
                                            <td>Option D text</td>
                                            <td>6</td>
                                            <td><span class="required">Yes</span></td>
                                        </tr>
                                        <tr>
                                            <td>correct_answer</td>
                                            <td>Correct answer (A, B, C, or D)</td>
                                            <td>B</td>
                                            <td><span class="required">Yes</span></td>
                                        </tr>
                                        <tr>
                                            <td>difficulty</td>
                                            <td>Easy, Medium, or Hard</td>
                                            <td>Easy</td>
                                            <td>No (default: Medium)</td>
                                        </tr>
                                        <tr>
                                            <td>marks</td>
                                            <td>Marks for this question</td>
                                            <td>1</td>
                                            <td>No (default: 1)</td>
                                        </tr>
                                        <tr>
                                            <td>explanation</td>
                                            <td>Explanation for the answer</td>
                                            <td>2+2 equals 4</td>
                                            <td>No</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        
                        <form method="POST" enctype="multipart/form-data" id="upload-form">
                            <div class="upload-area" id="upload-area">
                                <div class="upload-icon">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                </div>
                                <h3>Drag & Drop CSV File Here</h3>
                                <p>or click to browse</p>
                                <p style="color: #6b7280; font-size: 14px; margin-top: 10px;">
                                    Maximum file size: 10MB
                                </p>
                                <input type="file" name="csv_file" id="csv_file" 
                                       accept=".csv,.txt" style="display: none;">
                            </div>
                            
                            <div id="file-info" style="display: none; text-align: center;">
                                <p><i class="fas fa-file-csv"></i> <span id="file-name"></span></p>
                                <p id="file-size" style="font-size: 14px; color: #6b7280;"></p>
                            </div>
                            
                            <div style="text-align: center; margin-top: 30px;">
                                <button type="button" class="btn-secondary" onclick="showStep(1)">
                                    <i class="fas fa-arrow-left"></i> Back
                                </button>
                                <button type="button" class="btn-primary" onclick="previewCSV()" id="preview-btn" disabled>
                                    Next: Preview & Import <i class="fas fa-arrow-right"></i>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Step 3: Review & Import -->
                <div id="step-3" class="step-content">
                    <div class="card">
                        <h3>Review & Import</h3>
                        <p>Review the questions before importing them into the database.</p>
                        
                        <div id="preview-content">
                            <!-- CSV preview will be loaded here -->
                        </div>
                        
                        <div id="import-options" style="margin-top: 30px; display: none;">
                            <div class="form-group">
                                <label>
                                    <input type="checkbox" name="skip_duplicates" id="skip_duplicates" checked>
                                    Skip duplicate questions (based on question text)
                                </label>
                            </div>
                            
                            <div class="form-group">
                                <label>
                                    <input type="checkbox" name="generate_explanations" id="generate_explanations">
                                    Generate AI explanations for questions without them
                                </label>
                            </div>
                            
                            <div class="form-group">
                                <label>Default difficulty for unspecified questions:</label>
                                <select name="default_difficulty" id="default_difficulty">
                                    <option value="Easy">Easy</option>
                                    <option value="Medium" selected>Medium</option>
                                    <option value="Hard">Hard</option>
                                </select>
                            </div>
                        </div>
                        
                        <div style="text-align: center; margin-top: 30px;">
                            <button type="button" class="btn-secondary" onclick="showStep(2)">
                                <i class="fas fa-arrow-left"></i> Back
                            </button>
                            <button type="button" class="btn-primary" onclick="startImport()" id="import-btn" disabled>
                                <i class="fas fa-upload"></i> Import Questions
                            </button>
                        </div>
                        
                        <div id="import-progress" style="display: none; margin-top: 30px;">
                            <div style="text-align: center;">
                                <div class="progress-bar" style="height: 20px; background: #e5e7eb; border-radius: 10px; overflow: hidden;">
                                    <div id="progress-fill" style="height: 100%; background: #10b981; width: 0%;"></div>
                                </div>
                                <p id="progress-text" style="margin-top: 10px;"></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        let currentStep = 1;
        let selectedSubjectId = null;
        let selectedSubjectName = '';
        let csvData = null;
        
        function showStep(step) {
            // Update steps
            document.querySelectorAll('.import-step').forEach((el, index) => {
                el.classList.remove('active');
                if (index + 1 === step) {
                    el.classList.add('active');
                }
            });
            
            // Show step content
            document.querySelectorAll('.step-content').forEach((el, index) => {
                el.classList.remove('active');
                if (index + 1 === step) {
                    el.classList.add('active');
                }
            });
            
            currentStep = step;
        }
        
        function selectSubject(id, name) {
            selectedSubjectId = id;
            selectedSubjectName = name;
            
            // Update UI
            document.querySelectorAll('.subject-option').forEach(el => {
                el.classList.remove('selected');
            });
            event.target.closest('.subject-option').classList.add('selected');
            
            // Enable next button
            document.getElementById('next-step-1').disabled = false;
            
            // Update subject_id in upload form
            document.querySelector('input[name="subject_id"]').value = id;
        }
        
        function nextStep() {
            if (currentStep === 1 && selectedSubjectId) {
                showStep(2);
            }
        }
        
        // File upload handling
        document.getElementById('upload-area').addEventListener('click', () => {
            document.getElementById('csv_file').click();
        });
        
        document.getElementById('csv_file').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                // Validate file type
                if (!file.name.endsWith('.csv') && !file.type.includes('csv')) {
                    alert('Please select a CSV file');
                    return;
                }
                
                // Validate file size (10MB)
                if (file.size > 10 * 1024 * 1024) {
                    alert('File size must be less than 10MB');
                    return;
                }
                
                // Show file info
                document.getElementById('file-name').textContent = file.name;
                document.getElementById('file-size').textContent = 
                    `Size: ${(file.size / 1024).toFixed(2)} KB`;
                document.getElementById('file-info').style.display = 'block';
                
                // Enable preview button
                document.getElementById('preview-btn').disabled = false;
            }
        });
        
        // Drag and drop
        const uploadArea = document.getElementById('upload-area');
        
        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.classList.add('dragover');
        });
        
        uploadArea.addEventListener('dragleave', () => {
            uploadArea.classList.remove('dragover');
        });
        
        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.classList.remove('dragover');
            
            const file = e.dataTransfer.files[0];
            if (file) {
                document.getElementById('csv_file').files = e.dataTransfer.files;
                document.getElementById('csv_file').dispatchEvent(new Event('change'));
            }
        });
        
        function previewCSV() {
            const fileInput = document.getElementById('csv_file');
            if (!fileInput.files.length) return;
            
            const file = fileInput.files[0];
            const reader = new FileReader();
            
            reader.onload = function(e) {
                try {
                    const csvText = e.target.result;
                    const rows = parseCSV(csvText);
                    
                    if (rows.length < 2) {
                        alert('CSV file must contain at least one data row');
                        return;
                    }
                    
                    csvData = rows;
                    
                    // Show preview
                    showPreview(rows);
                    
                    // Show import options
                    document.getElementById('import-options').style.display = 'block';
                    document.getElementById('import-btn').disabled = false;
                    
                    // Go to step 3
                    showStep(3);
                    
                } catch (error) {
                    alert('Error reading CSV file: ' + error.message);
                }
            };
            
            reader.readAsText(file);
        }
        
        function parseCSV(text) {
            const rows = [];
            const lines = text.split('\n');
            
            // Parse each line
            for (let i = 0; i < lines.length; i++) {
                const line = lines[i].trim();
                if (line) {
                    // Simple CSV parsing (handles quoted fields)
                    const fields = [];
                    let inQuotes = false;
                    let currentField = '';
                    
                    for (let j = 0; j < line.length; j++) {
                        const char = line[j];
                        
                        if (char === '"') {
                            inQuotes = !inQuotes;
                        } else if (char === ',' && !inQuotes) {
                            fields.push(currentField);
                            currentField = '';
                        } else {
                            currentField += char;
                        }
                    }
                    
                    fields.push(currentField);
                    rows.push(fields.map(field => field.trim().replace(/^"|"$/g, '')));
                }
            }
            
            return rows;
        }
        
        function showPreview(rows) {
            const headers = rows[0];
            const data = rows.slice(1);
            
            let html = `
                <div class="preview-table">
                    <table class="template-table" style="width: 100%;">
                        <thead>
                            <tr>
                                ${headers.map(h => `<th>${h}</th>`).join('')}
                            </tr>
                        </thead>
                        <tbody>
            `;
            
            // Show first 10 rows for preview
            const previewRows = data.slice(0, 10);
            previewRows.forEach(row => {
                html += '<tr>';
                row.forEach(cell => {
                    html += `<td title="${cell}">${cell.length > 50 ? cell.substring(0, 50) + '...' : cell}</td>`;
                });
                html += '</tr>';
            });
            
            html += `
                        </tbody>
                    </table>
                </div>
                <p style="text-align: center; color: #6b7280;">
                    Showing ${previewRows.length} of ${data.length} rows
                </p>
            `;
            
            document.getElementById('preview-content').innerHTML = html;
        }
        
        function startImport() {
            if (!csvData) return;
            
            const form = document.getElementById('upload-form');
            const formData = new FormData(form);
            formData.append('subject_id', selectedSubjectId);
            formData.append('skip_duplicates', document.getElementById('skip_duplicates').checked ? '1' : '0');
            formData.append('generate_explanations', document.getElementById('generate_explanations').checked ? '1' : '0');
            formData.append('default_difficulty', document.getElementById('default_difficulty').value);
            
            // Show progress
            document.getElementById('import-progress').style.display = 'block';
            document.getElementById('progress-fill').style.width = '0%';
            document.getElementById('progress-text').textContent = 'Starting import...';
            
            // Simulate progress (in real implementation, use AJAX with progress tracking)
            let progress = 0;
            const interval = setInterval(() => {
                progress += 10;
                document.getElementById('progress-fill').style.width = progress + '%';
                document.getElementById('progress-text').textContent = `Importing... ${progress}%`;
                
                if (progress >= 100) {
                    clearInterval(interval);
                    // Submit form
                    form.submit();
                }
            }, 200);
        }
    </script>
</body>
</html>