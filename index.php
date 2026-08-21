<?php
// index.php - Landing Page
session_start();
require_once 'includes/database.php';
require_once 'includes/functions.php';

$db = Database::getInstance();
$conn = $db->getConnection();

// Get featured subjects
$featured_subjects = $conn->query("
    SELECT s.*, 
           COUNT(DISTINCT q.id) as question_count,
           COUNT(DISTINCT ts.id) as test_count
    FROM subjects s
    LEFT JOIN questions q ON s.id = q.subject_id AND q.is_active = 1
    LEFT JOIN test_sessions ts ON s.id = ts.subject_id
    WHERE s.is_active = 1
    GROUP BY s.id
    ORDER BY s.level, s.name
    LIMIT 6
")->fetch_all(MYSQLI_ASSOC);

// Get recent statistics
$stats = [
    'total_questions' => $conn->query("SELECT COUNT(*) as total FROM questions WHERE is_active = 1")->fetch_assoc()['total'],
    'total_subjects' => $conn->query("SELECT COUNT(*) as total FROM subjects WHERE is_active = 1")->fetch_assoc()['total'],
    'total_tests' => $conn->query("SELECT COUNT(*) as total FROM test_sessions WHERE completed = 1")->fetch_assoc()['total'],
    'total_users' => $conn->query("SELECT COUNT(*) as total FROM users")->fetch_assoc()['total']
];

// Get testimonials (would come from database in production)
$testimonials = [
    [
        'name' => 'Sarah Chen',
        'level' => 'A-Level Student',
        'text' => 'YAAF Prep helped me improve my Physics score from 65% to 92% in just 3 months! The AI explanations are incredibly helpful.',
        'avatar' => 'SC'
    ],
    [
        'name' => 'Michael Rodriguez',
        'level' => 'O-Level Student',
        'text' => 'The Bluebook interface makes it feel like a real exam. Perfect practice for my Cambridge exams.',
        'avatar' => 'MR'
    ],
    [
        'name' => 'Dr. James Wilson',
        'level' => 'Physics Teacher',
        'text' => 'As an educator, I appreciate the quality of questions and detailed explanations. Excellent tool for my students.',
        'avatar' => 'JW'
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>YAAF Prep - Official Exam Practice for O-Level & A-Level</title>
    <meta name="description" content="Bluebook-style exam practice platform with AI-powered explanations. Perfect practice for Cambridge O-Level and A-Level students.">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/bluebook.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-blue: #1e40af;
            --secondary-blue: #3b82f6;
            --accent-blue: #60a5fa;
            --dark-blue: #1e3a8a;
            --light-blue: #eff6ff;
            --success-green: #10b981;
            --warning-yellow: #f59e0b;
            --error-red: #ef4444;
            --gray-50: #f8fafc;
            --gray-100: #f1f5f9;
            --gray-800: #1e293b;
            --gray-900: #0f172a;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            line-height: 1.6;
            color: var(--gray-800);
            background: var(--gray-50);
        }
        
        /* Header & Navigation */
        .main-header {
            background: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        .header-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 80px;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 15px;
            text-decoration: none;
            color: var(--gray-900);
        }
        
        .logo-icon {
            width: 50px;
            height: 50px;
            background: var(--primary-blue);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
        }
        
        .logo-text {
            display: flex;
            flex-direction: column;
        }
        
        .logo-text h1 {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary-blue);
            line-height: 1.2;
        }
        
        .logo-text span {
            font-size: 12px;
            color: var(--gray-800);
            font-weight: 500;
            letter-spacing: 0.5px;
        }
        
        .nav-links {
            display: flex;
            gap: 30px;
            align-items: center;
        }
        
        .nav-link {
            color: var(--gray-800);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .nav-link:hover {
            color: var(--primary-blue);
        }
        
        .nav-link i {
            font-size: 16px;
        }
        
        .auth-buttons {
            display: flex;
            gap: 15px;
            align-items: center;
        }
        
        .btn-login {
            padding: 10px 24px;
            border: 2px solid var(--primary-blue);
            color: var(--primary-blue);
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-login:hover {
            background: var(--light-blue);
        }
        
        .btn-signup {
            padding: 10px 24px;
            background: var(--primary-blue);
            color: white;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-signup:hover {
            background: var(--dark-blue);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(30, 64, 175, 0.3);
        }
        
        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            font-size: 24px;
            color: var(--gray-800);
            cursor: pointer;
        }
        
        /* Hero Section */
        .hero-section {
            background: linear-gradient(135deg, var(--primary-blue) 0%, var(--dark-blue) 100%);
            color: white;
            padding: 100px 20px;
            position: relative;
            overflow: hidden;
        }
        
        .hero-container {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 60px;
            align-items: center;
        }
        
        .hero-content {
            position: relative;
            z-index: 2;
        }
        
        .hero-badge {
            display: inline-block;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            padding: 8px 20px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 20px;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        
        .hero-title {
            font-size: 3.5rem;
            font-weight: 800;
            line-height: 1.1;
            margin-bottom: 20px;
            background: linear-gradient(to right, #fff, #e0f2fe);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        
        .hero-description {
            font-size: 1.25rem;
            margin-bottom: 40px;
            opacity: 0.9;
            line-height: 1.6;
        }
        
        .hero-stats {
            display: flex;
            gap: 40px;
            margin-bottom: 40px;
        }
        
        .stat-item {
            text-align: center;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 5px;
            color: white;
        }
        
        .stat-label {
            font-size: 0.9rem;
            opacity: 0.8;
        }
        
        .hero-actions {
            display: flex;
            gap: 20px;
        }
        
        .hero-preview {
            position: relative;
        }
        
        .preview-card {
            background: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            transform: perspective(1000px) rotateY(-5deg);
            transition: transform 0.3s;
        }
        
        .preview-card:hover {
            transform: perspective(1000px) rotateY(0deg);
        }
        
        .preview-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--gray-100);
        }
        
        .preview-title {
            color: var(--primary-blue);
            font-weight: 600;
        }
        
        .preview-timer {
            font-family: 'Courier New', monospace;
            font-weight: 600;
            color: var(--error-red);
            background: var(--gray-50);
            padding: 5px 15px;
            border-radius: 20px;
        }
        
        .preview-question {
            font-size: 1.1rem;
            line-height: 1.6;
            margin-bottom: 25px;
            color: var(--gray-800);
        }
        
        .preview-options {
            display: grid;
            gap: 12px;
            margin-bottom: 30px;
        }
        
        .preview-option {
            padding: 15px;
            border: 2px solid var(--gray-200);
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .preview-option:hover {
            border-color: var(--primary-blue);
            background: var(--light-blue);
        }
        
        .option-letter {
            width: 30px;
            height: 30px;
            background: var(--gray-200);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            color: var(--gray-700);
        }
        
        .preview-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .question-nav {
            display: flex;
            gap: 10px;
        }
        
        .nav-dot {
            width: 10px;
            height: 10px;
            background: var(--gray-300);
            border-radius: 50%;
            cursor: pointer;
        }
        
        .nav-dot.active {
            background: var(--primary-blue);
        }
        
        /* Features Section */
        .features-section {
            padding: 100px 20px;
            background: white;
        }
        
        .section-header {
            text-align: center;
            max-width: 800px;
            margin: 0 auto 60px;
        }
        
        .section-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--gray-900);
            margin-bottom: 20px;
        }
        
        .section-subtitle {
            font-size: 1.125rem;
            color: var(--gray-800);
            opacity: 0.8;
            line-height: 1.6;
        }
        
        .features-grid {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 40px;
        }
        
        .feature-card {
            background: var(--gray-50);
            border-radius: 16px;
            padding: 40px 30px;
            text-align: center;
            transition: transform 0.3s, box-shadow 0.3s;
            border: 2px solid transparent;
        }
        
        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            border-color: var(--primary-blue);
        }
        
        .feature-icon {
            width: 80px;
            height: 80px;
            background: var(--light-blue);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            color: var(--primary-blue);
            font-size: 32px;
        }
        
        .feature-title {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 15px;
            color: var(--gray-900);
        }
        
        .feature-description {
            color: var(--gray-800);
            line-height: 1.6;
        }
        
        /* Subjects Section */
        .subjects-section {
            padding: 100px 20px;
            background: var(--gray-50);
        }
        
        .subjects-grid {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 30px;
        }
        
        .subject-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s;
        }
        
        .subject-card:hover {
            transform: translateY(-5px);
        }
        
        .subject-header {
            padding: 30px;
            color: white;
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .subject-icon {
            width: 60px;
            height: 60px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
        }
        
        .subject-info h3 {
            font-size: 1.5rem;
            margin-bottom: 5px;
        }
        
        .subject-info p {
            opacity: 0.9;
            font-size: 0.9rem;
        }
        
        .subject-content {
            padding: 25px;
        }
        
        .subject-stats {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .subject-stat {
            text-align: center;
            flex: 1;
        }
        
        .stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 0.9rem;
            color: var(--gray-700);
        }
        
        .subject-actions {
            display: flex;
            gap: 10px;
        }
        
        /* Testimonials */
        .testimonials-section {
            padding: 100px 20px;
            background: white;
        }
        
        .testimonials-grid {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 30px;
        }
        
        .testimonial-card {
            background: var(--gray-50);
            border-radius: 16px;
            padding: 30px;
            position: relative;
        }
        
        .testimonial-quote {
            font-size: 1.25rem;
            color: var(--gray-900);
            margin-bottom: 25px;
            line-height: 1.6;
            font-style: italic;
        }
        
        .testimonial-author {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .author-avatar {
            width: 50px;
            height: 50px;
            background: var(--primary-blue);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }
        
        .author-info h4 {
            font-size: 1.1rem;
            margin-bottom: 5px;
            color: var(--gray-900);
        }
        
        .author-info p {
            color: var(--gray-700);
            font-size: 0.9rem;
        }
        
        /* CTA Section */
        .cta-section {
            padding: 100px 20px;
            background: linear-gradient(135deg, var(--primary-blue) 0%, var(--dark-blue) 100%);
            color: white;
            text-align: center;
        }
        
        .cta-container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .cta-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 20px;
        }
        
        .cta-description {
            font-size: 1.25rem;
            margin-bottom: 40px;
            opacity: 0.9;
        }
        
        .cta-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
        }
        
        /* Footer */
        .main-footer {
            background: var(--gray-900);
            color: white;
            padding: 60px 20px 30px;
        }
        
        .footer-container {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
            margin-bottom: 40px;
        }
        
        .footer-column h3 {
            font-size: 1.25rem;
            margin-bottom: 20px;
            color: white;
        }
        
        .footer-links {
            list-style: none;
        }
        
        .footer-links li {
            margin-bottom: 12px;
        }
        
        .footer-links a {
            color: var(--gray-400);
            text-decoration: none;
            transition: color 0.3s;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .footer-links a:hover {
            color: white;
        }
        
        .footer-bottom {
            max-width: 1200px;
            margin: 0 auto;
            padding-top: 30px;
            border-top: 1px solid var(--gray-800);
            text-align: center;
            color: var(--gray-400);
            font-size: 0.9rem;
        }
        
        /* Responsive Design */
        @media (max-width: 1024px) {
            .hero-container {
                grid-template-columns: 1fr;
                text-align: center;
            }
            
            .hero-stats {
                justify-content: center;
            }
            
            .hero-actions {
                justify-content: center;
            }
            
            .preview-card {
                transform: none;
                max-width: 500px;
                margin: 0 auto;
            }
        }
        
        @media (max-width: 768px) {
            .header-container {
                height: 70px;
            }
            
            .nav-links, .auth-buttons {
                display: none;
            }
            
            .mobile-menu-btn {
                display: block;
            }
            
            .hero-title {
                font-size: 2.5rem;
            }
            
            .hero-stats {
                flex-wrap: wrap;
                gap: 30px;
            }
            
            .hero-actions {
                flex-direction: column;
                align-items: center;
            }
            
            .cta-buttons {
                flex-direction: column;
                align-items: center;
            }
            
            .features-grid,
            .subjects-grid,
            .testimonials-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 480px) {
            .hero-title {
                font-size: 2rem;
            }
            
            .section-title {
                font-size: 2rem;
            }
            
            .stat-number {
                font-size: 2rem;
            }
            
            .subject-card,
            .testimonial-card {
                margin: 0 -20px;
                border-radius: 0;
            }
        }
        
        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .animate-fade-in-up {
            animation: fadeInUp 0.6s ease-out forwards;
        }
        
        .animate-delay-1 {
            animation-delay: 0.2s;
        }
        
        .animate-delay-2 {
            animation-delay: 0.4s;
        }
        
        .animate-delay-3 {
            animation-delay: 0.6s;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="main-header">
        <div class="header-container">
            <a href="index.php" class="logo">
                <div class="logo-icon">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <div class="logo-text">
                    <h1>YAAF Prep</h1>
                    <span>Official Exam Practice</span>
                </div>
            </a>
            
            <nav class="nav-links">
                <a href="#features" class="nav-link">
                    <i class="fas fa-star"></i> Features
                </a>
                <a href="#subjects" class="nav-link">
                    <i class="fas fa-book"></i> Subjects
                </a>
                <a href="#testimonials" class="nav-link">
                    <i class="fas fa-quote-left"></i> Testimonials
                </a>
                <a href="pricing.php" class="nav-link">
                    <i class="fas fa-tag"></i> Pricing
                </a>
                <a href="about.php" class="nav-link">
                    <i class="fas fa-info-circle"></i> About
                </a>
            </nav>
            
            <div class="auth-buttons">
                <a href="login.php" class="btn-login">Login</a>
                <a href="register.php" class="btn-signup">Sign Up Free</a>
            </div>
            
            <button class="mobile-menu-btn" id="mobileMenuBtn">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="hero-container">
            <div class="hero-content animate-fade-in-up">
                <div class="hero-badge">
                    <i class="fas fa-award"></i> Trusted by 10,000+ Students
                </div>
                
                <h1 class="hero-title">
                    Ace Your Exams with<br>
                    <span style="color: #fff;">Bluebook-Style Practice</span>
                </h1>
                
                <p class="hero-description">
                    Experience real exam conditions with timed tests, instant scoring, 
                    and AI-powered explanations. Built specifically for Cambridge 
                    O-Level and A-Level students.
                </p>
                
                <div class="hero-stats">
                    <div class="stat-item">
                        <div class="stat-number"><?= number_format($stats['total_questions']) ?>+</div>
                        <div class="stat-label">Practice Questions</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?= number_format($stats['total_subjects']) ?>+</div>
                        <div class="stat-label">Subjects</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?= number_format($stats['total_tests']) ?>+</div>
                        <div class="stat-label">Tests Taken</div>
                    </div>
                </div>
                
                <div class="hero-actions">
                    <a href="register.php" class="btn-signup" style="padding: 15px 40px; font-size: 1.1rem;">
                        <i class="fas fa-play-circle"></i> Start Free Practice
                    </a>
                    <a href="#features" class="btn-login" style="padding: 15px 40px; font-size: 1.1rem;">
                        <i class="fas fa-play"></i> Watch Demo
                    </a>
                </div>
            </div>
            
            <div class="hero-preview animate-fade-in-up animate-delay-1">
                <div class="preview-card">
                    <div class="preview-header">
                        <div class="preview-title">Sample Question Preview</div>
                        <div class="preview-timer">45:00</div>
                    </div>
                    
                    <div class="preview-question">
                        A ball is thrown vertically upwards with a velocity of 20 m/s. 
                        What is the maximum height reached? (Take g = 10 m/s²)
                    </div>
                    
                    <div class="preview-options">
                        <div class="preview-option">
                            <div class="option-letter">A</div>
                            <div>10 m</div>
                        </div>
                        <div class="preview-option">
                            <div class="option-letter">B</div>
                            <div>20 m</div>
                        </div>
                        <div class="preview-option">
                            <div class="option-letter">C</div>
                            <div>30 m</div>
                        </div>
                        <div class="preview-option" style="border-color: var(--success-green); background: var(--light-blue);">
                            <div class="option-letter" style="background: var(--success-green); color: white;">D</div>
                            <div>40 m</div>
                        </div>
                    </div>
                    
                    <div class="preview-footer">
                        <div class="question-nav">
                            <div class="nav-dot active"></div>
                            <div class="nav-dot"></div>
                            <div class="nav-dot"></div>
                            <div class="nav-dot"></div>
                            <div class="nav-dot"></div>
                        </div>
                        <button style="background: var(--primary-blue); color: white; border: none; padding: 10px 25px; border-radius: 8px; font-weight: 600; cursor: pointer;">
                            Next Question →
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features-section" id="features">
        <div class="section-header animate-fade-in-up">
            <h2 class="section-title">Why Choose YAAF Prep?</h2>
            <p class="section-subtitle">
                Built by educators for students. Our platform combines exam authenticity 
                with modern learning technology.
            </p>
        </div>
        
        <div class="features-grid">
            <div class="feature-card animate-fade-in-up animate-delay-1">
                <div class="feature-icon">
                    <i class="fas fa-file-contract"></i>
                </div>
                <h3 class="feature-title">Official Bluebook Interface</h3>
                <p class="feature-description">
                    Experience the exact same interface as your actual exams. 
                    Familiar layout reduces exam anxiety and improves performance.
                </p>
            </div>
            
            <div class="feature-card animate-fade-in-up animate-delay-2">
                <div class="feature-icon">
                    <i class="fas fa-robot"></i>
                </div>
                <h3 class="feature-title">AI-Powered Explanations</h3>
                <p class="feature-description">
                    Get instant, detailed explanations for every question. 
                    Understand not just what's correct, but why it's correct.
                </p>
            </div>
            
            <div class="feature-card animate-fade-in-up animate-delay-3">
                <div class="feature-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <h3 class="feature-title">Progress Analytics</h3>
                <p class="feature-description">
                    Track your improvement with detailed analytics. 
                    Identify weak areas and focus your study effectively.
                </p>
            </div>
            
            <div class="feature-card animate-fade-in-up">
                <div class="feature-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <h3 class="feature-title">Timed Exam Simulation</h3>
                <p class="feature-description">
                    Practice under real exam conditions with countdown timers. 
                    Build speed and accuracy for the actual test day.
                </p>
            </div>
            
            <div class="feature-card animate-fade-in-up animate-delay-1">
                <div class="feature-icon">
                    <i class="fas fa-database"></i>
                </div>
                <h3 class="feature-title">Comprehensive Question Bank</h3>
                <p class="feature-description">
                    Access thousands of curated questions covering all topics 
                    and difficulty levels for O-Level and A-Level.
                </p>
            </div>
            
            <div class="feature-card animate-fade-in-up animate-delay-2">
                <div class="feature-icon">
                    <i class="fas fa-mobile-alt"></i>
                </div>
                <h3 class="feature-title">Study Anywhere</h3>
                <p class="feature-description">
                    Access your practice tests on any device. 
                    Study on your computer, tablet, or smartphone seamlessly.
                </p>
            </div>
        </div>
    </section>

    <!-- Subjects Section -->
    <section class="subjects-section" id="subjects">
        <div class="section-header animate-fade-in-up">
            <h2 class="section-title">Comprehensive Subject Coverage</h2>
            <p class="section-subtitle">
                Practice across all major subjects with questions curated by expert educators.
            </p>
        </div>
        
        <div class="subjects-grid">
            <?php foreach ($featured_subjects as $subject): 
                $color = $subject['color_code'];
            ?>
            <div class="subject-card animate-fade-in-up">
                <div class="subject-header" style="background: <?= $color ?>;">
                    <div class="subject-icon">
                        <i class="fas fa-<?= $subject['icon'] ?? 'book' ?>"></i>
                    </div>
                    <div class="subject-info">
                        <h3><?= htmlspecialchars($subject['name']) ?></h3>
                        <p><?= $subject['level'] ?> • Code: <?= $subject['code'] ?></p>
                    </div>
                </div>
                
                <div class="subject-content">
                    <?php if ($subject['description']): ?>
                    <p style="color: #4b5563; margin-bottom: 20px; line-height: 1.5;">
                        <?= htmlspecialchars($subject['description']) ?>
                    </p>
                    <?php endif; ?>
                    
                    <div class="subject-stats">
                        <div class="subject-stat">
                            <div class="stat-value" style="color: <?= $color ?>;">
                                <?= number_format($subject['question_count']) ?>
                            </div>
                            <div class="stat-label">Questions</div>
                        </div>
                        <div class="subject-stat">
                            <div class="stat-value" style="color: <?= $color ?>;">
                                <?= number_format($subject['test_count']) ?>
                            </div>
                            <div class="stat-label">Tests Taken</div>
                        </div>
                    </div>
                    
                    <div class="subject-actions">
                        <a href="setup-test.php?subject=<?= $subject['id'] ?>" 
                           class="btn-signup" style="flex: 1; text-align: center; padding: 12px;">
                            Start Practice
                        </a>
                        <a href="subject-details.php?id=<?= $subject['id'] ?>" 
                           class="btn-login" style="flex: 1; text-align: center; padding: 12px;">
                            View Details
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div style="text-align: center; margin-top: 50px;">
            <a href="browse-subjects.php" class="btn-signup" style="padding: 15px 40px; font-size: 1.1rem;">
                <i class="fas fa-book-open"></i> View All Subjects
            </a>
        </div>
    </section>

    <!-- Testimonials Section -->
    <section class="testimonials-section" id="testimonials">
        <div class="section-header animate-fade-in-up">
            <h2 class="section-title">What Students Say</h2>
            <p class="section-subtitle">
                Join thousands of successful students who aced their exams with YAAF Prep.
            </p>
        </div>
        
        <div class="testimonials-grid">
            <?php foreach ($testimonials as $testimonial): ?>
            <div class="testimonial-card animate-fade-in-up">
                <div class="testimonial-quote">
                    "<?= $testimonial['text'] ?>"
                </div>
                <div class="testimonial-author">
                    <div class="author-avatar">
                        <?= $testimonial['avatar'] ?>
                    </div>
                    <div class="author-info">
                        <h4><?= $testimonial['name'] ?></h4>
                        <p><?= $testimonial['level'] ?></p>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="cta-container animate-fade-in-up">
            <h2 class="cta-title">Ready to Ace Your Exams?</h2>
            <p class="cta-description">
                Join 10,000+ students who improved their scores with YAAF Prep. 
                Start your free practice today!
            </p>
            
            <div class="cta-buttons">
                <a href="register.php" class="btn-signup" style="background: white; color: var(--primary-blue); padding: 15px 50px; font-size: 1.1rem;">
                    <i class="fas fa-user-plus"></i> Sign Up Free
                </a>
                <a href="login.php" class="btn-login" style="background: transparent; border: 2px solid white; padding: 15px 50px; font-size: 1.1rem;">
                    <i class="fas fa-sign-in-alt"></i> Login
                </a>
            </div>
            
            <div style="margin-top: 30px; font-size: 0.9rem; opacity: 0.8;">
                <i class="fas fa-shield-alt"></i> No credit card required • Free plan includes 50 questions
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="main-footer">
        <div class="footer-container">
            <div class="footer-column">
                <h3>YAAF Prep</h3>
                <ul class="footer-links">
                    <li><a href="about.php"><i class="fas fa-info-circle"></i> About Us</a></li>
                    <li><a href="contact.php"><i class="fas fa-envelope"></i> Contact</a></li>
                    <li><a href="blog.php"><i class="fas fa-blog"></i> Blog</a></li>
                    <li><a href="careers.php"><i class="fas fa-briefcase"></i> Careers</a></li>
                </ul>
            </div>
            
            <div class="footer-column">
                <h3>Subjects</h3>
                <ul class="footer-links">
                    <li><a href="browse-subjects.php?level=A-Level"><i class="fas fa-graduation-cap"></i> A-Level</a></li>
                    <li><a href="browse-subjects.php?level=O-Level"><i class="fas fa-school"></i> O-Level</a></li>
                    <li><a href="past-papers.php"><i class="fas fa-file-archive"></i> Past Papers</a></li>
                    <li><a href="syllabus.php"><i class="fas fa-book"></i> Syllabus</a></li>
                </ul>
            </div>
            
            <div class="footer-column">
                <h3>Resources</h3>
                <ul class="footer-links">
                    <li><a href="help.php"><i class="fas fa-question-circle"></i> Help Center</a></li>
                    <li><a href="faq.php"><i class="fas fa-comments"></i> FAQ</a></li>
                    <li><a href="guides.php"><i class="fas fa-book-reader"></i> Study Guides</a></li>
                    <li><a href="webinars.php"><i class="fas fa-video"></i> Webinars</a></li>
                </ul>
            </div>
            
            <div class="footer-column">
                <h3>Legal</h3>
                <ul class="footer-links">
                    <li><a href="terms.php"><i class="fas fa-file-contract"></i> Terms of Service</a></li>
                    <li><a href="privacy.php"><i class="fas fa-shield-alt"></i> Privacy Policy</a></li>
                    <li><a href="cookies.php"><i class="fas fa-cookie"></i> Cookie Policy</a></li>
                    <li><a href="accessibility.php"><i class="fas fa-universal-access"></i> Accessibility</a></li>
                </ul>
            </div>
        </div>
        
        <div class="footer-bottom">
            <p>&copy; <?= date('Y') ?> YAAF Prep. All rights reserved.</p>
            <p style="margin-top: 10px; font-size: 0.8rem;">
                YAAF Prep is not affiliated with Cambridge Assessment International Education.
            </p>
            <div style="margin-top: 20px;">
                <a href="#" style="color: var(--gray-400); margin: 0 10px; font-size: 20px;"><i class="fab fa-twitter"></i></a>
                <a href="#" style="color: var(--gray-400); margin: 0 10px; font-size: 20px;"><i class="fab fa-facebook"></i></a>
                <a href="#" style="color: var(--gray-400); margin: 0 10px; font-size: 20px;"><i class="fab fa-instagram"></i></a>
                <a href="#" style="color: var(--gray-400); margin: 0 10px; font-size: 20px;"><i class="fab fa-linkedin"></i></a>
                <a href="#" style="color: var(--gray-400); margin: 0 10px; font-size: 20px;"><i class="fab fa-youtube"></i></a>
            </div>
        </div>
    </footer>

    <!-- Mobile Menu Modal -->
    <div id="mobileMenu" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: white; z-index: 2000; padding: 30px; overflow-y: auto;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px;">
            <div class="logo">
                <div class="logo-icon">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <div class="logo-text">
                    <h1 style="font-size: 20px;">YAAF Prep</h1>
                    <span>Official Exam Practice</span>
                </div>
            </div>
            <button id="closeMobileMenu" style="background: none; border: none; font-size: 24px; color: var(--gray-800); cursor: pointer;">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <div style="display: flex; flex-direction: column; gap: 20px;">
            <a href="index.php" class="nav-link" style="font-size: 1.2rem; padding: 15px 0; border-bottom: 1px solid var(--gray-200);">
                <i class="fas fa-home"></i> Home
            </a>
            <a href="#features" class="nav-link" style="font-size: 1.2rem; padding: 15px 0; border-bottom: 1px solid var(--gray-200);">
                <i class="fas fa-star"></i> Features
            </a>
            <a href="#subjects" class="nav-link" style="font-size: 1.2rem; padding: 15px 0; border-bottom: 1px solid var(--gray-200);">
                <i class="fas fa-book"></i> Subjects
            </a>
            <a href="#testimonials" class="nav-link" style="font-size: 1.2rem; padding: 15px 0; border-bottom: 1px solid var(--gray-200);">
                <i class="fas fa-quote-left"></i> Testimonials
            </a>
            <a href="pricing.php" class="nav-link" style="font-size: 1.2rem; padding: 15px 0; border-bottom: 1px solid var(--gray-200);">
                <i class="fas fa-tag"></i> Pricing
            </a>
            <a href="about.php" class="nav-link" style="font-size: 1.2rem; padding: 15px 0; border-bottom: 1px solid var(--gray-200);">
                <i class="fas fa-info-circle"></i> About
            </a>
            
            <div style="margin-top: 40px; display: flex; flex-direction: column; gap: 15px;">
                <a href="login.php" class="btn-login" style="text-align: center; padding: 15px; font-size: 1.1rem;">
                    <i class="fas fa-sign-in-alt"></i> Login
                </a>
                <a href="register.php" class="btn-signup" style="text-align: center; padding: 15px; font-size: 1.1rem;">
                    <i class="fas fa-user-plus"></i> Sign Up Free
                </a>
            </div>
        </div>
    </div>

    <script>
        // Mobile Menu Toggle
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const mobileMenu = document.getElementById('mobileMenu');
        const closeMobileMenu = document.getElementById('closeMobileMenu');
        
        mobileMenuBtn.addEventListener('click', () => {
            mobileMenu.style.display = 'block';
            document.body.style.overflow = 'hidden';
        });
        
        closeMobileMenu.addEventListener('click', () => {
            mobileMenu.style.display = 'none';
            document.body.style.overflow = 'auto';
        });
        
        // Close mobile menu when clicking on links
        mobileMenu.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', () => {
                mobileMenu.style.display = 'none';
                document.body.style.overflow = 'auto';
            });
        });
        
        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                if (this.getAttribute('href') === '#') return;
                
                e.preventDefault();
                const targetId = this.getAttribute('href');
                if (targetId === '#') return;
                
                const targetElement = document.querySelector(targetId);
                if (targetElement) {
                    window.scrollTo({
                        top: targetElement.offsetTop - 80,
                        behavior: 'smooth'
                    });
                }
            });
        });
        
        // Animate elements on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };
        
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('animate-fade-in-up');
                }
            });
        }, observerOptions);
        
        // Observe all elements that should animate
        document.querySelectorAll('.feature-card, .subject-card, .testimonial-card').forEach(el => {
            observer.observe(el);
        });
        
        // Update preview timer
        function updatePreviewTimer() {
            const timerElement = document.querySelector('.preview-timer');
            if (!timerElement) return;
            
            let seconds = 45 * 60; // 45 minutes in seconds
            const timerInterval = setInterval(() => {
                if (seconds <= 0) {
                    clearInterval(timerInterval);
                    return;
                }
                
                seconds--;
                const minutes = Math.floor(seconds / 60);
                const secs = seconds % 60;
                timerElement.textContent = 
                    `${minutes.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
                    
                // Change color when less than 5 minutes
                if (seconds < 300) {
                    timerElement.style.color = '#ef4444';
                }
            }, 1000);
        }
        
        // Initialize preview timer
        updatePreviewTimer();
        
        // Sample question navigation
        const navDots = document.querySelectorAll('.nav-dot');
        navDots.forEach((dot, index) => {
            dot.addEventListener('click', () => {
                navDots.forEach(d => d.classList.remove('active'));
                dot.classList.add('active');
                
                // Update question preview (in a real implementation, this would fetch new question)
                const questionElement = document.querySelector('.preview-question');
                const questions = [
                    "What is the derivative of sin(x)?",
                    "A current of 2A flows through a 10Ω resistor. What is the power dissipated?",
                    "Which of these is a strong acid?",
                    "What is the chemical formula for water?",
                    "Solve for x: 2x + 5 = 15"
                ];
                
                if (questionElement && questions[index]) {
                    questionElement.textContent = questions[index];
                }
            });
        });
        
        // Sample option selection
        const options = document.querySelectorAll('.preview-option');
        options.forEach(option => {
            option.addEventListener('click', () => {
                options.forEach(opt => {
                    opt.style.borderColor = '#e5e7eb';
                    opt.style.background = 'white';
                    opt.querySelector('.option-letter').style.background = '#e5e7eb';
                    opt.querySelector('.option-letter').style.color = '#374151';
                });
                
                option.style.borderColor = '#10b981';
                option.style.background = '#f0fdf4';
                option.querySelector('.option-letter').style.background = '#10b981';
                option.querySelector('.option-letter').style.color = 'white';
            });
        });
        
        // Initialize
        document.addEventListener('DOMContentLoaded', () => {
            console.log('YAAF Prep - Official Exam Practice Platform');
        });
    </script>
</body>
</html>