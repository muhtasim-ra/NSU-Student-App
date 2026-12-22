-- NSU Student App database. Import this file first, then sample_data.sql if you want example data.
-- It stops with an error if the tables already exist, so it never overwrites an old database.
-- docs/database.md explains the design.

CREATE DATABASE IF NOT EXISTS studentapp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE studentapp;

-- ---------------------------------------------------------------- People

CREATE TABLE departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,          -- a hash, never the real password
    student_id VARCHAR(20) NOT NULL UNIQUE,
    university VARCHAR(100) NOT NULL,
    department_id INT NOT NULL,
    academic_year VARCHAR(20) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments (id)
);

CREATE TABLE faculty (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    department_id INT NOT NULL,
    email VARCHAR(150) NULL,
    UNIQUE (name, department_id),
    FOREIGN KEY (department_id) REFERENCES departments (id)
);

-- ---------------------------------------------------------------- Courses

-- One row for each real course, shared by every student who takes it.
CREATE TABLE courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_code VARCHAR(20) NOT NULL UNIQUE,
    course_name VARCHAR(150) NOT NULL,
    credit_hours TINYINT NOT NULL,
    CHECK (credit_hours BETWEEN 1 AND 6)
);

CREATE TABLE semesters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    year SMALLINT NOT NULL,
    term ENUM('Spring', 'Summer', 'Fall') NOT NULL,   -- listed in calendar order, so it also sorts that way
    UNIQUE (year, term)
);

-- NSU grading scale.
CREATE TABLE grade_scale (
    letter VARCHAR(2) PRIMARY KEY,
    min_score DECIMAL(5,2) NOT NULL UNIQUE,
    points DECIMAL(2,1) NOT NULL
);

-- The centre of the design: one student taking one course in one semester.
CREATE TABLE enrollments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    course_id INT NOT NULL,
    semester_id INT NOT NULL,
    faculty_id INT NOT NULL,
    final_letter VARCHAR(2) NULL,            -- the official grade, once it is published
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (user_id, course_id, semester_id),
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses (id),
    FOREIGN KEY (semester_id) REFERENCES semesters (id),
    FOREIGN KEY (faculty_id) REFERENCES faculty (id),
    FOREIGN KEY (final_letter) REFERENCES grade_scale (letter)
);

-- ---------------------------------------------------------------- Marks

-- How a course is graded, for example "Quizzes" worth 20 out of 100.
CREATE TABLE grade_components (
    id INT AUTO_INCREMENT PRIMARY KEY,
    enrollment_id INT NOT NULL,
    name VARCHAR(50) NOT NULL,
    weight DECIMAL(5,2) NOT NULL,
    UNIQUE (enrollment_id, name),
    FOREIGN KEY (enrollment_id) REFERENCES enrollments (id) ON DELETE CASCADE,
    CHECK (weight > 0 AND weight <= 100)
);

-- One result, for example "Quiz 2: 17 out of 20".
CREATE TABLE marks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    component_id INT NOT NULL,
    title VARCHAR(100) NOT NULL,
    score DECIMAL(6,2) NOT NULL,
    max_score DECIMAL(6,2) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (component_id) REFERENCES grade_components (id) ON DELETE CASCADE,
    CHECK (max_score > 0 AND score >= 0 AND score <= max_score)
);

-- Filled in by the two triggers below, never by the app.
CREATE TABLE mark_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    component_id INT NOT NULL,
    title VARCHAR(100) NOT NULL,
    old_result VARCHAR(20) NOT NULL,
    new_result VARCHAR(20) NULL,             -- empty when the mark was deleted
    changed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (component_id) REFERENCES grade_components (id) ON DELETE CASCADE
);

CREATE TRIGGER marks_after_update AFTER UPDATE ON marks FOR EACH ROW
    INSERT INTO mark_history (component_id, title, old_result, new_result)
    SELECT NEW.component_id, NEW.title, CONCAT(OLD.score, ' / ', OLD.max_score), CONCAT(NEW.score, ' / ', NEW.max_score)
    FROM DUAL
    WHERE OLD.score <> NEW.score OR OLD.max_score <> NEW.max_score;

CREATE TRIGGER marks_after_delete AFTER DELETE ON marks FOR EACH ROW
    INSERT INTO mark_history (component_id, title, old_result, new_result)
    VALUES (OLD.component_id, OLD.title, CONCAT(OLD.score, ' / ', OLD.max_score), NULL);

-- ---------------------------------------------------------------- Notes

CREATE TABLE notes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    enrollment_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    lecture_date DATE NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX (enrollment_id, lecture_date),
    FOREIGN KEY (enrollment_id) REFERENCES enrollments (id) ON DELETE CASCADE
);

