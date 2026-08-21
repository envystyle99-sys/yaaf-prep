<?php
// This sidebar is typically used for dashboard/admin areas
// Variables expected: $activeMenu (current active menu item)
?>
<div class="sidebar bg-dark text-light">
    <div class="sidebar-header p-3 border-bottom border-secondary">
        <h5 class="mb-0">
            <i class="fas fa-tachometer-alt me-2"></i>
            Dashboard Menu
        </h5>
        <small class="text-muted"><?php echo isset($_SESSION['user_role']) ? ucfirst($_SESSION['user_role']) : 'User'; ?> Panel</small>
    </div>
    
    <nav class="sidebar-nav p-3">
        <ul class="nav flex-column">
            <!-- Dashboard Overview -->
            <li class="nav-item mb-2">
                <a class="nav-link <?php echo (isset($activeMenu) && $activeMenu == 'dashboard') ? 'active' : ''; ?>" 
                   href="<?php echo isset($baseUrl) ? $baseUrl : './'; ?>dashboard.php">
                    <i class="fas fa-home me-2"></i> Dashboard Home
                </a>
            </li>
            
            <!-- User Profile -->
            <li class="nav-item mb-2">
                <a class="nav-link <?php echo (isset($activeMenu) && $activeMenu == 'profile') ? 'active' : ''; ?>" 
                   href="<?php echo isset($baseUrl) ? $baseUrl : './'; ?>profile.php">
                    <i class="fas fa-user me-2"></i> My Profile
                </a>
            </li>
            
            <!-- Resources -->
            <li class="nav-item mb-2">
                <a class="nav-link <?php echo (isset($activeMenu) && $activeMenu == 'resources') ? 'active' : ''; ?>" 
                   href="<?php echo isset($baseUrl) ? $baseUrl : './'; ?>user-resources.php">
                    <i class="fas fa-book me-2"></i> My Resources
                </a>
            </li>
            
            <!-- Forum Activities -->
            <li class="nav-item mb-2">
                <a class="nav-link <?php echo (isset($activeMenu) && $activeMenu == 'forum') ? 'active' : ''; ?>" 
                   href="<?php echo isset($baseUrl) ? $baseUrl : './'; ?>my-forum.php">
                    <i class="fas fa-comments me-2"></i> My Forum Posts
                </a>
            </li>
            
            <!-- Training Progress -->
            <li class="nav-item mb-2">
                <a class="nav-link <?php echo (isset($activeMenu) && $activeMenu == 'training') ? 'active' : ''; ?>" 
                   href="<?php echo isset($baseUrl) ? $baseUrl : './'; ?>my-training.php">
                    <i class="fas fa-graduation-cap me-2"></i> Training Progress
                </a>
            </li>
            
            <!-- Messages/Inbox -->
            <li class="nav-item mb-2">
                <a class="nav-link <?php echo (isset($activeMenu) && $activeMenu == 'messages') ? 'active' : ''; ?>" 
                   href="<?php echo isset($baseUrl) ? $baseUrl : './'; ?>messages.php">
                    <i class="fas fa-envelope me-2"></i> Messages
                    <span class="badge bg-danger float-end">3</span>
                </a>
            </li>
            
            <!-- Notifications -->
            <li class="nav-item mb-2">
                <a class="nav-link <?php echo (isset($activeMenu) && $activeMenu == 'notifications') ? 'active' : ''; ?>" 
                   href="<?php echo isset($baseUrl) ? $baseUrl : './'; ?>notifications.php">
                    <i class="fas fa-bell me-2"></i> Notifications
                    <span class="badge bg-warning float-end">5</span>
                </a>
            </li>
            
            <!-- Settings -->
            <li class="nav-item mb-2">
                <a class="nav-link <?php echo (isset($activeMenu) && $activeMenu == 'settings') ? 'active' : ''; ?>" 
                   href="<?php echo isset($baseUrl) ? $baseUrl : './'; ?>settings.php">
                    <i class="fas fa-cog me-2"></i> Settings
                </a>
            </li>
            
            <!-- Divider for Admin Section -->
            <?php if(isset($_SESSION['user_role']) && ($_SESSION['user_role'] === 'admin' || $_SESSION['user_role'] === 'moderator')): ?>
            <li class="nav-item my-3">
                <hr class="border-secondary">
                <small class="text-muted text-uppercase">Administration</small>
            </li>
            
            <?php if($_SESSION['user_role'] === 'admin'): ?>
            <!-- User Management -->
            <li class="nav-item mb-2">
                <a class="nav-link <?php echo (isset($activeMenu) && $activeMenu == 'users') ? 'active' : ''; ?>" 
                   href="<?php echo isset($baseUrl) ? $baseUrl : './'; ?>admin/users.php">
                    <i class="fas fa-users me-2"></i> Manage Users
                </a>
            </li>
            
            <!-- Content Management -->
            <li class="nav-item mb-2">
                <a class="nav-link <?php echo (isset($activeMenu) && $activeMenu == 'content') ? 'active' : ''; ?>" 
                   href="<?php echo isset($baseUrl) ? $baseUrl : './'; ?>admin/content.php">
                    <i class="fas fa-file-alt me-2"></i> Manage Content
                </a>
            </li>
            
            <!-- Forum Management -->
            <li class="nav-item mb-2">
                <a class="nav-link <?php echo (isset($activeMenu) && $activeMenu == 'forum_admin') ? 'active' : ''; ?>" 
                   href="<?php echo isset($baseUrl) ? $baseUrl : './'; ?>admin/forum.php">
                    <i class="fas fa-comments me-2"></i> Manage Forum
                </a>
            </li>
            
            <!-- Analytics -->
            <li class="nav-item mb-2">
                <a class="nav-link <?php echo (isset($activeMenu) && $activeMenu == 'analytics') ? 'active' : ''; ?>" 
                   href="<?php echo isset($baseUrl) ? $baseUrl : './'; ?>admin/analytics.php">
                    <i class="fas fa-chart-bar me-2"></i> Analytics
                </a>
            </li>
            <?php endif; ?>
            
            <!-- Moderator Tools -->
            <?php if($_SESSION['user_role'] === 'moderator' || $_SESSION['user_role'] === 'admin'): ?>
            <li class="nav-item mb-2">
                <a class="nav-link <?php echo (isset($activeMenu) && $activeMenu == 'moderation') ? 'active' : ''; ?>" 
                   href="<?php echo isset($baseUrl) ? $baseUrl : './'; ?>moderator/reports.php">
                    <i class="fas fa-flag me-2"></i> Reported Content
                    <span class="badge bg-danger float-end">7</span>
                </a>
            </li>
            <?php endif; ?>
            <?php endif; ?>
            
            <!-- Divider -->
            <li class="nav-item my-3">
                <hr class="border-secondary">
            </li>
            
            <!-- Logout -->
            <li class="nav-item">
                <a class="nav-link text-danger" href="<?php echo isset($baseUrl) ? $baseUrl : './'; ?>logout.php">
                    <i class="fas fa-sign-out-alt me-2"></i> Logout
                </a>
            </li>
        </ul>
    </nav>
    
    <!-- Sidebar Footer -->
    <div class="sidebar-footer p-3 border-top border-secondary">
        <div class="d-flex align-items-center">
            <div class="flex-shrink-0">
                <img src="<?php echo isset($_SESSION['user_avatar']) ? $_SESSION['user_avatar'] : (isset($baseUrl) ? $baseUrl : './') . 'assets/default-avatar.png'; ?>" 
                     alt="User Avatar" class="rounded-circle" width="40" height="40">
            </div>
            <div class="flex-grow-1 ms-3">
                <h6 class="mb-0"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?></h6>
                <small class="text-muted"><?php echo isset($_SESSION['user_email']) ? $_SESSION['user_email'] : ''; ?></small>
            </div>
        </div>
    </div>
</div>

<!-- Sidebar CSS (include in main CSS or here) -->
<style>
.sidebar {
    min-height: calc(100vh - 56px);
    position: sticky;
    top: 56px;
    z-index: 100;
}
.sidebar .nav-link {
    color: #adb5bd;
    border-radius: 0.25rem;
    padding: 0.5rem 1rem;
    transition: all 0.3s;
}
.sidebar .nav-link:hover {
    color: #fff;
    background-color: rgba(255, 255, 255, 0.1);
}
.sidebar .nav-link.active {
    color: #fff;
    background-color: #0d6efd;
}
.sidebar .badge {
    font-size: 0.65rem;
    padding: 0.2rem 0.4rem;
}
</style>