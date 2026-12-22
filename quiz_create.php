<?php
// Makes a quiz from the chosen notes, photos and book pages, then answers with its id.
define("JSON_RESPONSE", true);
require_once "includes/app.php";
require_once "includes/quiz_data.php";
require_once "includes/ai/quiz_writer.php";
$user_id = require_login();
require_valid_post();

const MAX_IMAGES = 20; // PHP accepts at most 20 files at once unless php.ini is changed
const MAX_IMAGE_BYTES = 4 * 1024 * 1024;

$settings = ai_settings($config);
if (!$settings) {
    send_json(["error" => "No AI has been set up for this app yet."], 503);
}
// PHP drops the whole form when it is bigger than post_max_size in php.ini.
if (!$_POST) {
    send_json(["error" => "That is too much to upload at once. Choose fewer photos or pages."], 413);
}

$enrollment_id = (int) ($_POST["enrollment_id"] ?? 0);
$question_count = (int) number_input($_POST, "question_count", 3, 20);
$style = text_input($_POST, "style", 20);
$difficulty = text_input($_POST, "difficulty", 20);
$enrollment = fetch_one($conn, "SELECT id FROM enrollments WHERE id = ? AND user_id = ?", "ii", [$enrollment_id, $user_id]);
if (!$enrollment || !$question_count || !isset(QUIZ_STYLES[$style]) || !isset(QUIZ_DIFFICULTIES[$difficulty])) {
    send_json(["error" => "Choose one of your courses and between 3 and 20 questions."], 422);
}

$texts = [];
$images = [];
$material = [];

// Notes taken in the app. Every page is a picture, and some also have typed text.
$note_ids = is_array($_POST["note_ids"] ?? null) ? array_unique(array_map("intval", array_filter($_POST["note_ids"], "is_scalar"))) : [];
$note_count = 0;
foreach ($note_ids as $note_id) {
    $pages = fetch_all(
        $conn,
        "SELECT notes.title, note_pages.page_number, note_pages.typed_text, note_pages.image
         FROM notes
         JOIN enrollments ON enrollments.id = notes.enrollment_id
         JOIN note_pages ON note_pages.note_id = notes.id
         WHERE notes.id = ? AND enrollments.user_id = ?
         ORDER BY note_pages.page_number",
        "ii",
        [$note_id, $user_id]
    );
    foreach ($pages as $page) {
        $label = "Note \"" . $page["title"] . "\", page " . $page["page_number"];
        if ((string) $page["image"] !== "") {
            $images[] = ["label" => $label, "type" => "image/jpeg", "data" => base64_encode($page["image"])];
        }
        if (trim((string) $page["typed_text"]) !== "") {
            $texts[] = ["label" => $label, "text" => $page["typed_text"]];
        }
    }
    $note_count += $pages ? 1 : 0;
}
if ($note_count) {
    $material[] = $note_count . ($note_count === 1 ? " note" : " notes");
}

// Photos of written notes, and book pages that the browser turned into pictures.
$book_name = text_input($_POST, "book_name", 150) ?: "Reference book";
foreach (["photos" => "photo", "book_pages" => "book page"] as $field => $name) {
    $files = $_FILES[$field] ?? null;
    if (!is_array($files["tmp_name"] ?? null)) {
        continue;
    }
    $count = 0;
    foreach ($files["tmp_name"] as $index => $path) {
        $is_uploaded = $files["error"][$index] === UPLOAD_ERR_OK && $files["size"][$index] <= MAX_IMAGE_BYTES;
        $type = $is_uploaded ? (new finfo(FILEINFO_MIME_TYPE))->file($path) : "";
        if (!in_array($type, ["image/jpeg", "image/png", "image/webp"], true)) {
            send_json(["error" => "One of the pictures could not be uploaded. Use JPEG, PNG or WebP pictures under 4 MB."], 422);
        }
        $count++;
        $page_number = (int) ($_POST["book_page_numbers"][$index] ?? 0);
        $label = $field === "photos" ? "Photo " . $count . " of written notes" : $book_name . ", page " . $page_number;
        $images[] = ["label" => $label, "type" => $type, "data" => base64_encode(file_get_contents($path))];
    }
    if ($count) {
        $material[] = $count . " " . $name . ($count === 1 ? "" : "s") . ($field === "book_pages" ? " from " . $book_name : "");
    }
}

if (!$texts && !$images) {
    send_json(["error" => "Choose at least one note, photo or book page."], 422);
}
if (count($images) > MAX_IMAGES) {
    send_json(["error" => "A quiz can use up to " . MAX_IMAGES . " pages and photos in total. You chose " . count($images) . "."], 422);
}
if (!use_ai_request($conn, $user_id, (int) ($settings["daily_limit"] ?? 10))) {
    send_json(["error" => "You have reached today's limit for new quizzes. You can still practise the ones you have."], 429);
}

// Writing a quiz can take a minute or two. Close the session so the student's other pages keep working meanwhile.
session_write_close();
set_time_limit(300);

try {
    $quiz = write_quiz($settings, $texts, $images, $question_count, $style, $difficulty);
} catch (AiError $error) {
    send_json(["error" => $error->getMessage()], 502);
}
send_json(["quiz_id" => save_quiz($conn, $enrollment_id, $quiz, implode(", ", $material), $difficulty)]);
