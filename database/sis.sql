-- Student Information System - clean install script (MySQL 8 / MariaDB 10.4+).
-- WARNING: drops and recreates every SIS table. Use repair_database.sql to keep existing data.
CREATE DATABASE IF NOT EXISTS sis_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sis_db;

SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS password_resets, notifications, attendance, grades, enrollments, announcements, courses, departments, students, teachers, users;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','teacher','student') NOT NULL,
  status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_role (role)
);

CREATE TABLE departments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL UNIQUE
);

CREATE TABLE students (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL UNIQUE,
  student_number VARCHAR(40) NOT NULL UNIQUE,
  department_id INT NULL,
  year_level TINYINT NULL,
  phone VARCHAR(30) NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
);

CREATE TABLE teachers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL UNIQUE,
  teacher_number VARCHAR(40) NOT NULL UNIQUE,
  department_id INT NULL,
  specialty VARCHAR(120) NULL,
  phone VARCHAR(30) NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
);

CREATE TABLE courses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_code VARCHAR(30) NOT NULL UNIQUE,
  title VARCHAR(150) NOT NULL,
  department_id INT NULL,
  teacher_id INT NULL,
  credits TINYINT NOT NULL DEFAULT 3,
  capacity INT NOT NULL DEFAULT 40,
  semester VARCHAR(30) NOT NULL DEFAULT 'Fall 2026',
  prerequisite_id INT NULL,
  class_day ENUM('Sun','Mon','Tue','Wed','Thu','Fri','Sat') NULL,
  class_time VARCHAR(20) NULL,
  status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL,
  FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE SET NULL,
  FOREIGN KEY (prerequisite_id) REFERENCES courses(id) ON DELETE SET NULL
);

CREATE TABLE enrollments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  course_id INT NOT NULL,
  status ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_enrollment (student_id, course_id),
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

-- Midterm /20 + Coursework /30 + Final /50 = score (total /100); grade is the letter derived from the total.
CREATE TABLE grades (
  id INT AUTO_INCREMENT PRIMARY KEY,
  enrollment_id INT NOT NULL UNIQUE,
  midterm DECIMAL(5,2) NULL,
  coursework DECIMAL(5,2) NULL,
  final_exam DECIMAL(5,2) NULL,
  score DECIMAL(5,2) NULL,
  grade VARCHAR(5) NULL,
  remarks VARCHAR(255) NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CHECK (midterm IS NULL OR midterm BETWEEN 0 AND 20),
  CHECK (coursework IS NULL OR coursework BETWEEN 0 AND 30),
  CHECK (final_exam IS NULL OR final_exam BETWEEN 0 AND 50),
  FOREIGN KEY (enrollment_id) REFERENCES enrollments(id) ON DELETE CASCADE
);

CREATE TABLE attendance (
  id INT AUTO_INCREMENT PRIMARY KEY,
  enrollment_id INT NOT NULL,
  attendance_date DATE NOT NULL,
  status ENUM('Present','Late','Absent') NOT NULL,
  notes VARCHAR(255) NULL,
  UNIQUE KEY uq_attendance (enrollment_id, attendance_date),
  FOREIGN KEY (enrollment_id) REFERENCES enrollments(id) ON DELETE CASCADE
);

CREATE TABLE announcements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(180) NOT NULL,
  body TEXT NOT NULL,
  audience ENUM('All','Students','Teachers') NOT NULL DEFAULT 'All',
  course_id INT NULL,
  status ENUM('Draft','Published') NOT NULL DEFAULT 'Published',
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  message VARCHAR(255) NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE password_resets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  used TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------- demo data
INSERT INTO departments(name) VALUES ('Computer Engineering'),('Electrical Engineering'),('Mechatronics'),('Communications');

