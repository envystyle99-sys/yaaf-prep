<?php
// admin/manage-questions.php
session_start();
require_once '../includes/database.php';
require_once '../includes/auth.php';

if (!isAdminLoggedIn()) {
    header("Location: login.php");
    exit();
}

$db = Database::getInstance();
$conn = $db->getConnection();

// Handle bulk actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['bulk_action']) && isset($_POST['selected_questions'])) {
        $action = $_POST['bulk_action'];
        $question_ids = $_POST['selected_questions'];
        
        if ($action === 'delete') {
            $ids = implode(',', array_map('intval', $question_ids));
            $conn->query("DELETE FROM questions WHERE id IN ($ids)");
            $_SESSION['message'] = count($question_ids) . " questions deleted successfully";
        } elseif ($action === 'activate') {
            $ids = implode(',', array_map('intval', $question_ids));
            $conn->query("UPDATE questions SET is_active = 1 WHERE id IN ($ids)");
            $_SESSION['message'] = count($question_ids) . " questions activated";
        } elseif ($action === 'deactivate') {
            $ids = implode(',', array_map('intval', $question_ids));
            $conn->query("UPDATE questions SET is_active = 0 WHERE id IN ($ids)");
            $_SESSION['message'] = count($question_ids) . " questions deactivated";
        }
        
        header("Location: manage-questions.php");
        exit();
    }
}

// Handle individual delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM questions WHERE id = $id");
    $_SESSION['message'] = "Question deleted successfully";
    header("Location: manage-questions.php");
    exit();
}

// Handle toggle active
if (isset($_GET['toggle_active'])) {
    $id = intval($_GET['toggle_active']);
    $conn->query("UPDATE questions SET is_active = NOT is_active WHERE id = $id");
    header("Location: manage-questions.php");
    exit();
}

// Get filter parameters
$subject_filter = $_GET['subject'] ?? '';
$difficulty_filter = $_GET['difficulty'] ?? '';
$search_query = $_GET['search'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

// Build query
$where = "WHERE 1=1";
$params = [];

if (!empty($subject_filter)) {
    $where .= " AND q.subject_id = ?";
    $params[] = $subject_filter;
}

if (!empty($difficulty_filter)) {
    $where .= " AND q.difficulty = ?";
    $params[] = $difficulty_filter;
}

if (!empty($search_query)) {
    $where .= " AND (q.question_text LIKE ? OR q.explanation LIKE ?)";
    $search_param = "%$search_query%";
    $params[] = $search_param;
    $params[] = $search_param;
}

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM questions q $where";
$stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$total_count = $stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_count / $limit);

// Get questions
$sql = "
    SELECT q.*, s.name as subject_name, sec.section_name, a.full_name as created_by_name
    FROM questions q
    LEFT JOIN subjects s ON q.subject_id = s.id
    LEFT JOIN subject_sections sec ON q.section_id = sec.id
    LEFT JOIN admins a ON q.created_by = a.id
    $where
    ORDER BY q.created_at DESC
    LIMIT ? OFFSET ?
";

