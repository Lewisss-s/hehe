CREATE DATABASE IF NOT EXISTS grading_db;
USE grading_db;

CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('registrar', 'teacher') NOT NULL
);

CREATE TABLE IF NOT EXISTS students (
    student_id INT AUTO_INCREMENT PRIMARY KEY,
    student_number VARCHAR(20) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL
);

CREATE TABLE IF NOT EXISTS subjects (
    subject_id INT AUTO_INCREMENT PRIMARY KEY,
    subject_code VARCHAR(20) NOT NULL,
    subject_name VARCHAR(100) NOT NULL,
    teacher_id INT,
    FOREIGN KEY (teacher_id) REFERENCES users(user_id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS enrollments (
    enrollment_id INT AUTO_INCREMENT PRIMARY KEY,
    subject_id INT,
    student_id INT,
    FOREIGN KEY (subject_id) REFERENCES subjects(subject_id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
    UNIQUE KEY unique_enroll (subject_id, student_id)
);

CREATE TABLE IF NOT EXISTS grades (
    grade_id INT AUTO_INCREMENT PRIMARY KEY,
    enrollment_id INT UNIQUE,
    lec_midterm FLOAT DEFAULT 0, lec_final FLOAT DEFAULT 0, lec_attendance FLOAT DEFAULT 0,
    lec_output FLOAT DEFAULT 0, lec_quiz FLOAT DEFAULT 0, lec_participation FLOAT DEFAULT 0,
    lab_reports FLOAT DEFAULT 0, lab_exam FLOAT DEFAULT 0, lab_attendance FLOAT DEFAULT 0,
    FOREIGN KEY (enrollment_id) REFERENCES enrollments(enrollment_id) ON DELETE CASCADE
);

-- 5th table: XML import/export log (required for XML feature tracking)
CREATE TABLE IF NOT EXISTS xml_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    log_type ENUM('export', 'import') NOT NULL,
    entity_type VARCHAR(50) NOT NULL,
    records_count INT DEFAULT 0,
    performed_by INT,
    performed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (performed_by) REFERENCES users(user_id) ON DELETE SET NULL
);
