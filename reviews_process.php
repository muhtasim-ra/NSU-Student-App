<?php
require_once "includes/app.php";
$user_id = require_login();
require_valid_post();

$faculty_id = (int) ($_POST["faculty_id"] ?? 0);
$course_id = (int) ($_POST["course_id"] ?? 0);
$rating = (int) number_input($_POST, "rating", 1, 5);
$review = text_input($_POST, "review", 2000);

if (!$rating || $review === ""
    || !fetch_one($conn, "SELECT id FROM faculty WHERE id = ?", "i", [$faculty_id])
    || !fetch_one($conn, "SELECT id FROM courses WHERE id = ?", "i", [$course_id])) {
    set_message("The review was not saved. Fill in every field.", "danger");
    redirect("faculty_reviews.php");
}

try {
    run_query(
        $conn,
        "INSERT INTO reviews (user_id, faculty_id, course_id, rating, review) VALUES (?, ?, ?, ?, ?)",
        "iiiis",
        [$user_id, $faculty_id, $course_id, $rating, $review]
    );
    set_message("Review submitted.");
} catch (mysqli_sql_exception $error) {
    if ($error->getCode() !== DUPLICATE_ENTRY) {
        throw $error;
    }
    set_message("You have already reviewed this faculty member for this course.", "danger");
}
redirect("faculty_reviews.php?faculty=" . $faculty_id);
