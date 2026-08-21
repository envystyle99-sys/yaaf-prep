<?php
// admin/manage-subjects.php
session_start();
require_once '../includes/database.php';
require_once '../includes/auth.php';

if (!isAdminLoggedIn()) {
    header("Location: login.php");
    exit();
}

$db = Database::getInstance();
$conn = $db->getConnection();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_subject'])) {
        $name = $_POST['name'];
        $code = $_POST['code'];
        $level = $_POST['level'];
        $color = $_POST['color_code'];
        $description = $_POST['description'];
        $admin_id = $_SESSION['admin']['id'];
        
        $stmt = $conn->prepare("INSERT INTO subjects (name, code, level, color_code, description, created_by) 
                               VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssi", $name, $code, $level, $color, $description, $admin_id);
        $stmt->execute();
        
        $_SESSION['message'] = "Subject added successfully!";
        header("Location: manage-subjects.php");
        exit();
    }
    
    if (isset($_POST['add_section'])) {
        $subject_id = $_POST['subject_id'];
        $section_name = $_POST['section_name'];
        $section_code = $_POST['section_code'];
        $description = $_POST['section_description'];
        
        $stmt = $conn->prepare("INSERT INTO subject_sections (subject_id, section_name, section_code, description) 
                               VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $subject_id, $section_name, $section_code, $description);
        $stmt->execute();
        
        $_SESSION['message'] = "Section added successfully!";
        header("Location: manage-subjects.php");
        exit();
    }
}

