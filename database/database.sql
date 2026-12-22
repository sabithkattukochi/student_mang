-- ============================================================
-- Student Management System (EduCore SMS)
-- Database Schema & Realistic Demonstration Seed Data
-- ============================================================
-- Compatible with MySQL 5.7+ / 8.0+ / MariaDB 10.4+ (XAMPP)
-- Import directly into phpMyAdmin.
--
-- DEMO LOGIN CREDENTIALS (passwords are bcrypt-hashed below):
--   Admin   : admin@educore.edu           / Admin@123
--   Teacher : ananya.sharma@educore.edu   / Teacher@123
--   Teacher : rajesh.verma@educore.edu    / Teacher@123
--   Student : aarav.patel@educore.edu     / Student@123
--   Student : priya.nair@educore.edu      / Student@123
-- ============================================================

CREATE DATABASE IF NOT EXISTS `student_management_system`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `student_management_system`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `password_resets`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `marks`;
DROP TABLE IF EXISTS `exams`;
DROP TABLE IF EXISTS `attendance`;
DROP TABLE IF EXISTS `teacher_subjects`;
DROP TABLE IF EXISTS `subjects`;
DROP TABLE IF EXISTS `students`;
DROP TABLE IF EXISTS `teachers`;
DROP TABLE IF EXISTS `courses`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- 1. users (Authentication & RBAC)
-- ------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin','teacher','student') NOT NULL DEFAULT 'student',
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `last_login` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_users_email` (`email`),
  KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2. courses (Academic Programs)
-- ------------------------------------------------------------
CREATE TABLE `courses` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(20) NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `duration_years` TINYINT UNSIGNED NOT NULL DEFAULT 3,
  `total_semesters` TINYINT UNSIGNED NOT NULL DEFAULT 6,
  `department` VARCHAR(100) NOT NULL,
  `description` TEXT NULL,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_courses_code` (`code`),
  KEY `idx_courses_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. teachers (Faculty Profiles)
-- ------------------------------------------------------------
CREATE TABLE `teachers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `employee_id` VARCHAR(30) NOT NULL,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(25) NOT NULL,
  `gender` ENUM('Male','Female','Other') NOT NULL DEFAULT 'Male',
  `qualification` VARCHAR(120) NOT NULL,
  `department` VARCHAR(100) NOT NULL,
  `designation` VARCHAR(100) NOT NULL DEFAULT 'Assistant Professor',
  `joining_date` DATE NOT NULL,
  `address` VARCHAR(255) NULL,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_teachers_employee_id` (`employee_id`),
  UNIQUE KEY `uk_teachers_email` (`email`),
  UNIQUE KEY `uk_teachers_user_id` (`user_id`),
  KEY `idx_teachers_department` (`department`),
  CONSTRAINT `fk_teachers_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4. students (Student Profiles)
-- ------------------------------------------------------------
CREATE TABLE `students` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `student_id` VARCHAR(30) NOT NULL,
  `full_name` VARCHAR(120) NOT NULL,
  `dob` DATE NOT NULL,
  `gender` ENUM('Male','Female','Other') NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(25) NOT NULL,
  `address` TEXT NOT NULL,
  `photo` VARCHAR(255) NULL DEFAULT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `semester` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `admission_year` YEAR NOT NULL,
  `status` ENUM('active','graduated','suspended') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_students_student_id` (`student_id`),
  UNIQUE KEY `uk_students_email` (`email`),
  UNIQUE KEY `uk_students_user_id` (`user_id`),
  KEY `idx_students_course_sem` (`course_id`, `semester`),
  KEY `idx_students_name` (`full_name`),
  CONSTRAINT `fk_students_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_students_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5. subjects (Course Subjects)
-- ------------------------------------------------------------
CREATE TABLE `subjects` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(25) NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `semester` TINYINT UNSIGNED NOT NULL,
  `credits` TINYINT UNSIGNED NOT NULL DEFAULT 4,
  `description` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_subjects_code` (`code`),
  KEY `idx_subjects_course_sem` (`course_id`, `semester`),
  CONSTRAINT `fk_subjects_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 6. teacher_subjects (Many-to-Many Faculty Assignments)
-- ------------------------------------------------------------
CREATE TABLE `teacher_subjects` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `teacher_id` INT UNSIGNED NOT NULL,
  `subject_id` INT UNSIGNED NOT NULL,
  `academic_year` VARCHAR(15) NOT NULL DEFAULT '2026-27',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_teacher_subject` (`teacher_id`, `subject_id`),
  KEY `idx_ts_subject` (`subject_id`),
  CONSTRAINT `fk_ts_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ts_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 7. attendance (Daily Subject-Wise Attendance)
