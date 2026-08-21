<?php
// past-papers.php
session_start();

// Include necessary files
require_once 'config.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';

$pageTitle = "Past Papers - YAAF-Prep";
$pageDescription = "Access past exam papers and practice tests";

// Include header
require_once 'includes/header.php';

// Get database connection
$db = Database::getInstance();
$conn = $db->getConnection();

// Fetch past papers
$past_papers = [];
$sql = "SELECT pp.*, s.name as subject_name 
        FROM past_papers pp 
        JOIN subjects s ON pp.subject_id = s.id 
        WHERE pp.status = 'active' 
        ORDER BY pp.year DESC, pp.paper_name";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $past_papers[] = $row;
    }
}

// Group papers by year
$papers_by_year = [];
foreach ($past_papers as $paper) {
    $year = $paper['year'];
    if (!isset($papers_by_year[$year])) {
        $papers_by_year[$year] = [];
    }
    $papers_by_year[$year][] = $paper;
}

// Get distinct years
$years = array_keys($papers_by_year);
rsort($years); // Sort years in descending order
?>

<div class="container py-5">
    <!-- Page Header -->
    <div class="row mb-5">
        <div class="col-lg-8 mx-auto text-center">
            <h1 class="display-5 fw-bold text-primary mb-3">
                <i class="fas fa-archive me-2"></i>Past Papers Archive
            </h1>
            <p class="lead mb-4">
                Access a comprehensive collection of past exam papers to prepare effectively. 
                Practice with real questions from previous years.
            </p>
            
            <!-- Search Box -->
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="input-group mb-3 shadow-sm">
                        <input type="text" class="form-control form-control-lg" 
                               placeholder="Search past papers by subject, year, or paper name..." 
                               id="searchPapers">
                        <button class="btn btn-primary btn-lg" type="button" id="searchBtn">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h5 class="card-title mb-3"><i class="fas fa-filter me-2"></i>Filter Papers</h5>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="filterYear" class="form-label">Year</label>
                            <select class="form-select" id="filterYear">
                                <option value="">All Years</option>
                                <?php foreach ($years as $year): ?>
                                <option value="<?php echo $year; ?>"><?php echo $year; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="filterSubject" class="form-label">Subject</label>
                            <select class="form-select" id="filterSubject">
                                <option value="">All Subjects</option>
                                <?php
                                $subjects = [];
                                $subject_sql = "SELECT DISTINCT s.id, s.name FROM subjects s 
                                               JOIN past_papers pp ON s.id = pp.subject_id 
                                               WHERE pp.status = 'active' ORDER BY s.name";
                                $subject_result = $conn->query($subject_sql);
                                if ($subject_result && $subject_result->num_rows > 0) {
                                    while ($subject = $subject_result->fetch_assoc()) {
                                        echo '<option value="' . $subject['id'] . '">' . htmlspecialchars($subject['name']) . '</option>';
                                    }
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="filterType" class="form-label">Paper Type</label>
                            <select class="form-select" id="filterType">
                                <option value="">All Types</option>
                                <option value="main">Main Paper</option>
                                <option value="supplementary">Supplementary</option>
                                <option value="preliminary">Preliminary</option>
                                <option value="mock">Mock Test</option>
                            </select>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between">
                        <button class="btn btn-outline-secondary" id="resetFilters">
                            <i class="fas fa-redo me-2"></i>Reset Filters
                        </button>
                        <button class="btn btn-primary" id="applyFilters">
                            <i class="fas fa-check me-2"></i>Apply Filters
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics -->
    <div class="row mb-5">
        <div class="col-md-3 mb-3">
            <div class="card bg-primary text-white shadow">
                <div class="card-body text-center">
                    <h2 class="display-4 fw-bold"><?php echo count($past_papers); ?></h2>
                    <p class="mb-0">Total Papers</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card bg-success text-white shadow">
                <div class="card-body text-center">
                    <h2 class="display-4 fw-bold"><?php echo count($years); ?></h2>
                    <p class="mb-0">Years Covered</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card bg-info text-white shadow">
                <div class="card-body text-center">
                    <h2 class="display-4 fw-bold">
                        <?php
                        $subjects_count = $conn->query("SELECT COUNT(DISTINCT subject_id) as count FROM past_papers WHERE status='active'")->fetch_assoc()['count'];
                        echo $subjects_count;
                        ?>
                    </h2>
                    <p class="mb-0">Subjects</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card bg-warning text-white shadow">
                <div class="card-body text-center">
                    <h2 class="display-4 fw-bold">
                        <?php
                        $questions_count = $conn->query("SELECT SUM(question_count) as total FROM past_papers WHERE status='active'")->fetch_assoc()['total'];
                        echo $questions_count ?: '0';
                        ?>
                    </h2>
                    <p class="mb-0">Questions</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Papers by Year -->
    <div id="papersContainer">
        <?php if (empty($past_papers)): ?>
            <div class="text-center py-5">
                <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                <h3>No Past Papers Available</h3>
                <p class="text-muted">Check back later or contact administrator for available papers.</p>
            </div>
        <?php else: ?>
            <?php foreach ($papers_by_year as $year => $papers): ?>
            <div class="year-section mb-5" data-year="<?php echo $year; ?>">
                <div class="d-flex align-items-center mb-4">
                    <h2 class="text-primary me-3">
                        <i class="fas fa-calendar-alt me-2"></i><?php echo $year; ?>
                    </h2>
                    <span class="badge bg-secondary fs-6"><?php echo count($papers); ?> papers</span>
                </div>
                
                <div class="row">
                    <?php foreach ($papers as $paper): ?>
                    <div class="col-md-6 col-lg-4 mb-4 paper-card" 
                         data-subject="<?php echo $paper['subject_id']; ?>"
                         data-type="<?php echo $paper['paper_type']; ?>">
                        <div class="card h-100 shadow-sm border-0">
                            <div class="card-header bg-light">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="badge bg-<?php echo getPaperTypeColor($paper['paper_type']); ?>">
                                        <?php echo ucfirst($paper['paper_type']); ?>
                                    </span>
                                    <small class="text-muted">
                                        <i class="fas fa-clock me-1"></i>
                                        <?php echo $paper['duration']; ?> min
                                    </small>
                                </div>
                            </div>
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($paper['paper_name']); ?></h5>
                                <p class="card-text text-muted small">
                                    <i class="fas fa-book me-1"></i>
                                    <?php echo htmlspecialchars($paper['subject_name']); ?>
                                </p>
                                <div class="mb-3">
                                    <span class="badge bg-info">
                                        <i class="fas fa-question-circle me-1"></i>
                                        <?php echo $paper['question_count']; ?> Questions
                                    </span>
                                    <span class="badge bg-secondary ms-2">
                                        <i class="fas fa-file-alt me-1"></i>
                                        <?php echo $paper['marks']; ?> Marks
                                    </span>
                                </div>
                                <p class="card-text small">
                                    <?php echo htmlspecialchars(substr($paper['description'], 0, 100)); ?>...
                                </p>
                            </div>
                            <div class="card-footer bg-white border-0 pt-0">
                                <div class="d-grid gap-2">
                                    <a href="test-interface.php?paper_id=<?php echo $paper['id']; ?>" 
                                       class="btn btn-primary btn-sm">
                                        <i class="fas fa-play-circle me-2"></i>Take Test
                                    </a>
                                    <div class="d-flex justify-content-between">
                                        <a href="#" class="btn btn-outline-secondary btn-sm">
                                            <i class="fas fa-download me-1"></i>Download
                                        </a>
                                        <a href="#" class="btn btn-outline-info btn-sm" 
                                           data-bs-toggle="modal" 
                                           data-bs-target="#previewModal<?php echo $paper['id']; ?>">
                                            <i class="fas fa-eye me-1"></i>Preview
                                        </a>
                                        <a href="#" class="btn btn-outline-success btn-sm">
                                            <i class="fas fa-chart-line me-1"></i>Results
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Preview Modal -->
                        <div class="modal fade" id="previewModal<?php echo $paper['id']; ?>" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Preview: <?php echo htmlspecialchars($paper['paper_name']); ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <p><strong>Subject:</strong> <?php echo htmlspecialchars($paper['subject_name']); ?></p>
                                                <p><strong>Year:</strong> <?php echo $paper['year']; ?></p>
                                                <p><strong>Type:</strong> <?php echo ucfirst($paper['paper_type']); ?></p>
                                            </div>
                                            <div class="col-md-6">
                                                <p><strong>Duration:</strong> <?php echo $paper['duration']; ?> minutes</p>
                                                <p><strong>Questions:</strong> <?php echo $paper['question_count']; ?></p>
                                                <p><strong>Total Marks:</strong> <?php echo $paper['marks']; ?></p>
                                            </div>
                                        </div>
                                        <hr>
                                        <p><?php echo htmlspecialchars($paper['description']); ?></p>
                                        <div class="alert alert-info">
                                            <i class="fas fa-info-circle me-2"></i>
                                            This is a preview. Start the test to attempt all questions.
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                        <a href="test-interface.php?paper_id=<?php echo $paper['id']; ?>" 
                                           class="btn btn-primary">Start Test</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Popular Papers -->
    <div class="row mt-5">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-header bg-info text-white">
                    <h4 class="mb-0"><i class="fas fa-fire me-2"></i>Most Popular Papers</h4>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Paper</th>
                                    <th>Subject</th>
                                    <th>Year</th>
                                    <th>Attempts</th>
                                    <th>Avg. Score</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $popular_sql = "SELECT pp.*, s.name as subject_name, 
                                               COUNT(t.id) as attempts,
                                               AVG(t.score) as avg_score
                                               FROM past_papers pp
                                               JOIN subjects s ON pp.subject_id = s.id
                                               LEFT JOIN test_results t ON pp.id = t.paper_id
                                               WHERE pp.status = 'active'
                                               GROUP BY pp.id
                                               ORDER BY attempts DESC
                                               LIMIT 5";
                                $popular_result = $conn->query($popular_sql);
                                if ($popular_result && $popular_result->num_rows > 0):
                                    while ($popular = $popular_result->fetch_assoc()):
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($popular['paper_name']); ?></td>
                                    <td><?php echo htmlspecialchars($popular['subject_name']); ?></td>
                                    <td><?php echo $popular['year']; ?></td>
                                    <td><?php echo $popular['attempts']; ?></td>
                                    <td><?php echo number_format($popular['avg_score'] ?? 0, 1); ?>%</td>
                                    <td>
                                        <a href="test-interface.php?paper_id=<?php echo $popular['id']; ?>" 
                                           class="btn btn-sm btn-primary">Take Test</a>
                                    </td>
                                </tr>
                                <?php endwhile; else: ?>
                                <tr>
                                    <td colspan="6" class="text-center">No popular papers data available.</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.year-section {
    padding: 20px;
    border-left: 4px solid #0d6efd;
    background-color: #f8f9fa;
    border-radius: 0 8px 8px 0;
}
.paper-card {
    transition: transform 0.3s, box-shadow 0.3s;
}
.paper-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important;
}
</style>