// Get all subjects with sections
$subjects = $conn->query("
    SELECT s.*, 
           COUNT(DISTINCT ss.id) as section_count,
           COUNT(DISTINCT q.id) as question_count,
           a.full_name as created_by_name
    FROM subjects s
    LEFT JOIN subject_sections ss ON s.id = ss.subject_id
    LEFT JOIN questions q ON s.id = q.subject_id
    LEFT JOIN admins a ON s.created_by = a.id
    GROUP BY s.id
    ORDER BY s.level, s.name
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Subjects - YAAF Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .subject-management {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }
        
        .form-panel, .list-panel {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .subject-list {
            max-height: 600px;
            overflow-y: auto;
        }
        
        .subject-item {
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 15px;
            margin-bottom: 15px;
            transition: all 0.3s;
        }
        
        .subject-item:hover {
            border-color: #1e40af;
            box-shadow: 0 4px 6px rgba(30, 64, 175, 0.1);
        }
        
        .subject-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .subject-color {
            width: 20px;
            height: 20px;
            border-radius: 4px;
            margin-right: 10px;
            display: inline-block;
        }
        
        .subject-meta {
            display: flex;
            gap: 15px;
            color: #64748b;
            font-size: 14px;
        }
        
        .section-list {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #e2e8f0;
        }
        
        .section-item {
            background: #f8fafc;
            padding: 10px;
            margin-bottom: 8px;
            border-radius: 4px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .action-buttons {
            display: flex;
            gap: 8px;
        }
        
        .btn-icon {
            padding: 5px 10px;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            font-size: 12px;
        }
        
        .btn-edit {
            background: #3b82f6;
            color: white;
        }
        
        .btn-delete {
            background: #ef4444;
            color: white;
        }
        
        .btn-add-section {
            background: #10b981;
            color: white;
        }
        
        .tabs {
            display: flex;
            border-bottom: 2px solid #e2e8f0;
            margin-bottom: 20px;
        }
        
        .tab {
            padding: 12px 24px;
            cursor: pointer;
            border-bottom: 2px solid transparent;
            margin-bottom: -2px;
        }
        
        .tab.active {
            border-bottom-color: #1e40af;
            color: #1e40af;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <?php include 'sidebar.php'; ?>
        
        <main class="admin-content">
            <div class="admin-header">
                <h1>Manage Subjects & Sections</h1>
                <p>Organize exam content by subject and topic</p>
            </div>
            
            <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-success" style="margin-bottom: 20px;">
                <?= $_SESSION['message'] ?>
                <?php unset($_SESSION['message']); ?>
            </div>
            <?php endif; ?>
            
            <div class="tabs">
                <div class="tab active" onclick="showTab('subjects')">Subjects</div>
                <div class="tab" onclick="showTab('sections')">Add Section</div>
            </div>
            
            <div id="subjects-tab" class="subject-management">
                <!-- Add Subject Form -->
                <div class="form-panel">
                    <h3><i class="fas fa-plus-circle"></i> Add New Subject</h3>
                    <form method="POST">
                        <div class="form-group">
                            <label>Subject Name *</label>
                            <input type="text" name="name" required placeholder="e.g., Physics">
                        </div>
                        
                        <div class="form-group">
                            <label>Subject Code *</label>
                            <input type="text" name="code" required placeholder="e.g., PHYS-AL">
                        </div>
                        
                        <div class="form-group">
                            <label>Level *</label>
                            <select name="level" required>
                                <option value="">Select Level</option>
                                <option value="O-Level">O-Level</option>
                                <option value="A-Level">A-Level</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Color Code</label>
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <input type="color" name="color_code" value="#1e40af" style="width: 50px; height: 40px;">
                                <input type="text" name="color_code_text" value="#1e40af" 
                                       onchange="this.previousElementSibling.value=this.value">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" rows="3" placeholder="Subject description..."></textarea>
                        </div>
                        
                        <button type="submit" name="add_subject" class="btn-primary">
                            <i class="fas fa-save"></i> Add Subject
                        </button>
                    </form>
                </div>
                
                <!-- Subjects List -->
                <div class="list-panel">
                    <h3><i class="fas fa-list"></i> All Subjects (<?= count($subjects) ?>)</h3>
                    <div class="subject-list">
                        <?php foreach ($subjects as $subject): ?>
                        <div class="subject-item">
                            <div class="subject-header">
                                <div>
                                    <span class="subject-color" style="background: <?= $subject['color_code'] ?>"></span>
                                    <strong><?= htmlspecialchars($subject['name']) ?></strong>
                                    <span class="subject-level" style="background: <?= $subject['level'] === 'A-Level' ? '#1e40af' : '#059669' ?>; 
                                          color: white; padding: 2px 8px; border-radius: 12px; font-size: 12px; margin-left: 10px;">
                                        <?= $subject['level'] ?>
                                    </span>
                                </div>
                                <div class="action-buttons">
                                    <button class="btn-icon btn-edit" onclick="editSubject(<?= $subject['id'] ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn-icon btn-delete" onclick="deleteSubject(<?= $subject['id'] ?>)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="subject-meta">
                                <span><i class="fas fa-code"></i> <?= $subject['code'] ?></span>
                                <span><i class="fas fa-sections"></i> <?= $subject['section_count'] ?> sections</span>
                                <span><i class="fas fa-question"></i> <?= $subject['question_count'] ?> questions</span>
                                <span><i class="fas fa-user"></i> <?= $subject['created_by_name'] ?></span>
                            </div>
                            
                            <?php
                            // Get sections for this subject
                            $sections = $conn->query("
                                SELECT * FROM subject_sections 
                                WHERE subject_id = {$subject['id']} 
                                ORDER BY display_order
                            ");
                            
                            if ($sections->num_rows > 0):
                            ?>
                            <div class="section-list">
                                <h4>Sections:</h4>
                                <?php while($section = $sections->fetch_assoc()): ?>
                                <div class="section-item">
                                    <div>
                                        <strong><?= htmlspecialchars($section['section_name']) ?></strong>
                                        <?php if ($section['section_code']): ?>
                                        <small style="color: #64748b; margin-left: 10px;"><?= $section['section_code'] ?></small>
                                        <?php endif; ?>
                                    </div>
                                    <div class="action-buttons">
                                        <button class="btn-icon btn-edit btn-sm" 
                                                onclick="editSection(<?= $section['id'] ?>)">
                                            <i class="fas fa-pen"></i>
                                        </button>
                                    </div>
                                </div>
                                <?php endwhile; ?>
                            </div>
                            <?php endif; ?>
                            
                            <button class="btn-icon btn-add-section" style="margin-top: 10px; width: 100%;"
                                    onclick="addSectionToSubject(<?= $subject['id'] ?>, '<?= addslashes($subject['name']) ?>')">
                                <i class="fas fa-plus"></i> Add Section
                            </button>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <!-- Add Section Tab (hidden by default) -->
            <div id="sections-tab" class="form-panel" style="display: none;">
                <h3><i class="fas fa-folder-plus"></i> Add New Section</h3>
                <form method="POST">
                    <div class="form-group">
                        <label>Select Subject *</label>
                        <select name="subject_id" required>
                            <option value="">Choose Subject</option>
                            <?php foreach ($subjects as $subject): ?>
                            <option value="<?= $subject['id'] ?>">
                                <?= htmlspecialchars($subject['name']) ?> (<?= $subject['level'] ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Section Name *</label>
                        <input type="text" name="section_name" required placeholder="e.g., Mechanics">
                    </div>
                    
                    <div class="form-group">
                        <label>Section Code</label>
                        <input type="text" name="section_code" placeholder="e.g., MECH-01">
                    </div>
                    
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="section_description" rows="3" 
                                  placeholder="Section description..."></textarea>
                    </div>
                    
                    <button type="submit" name="add_section" class="btn-primary">
                        <i class="fas fa-save"></i> Add Section
                    </button>
                </form>
            </div>
        </main>
    </div>
    
    <script>
        function showTab(tabName) {
            document.querySelectorAll('.tab').forEach(tab => tab.classList.remove('active'));
            event.target.classList.add('active');
            
            document.getElementById('subjects-tab').style.display = 'none';
            document.getElementById('sections-tab').style.display = 'none';
            document.getElementById(tabName + '-tab').style.display = 'grid';
        }
        
        function editSubject(id) {
            if (confirm('Edit this subject?')) {
                window.location.href = 'edit-subject.php?id=' + id;
            }
        }
        
        function deleteSubject(id) {
            if (confirm('Are you sure you want to delete this subject? All questions in it will also be deleted!')) {
                window.location.href = 'delete-subject.php?id=' + id;
            }
        }
        
        function addSectionToSubject(subjectId, subjectName) {
            document.querySelectorAll('.tab')[1].click();
            document.querySelector('select[name="subject_id"]').value = subjectId;
            // You can also pre-fill the subject name in a hidden field
        }
        
        function editSection(sectionId) {
            window.location.href = 'edit-section.php?id=' + sectionId;
        }
    </script>
</body>
</html>