<?php
define("JSON_RESPONSE", true);
require_once "includes/app.php";
require_login();

// Reviewer names are left out on purpose, so reviews stay anonymous to other students.
send_json(fetch_all(
    $conn,
    "SELECT faculty.name AS faculty_name, reviews.course, reviews.rating, reviews.review
     FROM reviews
     JOIN faculty ON reviews.faculty_id = faculty.id
     ORDER BY reviews.created_at DESC, reviews.id DESC
     LIMIT 50"
));