<script>
function getPaperTypeColor(type) {
    const colors = {
        'main': 'primary',
        'supplementary': 'success',
        'preliminary': 'warning',
        'mock': 'info'
    };
    return colors[type] || 'secondary';
}

// Filter functionality
document.getElementById('applyFilters').addEventListener('click', function() {
    const yearFilter = document.getElementById('filterYear').value;
    const subjectFilter = document.getElementById('filterSubject').value;
    const typeFilter = document.getElementById('filterType').value;
    
    document.querySelectorAll('.paper-card').forEach(card => {
        const cardYear = card.closest('.year-section').getAttribute('data-year');
        const cardSubject = card.getAttribute('data-subject');
        const cardType = card.getAttribute('data-type');
        
        let show = true;
        
        if (yearFilter && cardYear !== yearFilter) show = false;
        if (subjectFilter && cardSubject !== subjectFilter) show = false;
        if (typeFilter && cardType !== typeFilter) show = false;
        
        card.style.display = show ? 'block' : 'none';
        
        // Hide empty year sections
        const yearSection = card.closest('.year-section');
        const visibleCards = yearSection.querySelectorAll('.paper-card[style*="block"]').length;
        yearSection.style.display = visibleCards > 0 ? 'block' : 'none';
    });
});

// Reset filters
document.getElementById('resetFilters').addEventListener('click', function() {
    document.getElementById('filterYear').value = '';
    document.getElementById('filterSubject').value = '';
    document.getElementById('filterType').value = '';
    
    document.querySelectorAll('.paper-card').forEach(card => {
        card.style.display = 'block';
    });
    
    document.querySelectorAll('.year-section').forEach(section => {
        section.style.display = 'block';
    });
});

