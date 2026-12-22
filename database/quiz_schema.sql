-- Tables for the AI quiz portal. Import this file after schema.sql.

USE studentapp;

CREATE TABLE quizzes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    enrollment_id INT NOT NULL,              -- says which student and course the quiz belongs to
    title VARCHAR(200) NOT NULL,
    material VARCHAR(500) NOT NULL,          -- what it was made from, such as "2 notes, 3 photos"
    difficulty ENUM('easy', 'medium', 'hard') NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (enrollment_id) REFERENCES enrollments (id) ON DELETE CASCADE
);

CREATE TABLE quiz_questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    quiz_id INT NOT NULL,
    position TINYINT UNSIGNED NOT NULL,      -- 1 for the first question
    question TEXT NOT NULL,
    explanation TEXT NOT NULL,
    source VARCHAR(200) NOT NULL,            -- where in the material the answer comes from
    UNIQUE (quiz_id, position),
    FOREIGN KEY (quiz_id) REFERENCES quizzes (id) ON DELETE CASCADE
);

CREATE TABLE quiz_options (
    id INT AUTO_INCREMENT PRIMARY KEY,
    question_id INT NOT NULL,
    position TINYINT UNSIGNED NOT NULL,
    option_text VARCHAR(500) NOT NULL,
    is_correct BOOLEAN NOT NULL,
    UNIQUE (question_id, position),
    UNIQUE (question_id, id),                -- lets quiz_answers check that an option belongs to its question
    FOREIGN KEY (question_id) REFERENCES quiz_questions (id) ON DELETE CASCADE
);

CREATE TABLE quiz_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    quiz_id INT NOT NULL,
    submitted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (quiz_id) REFERENCES quizzes (id) ON DELETE CASCADE
);

-- One row for each answered question. A skipped question has no row.
CREATE TABLE quiz_answers (
    attempt_id INT NOT NULL,
    question_id INT NOT NULL,
    option_id INT NOT NULL,
    PRIMARY KEY (attempt_id, question_id),
    FOREIGN KEY (attempt_id) REFERENCES quiz_attempts (id) ON DELETE CASCADE,
    FOREIGN KEY (question_id, option_id) REFERENCES quiz_options (question_id, id) ON DELETE CASCADE
);

-- Every request sent to the AI, including failed ones, for the daily limit.
CREATE TABLE ai_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (user_id, created_at),
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
);

-- Scores are worked out from the answers, so they can never disagree with them.
CREATE VIEW quiz_scores AS
SELECT quiz_attempts.id AS attempt_id,
       quiz_attempts.quiz_id,
       quiz_attempts.submitted_at,
       COUNT(CASE WHEN quiz_options.is_correct THEN 1 END) AS score,
       (SELECT COUNT(*) FROM quiz_questions WHERE quiz_questions.quiz_id = quiz_attempts.quiz_id) AS question_count
FROM quiz_attempts
LEFT JOIN quiz_answers ON quiz_answers.attempt_id = quiz_attempts.id
LEFT JOIN quiz_options ON quiz_options.id = quiz_answers.option_id
GROUP BY quiz_attempts.id, quiz_attempts.quiz_id, quiz_attempts.submitted_at;
