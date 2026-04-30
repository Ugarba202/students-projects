-- =============================================
-- Student Project Repository System
-- IAIICT, Ahmadu Bello University, Zaria
-- Complete Database Schema (13 Tables)
-- =============================================
-- Instructions:
-- 1. Open phpMyAdmin (http://localhost/phpmyadmin)
-- 2. Click "Import" tab
-- 3. Select this file and click "Go"
-- 4. Then visit: http://localhost/project-repository/setup.php
-- =============================================

DROP DATABASE IF EXISTS project_repo;
CREATE DATABASE project_repo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE project_repo;

-- ============================================
-- 1. DEPARTMENTS TABLE
-- ============================================
CREATE TABLE departments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    code VARCHAR(10) UNIQUE NOT NULL,
    description TEXT NULL,
    hod_user_id INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 2. USERS TABLE
-- ============================================
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    matric_number VARCHAR(20) UNIQUE NULL,
    phone VARCHAR(20) NULL,
    bio TEXT NULL,
    avatar VARCHAR(255) NULL,
    role ENUM('student','supervisor','hod','admin','librarian') DEFAULT 'student',
    department_id INT UNSIGNED NULL,
    level ENUM('100','200','300','400','500','PG') NULL,
    status ENUM('active','inactive','suspended','graduated') DEFAULT 'active',
    last_login_at TIMESTAMP NULL,
    last_login_ip VARCHAR(45) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL,
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_department (department_id),
    INDEX idx_matric (matric_number),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add HOD FK after users table exists
ALTER TABLE departments ADD FOREIGN KEY (hod_user_id) REFERENCES users(id) ON DELETE SET NULL;

-- ============================================
-- 3. ACADEMIC SESSIONS TABLE
-- ============================================
CREATE TABLE academic_sessions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(20) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    is_active TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 4. PROJECTS TABLE
-- ============================================
CREATE TABLE projects (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(500) NOT NULL,
    slug VARCHAR(600) UNIQUE NOT NULL,
    abstract TEXT NOT NULL,
    keywords VARCHAR(500) NULL,
    department_id INT UNSIGNED NOT NULL,
    academic_session_id INT UNSIGNED NULL,
    student_id INT UNSIGNED NOT NULL,
    supervisor_id INT UNSIGNED NULL,
    author VARCHAR(200) NOT NULL,
    project_type ENUM('undergraduate','masters','phd','diploma') DEFAULT 'undergraduate',
    file_path VARCHAR(500) NOT NULL,
    file_size INT UNSIGNED DEFAULT 0,
    status ENUM('draft','pending','under_review','approved','rejected','archived') DEFAULT 'pending',
    similarity_score FLOAT DEFAULT 0,
    similarity_status ENUM('safe','warning','high_risk','reviewed') DEFAULT 'safe',
    featured TINYINT(1) DEFAULT 0,
    view_count INT UNSIGNED DEFAULT 0,
    download_count INT UNSIGNED DEFAULT 0,
    approval_notes TEXT NULL,
    approved_by INT UNSIGNED NULL,
    approved_at TIMESTAMP NULL,
    submitted_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE RESTRICT,
    FOREIGN KEY (academic_session_id) REFERENCES academic_sessions(id) ON DELETE SET NULL,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (supervisor_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
    FULLTEXT INDEX ft_search (title, abstract, keywords),
    INDEX idx_status (status),
    INDEX idx_department (department_id),
    INDEX idx_student (student_id),
    INDEX idx_supervisor (supervisor_id),
    INDEX idx_similarity (similarity_score),
    INDEX idx_featured (featured)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 5. SIMILARITY CHECKS TABLE
-- ============================================
CREATE TABLE similarity_checks (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    project_id INT UNSIGNED NOT NULL,
    compared_project_id INT UNSIGNED NOT NULL,
    title_similarity FLOAT DEFAULT 0,
    abstract_similarity FLOAT DEFAULT 0,
    keyword_similarity FLOAT DEFAULT 0,
    overall_score FLOAT DEFAULT 0,
    status ENUM('pending','reviewed','ignored','confirmed') DEFAULT 'pending',
    reviewed_by INT UNSIGNED NULL,
    reviewed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (compared_project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_project (project_id),
    INDEX idx_score (overall_score)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 6. DOWNLOADS TABLE
-- ============================================
CREATE TABLE downloads (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    project_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    ip_address VARCHAR(45) NULL,
    downloaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_project (project_id),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 7. REVIEWS TABLE
-- ============================================
CREATE TABLE reviews (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    project_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    comment TEXT NULL,
    is_approved TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_review (project_id, user_id),
    INDEX idx_project (project_id),
    INDEX idx_rating (rating)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 8. NOTIFICATIONS TABLE
-- ============================================
CREATE TABLE notifications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    type VARCHAR(50) DEFAULT 'general',
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    link VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_read (is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 9. ACTIVITY LOGS TABLE
-- ============================================
CREATE TABLE activity_log (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(50) NULL,
    entity_id INT UNSIGNED NULL,
    description TEXT NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_action (action),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 10. SETTINGS TABLE
-- ============================================
CREATE TABLE settings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    key_name VARCHAR(100) UNIQUE NOT NULL,
    value TEXT NULL,
    type ENUM('string','integer','boolean','json','text') DEFAULT 'string',
    description VARCHAR(255) NULL,
    updated_by INT UNSIGNED NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_key (key_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 11. BOOKMARKS TABLE
-- ============================================
CREATE TABLE bookmarks (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    project_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    UNIQUE KEY unique_bookmark (user_id, project_id),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 12. PASSWORD RESETS TABLE
-- ============================================
CREATE TABLE password_resets (
    email VARCHAR(255) NOT NULL PRIMARY KEY,
    token VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_token (token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 13. SUPERVISOR ASSIGNMENTS TABLE
-- ============================================
CREATE TABLE supervisor_assignments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    supervisor_id INT UNSIGNED NOT NULL,
    student_id INT UNSIGNED NOT NULL,
    academic_session_id INT UNSIGNED NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (supervisor_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (academic_session_id) REFERENCES academic_sessions(id) ON DELETE SET NULL,
    UNIQUE KEY unique_assignment (supervisor_id, student_id, academic_session_id),
    INDEX idx_supervisor (supervisor_id),
    INDEX idx_student (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- SEED: IAIICT DEPARTMENTS
-- ============================================
INSERT INTO departments (name, code, description) VALUES
('Computer Science', 'CS', 'Department of Computer Science'),
('Software Engineering', 'SE', 'Department of Software Engineering'),
('Information Technology', 'IT', 'Department of Information Technology'),
('Cyber Security', 'CYB', 'Department of Cyber Security'),
('Data Science', 'DS', 'Department of Data Science and Analytics'),
('Information Systems', 'IS', 'Department of Information Systems'),
('Library and Information Science', 'LIS', 'Department of Library and Information Science');

-- ============================================
-- SEED: ACADEMIC SESSIONS
-- ============================================
INSERT INTO academic_sessions (name, start_date, end_date, is_active) VALUES
('2022/2023', '2022-10-01', '2023-09-30', 0),
('2023/2024', '2023-10-01', '2024-09-30', 0),
('2024/2025', '2024-10-01', '2025-09-30', 1);

-- ============================================
-- SEED: DEFAULT SETTINGS
-- ============================================
INSERT INTO settings (key_name, value, type, description) VALUES
('institution_name', 'Iya Abubakar Institute of ICT, ABU Zaria', 'string', 'Full institution name'),
('institution_short_name', 'IAIICT', 'string', 'Short name'),
('institution_email', 'info@iaiict.abu.edu.ng', 'string', 'Contact email'),
('max_upload_size_mb', '10', 'integer', 'Maximum PDF upload size in MB'),
('allowed_file_types', 'pdf', 'string', 'Allowed file extensions'),
('similarity_warning_threshold', '30', 'integer', 'Similarity % to trigger warning'),
('similarity_rejection_threshold', '60', 'integer', 'Similarity % to auto-flag'),
('similarity_autoflag_threshold', '80', 'integer', 'Similarity % to auto-flag high risk'),
('similarity_weight_title', '40', 'integer', 'Title weight in similarity calculation'),
('similarity_weight_abstract', '30', 'integer', 'Abstract weight'),
('similarity_weight_keywords', '20', 'integer', 'Keywords weight'),
('similarity_weight_content', '10', 'integer', 'Content weight'),
('maintenance_mode', 'false', 'boolean', 'System maintenance status'),
('enable_registration', 'true', 'boolean', 'Allow new user registration'),
('items_per_page', '20', 'integer', 'Pagination default');

-- ============================================
-- Admin account created via setup.php
-- Visit: http://localhost/project-repository/setup.php
-- ============================================
