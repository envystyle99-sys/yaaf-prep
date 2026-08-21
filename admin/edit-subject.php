<?php
// admin/edit-subject.php
session_start();
require_once '../includes/database.php';
require_once '../includes/auth.php';

if (!isAdminLoggedIn()) {
    header("Location: login.php");
    exit();
}

$db = Database::getInstance();
$conn = $db->getConnection();

$subject_id = intval($_GET['id'] ?? 0);
$subject = $conn->query("SELECT * FROM subjects WHERE id = $subject_id")->fetch_assoc();

if (!$subject) {
    header("Location: manage-subjects.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $code = $_POST['code'];
    $level = $_POST['level'];
    $color_code = $_POST['color_code'];
    $description = $_POST['description'];
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    $stmt = $conn->prepare("
        UPDATE subjects SET 
            name = ?, 
            code = ?, 
            level = ?, 
            color_code = ?, 
            description = ?, 
            is_active = ?,
            updated_at = NOW()
        WHERE id = ?
    ");
    
    $stmt->bind_param("sssssii", $name, $code, $level, $color_code, $description, $is_active, $subject_id);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Subject updated successfully!";
        header("Location: manage-subjects.php");
        exit();
    } else {
        $error = "Error updating subject: " . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Subject - YAAF Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .subject-edit-container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .subject-preview {
            background: <?= $subject['color_code'] ?>10;
            border: 2px solid <?= $subject['color_code'] ?>;
            border-radius: 10px;
            padding: 30px;
            text-align: center;
            margin-bottom: 30px;
        }
        
        .subject-icon {
            width: 100px;
            height: 100px;
            background: <?= $subject['color_code'] ?>;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            color: white;
            font-size: 40px;
        }
        
        .subject-stats {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin-top: 20px;
            color: #666;
        }
        
        .stat-item {
            text-align: center;
        }
        
        .stat-number {
            font-size: 24px;
            font-weight: bold;
            color: <?= $subject['color_code'] ?>;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <?php include 'sidebar.php'; ?>
        
        <main class="admin-content">
            <div class="subject-edit-container">
                <div class="admin-header">
                    <h1>Edit Subject</h1>
                    <p>Update subject details and settings</p>
                    <a href="manage-subjects.php" class="btn-secondary" style="margin-left: auto;">
                        <i class="fas fa-arrow-left"></i> Back to Subjects
                    </a>
                </div>
                
                <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?= $error ?>
                </div>
                <?php endif; ?>
                
                <!-- Subject Preview -->
                <div class="subject-preview">
                    <div class="subject-icon">
                        <i class="fas fa-<?= $subject['icon'] ?? 'book' ?>"></i>
                    </div>
                    <h2 style="color: <?= $subject['color_code'] ?>;"><?= htmlspecialchars($subject['name']) ?></h2>
                    <p><?= $subject['level'] ?> • Code: <?= $subject['code'] ?></p>
                    
                    <?php
                    $question_count = $conn->query("SELECT COUNT(*) as count FROM questions WHERE subject_id = $subject_id")->fetch_assoc()['count'];
                    $section_count = $conn->query("SELECT COUNT(*) as count FROM subject_sections WHERE subject_id = $subject_id")->fetch_assoc()['count'];
                    $test_count = $conn->query("SELECT COUNT(*) as count FROM test_sessions WHERE subject_id = $subject_id")->fetch_assoc()['count'];
                    ?>
                    
                    <div class="subject-stats">
                        <div class="stat-item">
                            <div class="stat-number"><?= $question_count ?></div>
                            <div>Questions</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number"><?= $section_count ?></div>
                            <div>Sections</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number"><?= $test_count ?></div>
                            <div>Tests Taken</div>
                        </div>
                    </div>
                </div>
                
                <!-- Edit Form -->
                <form method="POST" class="card">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Subject Name *</label>
                            <input type="text" name="name" value="<?= htmlspecialchars($subject['name']) ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Subject Code *</label>
                            <input type="text" name="code" value="<?= htmlspecialchars($subject['code']) ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Level *</label>
                            <select name="level" required>
                                <option value="O-Level" <?= $subject['level'] == 'O-Level' ? 'selected' : '' ?>>O-Level</option>
                                <option value="A-Level" <?= $subject['level'] == 'A-Level' ? 'selected' : '' ?>>A-Level</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Color Code</label>
                            <div style="display: flex; align-items: center; gap: 15px;">
                                <input type="color" name="color_code" value="<?= $subject['color_code'] ?>" 
                                       style="width: 60px; height: 40px;">
                                <input type="text" name="color_code_text" value="<?= $subject['color_code'] ?>" 
                                       style="flex: 1;" onchange="this.previousElementSibling.value=this.value">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" rows="4" placeholder="Subject description..."><?= htmlspecialchars($subject['description'] ?? '') ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="is_active" value="1" 
                                   <?= $subject['is_active'] ? 'checked' : '' ?>>
                            Active (Subject is visible to students)
                        </label>
                    </div>
                    
                    <div class="form-actions" style="display: flex; justify-content: space-between; margin-top: 30px; padding-top: 20px; border-top: 1px solid #e5e7eb;">
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                        
                        <a href="?delete=<?= $subject_id ?>" class="btn-danger"
                           onclick="return confirm('Delete this subject and all its questions? This cannot be undone!')">
                            <i class="fas fa-trash"></i> Delete Subject
                        </a>
                    </div>
                </form>
            </div>
        </main>
    </div>
    
    <script>
        // Update color preview when color changes
        document.querySelector('input[name="color_code"]').addEventListener('input', function(e) {
            const color = e.target.value;
            document.querySelector('.subject-preview').style.backgroundColor = color + '10';
            document.querySelector('.subject-preview').style.borderColor = color;
            document.querySelector('.subject-icon').style.backgroundColor = color;
            document.querySelector('.subject-preview h2').style.color = color;
            document.querySelectorAll('.stat-number').forEach(el => {
                el.style.color = color;
            });
        });
    </script>
</body>
</html>