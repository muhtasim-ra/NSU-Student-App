<?php
require_once "includes/app.php";
$user_id = require_login();
require_valid_post();

if (isset($_POST["delete"])) {
    // Matching user_id as well means students can only delete their own courses.
    run_query($conn, "DELETE FROM courses WHERE id = ? AND user_id = ?", "ii", [(int) ($_POST["id"] ?? 0), $user_id]);
    set_message("Course deleted.");
    redirect("dashboard.php");
}

$course_code = strtoupper(text_input($_POST, "course_code", 20));
$course_name = text_input($_POST, "course_name", 150);
$credit_hours = filter_var($_POST["credit_hours"] ?? "", FILTER_VALIDATE_INT, ["options" => ["min_range" => 1, "max_range" => 6]]);
$instructor_name = text_input($_POST, "instructor_name", 100);
$instructor_email = text_input($_POST, "instructor_email", 150);

if ($course_code === "" || $course_name === "" || !$credit_hours || $instructor_name === "" || !filter_var($instructor_email, FILTER_VALIDATE_EMAIL)) {
    set_message("The course was not saved. Fill in every field, with credit hours from 1 to 6 and a valid instructor email.", "danger");
    redirect("dashboard.php");
}

if (isset($_POST["create"])) {
    run_query(
        $conn,
        "INSERT INTO courses (user_id, course_code, course_name, credit_hours, instructor_name, instructor_email) VALUES (?, ?, ?, ?, ?, ?)",
        "ississ",
        [$user_id, $course_code, $course_name, $credit_hours, $instructor_name, $instructor_email]
    );
    set_message("Course added.");
} elseif (isset($_POST["edit"])) {
    run_query(
        $conn,
        "UPDATE courses SET course_code = ?, course_name = ?, credit_hours = ?, instructor_name = ?, instructor_email = ? WHERE id = ? AND user_id = ?",
        "ssissii",
        [$course_code, $course_name, $credit_hours, $instructor_name, $instructor_email, (int) ($_POST["id"] ?? 0), $user_id]
    );
    set_message("Course updated.");
}
redirect("dashboard.php");
