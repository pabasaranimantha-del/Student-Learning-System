-- ============================================================================
-- Student Learning Management System (Student LMS)
-- Complete MySQL Database Schema & Seed Data
-- Database Name: student_lms
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `student_lms`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `student_lms`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `results`;
DROP TABLE IF EXISTS `submissions`;
DROP TABLE IF EXISTS `assignments`;
DROP TABLE IF EXISTS `lessons`;
DROP TABLE IF EXISTS `enrollments`;
DROP TABLE IF EXISTS `announcements`;
DROP TABLE IF EXISTS `courses`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. users
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'teacher', 'student') NOT NULL DEFAULT 'student',
  `phone` VARCHAR(30) DEFAULT NULL,
  `bio` TEXT DEFAULT NULL,
  `profile_image` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`),
  KEY `idx_users_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. courses
-- ----------------------------------------------------------------------------
CREATE TABLE `courses` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `course_code` VARCHAR(30) NOT NULL,
  `course_name` VARCHAR(180) NOT NULL,
  `description` TEXT NOT NULL,
  `course_image` VARCHAR(255) DEFAULT NULL,
  `teacher_id` INT UNSIGNED NOT NULL,
  `duration` VARCHAR(80) NOT NULL,
  `status` ENUM('active', 'inactive', 'draft') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_courses_code` (`course_code`),
  KEY `idx_courses_teacher` (`teacher_id`),
  KEY `idx_courses_status` (`status`),
  CONSTRAINT `fk_courses_teacher`
    FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. enrollments
-- ----------------------------------------------------------------------------
CREATE TABLE `enrollments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `status` ENUM('enrolled', 'completed', 'dropped') NOT NULL DEFAULT 'enrolled',
  `enrolled_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_student_course` (`student_id`, `course_id`),
  KEY `idx_enrollments_course` (`course_id`),
  CONSTRAINT `fk_enrollments_student`
    FOREIGN KEY (`student_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_enrollments_course`
    FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. lessons
-- ----------------------------------------------------------------------------
CREATE TABLE `lessons` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `course_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `pdf_file` VARCHAR(255) DEFAULT NULL,
  `video_url` VARCHAR(500) DEFAULT NULL,
  `lesson_order` INT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_lessons_course` (`course_id`),
  CONSTRAINT `fk_lessons_course`
    FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. assignments
-- ----------------------------------------------------------------------------
CREATE TABLE `assignments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `course_id` INT UNSIGNED NOT NULL,
  `teacher_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `description` TEXT NOT NULL,
  `instruction_file` VARCHAR(255) DEFAULT NULL,
  `due_date` DATETIME NOT NULL,
  `max_marks` INT UNSIGNED NOT NULL DEFAULT 100,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_assignments_course` (`course_id`),
  KEY `idx_assignments_teacher` (`teacher_id`),
  CONSTRAINT `fk_assignments_course`
    FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_assignments_teacher`
    FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. submissions
-- ----------------------------------------------------------------------------
CREATE TABLE `submissions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `assignment_id` INT UNSIGNED NOT NULL,
  `student_id` INT UNSIGNED NOT NULL,
  `submission_file` VARCHAR(255) DEFAULT NULL,
  `submission_text` TEXT DEFAULT NULL,
  `status` ENUM('submitted', 'late', 'graded') NOT NULL DEFAULT 'submitted',
  `submitted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_assignment_student` (`assignment_id`, `student_id`),
  KEY `idx_submissions_student` (`student_id`),
  CONSTRAINT `fk_submissions_assignment`
    FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_submissions_student`
    FOREIGN KEY (`student_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. results
-- ----------------------------------------------------------------------------
CREATE TABLE `results` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `submission_id` INT UNSIGNED NOT NULL,
  `assignment_id` INT UNSIGNED NOT NULL,
  `student_id` INT UNSIGNED NOT NULL,
  `teacher_id` INT UNSIGNED NOT NULL,
  `marks` DECIMAL(5,2) NOT NULL,
  `feedback` TEXT DEFAULT NULL,
  `graded_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_results_submission` (`submission_id`),
  KEY `idx_results_assignment` (`assignment_id`),
  KEY `idx_results_student` (`student_id`),
  KEY `idx_results_teacher` (`teacher_id`),
  CONSTRAINT `fk_results_submission`
    FOREIGN KEY (`submission_id`) REFERENCES `submissions` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_results_assignment`
    FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_results_student`
    FOREIGN KEY (`student_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_results_teacher`
    FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. announcements
-- ----------------------------------------------------------------------------
CREATE TABLE `announcements` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(200) NOT NULL,
  `message` TEXT NOT NULL,
  `target_role` ENUM('all', 'student', 'teacher') NOT NULL DEFAULT 'all',
  `course_id` INT UNSIGNED DEFAULT NULL,
  `created_by` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_announcements_target` (`target_role`),
  KEY `idx_announcements_course` (`course_id`),
  KEY `idx_announcements_creator` (`created_by`),
  CONSTRAINT `fk_announcements_course`
    FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_announcements_creator`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- Seed Data (Demo Accounts & Sample LMS Content)
-- Default Passwords:
--   Admin:   admin@lms.com    / Admin@123
--   Teacher: teacher@lms.com  / Teacher@123
--   Student: student@lms.com  / Student@123
-- ============================================================================

INSERT INTO `users` (`id`, `full_name`, `email`, `password`, `role`, `phone`, `bio`, `status`) VALUES
(1, 'System Administrator', 'admin@lms.com', '$2y$12$xa5FtTOuFwdJ.mzcUNjInOqxIbQCWVd/3ZRu2M/3bTOSopQMYh5wW', 'admin', '0771000001', 'Lead LMS Platform Administrator.', 'active'),
(2, 'Kamal Perera', 'teacher@lms.com', '$2y$12$7IHrW44TqiXFLTNRh64aUufG9sDAvMCbBpvFoq6gasE/KfY2XnhLy', 'teacher', '0772000001', 'Senior Software Engineering & Web Development Lecturer.', 'active'),
(3, 'Nimali Fernando', 'nimali@lms.com', '$2y$12$7IHrW44TqiXFLTNRh64aUufG9sDAvMCbBpvFoq6gasE/KfY2XnhLy', 'teacher', '0772000002', 'Database Systems and UI/UX Design Instructor.', 'active'),
(4, 'Saman Silva', 'student@lms.com', '$2y$12$Q3639ewmIhOv743K.MQHxeSeJgdUJyiYTGLBR7O1/IHMTwEHTcoFy', 'student', '0773000001', 'Undergraduate Computing Student.', 'active'),
(5, 'Kasun Jayawardena', 'kasun@lms.com', '$2y$12$Q3639ewmIhOv743K.MQHxeSeJgdUJyiYTGLBR7O1/IHMTwEHTcoFy', 'student', '0773000002', 'Full-Stack Web Development Learner.', 'active');

INSERT INTO `courses` (`id`, `course_code`, `course_name`, `description`, `teacher_id`, `duration`, `status`) VALUES
(1, 'WEB101', 'Full-Stack PHP & MySQL Web Development', 'Learn HTML5, CSS3, Bootstrap 5, Core PHP, and relational MySQL database engineering by building real-world web applications from scratch.', 2, '12 Weeks', 'active'),
(2, 'DB201', 'Relational Database Design & SQL', 'Master ER modeling, normalization, primary & foreign keys, complex joins, indexing, and query optimization using MySQL and phpMyAdmin.', 3, '8 Weeks', 'active'),
(3, 'UI105', 'Modern UI/UX & Responsive Frontend Design', 'Design clean, accessible, mobile-first interfaces using CSS3, Bootstrap 5, typography, and modern dashboard patterns.', 3, '6 Weeks', 'active');

INSERT INTO `enrollments` (`student_id`, `course_id`, `status`) VALUES
(4, 1, 'enrolled'),
(4, 2, 'enrolled'),
(5, 1, 'enrolled');

INSERT INTO `lessons` (`course_id`, `title`, `description`, `video_url`, `lesson_order`) VALUES
(1, 'Introduction to Web Architecture & XAMPP Setup', 'Understand how client-server HTTP requests work, install XAMPP, configure Apache & MySQL, and run your first PHP script.', 'https://www.youtube.com/watch?v=OK_JCtrrv-c', 1),
(1, 'PHP Fundamentals, Sessions & Prepared Statements', 'Learn variables, arrays, functions, session management, password_hash(), and secure PDO prepared statements.', 'https://www.youtube.com/watch?v=BUCiSSyIGGU', 2),
(2, 'Database Normalization & Foreign Key Relationships', 'Design 1NF, 2NF, and 3NF schemas and enforce referential integrity with InnoDB foreign keys.', 'https://www.youtube.com/watch?v=ztHopE5Wnpc', 1),
(3, 'Bootstrap 5 Grid, Cards & Responsive Dashboards', 'Build clean blue-and-white admin and student dashboards using Bootstrap 5 utilities and components.', 'https://www.youtube.com/watch?v=-qfEOE4vtxE', 1);

INSERT INTO `assignments` (`id`, `course_id`, `teacher_id`, `title`, `description`, `due_date`, `max_marks`) VALUES
(1, 1, 2, 'Build a Secure Login & Registration Form', 'Create a PHP registration and login module using password_hash(), password_verify(), CSRF tokens, and prepared statements. Upload your zipped source code or PDF report.', DATE_ADD(NOW(), INTERVAL 10 DAY), 100),
(2, 2, 3, 'Design an ER Diagram & SQL Schema for a Library System', 'Draw an ER diagram with at least 5 normalized tables and submit the exported .sql creation script.', DATE_ADD(NOW(), INTERVAL 14 DAY), 100);

INSERT INTO `announcements` (`title`, `message`, `target_role`, `course_id`, `created_by`) VALUES
('Welcome to the New Academic Semester!', 'All students and teachers are kindly requested to verify their profile details and explore the enrolled courses and upcoming assignments.', 'all', NULL, 1),
('WEB101 Week 1 Assignment Published', 'Assignment 1 for Full-Stack PHP & MySQL Web Development is now open. Please review the instructions and submit before the due date.', 'student', 1, 2),
('Faculty Grading Reminder', 'Teachers are reminded to review pending student submissions weekly and provide constructive feedback.', 'teacher', NULL, 1);
