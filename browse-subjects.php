<?php
// browse-subjects.php
session_start();
require_once 'includes/database.php';

$db = Database::getInstance();
$conn = $db->getConnection();

// Get all active subjects with statistics
$subjects = $conn->query("
    SELECT s.*, 
           COUNT(DISTINCT q.id) as question_count,
           COUNT(DISTINCT ss.id) as section_count
    FROM subjects s
    LEFT JOIN questions q ON s.id = q.subject_id AND q.is_active = 1
    LEFT JOIN subject_sections ss ON s.id = ss.subject_id AND ss.is_active = 1
    WHERE s.is_active = 1
    GROUP BY s.id
    ORDER BY s.level, s.name
")->fetch_all(MYSQLI_ASSOC);

// Group by level
$o_level_subjects = array_filter($subjects, fn($s) => $s['level'] === 'O-Level');
$a_level_subjects = array_filter($subjects, fn($s) => $s['level'] === 'A-Level');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Subjects - YAAF Prep</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .subjects-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px 20px;
        }
        
        .level-section {
            margin-bottom: 50px;
        }
        
        .level-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 3px solid;
        }
        
        .level-a { color: #1e40af; border-color: #1e40af; }
        .level-o { color: #059669; border-color: #059669; }
        
        .level-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
        }
        
        .level-a .level-icon { background: #1e40af; color: white; }
        .level-o .level-icon { background: #059669; color: white; }
        
        .subject-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
        }
        
        .subject-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
            border-top: 4px solid;
        }
        
        .subject-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 24px rgba(0,0,0,0.15);
        }
        
        .subject-header {
            padding: 25px;
            color: white;
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .subject-icon {
            width: 70px;
            height: 70px;
            background: rgba(255,255,255,0.2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
        }
        
        .subject-content {
            padding: 25px;
        }
        
        .subject-stats {
            display: flex;
            gap: 20px;
            margin: 20px 0;
            color: #666;
        }
        
        .stat-item {
            text-align: center;
        }
        
        .stat-number {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .btn-outline {
            flex: 1;
            padding: 12px;
            border: 2px solid;
            border-radius: 6px;
            background: white;
            color: inherit;
            text-align: center;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-outline:hover {
            background: #f8fafc;
            transform: translateY(-2px);
        }
        
        .search-section {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            margin-bottom: 40px;
        }
        
        .search-box {
            display: flex;
            gap: 15px;
            max-width: 600px;
            margin: 0 auto;
        }
        
        .search-box input {
            flex: 1;
            padding: 15px 20px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 16px;
        }
        
        .filter-tags {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            flex-wrap: wrap;
            justify-content: center;
        }
        
        .filter-tag {
            padding: 8px 16px;
            background: #f3f4f6;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .filter-tag:hover {
            background: #e5e7eb;
        }
        
        .filter-tag.active {
            background: #1e40af;
            color: white;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 30px;
            color: #6b7280;
        }
        
        .empty-state i {
            font-size: 60px;
            margin-bottom: 20px;
            color: #d1d5db;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="subjects-container">
        <!-- Search Section -->
        <div class="search-section">
            <h2 style="text-align: center; margin-bottom: 20px;">Find Your Subject</h2>
            <p style="text-align: center; color: #6b7280; margin-bottom: 30px;">
                Browse subjects by level and start practicing
            </p>
            
            <div class="search-box">
                <input type="text" id="search-input" placeholder="Search subjects...">
                <button type="button" class="btn-primary" onclick="searchSubjects()">
                    <i class="fas fa-search"></i> Search
                </button>
            </div>
            
            <div class="filter-tags">
                <span class="filter-tag active" onclick="filterSubjects('all')">All</span>
                <span class="filter-tag" onclick="filterSubjects('o-level')">O-Level</span>
                <span class="filter-tag" onclick="filterSubjects('a-level')">A-Level</span>
                <span class="filter-tag" onclick="filterSubjects('most-questions')">Most Questions</span>
                <span class="filter-tag" onclick="filterSubjects('popular')">Popular</span>
            </div>
        </div>
        
        <!-- A-Level Subjects -->
        <div class="level-section">
            <div class="level-header level-a">
                <div class="level-icon">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <div>
                    <h1>A-Level Subjects</h1>
                    <p>Advanced level subjects for university preparation</p>
                </div>
            </div>
            
            <?php if (count($a_level_subjects) > 0): ?>
            <div class="subject-grid" id="a-level-grid">
                <?php foreach ($a_level_subjects as $subject): ?>
                <div class="subject-card" style="border-top-color: <?= $subject['color_code'] ?>;">
                    <div class="subject-header" style="background: <?= $subject['color_code'] ?>;">
                        <div class="subject-icon">
                            <i class="fas fa-<?= $subject['icon'] ?? 'book' ?>"></i>
                        </div>
                        <div>
                            <h2><?= htmlspecialchars($subject['name']) ?></h2>
                            <p>A-Level • Code: <?= $subject['code'] ?></p>
                        </div>
                    </div>
                    
                    <div class="subject-content">
                        <?php if ($subject['description']): ?>
                        <p style="color: #4b5563; line-height: 1.6;">
                            <?= htmlspecialchars($subject['description']) ?>
                        </p>
                        <?php endif; ?>
                        
                        <div class="subject-stats">
                            <div class="stat-item">
                                <div class="stat-number" style="color: <?= $subject['color_code'] ?>;">
                                    <?= $subject['question_count'] ?>
                                </div>
                                <div>Questions</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-number" style="color: <?= $subject['color_code'] ?>;">
                                    <?= $subject['section_count'] ?>
                                </div>
                                <div>Sections</div>
                            </div>
                        </div>
                        
                        <div class="action-buttons">
                            <a href="setup-test.php?subject=<?= $subject['id'] ?>" 
                               class="btn-outline" style="border-color: <?= $subject['color_code'] ?>; color: <?= $subject['color_code'] ?>;">
                                <i class="fas fa-play-circle"></i> Start Test
                            </a>
                            <a href="subject-details.php?id=<?= $subject['id'] ?>" 
                               class="btn-outline" style="border-color: #6b7280; color: #6b7280;">
                                <i class="fas fa-info-circle"></i> Details
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-book-open"></i>
                <h3>No A-Level subjects available</h3>
                <p>Check back soon for A-Level content</p>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- O-Level Subjects -->
        <div class="level-section">
            <div class="level-header level-o">
                <div class="level-icon">
                    <i class="fas fa-school"></i>
                </div>
                <div>
                    <h1>O-Level Subjects</h1>
                    <p>Ordinary level subjects for secondary education</p>
                </div>
            </div>
            
            <?php if (count($o_level_subjects) > 0): ?>
            <div class="subject-grid" id="o-level-grid">
                <?php foreach ($o_level_subjects as $subject): ?>
                <div class="subject-card" style="border-top-color: <?= $subject['color_code'] ?>;">
                    <div class="subject-header" style="background: <?= $subject['color_code'] ?>;">
                        <div class="subject-icon">
                            <i class="fas fa-<?= $subject['icon'] ?? 'book' ?>"></i>
                        </div>
                        <div>
                            <h2><?= htmlspecialchars($subject['name']) ?></h2>
                            <p>O-Level • Code: <?= $subject['code'] ?></p>
                        </div>
                    </div>
                    
                    <div class="subject-content">
                        <?php if ($subject['description']): ?>
                        <p style="color: #4b5563; line-height: 1.6;">
                            <?= htmlspecialchars($subject['description']) ?>
                        </p>
                        <?php endif; ?>
                        
                        <div class="subject-stats">
                            <div class="stat-item">
                                <div class="stat-number" style="color: <?= $subject['color_code'] ?>;">
                                    <?= $subject['question_count'] ?>
                                </div>
                                <div>Questions</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-number" style="color: <?= $subject['color_code'] ?>;">
                                    <?= $subject['section_count'] ?>
                                </div>
                                <div>Sections</div>
                            </div>
                        </div>
                        
                        <div class="action-buttons">
                            <a href="setup-test.php?subject=<?= $subject['id'] ?>" 
                               class="btn-outline" style="border-color: <?= $subject['color_code'] ?>; color: <?= $subject['color_code'] ?>;">
                                <i class="fas fa-play-circle"></i> Start Test
                            </a>
                            <a href="subject-details.php?id=<?= $subject['id'] ?>" 
                               class="btn-outline" style="border-color: #6b7280; color: #6b7280;">
                                <i class="fas fa-info-circle"></i> Details
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-book"></i>
                <h3>No O-Level subjects available</h3>
                <p>Check back soon for O-Level content</p>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Featured Topics -->
        <div class="level-section">
            <div class="level-header" style="color: #7c3aed; border-color: #7c3aed;">
                <div class="level-icon" style="background: #7c3aed;">
                    <i class="fas fa-star"></i>
                </div>
                <div>
                    <h1>Featured Topics</h1>
                    <p>Popular topics across all subjects</p>
                </div>
            </div>
            
            <?php
            $featured_topics = $conn->query("
                SELECT ss.*, s.name as subject_name, s.color_code
                FROM subject_sections ss
                JOIN subjects s ON ss.subject_id = s.id
                WHERE ss.is_active = 1
                ORDER BY RAND()
                LIMIT 6
            ")->fetch_all(MYSQLI_ASSOC);
            ?>
            
            <?php if (count($featured_topics) > 0): ?>
            <div class="subject-grid">
                <?php foreach ($featured_topics as $topic): ?>
                <div class="subject-card" style="border-top-color: <?= $topic['color_code'] ?>;">
                    <div class="subject-content">
                        <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 15px;">
                            <div style="width: 50px; height: 50px; background: <?= $topic['color_code'] ?>20; 
                                 border-radius: 10px; display: flex; align-items: center; justify-content: center; 
                                 color: <?= $topic['color_code'] ?>; font-size: 20px;">
                                <i class="fas fa-folder"></i>
                            </div>
                            <div>
                                <h3><?= htmlspecialchars($topic['section_name']) ?></h3>
                                <p style="color: #6b7280; font-size: 14px;">
                                    <?= htmlspecialchars($topic['subject_name']) ?>
                                </p>
                            </div>
                        </div>
                        
                        <?php if ($topic['description']): ?>
                        <p style="color: #4b5563; font-size: 14px; line-height: 1.5;">
                            <?= substr(htmlspecialchars($topic['description']), 0, 100) ?>...
                        </p>
                        <?php endif; ?>
                        
                        <div style="margin-top: 20px;">
                            <a href="setup-test.php?section=<?= $topic['id'] ?>" 
                               class="btn-small" style="background: <?= $topic['color_code'] ?>; color: white;">
                                Practice Topic
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        function searchSubjects() {
            const searchTerm = document.getElementById('search-input').value.toLowerCase();
            const subjectCards = document.querySelectorAll('.subject-card');
            
            subjectCards.forEach(card => {
                const subjectName = card.querySelector('h2').textContent.toLowerCase();
                const subjectDesc = card.querySelector('p').textContent.toLowerCase();
                
                if (subjectName.includes(searchTerm) || subjectDesc.includes(searchTerm)) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        }
        
        function filterSubjects(filter) {
            // Update active tag
            document.querySelectorAll('.filter-tag').forEach(tag => {
                tag.classList.remove('active');
            });
            event.target.classList.add('active');
            
            // Apply filter
            const subjectCards = document.querySelectorAll('.subject-card');
            
            switch(filter) {
                case 'all':
                    subjectCards.forEach(card => card.style.display = 'block');
                    break;
                    
                case 'o-level':
                    subjectCards.forEach(card => {
                        const isOLevel = card.querySelector('.subject-header p').textContent.includes('O-Level');
                        card.style.display = isOLevel ? 'block' : 'none';
                    });
                    break;
                    
                case 'a-level':
                    subjectCards.forEach(card => {
                        const isALevel = card.querySelector('.subject-header p').textContent.includes('A-Level');
                        card.style.display = isALevel ? 'block' : 'none';
                    });
                    break;
                    
                case 'most-questions':
                    // This would require server-side sorting
                    // For now, just show all
                    subjectCards.forEach(card => card.style.display = 'block');
                    break;
            }
        }
        
        // Search on enter key
        document.getElementById('search-input').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                searchSubjects();
            }
        });
    </script>
</body>
</html>