-- ------------------------------------------------------------
CREATE TABLE `attendance` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NOT NULL,
  `subject_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `semester` TINYINT UNSIGNED NOT NULL,
  `attendance_date` DATE NOT NULL,
  `status` ENUM('Present','Absent','Late','Excused') NOT NULL DEFAULT 'Present',
  `remarks` VARCHAR(200) NULL DEFAULT NULL,
  `marked_by` INT UNSIGNED NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_attendance_entry` (`student_id`, `subject_id`, `attendance_date`),
  KEY `idx_att_date` (`attendance_date`),
  KEY `idx_att_course_sem_date` (`course_id`, `semester`, `attendance_date`),
  KEY `idx_att_subject_date` (`subject_id`, `attendance_date`),
  CONSTRAINT `fk_att_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_att_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_att_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_att_marker` FOREIGN KEY (`marked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 8. exams (Examinations)
-- ------------------------------------------------------------
CREATE TABLE `exams` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(150) NOT NULL,
  `exam_type` ENUM('Internal','Mid-Term','Final','Practical') NOT NULL DEFAULT 'Mid-Term',
  `course_id` INT UNSIGNED NOT NULL,
  `semester` TINYINT UNSIGNED NOT NULL,
  `exam_date` DATE NOT NULL,
  `max_marks` DECIMAL(5,2) NOT NULL DEFAULT 100.00,
  `pass_marks` DECIMAL(5,2) NOT NULL DEFAULT 40.00,
  `status` ENUM('scheduled','ongoing','completed') NOT NULL DEFAULT 'scheduled',
  `description` VARCHAR(255) NULL DEFAULT NULL,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_exams_course_sem` (`course_id`, `semester`),
  KEY `idx_exams_date` (`exam_date`),
  CONSTRAINT `fk_exams_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_exams_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 9. marks (Student Examination Marks)
-- ------------------------------------------------------------
CREATE TABLE `marks` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `exam_id` INT UNSIGNED NOT NULL,
  `student_id` INT UNSIGNED NOT NULL,
  `subject_id` INT UNSIGNED NOT NULL,
  `marks_obtained` DECIMAL(5,2) NOT NULL,
  `max_marks` DECIMAL(5,2) NOT NULL DEFAULT 100.00,
  `grade` VARCHAR(5) NOT NULL,
  `remarks` VARCHAR(150) NULL DEFAULT NULL,
  `entered_by` INT UNSIGNED NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_marks_entry` (`exam_id`, `student_id`, `subject_id`),
  KEY `idx_marks_student` (`student_id`),
  KEY `idx_marks_subject` (`subject_id`),
  CONSTRAINT `fk_marks_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_marks_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_marks_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_marks_user` FOREIGN KEY (`entered_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 10. notifications (In-App Role & User Notifications)
-- ------------------------------------------------------------
CREATE TABLE `notifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL DEFAULT NULL,
  `target_role` ENUM('admin','teacher','student','all') NULL DEFAULT 'all',
  `title` VARCHAR(150) NOT NULL,
  `message` VARCHAR(500) NOT NULL,
  `type` ENUM('info','success','warning','danger') NOT NULL DEFAULT 'info',
  `link` VARCHAR(255) NULL DEFAULT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_user_read` (`user_id`, `is_read`),
  KEY `idx_notif_role` (`target_role`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 11. password_resets (Forgot Password Flow Tokens)
-- ------------------------------------------------------------
CREATE TABLE `password_resets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(150) NOT NULL,
  `token` VARCHAR(64) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pr_token` (`token`),
  KEY `idx_pr_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SEED DATA (Verified bcrypt hashes)
-- ============================================================

-- Users
INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `status`) VALUES
-- Admin (Admin@123)
(1, 'Dr. Vikram Menon',     'admin@educore.edu',            '$2y$10$CzzeA.ZGIO1Ueq.HyWFc0ubZt.004zlrBMwCdw56m547ewm1IlGx2', 'admin',   'active'),
-- Teachers (Teacher@123)
(2, 'Prof. Ananya Sharma',  'ananya.sharma@educore.edu',    '$2y$10$6MZJYt9EsTUFN8EKLrOd..7cKpfQOCjbpTxwHLEocsQZ.DOOacEE6', 'teacher', 'active'),
(3, 'Prof. Rajesh Verma',   'rajesh.verma@educore.edu',     '$2y$10$6MZJYt9EsTUFN8EKLrOd..7cKpfQOCjbpTxwHLEocsQZ.DOOacEE6', 'teacher', 'active'),
(4, 'Dr. Meera Iyer',       'meera.iyer@educore.edu',       '$2y$10$6MZJYt9EsTUFN8EKLrOd..7cKpfQOCjbpTxwHLEocsQZ.DOOacEE6', 'teacher', 'active'),
(5, 'Prof. Arjun Kapoor',   'arjun.kapoor@educore.edu',     '$2y$10$6MZJYt9EsTUFN8EKLrOd..7cKpfQOCjbpTxwHLEocsQZ.DOOacEE6', 'teacher', 'active'),
-- Students (Student@123)
(6,  'Aarav Patel',         'aarav.patel@educore.edu',      '$2y$10$8D.NpypYjd4KUBLRaBmSVuF6mQldOW/4ioHKQnnyKjXZZGJS7spFK', 'student', 'active'),
(7,  'Priya Nair',          'priya.nair@educore.edu',       '$2y$10$8D.NpypYjd4KUBLRaBmSVuF6mQldOW/4ioHKQnnyKjXZZGJS7spFK', 'student', 'active'),
(8,  'Rohan Deshmukh',      'rohan.deshmukh@educore.edu',   '$2y$10$8D.NpypYjd4KUBLRaBmSVuF6mQldOW/4ioHKQnnyKjXZZGJS7spFK', 'student', 'active'),
(9,  'Sneha Kulkarni',      'sneha.kulkarni@educore.edu',   '$2y$10$8D.NpypYjd4KUBLRaBmSVuF6mQldOW/4ioHKQnnyKjXZZGJS7spFK', 'student', 'active'),
(10, 'Karthik Reddy',       'karthik.reddy@educore.edu',    '$2y$10$8D.NpypYjd4KUBLRaBmSVuF6mQldOW/4ioHKQnnyKjXZZGJS7spFK', 'student', 'active'),
(11, 'Diya Chatterjee',     'diya.chatterjee@educore.edu',  '$2y$10$8D.NpypYjd4KUBLRaBmSVuF6mQldOW/4ioHKQnnyKjXZZGJS7spFK', 'student', 'active'),
(12, 'Aditya Joshi',        'aditya.joshi@educore.edu',     '$2y$10$8D.NpypYjd4KUBLRaBmSVuF6mQldOW/4ioHKQnnyKjXZZGJS7spFK', 'student', 'active'),
(13, 'Neha Gupta',          'neha.gupta@educore.edu',       '$2y$10$8D.NpypYjd4KUBLRaBmSVuF6mQldOW/4ioHKQnnyKjXZZGJS7spFK', 'student', 'active'),
(14, 'Siddharth Rao',       'siddharth.rao@educore.edu',    '$2y$10$8D.NpypYjd4KUBLRaBmSVuF6mQldOW/4ioHKQnnyKjXZZGJS7spFK', 'student', 'active'),
(15, 'Ishita Banerjee',     'ishita.banerjee@educore.edu',  '$2y$10$8D.NpypYjd4KUBLRaBmSVuF6mQldOW/4ioHKQnnyKjXZZGJS7spFK', 'student', 'active'),
(16, 'Vivaan Malhotra',     'vivaan.malhotra@educore.edu',  '$2y$10$8D.NpypYjd4KUBLRaBmSVuF6mQldOW/4ioHKQnnyKjXZZGJS7spFK', 'student', 'active'),
(17, 'Kavya Menon',         'kavya.menon@educore.edu',      '$2y$10$8D.NpypYjd4KUBLRaBmSVuF6mQldOW/4ioHKQnnyKjXZZGJS7spFK', 'student', 'active');

-- Courses
INSERT INTO `courses` (`id`, `code`, `name`, `duration_years`, `total_semesters`, `department`, `description`, `status`) VALUES
(1, 'MCA',    'Master of Computer Applications', 2, 4, 'Computer Science',       'Postgraduate degree covering advanced software engineering, DBMS, AI, cloud computing, and web technologies.', 'active'),
(2, 'BCA',    'Bachelor of Computer Applications', 3, 6, 'Computer Science',     'Undergraduate program focused on programming fundamentals, databases, networking, and application development.', 'active'),
(3, 'BSC-CS', 'B.Sc. Computer Science',          3, 6, 'Science & Computing',    'Rigorous degree in computer science theory, algorithms, operating systems, and applied mathematics.', 'active'),
(4, 'MBA-IT', 'MBA Information Technology',      2, 4, 'Management Studies',     'Interdisciplinary postgraduate degree bridging enterprise IT strategy, analytics, and business management.', 'active');

-- Teachers
INSERT INTO `teachers` (`id`, `user_id`, `employee_id`, `full_name`, `email`, `phone`, `gender`, `qualification`, `department`, `designation`, `joining_date`, `address`, `status`) VALUES
(1, 2, 'TCH0001', 'Prof. Ananya Sharma', 'ananya.sharma@educore.edu', '+91 9876543210', 'Female', 'M.Tech (CSE), Ph.D.',  'Computer Science',    'Associate Professor', '2019-07-15', '12 Indiranagar, Bengaluru', 'active'),
(2, 3, 'TCH0002', 'Prof. Rajesh Verma',  'rajesh.verma@educore.edu',  '+91 9876543211', 'Male',   'MCA, NET Qualified',   'Computer Science',    'Assistant Professor', '2020-08-01', '45 Koramangala, Bengaluru', 'active'),
(3, 4, 'TCH0003', 'Dr. Meera Iyer',      'meera.iyer@educore.edu',    '+91 9876543212', 'Female', 'Ph.D. (Data Science)', 'Science & Computing', 'Professor',           '2017-06-10', '78 Jayanagar, Bengaluru',   'active'),
(4, 5, 'TCH0004', 'Prof. Arjun Kapoor',  'arjun.kapoor@educore.edu',  '+91 9876543213', 'Male',   'MBA (IT), PMP',        'Management Studies',  'Assistant Professor', '2021-01-18', '21 Whitefield, Bengaluru',  'active');

-- Students (spread across courses and semesters)
INSERT INTO `students` (`id`, `user_id`, `student_id`, `full_name`, `dob`, `gender`, `email`, `phone`, `address`, `photo`, `course_id`, `semester`, `admission_year`, `status`, `created_at`) VALUES
(1,  6,  'STU20250001', 'Aarav Patel',      '2003-04-12', 'Male',   'aarav.patel@educore.edu',     '+91 9811100001', '14 MG Road, Bengaluru',        NULL, 1, 2, 2025, 'active', DATE_SUB(NOW(), INTERVAL 40 DAY)),
(2,  7,  'STU20250002', 'Priya Nair',       '2003-08-25', 'Female', 'priya.nair@educore.edu',      '+91 9811100002', '88 HSR Layout, Bengaluru',     NULL, 1, 2, 2025, 'active', DATE_SUB(NOW(), INTERVAL 35 DAY)),
(3,  8,  'STU20250003', 'Rohan Deshmukh',   '2002-11-03', 'Male',   'rohan.deshmukh@educore.edu',  '+91 9811100003', '33 BTM Layout, Bengaluru',     NULL, 1, 2, 2025, 'active', DATE_SUB(NOW(), INTERVAL 30 DAY)),
(4,  9,  'STU20250004', 'Sneha Kulkarni',   '2003-02-19', 'Female', 'sneha.kulkarni@educore.edu',  '+91 9811100004', '52 Malleshwaram, Bengaluru',   NULL, 1, 2, 2025, 'active', DATE_SUB(NOW(), INTERVAL 22 DAY)),
(5,  10, 'STU20250005', 'Karthik Reddy',    '2002-09-14', 'Male',   'karthik.reddy@educore.edu',   '+91 9811100005', '19 Marathahalli, Bengaluru',   NULL, 1, 2, 2025, 'active', DATE_SUB(NOW(), INTERVAL 18 DAY)),
(6,  11, 'STU20250006', 'Diya Chatterjee',  '2004-06-07', 'Female', 'diya.chatterjee@educore.edu', '+91 9811100006', '9 Rajajinagar, Bengaluru',     NULL, 2, 4, 2024, 'active', DATE_SUB(NOW(), INTERVAL 14 DAY)),
(7,  12, 'STU20250007', 'Aditya Joshi',     '2004-01-28', 'Male',   'aditya.joshi@educore.edu',    '+91 9811100007', '71 Banashankari, Bengaluru',   NULL, 2, 4, 2024, 'active', DATE_SUB(NOW(), INTERVAL 11 DAY)),
(8,  13, 'STU20250008', 'Neha Gupta',       '2004-12-10', 'Female', 'neha.gupta@educore.edu',      '+91 9811100008', '24 Hebbal, Bengaluru',         NULL, 2, 4, 2024, 'active', DATE_SUB(NOW(), INTERVAL 9 DAY)),
(9,  14, 'STU20250009', 'Siddharth Rao',    '2004-03-05', 'Male',   'siddharth.rao@educore.edu',   '+91 9811100009', '60 Yelahanka, Bengaluru',      NULL, 2, 4, 2024, 'active', DATE_SUB(NOW(), INTERVAL 7 DAY)),
(10, 15, 'STU20250010', 'Ishita Banerjee',  '2003-07-22', 'Female', 'ishita.banerjee@educore.edu', '+91 9811100010', '103 Electronic City, Blr',     NULL, 3, 2, 2025, 'active', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(11, 16, 'STU20250011', 'Vivaan Malhotra',  '2003-10-11', 'Male',   'vivaan.malhotra@educore.edu', '+91 9811100011', '17 Ulsoor, Bengaluru',         NULL, 3, 2, 2025, 'active', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(12, 17, 'STU20250012', 'Kavya Menon',      '2002-05-30', 'Female', 'kavya.menon@educore.edu',     '+91 9811100012', '41 JP Nagar, Bengaluru',       NULL, 4, 2, 2025, 'active', DATE_SUB(NOW(), INTERVAL 1 DAY));

-- Subjects
INSERT INTO `subjects` (`id`, `code`, `name`, `course_id`, `semester`, `credits`, `description`) VALUES
-- MCA Sem 2 (5 subjects)
(1,  'MCA201', 'Database Management Systems',    1, 2, 4, 'Relational modeling, SQL, normalization, indexing, and transactions.'),
(2,  'MCA202', 'Web Technologies & PHP',         1, 2, 4, 'Full-stack web development using HTML5, CSS3, JS, Bootstrap, PHP, and MySQL.'),
(3,  'MCA203', 'Data Structures & Algorithms',   1, 2, 4, 'Trees, graphs, dynamic programming, greedy algorithms, and complexity analysis.'),
(4,  'MCA204', 'Software Engineering',           1, 2, 3, 'SDLC, agile methodology, UML modeling, testing, and quality assurance.'),
(5,  'MCA205', 'Computer Networks',              1, 2, 3, 'OSI/TCP-IP stack, routing, HTTP, DNS, sockets, and network security.'),
-- BCA Sem 4 (4 subjects)
(6,  'BCA401', 'Object-Oriented Programming',    2, 4, 4, 'OOP concepts, Java design patterns, exception handling, and collections.'),
(7,  'BCA402', 'Operating Systems',              2, 4, 4, 'Process scheduling, deadlocks, memory management, and file systems.'),
(8,  'BCA403', 'Visual Programming & UI',        2, 4, 3, 'Event-driven interfaces, form validation, and UX design principles.'),
(9,  'BCA404', 'Software Testing Fundamentals',  2, 4, 3, 'Unit, integration, system, and regression testing methodologies.'),
-- B.Sc CS Sem 2 (3 subjects)
(10, 'BSC201', 'Discrete Mathematics',           3, 2, 4, 'Set theory, graph theory, combinatorics, and propositional logic.'),
(11, 'BSC202', 'Python Programming',             3, 2, 4, 'Core Python, data handling, modules, and scientific computing.'),
(12, 'BSC203', 'Digital Electronics',            3, 2, 3, 'Boolean algebra, logic gates, flip-flops, and combinational circuits.'),
-- MBA-IT Sem 2 (2 subjects)
(13, 'MBA201', 'IT Project Management',          4, 2, 4, 'Project lifecycle, Agile/Scrum, risk management, and budgeting.'),
(14, 'MBA202', 'Business Intelligence & BI',     4, 2, 4, 'Data warehousing, dashboards, KPI tracking, and analytics strategy.');

-- Teacher-Subject Assignments
INSERT INTO `teacher_subjects` (`teacher_id`, `subject_id`, `academic_year`) VALUES
(1, 1, '2026-27'), -- Ananya -> DBMS (MCA)
(1, 2, '2026-27'), -- Ananya -> Web Tech (MCA)
(1, 6, '2026-27'), -- Ananya -> OOP (BCA)
(2, 3, '2026-27'), -- Rajesh -> DSA (MCA)
(2, 4, '2026-27'), -- Rajesh -> Software Eng (MCA)
(2, 7, '2026-27'), -- Rajesh -> OS (BCA)
(2, 9, '2026-27'), -- Rajesh -> Testing (BCA)
(3, 5, '2026-27'), -- Meera  -> Networks (MCA)
(3, 10, '2026-27'),-- Meera  -> Discrete Math (BSc)
(3, 11, '2026-27'),-- Meera  -> Python (BSc)
(3, 12, '2026-27'),-- Meera  -> Digital Electronics (BSc)
(4, 8, '2026-27'), -- Arjun  -> Visual Prog (BCA)
(4, 13, '2026-27'),-- Arjun  -> IT PM (MBA-IT)
(4, 14, '2026-27');-- Arjun  -> BI (MBA-IT)

-- Attendance Records (relative to CURDATE() so charts & "Today's Attendance" are always populated!)
-- MCA Sem 2 (Students 1-5) across past 7 days + today
INSERT INTO `attendance` (`student_id`, `subject_id`, `course_id`, `semester`, `attendance_date`, `status`, `remarks`, `marked_by`) VALUES
-- Today
(1, 1, 1, 2, CURDATE(), 'Present', NULL, 2),
(2, 1, 1, 2, CURDATE(), 'Present', NULL, 2),
(3, 1, 1, 2, CURDATE(), 'Late',    'Traffic delay', 2),
(4, 1, 1, 2, CURDATE(), 'Present', NULL, 2),
(5, 1, 1, 2, CURDATE(), 'Absent',  'Medical leave', 2),
(6, 6, 2, 4, CURDATE(), 'Present', NULL, 2),
(7, 6, 2, 4, CURDATE(), 'Present', NULL, 2),
(8, 6, 2, 4, CURDATE(), 'Absent',  NULL, 2),
(9, 6, 2, 4, CURDATE(), 'Present', NULL, 2),
(10, 11, 3, 2, CURDATE(), 'Present', NULL, 4),
(11, 11, 3, 2, CURDATE(), 'Present', NULL, 4),
(12, 13, 4, 2, CURDATE(), 'Present', NULL, 5),
-- Day -1
(1, 1, 1, 2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Present', NULL, 2),
(2, 1, 1, 2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Present', NULL, 2),
(3, 1, 1, 2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Present', NULL, 2),
(4, 1, 1, 2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Absent',  NULL, 2),
(5, 1, 1, 2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Present', NULL, 2),
(1, 2, 1, 2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Present', NULL, 2),
(2, 2, 1, 2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Present', NULL, 2),
(3, 2, 1, 2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Late',    NULL, 2),
(4, 2, 1, 2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Present', NULL, 2),
(5, 2, 1, 2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Present', NULL, 2),
(6, 6, 2, 4, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Present', NULL, 2),
(7, 6, 2, 4, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Late',    NULL, 2),
(8, 6, 2, 4, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Present', NULL, 2),
(9, 6, 2, 4, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Present', NULL, 2),
-- Day -2
(1, 2, 1, 2, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'Present', NULL, 2),
(2, 2, 1, 2, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'Absent',  'Family event', 2),
(3, 2, 1, 2, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'Present', NULL, 2),
(4, 2, 1, 2, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'Present', NULL, 2),
(5, 2, 1, 2, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'Present', NULL, 2),
(1, 3, 1, 2, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'Present', NULL, 3),
(2, 3, 1, 2, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'Present', NULL, 3),
(3, 3, 1, 2, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'Absent',  NULL, 3),
(4, 3, 1, 2, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'Present', NULL, 3),
(5, 3, 1, 2, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'Absent',  NULL, 3),
(10, 10, 3, 2, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'Present', NULL, 4),
(11, 10, 3, 2, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'Absent',  NULL, 4),
-- Day -3
(1, 1, 1, 2, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'Present', NULL, 2),
(2, 1, 1, 2, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'Present', NULL, 2),
(3, 1, 1, 2, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'Present', NULL, 2),
(4, 1, 1, 2, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'Present', NULL, 2),
(5, 1, 1, 2, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'Late',    NULL, 2),
(1, 4, 1, 2, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'Present', NULL, 3),
(2, 4, 1, 2, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'Present', NULL, 3),
(3, 4, 1, 2, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'Present', NULL, 3),
(4, 4, 1, 2, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'Absent',  NULL, 3),
(5, 4, 1, 2, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'Present', NULL, 3),
(6, 7, 2, 4, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'Present', NULL, 3),
(7, 7, 2, 4, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'Present', NULL, 3),
(8, 7, 2, 4, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'Present', NULL, 3),
(9, 7, 2, 4, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'Absent',  NULL, 3),
-- Day -4
(1, 5, 1, 2, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'Present', NULL, 4),
(2, 5, 1, 2, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'Present', NULL, 4),
(3, 5, 1, 2, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'Absent',  NULL, 4),
(4, 5, 1, 2, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'Present', NULL, 4),
(5, 5, 1, 2, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'Present', NULL, 4),
(1, 2, 1, 2, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'Present', NULL, 2),
(2, 2, 1, 2, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'Present', NULL, 2),
(3, 2, 1, 2, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'Present', NULL, 2),
(4, 2, 1, 2, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'Late',    NULL, 2),
(5, 2, 1, 2, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'Present', NULL, 2),
-- Day -5
(1, 3, 1, 2, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'Present', NULL, 3),
(2, 3, 1, 2, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'Present', NULL, 3),
(3, 3, 1, 2, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'Present', NULL, 3),
(4, 3, 1, 2, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'Present', NULL, 3),
(5, 3, 1, 2, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'Absent',  NULL, 3),
(6, 6, 2, 4, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'Present', NULL, 2),
(7, 6, 2, 4, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'Absent',  NULL, 2),
(8, 6, 2, 4, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'Present', NULL, 2),
(9, 6, 2, 4, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'Present', NULL, 2),
-- Day -6
(1, 1, 1, 2, DATE_SUB(CURDATE(), INTERVAL 6 DAY), 'Present', NULL, 2),
(2, 1, 1, 2, DATE_SUB(CURDATE(), INTERVAL 6 DAY), 'Late',    NULL, 2),
(3, 1, 1, 2, DATE_SUB(CURDATE(), INTERVAL 6 DAY), 'Absent',  NULL, 2),
(4, 1, 1, 2, DATE_SUB(CURDATE(), INTERVAL 6 DAY), 'Present', NULL, 2),
(5, 1, 1, 2, DATE_SUB(CURDATE(), INTERVAL 6 DAY), 'Present', NULL, 2),
(12, 14, 4, 2, DATE_SUB(CURDATE(), INTERVAL 6 DAY), 'Present', NULL, 5);

-- Examinations
INSERT INTO `exams` (`id`, `title`, `exam_type`, `course_id`, `semester`, `exam_date`, `max_marks`, `pass_marks`, `status`, `description`, `created_by`) VALUES
(1, 'MCA Mid-Term Examination 2026',    'Mid-Term', 1, 2, DATE_SUB(CURDATE(), INTERVAL 15 DAY), 100.00, 40.00, 'completed', 'Semester 2 Mid-Term assessment across all core subjects.', 1),
(2, 'MCA Internal Assessment I',        'Internal', 1, 2, DATE_SUB(CURDATE(), INTERVAL 35 DAY), 50.00,  20.00, 'completed', 'First continuous internal evaluation for MCA Sem 2.', 1),
(3, 'BCA Mid-Term Examination 2026',    'Mid-Term', 2, 4, DATE_SUB(CURDATE(), INTERVAL 12 DAY), 100.00, 40.00, 'completed', 'Semester 4 Mid-Term theory examination for BCA.', 1),
(4, 'MCA Final Semester Exam 2026',     'Final',    1, 2, DATE_ADD(CURDATE(), INTERVAL 20 DAY), 100.00, 40.00, 'scheduled', 'Upcoming end-semester final university examination.', 1);

-- Marks (MCA Mid-Term - Exam 1)
INSERT INTO `marks` (`exam_id`, `student_id`, `subject_id`, `marks_obtained`, `max_marks`, `grade`, `remarks`, `entered_by`) VALUES
-- Aarav Patel (Strong performer)
(1, 1, 1, 92.00, 100.00, 'A+', 'Excellent SQL normalization work', 2),
(1, 1, 2, 88.00, 100.00, 'A',  'Clean responsive web project', 2),
(1, 1, 3, 84.00, 100.00, 'A',  'Good graph algorithm logic', 3),
(1, 1, 4, 79.00, 100.00, 'B+', 'Well-structured UML diagrams', 3),
(1, 1, 5, 86.00, 100.00, 'A',  'Strong networking fundamentals', 4),
-- Priya Nair (Top scorer)
(1, 2, 1, 95.00, 100.00, 'A+', 'Top of the class', 2),
(1, 2, 2, 91.00, 100.00, 'A+', 'Outstanding UI design', 2),
(1, 2, 3, 89.00, 100.00, 'A',  'Very sharp problem solver', 3),
(1, 2, 4, 87.00, 100.00, 'A',  'Consistent performer', 3),
(1, 2, 5, 90.00, 100.00, 'A+', 'Excellent exam paper', 4),
-- Rohan Deshmukh
(1, 3, 1, 68.00, 100.00, 'B',  'Good effort', 2),
(1, 3, 2, 74.00, 100.00, 'B+', 'Good practical understanding', 2),
(1, 3, 3, 55.00, 100.00, 'C',  'Revise dynamic programming', 3),
(1, 3, 4, 71.00, 100.00, 'B+', NULL, 3),
(1, 3, 5, 62.00, 100.00, 'B',  NULL, 4),
-- Sneha Kulkarni
(1, 4, 1, 83.00, 100.00, 'A',  NULL, 2),
(1, 4, 2, 79.00, 100.00, 'B+', NULL, 2),
(1, 4, 3, 76.00, 100.00, 'B+', NULL, 3),
(1, 4, 4, 85.00, 100.00, 'A',  NULL, 3),
(1, 4, 5, 78.00, 100.00, 'B+', NULL, 4),
-- Karthik Reddy
(1, 5, 1, 58.00, 100.00, 'C',  'Needs more lab practice', 2),
(1, 5, 2, 66.00, 100.00, 'B',  NULL, 2),
(1, 5, 3, 36.00, 100.00, 'F',  'Remedial session recommended', 3),
(1, 5, 4, 52.00, 100.00, 'C',  NULL, 3),
(1, 5, 5, 48.00, 100.00, 'D',  'Minimum pass threshold met', 4),

-- Marks (MCA Internal I - Exam 2, max 50)
(2, 1, 1, 46.00, 50.00, 'A+', NULL, 2),
(2, 1, 2, 44.00, 50.00, 'A',  NULL, 2),
(2, 1, 3, 41.00, 50.00, 'A',  NULL, 3),
(2, 2, 1, 48.00, 50.00, 'A+', NULL, 2),
(2, 2, 2, 47.00, 50.00, 'A+', NULL, 2),
(2, 3, 1, 35.00, 50.00, 'B+', NULL, 2),
(2, 4, 1, 42.00, 50.00, 'A',  NULL, 2),
(2, 5, 1, 29.00, 50.00, 'C',  NULL, 2),

-- Marks (BCA Mid-Term - Exam 3, max 100)
(3, 6, 6, 84.00, 100.00, 'A',  NULL, 2),
(3, 6, 7, 78.00, 100.00, 'B+', NULL, 3),
(3, 7, 6, 72.00, 100.00, 'B+', NULL, 2),
(3, 7, 7, 69.00, 100.00, 'B',  NULL, 3),
(3, 8, 6, 91.00, 100.00, 'A+', NULL, 2),
(3, 8, 7, 88.00, 100.00, 'A',  NULL, 3),
(3, 9, 6, 64.00, 100.00, 'B',  NULL, 2),
(3, 9, 7, 57.00, 100.00, 'C',  NULL, 3);

-- Notifications
INSERT INTO `notifications` (`user_id`, `target_role`, `title`, `message`, `type`, `link`, `is_read`, `created_at`) VALUES
(NULL, 'all',     'Welcome to EduCore SMS',          'Academic session 2026-27 is now live. Check your dashboard for updated schedules.', 'info',    NULL, 0, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(NULL, 'admin',   'New Student Registration',        'Kavya Menon (STU20250012) was enrolled in MBA-IT Semester 2.', 'success', 'admin/students/view.php?id=12', 0, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(NULL, 'teacher', 'Mid-Term Marks Published',        'MCA & BCA Mid-Term 2026 marks are now open for review and analytics.', 'info', 'teacher/marks/index.php', 0, DATE_SUB(NOW(), INTERVAL 18 HOUR)),
(NULL, 'student', 'Final Exam Schedule Announced',   'MCA Final Semester Exam 2026 is scheduled in 20 days. Prepare well!', 'warning', 'student/results.php', 0, DATE_SUB(NOW(), INTERVAL 6 HOUR)),
(6,    NULL,      'Great Academic Performance',      'Congratulations Aarav! You achieved an A grade (85.8%) in MCA Mid-Term 2026.', 'success', 'student/results.php', 0, DATE_SUB(NOW(), INTERVAL 4 HOUR));
