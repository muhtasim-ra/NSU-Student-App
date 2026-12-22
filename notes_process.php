<?php
require_once "includes/app.php";
$user_id = require_login();
require_valid_post();

if (isset($_POST["delete_note"])) {
    run_query($conn, "DELETE FROM notes WHERE id = ? AND user_id = ?", "ii", [(int) ($_POST["id"] ?? 0), $user_id]);
    set_message("Note deleted.");
    redirect("notes.php");
}

$title = text_input($_POST, "title", 200);
$content = text_input($_POST, "content", 15000);
$note_type = text_input($_POST, "note_type", 20);
$course_id = (int) ($_POST["course_id"] ?? 0);

if ($title === "" || $content === "" || !in_array($note_type, ["lecture", "assignment", "topic", "exam"], true) || !user_owns_course($conn, $user_id, $course_id)) {
    set_message("The note was not saved. Fill in every field, choose one of your courses, and keep the note under 15,000 characters.", "danger");
    redirect("notes.php");
}

if (isset($_POST["add_note"])) {
    run_query(
        $conn,
        "INSERT INTO notes (user_id, course_id, title, content, note_type) VALUES (?, ?, ?, ?, ?)",
        "iisss",
        [$user_id, $course_id, $title, $content, $note_type]
    );
    set_message("Note added.");
} elseif (isset($_POST["update"])) {
    run_query(
        $conn,
        "UPDATE notes SET title = ?, content = ?, note_type = ?, course_id = ? WHERE id = ? AND user_id = ?",
        "sssiii",
        [$title, $content, $note_type, $course_id, (int) ($_POST["id"] ?? 0), $user_id]
    );
    set_message("Note updated.");
}
redirect("notes.php?course_id=" . $course_id);
