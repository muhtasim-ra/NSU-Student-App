<?php
define("JSON_RESPONSE", true);
require_once "includes/app.php";
$user_id = require_login();
require_valid_post();

$data = json_input();
$faculty_id = (int) ($data["faculty_id"] ?? 0);
$course = strtoupper(text_input($data, "course", 50));
$rating = filter_var($data["rating"] ?? "", FILTER_VALIDATE_INT, ["options" => ["min_range" => 1, "max_range" => 5]]);
$review = text_input($data, "review", 2000);

if ($course === "" || !$rating || $review === "" || !fetch_one($conn, "SELECT id FROM faculty WHERE id = ?", "i", [$faculty_id])) {
    send_json(["error" => "Choose a faculty member and a rating, and fill in the course and review."], 422);
}

try {
    run_query(
        $conn,
        "INSERT INTO reviews (user_id, faculty_id, course, rating, review) VALUES (?, ?, ?, ?, ?)",
        "iisis",
        [$user_id, $faculty_id, $course, $rating, $review]
    );
} catch (mysqli_sql_exception $error) {
    if ($error->getCode() !== DUPLICATE_ENTRY) {
        throw $error;
    }
    send_json(["error" => "You have already reviewed this faculty member for this course."], 409);
}
send_json(["message" => "Review submitted."]);
