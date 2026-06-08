
CREATE DATABASE IF NOT EXISTS grading_db;
USE grading_db;


-- TABLE 1: users (registrars and teachers)
CREATE TABLE IF NOT EXISTS users (
    user_id     INT AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(50)  NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    full_name   VARCHAR(100) NOT NULL,
    role        ENUM('registrar','teacher') NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


-- TABLE 2: students
CREATE TABLE IF NOT EXISTS students (
    student_id     INT AUTO_INCREMENT PRIMARY KEY,
    student_number VARCHAR(20)  NOT NULL UNIQUE,
    name           VARCHAR(100) NOT NULL,
    course         VARCHAR(100) NOT NULL DEFAULT 'BSIT',
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


-- TABLE 3: subjects
CREATE TABLE IF NOT EXISTS subjects (
    subject_id   INT AUTO_INCREMENT PRIMARY KEY,
    subject_code VARCHAR(20)  NOT NULL UNIQUE,
    subject_name VARCHAR(100) NOT NULL,
    teacher_id   INT,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES users(user_id) ON DELETE SET NULL
);


-- TABLE 4: enrollments (links students to subjects)
CREATE TABLE IF NOT EXISTS enrollments (
    enrollment_id INT AUTO_INCREMENT PRIMARY KEY,
    student_id    INT NOT NULL,
    subject_id    INT NOT NULL,
    enrolled_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(subject_id) ON DELETE CASCADE,
    UNIQUE KEY unique_enrollment (student_id, subject_id)
);

-- TABLE 5: grades
CREATE TABLE IF NOT EXISTS grades (
    grade_id        INT AUTO_INCREMENT PRIMARY KEY,
    enrollment_id   INT NOT NULL UNIQUE,
    -- Lecture (60% of final)
    lec_midterm     DECIMAL(5,2) DEFAULT 0,   -- 20% weight
    lec_final       DECIMAL(5,2) DEFAULT 0,   -- 20% weight
    lec_attendance  DECIMAL(5,2) DEFAULT 0,   -- 10% weight
    lec_output      DECIMAL(5,2) DEFAULT 0,   -- 25% weight
    lec_quiz        DECIMAL(5,2) DEFAULT 0,   -- 15% weight
    lec_participation DECIMAL(5,2) DEFAULT 0, -- 10% weight
    -- Laboratory (40% of final)
    lab_reports     DECIMAL(5,2) DEFAULT 0,   -- 50% weight
    lab_exam        DECIMAL(5,2) DEFAULT 0,   -- 30% weight
    lab_attendance  DECIMAL(5,2) DEFAULT 0,   -- 20% weight
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (enrollment_id) REFERENCES enrollments(enrollment_id) ON DELETE CASCADE
);