// Search functionality
document.getElementById('searchBtn').addEventListener('click', performSearch);
document.getElementById('searchPapers').addEventListener('keyup', function(e) {
    if (e.key === 'Enter') performSearch();
});

function performSearch() {
    const searchTerm = document.getElementById('searchPapers').value.toLowerCase();
    
    document.querySelectorAll('.paper-card').forEach(card => {
        const cardTitle = card.querySelector('.card-title').textContent.toLowerCase();
        const cardSubject = card.querySelector('.card-text.text-muted').textContent.toLowerCase();
        const cardDescription = card.querySelector('.card-text.small').textContent.toLowerCase();
        
        const matches = cardTitle.includes(searchTerm) || 
                       cardSubject.includes(searchTerm) || 
                       cardDescription.includes(searchTerm);
        
        card.style.display = matches ? 'block' : 'none';
        
        // Hide empty year sections
        const yearSection = card.closest('.year-section');
        const visibleCards = yearSection.querySelectorAll('.paper-card[style*="block"]').length;
        yearSection.style.display = visibleCards > 0 ? 'block' : 'none';
    });
}

// Initialize tooltips
document.addEventListener('DOMContentLoaded', function() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
</script>

<?php
// Helper function for paper type colors
function getPaperTypeColor($type) {
    $colors = [
        'main' => 'primary',
        'supplementary' => 'success',
        'preliminary' => 'warning',
        'mock' => 'info'
    ];
    return $colors[$type] ?? 'secondary';
}

require_once 'includes/footer.php';
?>