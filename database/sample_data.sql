-- Example data for trying the app. Every person here is made up.
-- Both accounts use the password: password123. Do not import this on a public website.

USE studentapp;

INSERT INTO users (id, full_name, email, password, student_id, university, department, academic_year) VALUES
(1, 'Sample Student One', 'student1@example.com', '$2y$10$Iv/Hw5hgKYyVlsfjzZGnbObwKfp1jqssdL8QQ9BQ9ZSd/YVQWcXNu', '0000000001', 'North South University', 'CSE', 'Sophomore'),
(2, 'Sample Student Two', 'student2@example.com', '$2y$10$Iv/Hw5hgKYyVlsfjzZGnbObwKfp1jqssdL8QQ9BQ9ZSd/YVQWcXNu', '0000000002', 'North South University', 'EEE', 'Junior');

INSERT INTO courses (id, user_id, course_code, course_name, credit_hours, instructor_name, instructor_email) VALUES
(1, 1, 'CSE311', 'Database Systems', 3, 'Sample Faculty A', 'faculty.a@example.com'),
(2, 1, 'CSE225', 'Data Structures and Algorithms', 3, 'Sample Faculty B', 'faculty.b@example.com'),
(3, 1, 'MAT120', 'Calculus and Analytical Geometry I', 3, 'Sample Faculty C', 'faculty.c@example.com'),
(4, 2, 'EEE141', 'Electrical Circuits I', 3, 'Sample Faculty D', 'faculty.d@example.com');

INSERT INTO notes (user_id, course_id, title, content, note_type) VALUES
(1, 1, 'Normal forms', '1NF: one value in each cell.\n2NF: no partial dependency.\n3NF: no transitive dependency.', 'lecture'),
(1, 1, 'Final exam topics', 'Joins, normalisation, transactions and indexing.', 'exam'),
(1, 2, 'Linked list assignment', 'Implement insert, delete and search.', 'assignment'),
(2, 4, 'Kirchhoff laws', 'KCL is about current at a node. KVL is about voltage around a loop.', 'topic');

INSERT INTO grades (user_id, course_id, attendance, quiz_avg, assignment_avg, midterm, final_exam, total_score, letter_grade, grade_point) VALUES
(1, 2, 9, 17, 9, 21, 30, 86, 'B', 3.0);

INSERT INTO books (id, seller_id, title, author, edition, book_condition, price) VALUES
(1, 1, 'Sample Calculus Textbook', 'Sample Author', '8th', 'Good', 450),
(2, 2, 'Sample Database Textbook', 'Sample Author', '6th', 'Like new', 600),
(3, 2, 'Sample Circuits Textbook', 'Sample Author', '5th', 'Acceptable', 350);

INSERT INTO faculty (id, name, department) VALUES
(1, 'Sample Faculty A', 'CSE'),
(2, 'Sample Faculty B', 'CSE'),
(3, 'Sample Faculty C', 'Mathematics'),
(4, 'Sample Faculty D', 'EEE');

INSERT INTO reviews (user_id, faculty_id, course, rating, review) VALUES
(1, 1, 'CSE311', 5, 'Explains joins with clear examples.'),
(2, 4, 'EEE141', 4, 'Helpful in office hours. Quizzes are frequent.');
