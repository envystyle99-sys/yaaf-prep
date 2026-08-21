<?php
// admin/manage-users.php
session_start();
require_once '../includes/database.php';
require_once '../includes/auth.php';

if (!isAdminLoggedIn()) {
    header("Location: login.php");
    exit();
}

$db = Database::getInstance();
$conn = $db->getConnection();

// Handle actions
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM users WHERE id = $id");
    $_SESSION['message'] = "User deleted successfully";
    header("Location: manage-users.php");
    exit();
}

if (isset($_GET['toggle_status'])) {
    $id = intval($_GET['toggle_status']);
    $conn->query("UPDATE users SET is_active = NOT is_active WHERE id = $id");
    header("Location: manage-users.php");
    exit();
}

// Get filter parameters
$level_filter = $_GET['level'] ?? '';
$search_query = $_GET['search'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

// Build query
$where = "WHERE 1=1";
$params = [];

if (!empty($level_filter)) {
    $where .= " AND level = ?";
    $params[] = $level_filter;
}

if (!empty($search_query)) {
    $where .= " AND (full_name LIKE ? OR email LIKE ? OR username LIKE ?)";
    $search_param = "%$search_query%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM users $where";
$stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$total_count = $stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_count / $limit);

// Get users
$sql = "SELECT * FROM users $where ORDER BY created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $types = str_repeat('s', count($params) - 2) . 'ii';
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - YAAF Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .user-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .user-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        
        .user-card:hover {
            transform: translateY(-5px);
        }
        
        .user-avatar {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            margin: 0 auto 15px;
        }
        
        .user-info {
            text-align: center;
        }
        
        .user-name {
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .user-email {
            color: #6b7280;
            font-size: 14px;
            margin-bottom: 10px;
        }
        
        .user-level {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .level-a { background: #dbeafe; color: #1e40af; }
        .level-o { background: #d1fae5; color: #065f46; }
        
        .user-actions {
            display: flex;
            gap: 8px;
            margin-top: 15px;
            justify-content: center;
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
        
        .btn-view { background: #3b82f6; color: white; }
        .btn-edit { background: #10b981; color: white; }
        .btn-delete { background: #ef4444; color: white; }
        
        .table-view {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-top: 30px;
        }
        
        .table-row {
            display: grid;
            grid-template-columns: 50px 1fr 150px 120px 150px 100px;
            align-items: center;
            padding: 15px 20px;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .table-row.header {
            background: #f8fafc;
            font-weight: 600;
            color: #374151;
        }
        
        .last-login {
            font-size: 12px;
            color: #6b7280;
        }
        
        .status-dot {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            margin-right: 8px;
        }
        
        .status-active { background: #10b981; }
        .status-inactive { background: #ef4444; }
    </style>
</head>
<body>
    <div class="admin-container">
        <?php include 'sidebar.php'; ?>
        
        <main class="admin-content">
            <div class="admin-header">
                <h1>Manage Users</h1>
                <p>Total: <?= number_format($total_count) ?> registered users</p>
                
                <div style="margin-left: auto; display: flex; gap: 15px;">
                    <form method="GET" class="filter-form" style="display: flex; gap: 10px;">
                        <input type="text" name="search" value="<?= htmlspecialchars($search_query) ?>" 
                               placeholder="Search users..." style="padding: 8px 12px;">
                        <select name="level" style="padding: 8px 12px;">
                            <option value="">All Levels</option>
                            <option value="A-Level" <?= $level_filter == 'A-Level' ? 'selected' : '' ?>>A-Level</option>
                            <option value="O-Level" <?= $level_filter == 'O-Level' ? 'selected' : '' ?>>O-Level</option>
                        </select>
                        <button type="submit" class="btn-small">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                </div>
            </div>
            
            <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-success">
                <?= $_SESSION['message'] ?>
                <?php unset($_SESSION['message']); ?>
            </div>
            <?php endif; ?>
            
            <!-- User Statistics -->
            <div class="user-stats">
                <div class="user-card">
                    <div class="user-avatar">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="user-info">
                        <h3><?= number_format($total_count) ?></h3>
                        <p>Total Users</p>
                    </div>
                </div>
                
                <?php
                $a_level_count = $conn->query("SELECT COUNT(*) as count FROM users WHERE level = 'A-Level'")->fetch_assoc()['count'];
                $o_level_count = $conn->query("SELECT COUNT(*) as count FROM users WHERE level = 'O-Level'")->fetch_assoc()['count'];
                $active_count = $conn->query("SELECT COUNT(*) as count FROM users WHERE is_active = 1")->fetch_assoc()['count'];
                $today_count = $conn->query("SELECT COUNT(*) as count FROM users WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['count'];
                ?>
                
                <div class="user-card">
                    <div class="user-avatar" style="background: linear-gradient(135deg, #3b82f6 0%, #1e40af 100%);">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <div class="user-info">
                        <h3><?= number_format($a_level_count) ?></h3>
                        <p>A-Level Students</p>
                    </div>
                </div>
                
                <div class="user-card">
                    <div class="user-avatar" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                        <i class="fas fa-school"></i>
                    </div>
                    <div class="user-info">
                        <h3><?= number_format($o_level_count) ?></h3>
                        <p>O-Level Students</p>
                    </div>
                </div>
                
                <div class="user-card">
                    <div class="user-avatar" style="background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);">
                        <i class="fas fa-user-check"></i>
                    </div>
                    <div class="user-info">
                        <h3><?= number_format($active_count) ?></h3>
                        <p>Active Users</p>
                    </div>
                </div>
                
                <div class="user-card">
                    <div class="user-avatar" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <div class="user-info">
                        <h3><?= number_format($today_count) ?></h3>
                        <p>New Today</p>
                    </div>
                </div>
            </div>
            
            <!-- Users Table -->
            <div class="table-view">
                <div class="table-row header">
                    <div>ID</div>
                    <div>User</div>
                    <div>Level</div>
                    <div>Status</div>
                    <div>Last Login</div>
                    <div>Actions</div>
                </div>
                
                <?php foreach ($users as $user): ?>
                <div class="table-row">
                    <div><?= $user['id'] ?></div>
                    
                    <div>
                        <div class="user-name"><?= htmlspecialchars($user['full_name']) ?></div>
                        <div class="user-email"><?= htmlspecialchars($user['email']) ?></div>
                        <?php if ($user['student_id']): ?>
                        <div style="font-size: 12px; color: #6b7280;">
                            ID: <?= htmlspecialchars($user['student_id']) ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div>
                        <span class="user-level level-<?= strtolower(substr($user['level'], 0, 1)) ?>">
                            <?= $user['level'] ?>
                        </span>
                    </div>
                    
                    <div>
                        <span class="status-dot status-<?= $user['is_active'] ? 'active' : 'inactive' ?>"></span>
                        <?= $user['is_active'] ? 'Active' : 'Inactive' ?>
                    </div>
                    
                    <div class="last-login">
                        <?php if ($user['last_login']): ?>
                        <?= date('M d, Y', strtotime($user['last_login'])) ?><br>
                        <?= date('g:i A', strtotime($user['last_login'])) ?>
                        <?php else: ?>
                        Never
                        <?php endif; ?>
                    </div>
                    
                    <div class="user-actions">
                        <a href="user-details.php?id=<?= $user['id'] ?>" 
                           class="action-btn btn-view">
                            <i class="fas fa-eye"></i>
                        </a>
                        <a href="edit-user.php?id=<?= $user['id'] ?>" 
                           class="action-btn btn-edit">
                            <i class="fas fa-edit"></i>
                        </a>
                        <a href="?delete=<?= $user['id'] ?>" 
                           class="action-btn btn-delete"
                           onclick="return confirm('Delete user <?= htmlspecialchars($user['full_name']) ?>? This action cannot be undone.')">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <?php if (empty($users)): ?>
                <div style="text-align: center; padding: 40px; color: #6b7280;">
                    <i class="fas fa-user-slash" style="font-size: 48px; margin-bottom: 20px;"></i>
                    <h3>No users found</h3>
                    <p>Try changing your search filters</p>
                </div>
                <?php endif; ?>
            </div>
            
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
            
            <!-- Export Options -->
            <div style="text-align: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid #e5e7eb;">
                <a href="export-users.php?<?= http_build_query($_GET) ?>" class="btn-secondary">
                    <i class="fas fa-file-export"></i> Export Users to CSV
                </a>
                <a href="export-user-stats.php" class="btn-secondary">
                    <i class="fas fa-chart-bar"></i> Export Statistics
                </a>
            </div>
        </main>
    </div>
</body>
</html>