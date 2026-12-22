<?php
require_once "includes/app.php";
$user_id = require_login();
require_valid_post();

run_query(
    $conn,
    "DELETE quizzes FROM quizzes
     JOIN enrollments ON enrollments.id = quizzes.enrollment_id
     WHERE quizzes.id = ? AND enrollments.user_id = ?",
    "ii",
    [(int) ($_POST["id"] ?? 0), $user_id]
);
set_message("Quiz deleted.");
redirect("quizzes.php");
