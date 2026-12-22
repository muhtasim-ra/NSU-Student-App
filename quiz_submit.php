<?php
require_once "includes/app.php";
require_once "includes/quiz_data.php";
$user_id = require_login();
require_valid_post();

$quiz = get_quiz($conn, $user_id, (int) ($_POST["quiz_id"] ?? 0));
if (!$quiz) {
    set_message("That quiz was not found.", "danger");
    redirect("quizzes.php");
}
$answers = is_array($_POST["answers"] ?? null) ? $_POST["answers"] : [];

$attempt_id = in_transaction($conn, function () use ($conn, $quiz, $answers) {
    run_query($conn, "INSERT INTO quiz_attempts (quiz_id) VALUES (?)", "i", [$quiz["id"]]);
    $attempt_id = mysqli_insert_id($conn);
    foreach (get_quiz_questions($conn, $quiz["id"]) as $question_id => $question) {
        $option_id = is_scalar($answers[$question_id] ?? null) ? (int) $answers[$question_id] : 0;
        if (isset($question["options"][$option_id])) {
            run_query($conn, "INSERT INTO quiz_answers (attempt_id, question_id, option_id) VALUES (?, ?, ?)", "iii", [$attempt_id, $question_id, $option_id]);
        }
    }
    return $attempt_id;
});
redirect("quiz_result.php?attempt=" . $attempt_id);
