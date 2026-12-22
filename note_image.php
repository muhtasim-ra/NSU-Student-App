<?php
// Sends one page of a note as a JPEG, only to the student who owns it.
require_once "includes/app.php";
$user_id = require_login();

$page = fetch_one(
    $conn,
    "SELECT note_pages.image
     FROM note_pages
     JOIN notes ON notes.id = note_pages.note_id
     JOIN enrollments ON enrollments.id = notes.enrollment_id
     WHERE note_pages.id = ? AND enrollments.user_id = ?",
    "ii",
    [(int) ($_GET["id"] ?? 0), $user_id]
);
if (!$page) {
    stop_with_error("Page not found.", 404);
}
header("Content-Type: image/jpeg");
header("X-Content-Type-Options: nosniff");
header("Cache-Control: private, max-age=86400");
echo $page["image"];
