<?php
define("JSON_RESPONSE", true);
require_once "includes/app.php";
require_once "includes/grading.php";
$user_id = require_login();
require_valid_post();

// Average of a list of marks. An empty list counts as 0. Returns null if any mark is invalid.
function average_marks($marks, $max)
{
    if (!is_array($marks)) {
        return null;
    }
    $total = 0;
    foreach (array_keys($marks) as $key) {
        $mark = number_input($marks, $key, 0, $max);
        if ($mark === null) {
            return null;
        }
        $total += $mark;
    }
    return $marks ? round($total / count($marks), 2) : 0.0;
}

$course_id = (int) ($_POST["course_id"] ?? 0);
if (!user_owns_course($conn, $user_id, $course_id)) {
    send_json(["error" => "Choose one of your courses."], 422);
}

$attendance = number_input($_POST, "attendance", 0, 10);
$quiz_avg = average_marks($_POST["quizzes"] ?? [], 20);
$assignment_avg = average_marks($_POST["assignments"] ?? [], 10);
$midterm = number_input($_POST, "midterm", 0, 25);
$final_exam = number_input($_POST, "final_exam", 0, 35);

if (in_array(null, [$attendance, $quiz_avg, $assignment_avg, $midterm, $final_exam], true)) {
    send_json(["error" => "Check the marks. Each one must be a number between 0 and its maximum."], 422);
}

$total_score = round($attendance + $quiz_avg + $assignment_avg + $midterm + $final_exam, 2);
[$letter_grade, $grade_point] = calculate_grade($total_score);

// Each course has one grade, so saving again replaces the old marks.
run_query(
    $conn,
    "INSERT INTO grades (user_id, course_id, attendance, quiz_avg, assignment_avg, midterm, final_exam, total_score, letter_grade, grade_point)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE attendance = VALUES(attendance), quiz_avg = VALUES(quiz_avg), assignment_avg = VALUES(assignment_avg),
        midterm = VALUES(midterm), final_exam = VALUES(final_exam), total_score = VALUES(total_score),
        letter_grade = VALUES(letter_grade), grade_point = VALUES(grade_point)",
    "iiddddddsd",
    [$user_id, $course_id, $attendance, $quiz_avg, $assignment_avg, $midterm, $final_exam, $total_score, $letter_grade, $grade_point]
);

set_message("Grade saved: " . $letter_grade . " with " . $total_score . " marks out of 100.");
send_json(["total_score" => $total_score, "letter_grade" => $letter_grade, "grade_point" => $grade_point]);
