<?php
// includes/database.php
require_once 'config.php';

class Database {
    // ... (previous database class code)
    private static $instance = null;
    private $connection;
    
    private function __construct() {
        // Private constructor to prevent direct instantiation
        $this->connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    }
    
    // Make sure this method exists!
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
    public function initDatabase() {
        $conn = $this->connection;
        
        // Users table (students)
        $conn->query("CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) UNIQUE NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            full_name VARCHAR(100),
            student_id VARCHAR(20),
            level ENUM('O-Level', 'A-Level') DEFAULT 'A-Level',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            last_login TIMESTAMP NULL
        )");
        
        // Admin users
        $conn->query("CREATE TABLE IF NOT EXISTS admins (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) UNIQUE NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            full_name VARCHAR(100),
            role ENUM('super', 'content', 'moderator') DEFAULT 'content',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        
        // Subjects with sections
        $conn->query("CREATE TABLE IF NOT EXISTS subjects (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            code VARCHAR(20) UNIQUE NOT NULL,
            level ENUM('O-Level', 'A-Level') NOT NULL,
            description TEXT,
            color_code VARCHAR(7) DEFAULT '#1e40af',
            icon VARCHAR(50) DEFAULT 'book',
            is_active BOOLEAN DEFAULT TRUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            created_by INT,
            FOREIGN KEY (created_by) REFERENCES admins(id)
        )");
        
        // Subject sections/chapters
        $conn->query("CREATE TABLE IF NOT EXISTS subject_sections (
            id INT AUTO_INCREMENT PRIMARY KEY,
            subject_id INT NOT NULL,
            section_name VARCHAR(100) NOT NULL,
            section_code VARCHAR(50),
            description TEXT,
            display_order INT DEFAULT 0,
            is_active BOOLEAN DEFAULT TRUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
        )");
        
        // Questions table
        $conn->query("CREATE TABLE IF NOT EXISTS questions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            subject_id INT NOT NULL,
            section_id INT,
            question_text TEXT NOT NULL,
            question_image VARCHAR(255),
            option_a TEXT NOT NULL,
            option_b TEXT NOT NULL,
            option_c TEXT NOT NULL,
            option_d TEXT NOT NULL,
            correct_answer ENUM('A', 'B', 'C', 'D') NOT NULL,
            explanation TEXT,
            ai_explanation_generated BOOLEAN DEFAULT FALSE,
            difficulty ENUM('Easy', 'Medium', 'Hard') DEFAULT 'Medium',
            marks INT DEFAULT 1,
            year INT,
            source VARCHAR(100),
            is_active BOOLEAN DEFAULT TRUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            created_by INT,
            FOREIGN KEY (subject_id) REFERENCES subjects(id),
            FOREIGN KEY (section_id) REFERENCES subject_sections(id),
            FOREIGN KEY (created_by) REFERENCES admins(id)
        )");
        
        // Test sessions
        $conn->query("CREATE TABLE IF NOT EXISTS test_sessions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT,
            session_code VARCHAR(32) UNIQUE NOT NULL,
            subject_id INT NOT NULL,
            section_id INT,
            num_questions INT NOT NULL,
            time_limit INT,
            start_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            end_time TIMESTAMP NULL,
            answers JSON,
            score INT DEFAULT 0,
            percentage DECIMAL(5,2) DEFAULT 0,
            completed BOOLEAN DEFAULT FALSE,
            FOREIGN KEY (user_id) REFERENCES users(id),
            FOREIGN KEY (subject_id) REFERENCES subjects(id)
        )");
        
        // Question responses
        $conn->query("CREATE TABLE IF NOT EXISTS question_responses (
            id INT AUTO_INCREMENT PRIMARY KEY,
            session_id INT NOT NULL,
            question_id INT NOT NULL,
            user_answer ENUM('A', 'B', 'C', 'D', 'SKIP'),
            is_correct BOOLEAN,
            time_spent INT DEFAULT 0,
            flagged BOOLEAN DEFAULT FALSE,
            answered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (session_id) REFERENCES test_sessions(id) ON DELETE CASCADE,
            FOREIGN KEY (question_id) REFERENCES questions(id)
        )");
        
        // Insert default admin if not exists
        $this->createDefaultAdmin();
    }
    
    private function createDefaultAdmin() {
        $conn = $this->connection;
        $check = $conn->query("SELECT id FROM admins WHERE username = 'admin'");
        
        if ($check->num_rows === 0) {
            $password_hash = password_hash('admin123', PASSWORD_DEFAULT);
            $conn->query("INSERT INTO admins (username, password_hash, full_name, role) 
                         VALUES ('admin', '$password_hash', 'System Administrator', 'super')");
        }
        
        // Insert sample subjects if none exist
        $checkSubjects = $conn->query("SELECT id FROM subjects LIMIT 1");
        if ($checkSubjects->num_rows === 0) {
            $sampleSubjects = [
                ['Mathematics', 'MATH-AL', 'A-Level', '#1e40af'],
                ['Physics', 'PHYS-AL', 'A-Level', '#059669'],
                ['Chemistry', 'CHEM-AL', 'A-Level', '#7c3aed'],
                ['Biology', 'BIO-AL', 'A-Level', '#dc2626'],
                ['Mathematics', 'MATH-OL', 'O-Level', '#1e40af'],
                ['Physics', 'PHYS-OL', 'O-Level', '#059669'],
                ['Chemistry', 'CHEM-OL', 'O-Level', '#7c3aed'],
            ];
            
            foreach ($sampleSubjects as $subject) {
                $conn->query("INSERT INTO subjects (name, code, level, color_code) 
                             VALUES ('$subject[0]', '$subject[1]', '$subject[2]', '$subject[3]')");
            }
        }
    }
}

// Initialize database
$db = Database::getInstance();
$db->initDatabase();
?>