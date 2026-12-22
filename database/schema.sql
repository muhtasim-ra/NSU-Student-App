-- NSU Student App tables. Import this file first, then sample_data.sql if you want example data.
-- It stops with an error if the tables already exist, so it never overwrites an old database.

CREATE DATABASE IF NOT EXISTS studentapp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE studentapp;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,          -- a hash, never the real password
    student_id VARCHAR(20) NOT NULL UNIQUE,
    university VARCHAR(100) NOT NULL,
    department VARCHAR(50) NOT NULL,
    academic_year VARCHAR(20) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    course_code VARCHAR(20) NOT NULL,
    course_name VARCHAR(150) NOT NULL,
    credit_hours TINYINT NOT NULL,
    instructor_name VARCHAR(100) NOT NULL,
    instructor_email VARCHAR(150) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CHECK (credit_hours BETWEEN 1 AND 6)
);

CREATE TABLE notes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    course_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    note_type ENUM('lecture', 'assignment', 'topic', 'exam') NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE
);

-- Replaces the old "students" table, which stored a typed name and ID with every grade.
CREATE TABLE grades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    course_id INT NOT NULL,
    attendance DECIMAL(5,2) NOT NULL,
    quiz_avg DECIMAL(5,2) NOT NULL,
    assignment_avg DECIMAL(5,2) NOT NULL,
    midterm DECIMAL(5,2) NOT NULL,
    final_exam DECIMAL(5,2) NOT NULL,
    total_score DECIMAL(5,2) NOT NULL,
    letter_grade VARCHAR(2) NOT NULL,
    grade_point DECIMAL(2,1) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (user_id, course_id),
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE,
    CHECK (total_score BETWEEN 0 AND 100)
);

CREATE TABLE books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    seller_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    author VARCHAR(150) NOT NULL,
    edition VARCHAR(50) NOT NULL,
    book_condition VARCHAR(50) NOT NULL,
    price DECIMAL(8,2) NOT NULL,             -- in taka
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (seller_id) REFERENCES users (id) ON DELETE CASCADE,
    CHECK (price >= 0)
);

CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,                    -- the buyer
    book_id INT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (user_id, book_id),
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books (id) ON DELETE CASCADE
);

CREATE TABLE faculty (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    department VARCHAR(50) NOT NULL
);

-- Used to be in a separate "faculty_reviews" database, linked only by the typed name.
CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    faculty_id INT NOT NULL,
    course VARCHAR(50) NOT NULL,
    rating TINYINT NOT NULL,
    review TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (user_id, faculty_id, course),
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    FOREIGN KEY (faculty_id) REFERENCES faculty (id) ON DELETE CASCADE,
    CHECK (rating BETWEEN 1 AND 5)
);
