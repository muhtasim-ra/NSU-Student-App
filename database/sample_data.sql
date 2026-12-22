-- Example data for trying the app. Every person here is made up.
-- All accounts use the password: password123. Do not import this on a public website.

USE studentapp;

INSERT INTO users (id, full_name, email, password, student_id, university, department_id, academic_year) VALUES
(1, 'Sample Student One', 'student1@example.com', '$2y$10$Iv/Hw5hgKYyVlsfjzZGnbObwKfp1jqssdL8QQ9BQ9ZSd/YVQWcXNu', '0000000001', 'North South University', 1, 'Sophomore'),
(2, 'Sample Student Two', 'student2@example.com', '$2y$10$Iv/Hw5hgKYyVlsfjzZGnbObwKfp1jqssdL8QQ9BQ9ZSd/YVQWcXNu', '0000000002', 'North South University', 2, 'Junior'),
(3, 'Sample Student Three', 'student3@example.com', '$2y$10$Iv/Hw5hgKYyVlsfjzZGnbObwKfp1jqssdL8QQ9BQ9ZSd/YVQWcXNu', '0000000003', 'North South University', 1, 'Sophomore');

INSERT INTO faculty (id, name, department_id, email) VALUES
(1, 'Sample Faculty A', 1, 'faculty.a@example.com'),
(2, 'Sample Faculty B', 1, 'faculty.b@example.com'),
(3, 'Sample Faculty C', 2, 'faculty.c@example.com');

INSERT INTO courses (id, course_code, course_name, credit_hours) VALUES
(1, 'CSE115', 'Programming Language I', 3),
(2, 'MAT120', 'Calculus and Analytical Geometry I', 3),
(3, 'CSE225', 'Data Structures and Algorithms', 3),
(4, 'CSE311', 'Database Systems', 3),
(5, 'EEE141', 'Electrical Circuits I', 3);

INSERT INTO semesters (id, year, term) VALUES (1, 2026, 'Spring'), (2, 2026, 'Summer'), (3, 2026, 'Fall');

-- Student One retook MAT120, which shows how only the better grade counts.
INSERT INTO enrollments (id, user_id, course_id, semester_id, faculty_id, final_letter) VALUES
(1, 1, 1, 1, 1, 'A-'),
(2, 1, 2, 1, 3, 'C'),
(3, 1, 2, 2, 3, 'B+'),
(4, 1, 3, 3, 2, NULL),
(5, 1, 4, 3, 1, NULL),
(6, 2, 5, 3, 3, NULL),
(7, 3, 4, 3, 1, NULL);

INSERT INTO grade_components (enrollment_id, name, weight)
SELECT enrollments.id, parts.name, parts.weight
FROM enrollments
CROSS JOIN (
    SELECT 1 AS position, 'Attendance' AS name, 10 AS weight
    UNION ALL SELECT 2, 'Quizzes', 20
    UNION ALL SELECT 3, 'Assignments', 10
    UNION ALL SELECT 4, 'Midterm', 25
    UNION ALL SELECT 5, 'Final', 35
) AS parts
ORDER BY enrollments.id, parts.position;

INSERT INTO marks (component_id, title, score, max_score)
SELECT grade_components.id, results.title, results.score, results.max_score
FROM (
    SELECT 4 AS enrollment_id, 'Attendance' AS component, 'Attendance' AS title, 9 AS score, 10 AS max_score
    UNION ALL SELECT 4, 'Quizzes', 'Quiz 1', 17, 20
    UNION ALL SELECT 4, 'Quizzes', 'Quiz 2', 19, 20
    UNION ALL SELECT 4, 'Midterm', 'Midterm', 21, 25
    UNION ALL SELECT 5, 'Quizzes', 'Quiz 1', 18, 20
    UNION ALL SELECT 5, 'Midterm', 'Midterm', 23.5, 25
) AS results
JOIN grade_components ON grade_components.enrollment_id = results.enrollment_id AND grade_components.name = results.component;

INSERT INTO books (id, seller_id, title, author, edition, book_condition, price, status) VALUES
(1, 1, 'Sample Calculus Textbook', 'Sample Author', '8th', 'Good', 450, 'reserved'),
(2, 2, 'Sample Database Textbook', 'Sample Author', '6th', 'Like new', 600, 'available'),
(3, 2, 'Sample Circuits Textbook', 'Sample Author', '5th', 'Acceptable', 350, 'available');

INSERT INTO orders (book_id, buyer_id, status) VALUES (1, 2, 'pending');

INSERT INTO reviews (user_id, faculty_id, course_id, rating, review) VALUES
(1, 1, 4, 5, 'Explains joins with clear examples.'),
(3, 1, 4, 4, 'Fair marking, but the assignments take time.'),
(2, 3, 5, 4, 'Helpful in office hours. Quizzes are frequent.');
