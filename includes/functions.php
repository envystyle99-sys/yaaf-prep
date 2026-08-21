<?php
// includes/functions.php

/**
 * Format file size
 */
function formatFileSize($bytes) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);
    return round($bytes, 2) . ' ' . $units[$pow];
}

/**
 * Generate random string
 */
function generateRandomString($length = 10) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, strlen($characters) - 1)];
    }
    return $randomString;
}

/**
 * Calculate percentage
 */
function calculatePercentage($part, $total) {
    if ($total == 0) return 0;
    return round(($part / $total) * 100, 2);
}

/**
 * Get time ago string
 */
function timeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return 'just now';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        return $mins . ' minute' . ($mins > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 2592000) {
        $days = floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } else {
        return date('M d, Y', $time);
    }
}

/**
 * Validate email
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Validate password strength
 */
function isStrongPassword($password) {
    // At least 8 characters, one uppercase, one lowercase, one number
    return preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/', $password);
}

/**
 * Get subject color
 */
function getSubjectColor($subjectId) {
    global $conn;
    $result = $conn->query("SELECT color_code FROM subjects WHERE id = $subjectId");
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc()['color_code'];
    }
    return '#1e40af';
}

/**
 * Log activity
 */
function logActivity($userId, $action, $details = '') {
    global $conn;
    
    $stmt = $conn->prepare("
        INSERT INTO activity_log (user_id, action, details, ip_address, user_agent)
        VALUES (?, ?, ?, ?, ?)
    ");
    
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $stmt->bind_param("issss", $userId, $action, $details, $ip, $agent);
    $stmt->execute();
}

/**
 * Get difficulty badge HTML
 */
function getDifficultyBadge($difficulty) {
    $colors = [
        'Easy' => 'success',
        'Medium' => 'warning',
        'Hard' => 'error'
    ];
    
    $color = $colors[$difficulty] ?? 'default';
    return '<span class="badge badge-' . $color . '">' . $difficulty . '</span>';
}

/**
 * Pagination helper
 */
function getPagination($totalItems, $itemsPerPage, $currentPage) {
    $totalPages = ceil($totalItems / $itemsPerPage);
    $start = max(1, $currentPage - 2);
    $end = min($totalPages, $currentPage + 2);
    
    return [
        'total_pages' => $totalPages,
        'current_page' => $currentPage,
        'start' => $start,
        'end' => $end,
        'has_previous' => $currentPage > 1,
        'has_next' => $currentPage < $totalPages
    ];
}
?>