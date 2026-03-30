-- =============================================
--  Library Management System - Database Setup
-- =============================================
CREATE DATABASE IF NOT EXISTS lms_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lms_db;

CREATE TABLE IF NOT EXISTS staff (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20) DEFAULT '',
    role ENUM('admin','librarian') DEFAULT 'librarian',
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(20) UNIQUE NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) DEFAULT '',
    phone VARCHAR(20) DEFAULT '',
    class VARCHAR(50) DEFAULT '',
    department VARCHAR(100) DEFAULT '',
    address TEXT,
    status ENUM('active','inactive','suspended') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    isbn VARCHAR(20) UNIQUE,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(150) NOT NULL,
    publisher VARCHAR(150) DEFAULT '',
    category_id INT,
    year_published YEAR,
    total_copies INT DEFAULT 1,
    available_copies INT DEFAULT 1,
    description TEXT,
    cover_image VARCHAR(255),
    location VARCHAR(50) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS borrow_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    borrow_code VARCHAR(30) UNIQUE NOT NULL,
    student_id INT NOT NULL,
    book_id INT NOT NULL,
    borrow_date DATE NOT NULL,
    due_date DATE NOT NULL,
    return_date DATE,
    status ENUM('borrowed','returned','overdue') DEFAULT 'borrowed',
    fine_amount DECIMAL(10,2) DEFAULT 0.00,
    notes TEXT,
    staff_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id),
    FOREIGN KEY (book_id) REFERENCES books(id),
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE SET NULL
);

-- Categories
INSERT INTO categories (name) VALUES
('Fiction'),('Non-Fiction'),('Science & Technology'),
('History'),('Mathematics'),('Reference'),
('Health & Medicine'),('Law'),('Art & Literature'),('Language');

-- Sample books
INSERT INTO books (isbn, title, author, publisher, category_id, year_published, total_copies, available_copies, location) VALUES
('978-0-7432-7356-5','The Great Gatsby','F. Scott Fitzgerald','Scribner',1,1925,3,3,'A-01'),
('978-0-06-112008-4','To Kill a Mockingbird','Harper Lee','HarperCollins',1,1960,2,2,'A-02'),
('978-0-14-028329-7','1984','George Orwell','Penguin Books',1,1949,4,4,'A-03'),
('978-0-7432-7357-2','A Brief History of Time','Stephen Hawking','Bantam Books',3,1988,2,2,'B-01'),
('978-0-14-243723-0','Sapiens','Yuval Noah Harari','Harper',2,2011,3,3,'B-02'),
('978-0-525-55360-5','The Alchemist','Paulo Coelho','HarperOne',1,1988,4,4,'A-04');

-- Sample students
INSERT INTO students (student_id, full_name, email, phone, class, department) VALUES
('STD-0001','Alice Johnson','alice@school.edu','0111111111','Grade 10A','Science'),
('STD-0002','Bob Williams','bob@school.edu','0122222222','Grade 11B','Arts'),
('STD-0003','Carol Davis','carol@school.edu','0133333333','Grade 12C','Commerce');

-- NOTE: Staff accounts are created by setup.php (run once after import)
-- This ensures correct password hashes for your PHP version.
