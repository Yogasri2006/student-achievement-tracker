-- ================================================================
-- Student Achievement Tracker v2 — Database Setup
-- Import this file in phpMyAdmin under the student_tracker_v2 DB
-- ================================================================

CREATE DATABASE IF NOT EXISTS student_tracker_v2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE student_tracker_v2;

-- ----------------------------------------------------------------
-- USERS TABLE
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(120)  NOT NULL,
    email       VARCHAR(150)  UNIQUE NOT NULL,
    password    VARCHAR(255)  NOT NULL,   -- bcrypt hashed
    role        ENUM('admin','student','faculty','recruiter') NOT NULL DEFAULT 'student',
    department  VARCHAR(100)  DEFAULT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ----------------------------------------------------------------
-- ACHIEVEMENTS TABLE
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS achievements (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    student_id  INT           NOT NULL,
    title       VARCHAR(200)  NOT NULL,
    description TEXT          DEFAULT NULL,
    type        ENUM('Project','Internship','Hackathon','Certification','Research','Other') NOT NULL DEFAULT 'Project',
    date        DATE          NOT NULL,
    proof_file  VARCHAR(300)  DEFAULT NULL,  -- stored filename in /uploads/
    status      ENUM('Pending','Approved','Rejected') DEFAULT 'Pending',
    remarks     VARCHAR(400)  DEFAULT NULL,
    verified_by INT           DEFAULT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id)  REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL
);

-- ----------------------------------------------------------------
-- DUMMY DATA — Passwords are all: Password@123
-- Hash generated with PHP password_hash('Password@123', PASSWORD_BCRYPT)
-- ----------------------------------------------------------------

INSERT INTO users (name, email, password, role, department) VALUES
-- Admin
('System Admin',     'admin@college.edu',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin',     'Administration'),
-- Faculty
('Dr. Meena Iyer',   'meena@college.edu',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'faculty',   'Computer Science'),
('Prof. Raj Nair',   'raj@college.edu',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'faculty',   'Information Technology'),
-- Students
('Arjun Kumar',      'arjun@student.edu',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student',   'Computer Science'),
('Priya Sharma',     'priya@student.edu',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student',   'Computer Science'),
('Rahul Verma',      'rahul@student.edu',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student',   'Information Technology'),
('Sneha Patel',      'sneha@student.edu',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student',   'Electronics'),
-- Recruiter
('TechCorp HR',      'hr@techcorp.com',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'recruiter', NULL);

-- ----------------------------------------------------------------
-- SAMPLE ACHIEVEMENTS (student IDs: Arjun=4, Priya=5, Rahul=6, Sneha=7)
-- ----------------------------------------------------------------
INSERT INTO achievements (student_id, title, description, type, date, proof_file, status, remarks, verified_by) VALUES
(4, 'E-Commerce Platform',      'Full-stack React + Node.js shopping site with payment gateway',     'Project',       '2024-01-15', NULL, 'Approved',  'Excellent work!',      2),
(4, 'Google Summer of Code',    'Contributed to open-source ML library; 3 PRs merged',               'Internship',    '2024-03-01', NULL, 'Approved',  'Verified',             2),
(4, 'Smart India Hackathon',    'National-level finalist; built IoT smart campus solution',           'Hackathon',     '2024-02-10', NULL, 'Approved',  'Impressive project',   2),
(4, 'AWS Cloud Practitioner',   'Amazon Web Services foundational certification',                     'Certification', '2024-04-01', NULL, 'Pending',   NULL,                   NULL),
(5, 'ML Weather Predictor',     'Python + scikit-learn; 87% accuracy on 5-year dataset',             'Project',       '2024-02-20', NULL, 'Approved',  'Great project',        2),
(5, 'Infosys Internship',       '6-month backend Java internship; worked on microservices',          'Internship',    '2024-01-10', NULL, 'Approved',  'Verified',             2),
(5, 'HackWithInfy 2024',        'Won 2nd place; built AI-powered resume screener',                   'Hackathon',     '2024-03-15', NULL, 'Rejected',  'Certificate missing',  2),
(5, 'Data Science Bootcamp',    'Coursera 6-month specialization with capstone project',             'Certification', '2024-05-01', NULL, 'Pending',   NULL,                   NULL),
(6, 'Portfolio Website',        'Responsive personal portfolio with blog and project showcase',       'Project',       '2024-03-10', NULL, 'Approved',  'Good effort',          3),
(6, 'Python for Everybody',     'Udemy Python certification — 40hrs coursework',                     'Certification', '2024-02-01', NULL, 'Approved',  'Verified',             3),
(6, 'Research on AI Ethics',    'Published paper in college journal on bias in ML models',           'Research',      '2024-04-20', NULL, 'Pending',   NULL,                   NULL),
(7, 'Android Food App',         'Flutter-based food delivery app with Firebase backend',             'Project',       '2024-01-25', NULL, 'Pending',   NULL,                   NULL),
(7, 'TCS iON Internship',       '3-month data analyst role; worked on BI dashboards in Power BI',   'Internship',    '2024-03-20', NULL, 'Approved',  'Verified',             3);