CREATE TABLE note_pages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    note_id INT NOT NULL,
    page_number SMALLINT NOT NULL,           -- starts at 1
    paper ENUM('plain', 'ruled', 'grid') NOT NULL DEFAULT 'ruled',
    drawing MEDIUMTEXT NOT NULL,             -- the strokes as JSON, so the page can be edited again
    typed_text TEXT NOT NULL,                -- words from the text tool, used by search
    image MEDIUMBLOB NOT NULL,               -- the finished page as a JPEG, 1000 x 1414
    UNIQUE (note_id, page_number),
    FOREIGN KEY (note_id) REFERENCES notes (id) ON DELETE CASCADE,
    CHECK (page_number >= 1)
);

-- ---------------------------------------------------------------- Book exchange

CREATE TABLE books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    seller_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    author VARCHAR(150) NOT NULL,
    edition VARCHAR(50) NOT NULL,
    book_condition ENUM('Like new', 'Good', 'Acceptable') NOT NULL,
    price DECIMAL(8,2) NOT NULL,             -- in taka
    status ENUM('available', 'reserved', 'sold') NOT NULL DEFAULT 'available',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (status, created_at),
    FOREIGN KEY (seller_id) REFERENCES users (id) ON DELETE CASCADE,
    CHECK (price >= 0)
);

CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    book_id INT NOT NULL,
    buyer_id INT NOT NULL,
    status ENUM('pending', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (book_id) REFERENCES books (id) ON DELETE CASCADE,
    FOREIGN KEY (buyer_id) REFERENCES users (id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------- Faculty reviews

CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    faculty_id INT NOT NULL,
    course_id INT NOT NULL,
    rating TINYINT NOT NULL,
    review TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (user_id, faculty_id, course_id),
    INDEX (faculty_id, created_at),
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    FOREIGN KEY (faculty_id) REFERENCES faculty (id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE,
    CHECK (rating BETWEEN 1 AND 5)
);

-- ---------------------------------------------------------------- Views

-- Score of each component that has at least one mark.
CREATE VIEW component_scores AS
SELECT grade_components.id AS component_id,
       grade_components.enrollment_id,
       grade_components.weight,
       AVG(marks.score / marks.max_score) * grade_components.weight AS earned
FROM grade_components
JOIN marks ON marks.component_id = grade_components.id
GROUP BY grade_components.id, grade_components.enrollment_id, grade_components.weight;

-- weight_marked is how much of the course has marks so far. score is the percentage of that part.
CREATE VIEW enrollment_scores AS
SELECT enrollment_id,
       SUM(weight) AS weight_marked,
       ROUND(SUM(earned) / SUM(weight) * 100, 2) AS score
FROM component_scores
GROUP BY enrollment_id;

-- The grade of each enrollment. It is final when the official letter is saved or all 100 marks are in.
CREATE VIEW enrollment_grades AS
SELECT enrollments.id AS enrollment_id,
       enrollments.user_id,
       enrollments.course_id,
       enrollments.semester_id,
       enrollment_scores.score,
       COALESCE(enrollment_scores.weight_marked, 0) AS weight_marked,
       grade_scale.letter,
       grade_scale.points,
       (enrollments.final_letter IS NOT NULL OR COALESCE(enrollment_scores.weight_marked, 0) >= 100) AS is_final
FROM enrollments
LEFT JOIN enrollment_scores ON enrollment_scores.enrollment_id = enrollments.id
LEFT JOIN grade_scale ON grade_scale.letter = COALESCE(
    enrollments.final_letter,
    (SELECT scale.letter FROM grade_scale AS scale WHERE scale.min_score <= enrollment_scores.score ORDER BY scale.min_score DESC LIMIT 1)
);

-- Final grades only. attempt_rank is 1 for a student's best grade in a course, so a retake counts once.
CREATE VIEW final_grades AS
SELECT enrollment_grades.*,
       courses.credit_hours,
       ROW_NUMBER() OVER (
           PARTITION BY enrollment_grades.user_id, enrollment_grades.course_id
           ORDER BY enrollment_grades.points DESC, enrollment_grades.enrollment_id DESC
       ) AS attempt_rank
FROM enrollment_grades
JOIN courses ON courses.id = enrollment_grades.course_id
WHERE enrollment_grades.is_final;

CREATE VIEW student_cgpa AS
SELECT user_id,
       SUM(credit_hours) AS credits,
       ROUND(SUM(points * credit_hours) / SUM(credit_hours), 2) AS cgpa
FROM final_grades
WHERE attempt_rank = 1
GROUP BY user_id;

CREATE VIEW faculty_ratings AS
SELECT faculty_id, COUNT(*) AS review_count, ROUND(AVG(rating), 1) AS average_rating
FROM reviews
GROUP BY faculty_id;

-- ---------------------------------------------------------------- Fixed data the app needs

INSERT INTO departments (name) VALUES ('CSE'), ('EEE'), ('BBA'), ('ARCH'), ('CEE'), ('Pharma');

INSERT INTO grade_scale (letter, min_score, points) VALUES
('A', 93, 4.0), ('A-', 90, 3.7), ('B+', 87, 3.3), ('B', 83, 3.0), ('B-', 80, 2.7), ('C+', 77, 2.3),
('C', 73, 2.0), ('C-', 70, 1.7), ('D+', 67, 1.3), ('D', 60, 1.0), ('F', 0, 0.0);
