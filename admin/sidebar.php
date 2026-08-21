<?php
// admin/sidebar.php
?>
<aside class="admin-sidebar">
    <div class="admin-logo">
        <h2><i class="fas fa-shield-alt"></i> YAAF Admin</h2>
        <p>Control Panel</p>
        <p style="font-size: 12px; opacity: 0.8;">
            Logged in as: <?= $_SESSION['admin']['full_name'] ?? 'Admin' ?>
        </p>
    </div>
    
    <nav class="admin-nav">
        <a href="dashboard.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
        <a href="manage-subjects.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'manage-subjects.php' ? 'active' : '' ?>">
            <i class="fas fa-book"></i> Manage Subjects
        </a>
        <a href="manage-questions.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'manage-questions.php' ? 'active' : '' ?>">
            <i class="fas fa-question-circle"></i> Manage Questions
        </a>
        <a href="add-question.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'add-question.php' ? 'active' : '' ?>">
            <i class="fas fa-plus-circle"></i> Add Questions
        </a>
        <a href="view-results.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'view-results.php' ? 'active' : '' ?>">
            <i class="fas fa-chart-bar"></i> View Results
        </a>
        <a href="manage-users.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'manage-users.php' ? 'active' : '' ?>">
            <i class="fas fa-users"></i> Manage Users
        </a>
        <a href="import-questions.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'import-questions.php' ? 'active' : '' ?>">
            <i class="fas fa-file-import"></i> Bulk Import
        </a>
        <a href="settings.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'active' : '' ?>">
            <i class="fas fa-cog"></i> Settings
        </a>
    </nav>
    
    <div style="position: absolute; bottom: 20px; left: 0; right: 0; padding: 0 25px;">
        <a href="logout.php" class="logout-btn">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</aside>