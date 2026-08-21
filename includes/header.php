<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' | YAAF-Prep' : 'YAAF-Prep - Youth Advocacy & Activism Forum'; ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo isset($baseUrl) ? $baseUrl : ''; ?>css/styles.css">
    <?php if(isset($customCSS)): ?>
        <link rel="stylesheet" href="<?php echo $customCSS; ?>">
    <?php endif; ?>
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?php echo isset($baseUrl) ? $baseUrl : ''; ?>assets/favicon.ico">
    
    <!-- Additional Meta Tags -->
    <meta name="description" content="<?php echo isset($pageDescription) ? $pageDescription : 'Youth Advocacy & Activism Forum Preparation Platform'; ?>">
    <meta name="keywords" content="youth, advocacy, activism, forum, preparation, training">
    
    <?php if(isset($additionalHead)) echo $additionalHead; ?>
</head>
<body>
    <?php
    // Start session if not already started
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Check if user is logged in
    $isLoggedIn = isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    $userRole = $isLoggedIn ? $_SESSION['user_role'] ?? 'user' : 'guest';
    ?>