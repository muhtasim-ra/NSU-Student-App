<?php
// Saves one page of a note: the strokes for editing, and a finished JPEG for viewing.
define("JSON_RESPONSE", true);
require_once "includes/app.php";
$user_id = require_login();
require_valid_post();

// XAMPP's MySQL refuses single queries over 1 MB. The strokes and the image are saved
// in separate queries, and each one stays below that limit.
define("MAX_PAGE_BYTES", 900 * 1024);

$data = json_input();
$note_id = (int) ($data["note_id"] ?? 0);
$page_number = (int) number_input($data, "page_number", 1, 200);
$paper = text_input($data, "paper", 10);
$drawing = $data["drawing"] ?? null;
$typed_text = text_input($data, "typed_text", 20000);
$image = base64_decode(is_string($data["image"] ?? null) ? $data["image"] : "", true);

if (!fetch_one($conn, "SELECT notes.id FROM notes JOIN enrollments ON enrollments.id = notes.enrollment_id WHERE notes.id = ? AND enrollments.user_id = ?", "ii", [$note_id, $user_id])) {
    send_json(["error" => "This note no longer exists."], 404);
}
if (!$page_number || !in_array($paper, ["plain", "ruled", "grid"], true) || !is_array($drawing) || !array_is_list($drawing)) {
    send_json(["error" => "This page could not be read."], 422);
}
$size = $image ? @getimagesizefromstring($image) : false;
if (!$size || $size[2] !== IMAGETYPE_JPEG || $size[0] !== 1000 || $size[1] !== 1414) {
    send_json(["error" => "This page could not be read."], 422);
}
$drawing = json_encode($drawing, JSON_UNESCAPED_UNICODE);
if (strlen($drawing) > MAX_PAGE_BYTES || strlen($image) > MAX_PAGE_BYTES) {
    send_json(["error" => "Page " . $page_number . " is full. Undo a little and continue on a new page."], 413);
}

in_transaction($conn, function () use ($conn, $note_id, $page_number, $paper, $drawing, $typed_text, $image) {
    run_query(
        $conn,
        "INSERT INTO note_pages (note_id, page_number, paper, drawing, typed_text, image)
         VALUES (?, ?, ?, ?, ?, '')
         ON DUPLICATE KEY UPDATE paper = VALUES(paper), drawing = VALUES(drawing), typed_text = VALUES(typed_text)",
        "iisss",
        [$note_id, $page_number, $paper, $drawing, $typed_text]
    );
    run_query($conn, "UPDATE note_pages SET image = ? WHERE note_id = ? AND page_number = ?", "sii", [$image, $note_id, $page_number]);
    run_query($conn, "UPDATE notes SET updated_at = CURRENT_TIMESTAMP WHERE id = ?", "i", [$note_id]);
});
send_json(["saved" => true]);
