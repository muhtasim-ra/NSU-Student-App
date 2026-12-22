<?php
// Database helpers for the quiz pages.

function get_enrolled_courses($conn, $user_id)
{
    return fetch_all(
        $conn,
        "SELECT enrollments.id, courses.course_code, courses.course_name
         FROM enrollments
         JOIN courses ON courses.id = enrollments.course_id
         WHERE enrollments.user_id = ?
         ORDER BY courses.course_code, enrollments.id",
        "i",
        [$user_id]
    );
}

function get_quiz($conn, $user_id, $quiz_id)
{
    return fetch_one(
        $conn,
        "SELECT quizzes.*, courses.course_code
         FROM quizzes
         JOIN enrollments ON enrollments.id = quizzes.enrollment_id
         JOIN courses ON courses.id = enrollments.course_id
         WHERE quizzes.id = ? AND enrollments.user_id = ?",
        "ii",
        [$quiz_id, $user_id]
    );
}

// Returns the questions in order, each with its own list of options.
function get_quiz_questions($conn, $quiz_id)
{
    $questions = array_column(fetch_all($conn, "SELECT * FROM quiz_questions WHERE quiz_id = ? ORDER BY position", "i", [$quiz_id]), null, "id");
    $options = fetch_all(
        $conn,
        "SELECT quiz_options.*
         FROM quiz_options
         JOIN quiz_questions ON quiz_questions.id = quiz_options.question_id
         WHERE quiz_questions.quiz_id = ?
         ORDER BY quiz_options.position",
        "i",
        [$quiz_id]
    );
    foreach ($options as $option) {
        $questions[$option["question_id"]]["options"][$option["id"]] = $option;
    }
    return $questions;
}

// Saves the quiz with all its questions and options, or nothing if any part fails.
function save_quiz($conn, $enrollment_id, $quiz, $material, $difficulty)
{
    mysqli_begin_transaction($conn);
    try {
        run_query($conn, "INSERT INTO quizzes (enrollment_id, title, material, difficulty) VALUES (?, ?, ?, ?)", "isss", [$enrollment_id, $quiz["title"], $material, $difficulty]);
        $quiz_id = mysqli_insert_id($conn);
        foreach ($quiz["questions"] as $index => $question) {
            run_query(
                $conn,
                "INSERT INTO quiz_questions (quiz_id, position, question, explanation, source) VALUES (?, ?, ?, ?, ?)",
                "iisss",
                [$quiz_id, $index + 1, $question["question"], $question["explanation"], $question["source"]]
            );
            $question_id = mysqli_insert_id($conn);
            foreach ($question["options"] as $option_index => $option) {
                run_query(
                    $conn,
                    "INSERT INTO quiz_options (question_id, position, option_text, is_correct) VALUES (?, ?, ?, ?)",
                    "iisi",
                    [$question_id, $option_index + 1, $option["text"], (int) $option["is_correct"]]
                );
            }
        }
        mysqli_commit($conn);
        return $quiz_id;
    } catch (Throwable $error) {
        mysqli_rollback($conn);
        throw $error;
    }
}

// Counts this request towards the student's daily limit. Returns false if the limit is already reached.
function use_ai_request($conn, $user_id, $daily_limit)
{
    mysqli_begin_transaction($conn);
    // Locking the student's row makes two requests sent at once wait for each other.
    fetch_one($conn, "SELECT id FROM users WHERE id = ? FOR UPDATE", "i", [$user_id]);
    $used = fetch_one($conn, "SELECT COUNT(*) AS total FROM ai_requests WHERE user_id = ? AND created_at > NOW() - INTERVAL 1 DAY", "i", [$user_id])["total"];
    if ($used >= $daily_limit) {
        mysqli_rollback($conn);
        return false;
    }
    run_query($conn, "INSERT INTO ai_requests (user_id) VALUES (?)", "i", [$user_id]);
    mysqli_commit($conn);
    return true;
}
