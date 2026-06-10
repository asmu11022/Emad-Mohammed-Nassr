-- =============================================
-- نظام إدارة مدرسة - قاعدة البيانات
-- School Management System - Database
-- =============================================

CREATE DATABASE IF NOT EXISTS school_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE school_db;

-- =============================================
-- جدول المستخدمين (users)
-- =============================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    role ENUM('admin', 'teacher', 'student') NOT NULL DEFAULT 'student',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =============================================
-- جدول الطلاب (students)
-- =============================================
CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    birth_date DATE,
    gender ENUM('male', 'female') NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- جدول المعلمين (teachers)
-- =============================================
CREATE TABLE IF NOT EXISTS teachers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    specialization VARCHAR(100),
    phone VARCHAR(20),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- جدول المواد (courses)
-- =============================================
CREATE TABLE IF NOT EXISTS courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT NOT NULL,
    course_name VARCHAR(100) NOT NULL,
    description TEXT,
    max_students INT DEFAULT 30,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- جدول الدرجات (grades)
-- =============================================
CREATE TABLE IF NOT EXISTS grades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    course_id INT NOT NULL,
    grade FLOAT NOT NULL CHECK (grade >= 0 AND grade <= 100),
    semester VARCHAR(20) NOT NULL DEFAULT 'الفصل الأول',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_grade (student_id, course_id, semester),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- بيانات تجريبية - Sample Data
-- =============================================

-- Admin: username=admin, password=admin123
INSERT INTO users (username, password, email, role) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@school.com', 'admin');

-- Teacher user: username=teacher1, password=teacher123
INSERT INTO users (username, password, email, role) VALUES
('teacher1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher1@school.com', 'teacher'),
('teacher2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher2@school.com', 'teacher');

-- Student users: username=student1/2/3, password=student123
INSERT INTO users (username, password, email, role) VALUES
('student1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student1@school.com', 'student'),
('student2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student2@school.com', 'student'),
('student3', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student3@school.com', 'student');

-- Teachers
INSERT INTO teachers (user_id, full_name, specialization, phone) VALUES
(2, 'أحمد محمود', 'رياضيات', '0599111111'),
(3, 'سمر علي', 'علوم', '0599222222');

-- Students
INSERT INTO students (user_id, full_name, phone, birth_date, gender) VALUES
(4, 'محمد خالد', '0599333333', '2005-03-15', 'male'),
(5, 'فاطمة يوسف', '0599444444', '2005-07-20', 'female'),
(6, 'عمر سعيد', '0599555555', '2004-11-10', 'male');

-- Courses
INSERT INTO courses (teacher_id, course_name, description, max_students) VALUES
(1, 'رياضيات 101', 'مقدمة في الجبر والحساب', 30),
(1, 'رياضيات 201', 'التفاضل والتكامل', 25),
(2, 'علوم 101', 'مقدمة في العلوم الطبيعية', 30);

-- Grades
INSERT INTO grades (student_id, course_id, grade, semester) VALUES
(1, 1, 85.5, 'الفصل الأول'),
(1, 3, 90.0, 'الفصل الأول'),
(2, 1, 78.0, 'الفصل الأول'),
(2, 2, 92.5, 'الفصل الأول'),
(3, 1, 65.0, 'الفصل الأول'),
(3, 3, 88.0, 'الفصل الأول');