-- Passwords: Admin#2026! / Teacher#2026! / Student#2026!
INSERT INTO users(name,email,password_hash,role) VALUES
 ('System Administrator','admin@sis.edu','$2y$12$K9J.5bhnLroal1DDPe94xeaRpKPqzSzfeZJuFOKeUs0zfo7KN8xIa','admin'),
 ('Dr. Hany Mostafa','hany@sisteacher.edu','$2y$12$UNVECvcaNh0ilzwGpc9.k..Y0BUrkW6C09RSAjcpP3x4WjQkK/LV2','teacher'),
 ('Mariam Adel','mariam@sisstudent.edu','$2y$12$epE8DWAge2PnZk6enk3zJuK6vEfj6nM5rKwVKNHCjoBJB4k99/qaW','student'),
 ('Omar Hassan','omar@sisstudent.edu','$2y$12$epE8DWAge2PnZk6enk3zJuK6vEfj6nM5rKwVKNHCjoBJB4k99/qaW','student'),
 ('Dr. Sara Nabil','sara@sisteacher.edu','$2y$12$UNVECvcaNh0ilzwGpc9.k..Y0BUrkW6C09RSAjcpP3x4WjQkK/LV2','teacher');

INSERT INTO teachers(user_id,teacher_number,department_id,specialty) VALUES (2,'TCH-201',1,'Algorithms'),(5,'TCH-202',2,'Control and Circuits');
INSERT INTO students(user_id,student_number,department_id,year_level) VALUES (3,'STU-1001',1,3),(4,'STU-1002',3,2);

INSERT INTO courses(course_code,title,department_id,teacher_id,credits,capacity,semester,prerequisite_id,class_day,class_time) VALUES
 ('CS101','Introduction to Programming',1,1,3,40,'Fall 2026',NULL,'Sun','10:00-11:30'),
 ('CS301','Data Structures',1,1,3,40,'Fall 2026',1,'Mon','12:00-13:30'),
 ('EE204','Circuit Design',2,2,3,35,'Fall 2026',NULL,'Tue','09:00-10:30'),
 ('ME220','Control Systems',3,2,4,30,'Fall 2026',NULL,'Wed','11:00-12:30'),
 ('CS350','Database Systems',1,1,3,35,'Spring 2027',2,'Thu','10:00-11:30'),
 ('CM210','Signals and Systems',4,NULL,3,30,'Fall 2026',NULL,NULL,NULL);

INSERT INTO enrollments(student_id,course_id,status) VALUES
 (1,1,'Approved'),(1,2,'Approved'),(2,1,'Approved'),(2,4,'Pending'),(2,3,'Rejected');

INSERT INTO grades(enrollment_id,midterm,coursework,final_exam,score,grade,remarks) VALUES
 (1,18,27,45,90,'A-','Good work'),
 (2,15,24,38,77,'C+',NULL),
 (3,12,20,30,62,'D',NULL);

INSERT INTO attendance(enrollment_id,attendance_date,status) VALUES
 (1,CURDATE() - INTERVAL 28 DAY,'Present'),(1,CURDATE() - INTERVAL 21 DAY,'Present'),(1,CURDATE() - INTERVAL 14 DAY,'Late'),(1,CURDATE() - INTERVAL 7 DAY,'Present'),
 (2,CURDATE() - INTERVAL 28 DAY,'Present'),(2,CURDATE() - INTERVAL 21 DAY,'Absent'),(2,CURDATE() - INTERVAL 14 DAY,'Absent'),(2,CURDATE() - INTERVAL 7 DAY,'Present'),(2,CURDATE() - INTERVAL 1 DAY,'Late'),
 (3,CURDATE() - INTERVAL 28 DAY,'Present'),(3,CURDATE() - INTERVAL 21 DAY,'Present'),(3,CURDATE() - INTERVAL 14 DAY,'Present'),(3,CURDATE() - INTERVAL 7 DAY,'Present');

INSERT INTO announcements(title,body,audience,course_id,status,created_by) VALUES
 ('Welcome to SIS','Welcome to the Student Information System. Check your dashboard for courses and updates.','All',NULL,'Published',1),
 ('Midterm grades published','Midterm marks for CS101 are now available in your grades page.','Students',1,'Published',2);

INSERT INTO notifications(user_id,message) VALUES
 (2,'Welcome, Teacher. Please review your assigned courses.'),
 (2,'Reminder: enter attendance and grades before the semester deadline.'),
 (3,'Your enrollment request has been submitted successfully.');
