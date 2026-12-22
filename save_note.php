<?php
// Creates a note or updates its details. The pages are saved one at a time by save_note_page.php.
define("JSON_RESPONSE", true);
require_once "includes/app.php";
$user_id = require_login();
require_valid_post();

$data = json_input();
$note_id = (int) ($data["note_id"] ?? 0);
$enrollment_id = (int) ($data["enrollment_id"] ?? 0);
$title = text_input($data, "title", 200);
$lecture_date = text_input($data, "lecture_date", 10);
$date = DateTime::createFromFormat("!Y-m-d", $lecture_date);

if ($title === "") {
    send_json(["error" => "Give the note a name of up to 200 characters."], 422);
}
if (!$date || $date->format("Y-m-d") !== $lecture_date) {
    send_json(["error" => "Choose a valid lecture date."], 422);
}
if (!fetch_one($conn, "SELECT id FROM enrollments WHERE id = ? AND user_id = ?", "ii", [$enrollment_id, $user_id])) {
    send_json(["error" => "Choose one of your courses."], 422);
}

if (!$note_id) {
    run_query($conn, "INSERT INTO notes (enrollment_id, title, lecture_date) VALUES (?, ?, ?)", "iss", [$enrollment_id, $title, $lecture_date]);
    send_json(["note_id" => mysqli_insert_id($conn)]);
}

if (!fetch_one($conn, "SELECT notes.id FROM notes JOIN enrollments ON enrollments.id = notes.enrollment_id WHERE notes.id = ? AND enrollments.user_id = ?", "ii", [$note_id, $user_id])) {
    send_json(["error" => "This note no longer exists."], 404);
}
run_query($conn, "UPDATE notes SET enrollment_id = ?, title = ?, lecture_date = ? WHERE id = ?", "issi", [$enrollment_id, $title, $lecture_date, $note_id]);

// Sent after a page was deleted in the editor: drops the leftover pages at the end.
$page_count = (int) ($data["page_count"] ?? 0);
if ($page_count > 0) {
    run_query($conn, "DELETE FROM note_pages WHERE note_id = ? AND page_number > ?", "ii", [$note_id, $page_count]);
}
send_json(["note_id" => $note_id]);
