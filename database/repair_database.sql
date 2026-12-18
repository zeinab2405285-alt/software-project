-- Non-destructive repair / upgrade for an existing sis_db (MariaDB 10.4+ as shipped with XAMPP).
-- Creates missing tables, adds the columns introduced for the SRS rules, and keeps all existing records.
-- It does NOT re-insert the demo courses/grades; use sis.sql on a fresh database for the full demo data.
CREATE DATABASE IF NOT EXISTS sis_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sis_db;

CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL, email VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, role ENUM('admin','teacher','student') NOT NULL, status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_role (role));
CREATE TABLE IF NOT EXISTS departments (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL UNIQUE);
CREATE TABLE IF NOT EXISTS students (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL UNIQUE, student_number VARCHAR(40) NOT NULL UNIQUE, department_id INT NULL, year_level TINYINT NULL, phone VARCHAR(30) NULL, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL);
CREATE TABLE IF NOT EXISTS teachers (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL UNIQUE, teacher_number VARCHAR(40) NOT NULL UNIQUE, department_id INT NULL, specialty VARCHAR(120) NULL, phone VARCHAR(30) NULL, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL);
CREATE TABLE IF NOT EXISTS courses (id INT AUTO_INCREMENT PRIMARY KEY, course_code VARCHAR(30) NOT NULL UNIQUE, title VARCHAR(150) NOT NULL, department_id INT NULL, teacher_id INT NULL, credits TINYINT NOT NULL DEFAULT 3, capacity INT NOT NULL DEFAULT 40, status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active', FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL, FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE SET NULL);
CREATE TABLE IF NOT EXISTS enrollments (id INT AUTO_INCREMENT PRIMARY KEY, student_id INT NOT NULL, course_id INT NOT NULL, status ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending', requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY uq_enrollment (student_id, course_id), FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE, FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE);
CREATE TABLE IF NOT EXISTS grades (id INT AUTO_INCREMENT PRIMARY KEY, enrollment_id INT NOT NULL UNIQUE, grade VARCHAR(5) NULL, score DECIMAL(5,2) NULL, remarks VARCHAR(255) NULL, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, FOREIGN KEY (enrollment_id) REFERENCES enrollments(id) ON DELETE CASCADE);
CREATE TABLE IF NOT EXISTS attendance (id INT AUTO_INCREMENT PRIMARY KEY, enrollment_id INT NOT NULL, attendance_date DATE NOT NULL, status ENUM('Present','Late','Absent') NOT NULL, notes VARCHAR(255) NULL, UNIQUE KEY uq_attendance (enrollment_id, attendance_date), FOREIGN KEY (enrollment_id) REFERENCES enrollments(id) ON DELETE CASCADE);
CREATE TABLE IF NOT EXISTS announcements (id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(180) NOT NULL, body TEXT NOT NULL, audience ENUM('All','Students','Teachers') NOT NULL DEFAULT 'All', status ENUM('Draft','Published') NOT NULL DEFAULT 'Published', created_by INT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL);
CREATE TABLE IF NOT EXISTS notifications (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, message VARCHAR(255) NOT NULL, is_read TINYINT(1) NOT NULL DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE);
CREATE TABLE IF NOT EXISTS password_resets (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, token_hash CHAR(64) NOT NULL UNIQUE, expires_at DATETIME NOT NULL, used TINYINT(1) NOT NULL DEFAULT 0, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE);

-- Columns added for the SRS rules (safe to run more than once)
ALTER TABLE courses ADD COLUMN IF NOT EXISTS semester VARCHAR(30) NOT NULL DEFAULT 'Fall 2026';
ALTER TABLE courses ADD COLUMN IF NOT EXISTS prerequisite_id INT NULL;
ALTER TABLE courses ADD COLUMN IF NOT EXISTS class_day ENUM('Sun','Mon','Tue','Wed','Thu','Fri','Sat') NULL;
ALTER TABLE courses ADD COLUMN IF NOT EXISTS class_time VARCHAR(20) NULL;
ALTER TABLE grades ADD COLUMN IF NOT EXISTS midterm DECIMAL(5,2) NULL;
ALTER TABLE grades ADD COLUMN IF NOT EXISTS coursework DECIMAL(5,2) NULL;
ALTER TABLE grades ADD COLUMN IF NOT EXISTS final_exam DECIMAL(5,2) NULL;
ALTER TABLE announcements ADD COLUMN IF NOT EXISTS course_id INT NULL;
-- Old data may hold the removed 'Excused' status: count it as Absent, then narrow the list (SRS: Present / Late / Absent)
UPDATE attendance SET status='Absent' WHERE status='Excused';
ALTER TABLE attendance MODIFY status ENUM('Present','Late','Absent') NOT NULL;

INSERT IGNORE INTO departments(name) VALUES ('Computer Engineering'),('Electrical Engineering'),('Mechatronics'),('Communications');
INSERT IGNORE INTO users(name,email,password_hash,role) VALUES
 ('System Administrator','admin@sis.edu','$2y$12$K9J.5bhnLroal1DDPe94xeaRpKPqzSzfeZJuFOKeUs0zfo7KN8xIa','admin');