$params[] = $limit;
$params[] = $offset;

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $types = str_repeat('s', count($params) - 2) . 'ii';
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$questions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get subjects for filter
$subjects = $conn->query("SELECT * FROM subjects WHERE is_active = 1 ORDER BY name")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Questions - YAAF Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .question-filters {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .filter-form {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr auto;
            gap: 15px;
            align-items: end;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
        }
        
        .filter-group label {
            margin-bottom: 8px;
            font-weight: 500;
            color: #374151;
        }
        
        .question-table-container {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .bulk-actions {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .question-row {
            display: grid;
            grid-template-columns: 50px 1fr 150px 100px 120px 100px;
            align-items: center;
            padding: 15px 20px;
            border-bottom: 1px solid #e2e8f0;
            transition: background 0.2s;
        }
        
        .question-row:hover {
            background: #f8fafc;
        }
        
        .question-row.header {
            font-weight: 600;
            color: #374151;
            background: #f1f5f9;
        }
        
        .question-preview {
            max-height: 60px;
            overflow: hidden;
            line-height: 1.4;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }
        
        .question-actions {
            display: flex;
            gap: 8px;
        }
        
        .action-btn {
            padding: 6px 12px;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            font-size: 12px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-edit { background: #3b82f6; color: white; }
        .btn-delete { background: #ef4444; color: white; }
        .btn-view { background: #10b981; color: white; }
        
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-active { background: #d1fae5; color: #065f46; }
        .status-inactive { background: #fee2e2; color: #991b1b; }
        
        .difficulty-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .difficulty-easy { background: #d1fae5; color: #065f46; }
        .difficulty-medium { background: #fef3c7; color: #92400e; }
        .difficulty-hard { background: #fee2e2; color: #991b1b; }
        
        .pagination {
            display: flex;
            justify-content: center;
            padding: 20px;
            gap: 10px;
        }
        
        .page-link {
            padding: 8px 16px;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            color: #374151;
            text-decoration: none;
            transition: all 0.2s;
        }
        
        .page-link:hover {
            background: #f3f4f6;
            border-color: #9ca3af;
        }
        
        .page-link.active {
            background: #3b82f6;
            color: white;
            border-color: #3b82f6;
        }
        
        .page-link.disabled {
            color: #9ca3af;
            cursor: not-allowed;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <?php include 'sidebar.php'; ?>
        
        <main class="admin-content">
            <div class="admin-header">
                <h1>Manage Questions</h1>
                <p>Total: <?= number_format($total_count) ?> questions</p>
                <a href="add-question.php" class="btn-primary" style="margin-left: auto;">
                    <i class="fas fa-plus-circle"></i> Add New Question
                </a>
            </div>
            
            <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-success">
                <?= $_SESSION['message'] ?>
                <?php unset($_SESSION['message']); ?>
            </div>
            <?php endif; ?>
            
            <!-- Filters -->
            <div class="question-filters">
                <form method="GET" class="filter-form">
                    <div class="filter-group">
                        <label>Search Questions</label>
                        <input type="text" name="search" value="<?= htmlspecialchars($search_query) ?>" 
                               placeholder="Search by question text or explanation...">
                    </div>
                    
                    <div class="filter-group">
                        <label>Subject</label>
                        <select name="subject">
                            <option value="">All Subjects</option>
                            <?php foreach ($subjects as $subject): ?>
                            <option value="<?= $subject['id'] ?>" 
                                    <?= $subject_filter == $subject['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($subject['name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label>Difficulty</label>
                        <select name="difficulty">
                            <option value="">All Levels</option>
                            <option value="Easy" <?= $difficulty_filter == 'Easy' ? 'selected' : '' ?>>Easy</option>
                            <option value="Medium" <?= $difficulty_filter == 'Medium' ? 'selected' : '' ?>>Medium</option>
                            <option value="Hard" <?= $difficulty_filter == 'Hard' ? 'selected' : '' ?>>Hard</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                </form>
            </div>
            
            <!-- Bulk Actions -->
            <form method="POST" id="bulk-form">
                <div class="table-header">
                    <div class="bulk-actions">
                        <select name="bulk_action" id="bulk-action" style="padding: 8px; border-radius: 4px;">
                            <option value="">Bulk Actions</option>
                            <option value="activate">Activate</option>
                            <option value="deactivate">Deactivate</option>
                            <option value="delete">Delete</option>
                        </select>
                        <button type="button" onclick="applyBulkAction()" class="btn-small">
                            Apply
                        </button>
                        <span style="color: #6b7280; font-size: 14px;">
                            <?= $total_count ?> questions found
                        </span>
                    </div>
                    
                    <div>
                        <a href="import-questions.php" class="btn-secondary">
                            <i class="fas fa-file-import"></i> Import CSV
                        </a>
                        <a href="export-questions.php" class="btn-secondary">
                            <i class="fas fa-file-export"></i> Export
                        </a>
                    </div>
                </div>
                
                <!-- Questions Table -->
                <div class="question-table-container">
                    <div class="question-row header">
                        <div style="text-align: center;">
                            <input type="checkbox" id="select-all" onchange="toggleSelectAll()">
                        </div>
                        <div>Question</div>
                        <div>Subject</div>
                        <div>Difficulty</div>
                        <div>Status</div>
                        <div>Actions</div>
                    </div>
                    
                    <?php foreach ($questions as $question): ?>
                    <div class="question-row">
                        <div style="text-align: center;">
                            <input type="checkbox" name="selected_questions[]" 
                                   value="<?= $question['id'] ?>" class="question-checkbox">
                        </div>
                        
                        <div>
                            <div class="question-preview" title="<?= htmlspecialchars($question['question_text']) ?>">
                                <?= htmlspecialchars(substr(strip_tags($question['question_text']), 0, 100)) ?>...
                            </div>
                            <small style="color: #6b7280;">
                                ID: <?= $question['id'] ?> | 
                                Added: <?= date('M d, Y', strtotime($question['created_at'])) ?>
                            </small>
                        </div>
                        
                        <div>
                            <strong><?= htmlspecialchars($question['subject_name']) ?></strong>
                            <?php if ($question['section_name']): ?>
                            <div style="font-size: 12px; color: #6b7280;">
                                <?= htmlspecialchars($question['section_name']) ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div>
                            <span class="difficulty-badge difficulty-<?= strtolower($question['difficulty']) ?>">
                                <?= $question['difficulty'] ?>
                            </span>
                        </div>
                        
                        <div>
                            <span class="status-badge status-<?= $question['is_active'] ? 'active' : 'inactive' ?>">
                                <?= $question['is_active'] ? 'Active' : 'Inactive' ?>
                            </span>
                        </div>
                        
                        <div class="question-actions">
                            <a href="edit-question.php?id=<?= $question['id'] ?>" 
                               class="action-btn btn-edit">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            <a href="?delete=<?= $question['id'] ?>" 
                               class="action-btn btn-delete"
                               onclick="return confirm('Delete this question?')">
                                <i class="fas fa-trash"></i>
                            </a>
                            <a href="?toggle_active=<?= $question['id'] ?>" 
                               class="action-btn btn-view">
                                <i class="fas fa-power-off"></i>
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                    <?php if (empty($questions)): ?>
                    <div style="text-align: center; padding: 40px; color: #6b7280;">
                        <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 20px;"></i>
                        <h3>No questions found</h3>
                        <p>Try changing your filters or add new questions</p>
                        <a href="add-question.php" class="btn-primary" style="margin-top: 20px;">
                            <i class="fas fa-plus-circle"></i> Add First Question
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </form>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" 
                   class="page-link">
                    <i class="fas fa-chevron-left"></i> Previous
                </a>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" 
                   class="page-link <?= $i == $page ? 'active' : '' ?>">
                    <?= $i ?>
                </a>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" 
                   class="page-link">
                    Next <i class="fas fa-chevron-right"></i>
                </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </main>
    </div>
    
    <script>
        function toggleSelectAll() {
            const selectAll = document.getElementById('select-all');
            const checkboxes = document.querySelectorAll('.question-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = selectAll.checked;
            });
        }
        
        function applyBulkAction() {
            const action = document.getElementById('bulk-action').value;
            const checkboxes = document.querySelectorAll('.question-checkbox:checked');
            
            if (!action) {
                alert('Please select a bulk action');
                return;
            }
            
            if (checkboxes.length === 0) {
                alert('Please select at least one question');
                return;
            }
            
            if (action === 'delete') {
                if (!confirm(`Delete ${checkboxes.length} selected questions? This action cannot be undone.`)) {
                    return;
                }
            }
            
            document.getElementById('bulk-form').submit();
        }
        
        // Auto-submit filter form on enter in search
        document.querySelector('input[name="search"]').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                this.form.submit();
            }
        });
    </script>
</body>
</html>