<?php
require_once "includes/app.php";
$user_id = require_login();
$enrollments = get_enrollments($conn, $user_id);
if (!$enrollments) {
    set_message("Add a course first, then you can take notes for it.", "danger");
    redirect("dashboard.php");
}

$note_id = (int) ($_GET["id"] ?? 0);
if ($note_id) {
    $note = fetch_one(
        $conn,
        "SELECT notes.id, notes.title, notes.lecture_date, notes.enrollment_id
         FROM notes
         JOIN enrollments ON enrollments.id = notes.enrollment_id
         WHERE notes.id = ? AND enrollments.user_id = ?",
        "ii",
        [$note_id, $user_id]
    );
    if (!$note) {
        set_message("That note was not found.", "danger");
        redirect("notes.php");
    }
    $pages = array_map(
        fn($page) => ["paper" => $page["paper"], "drawing" => json_decode($page["drawing"])],
        fetch_all($conn, "SELECT paper, drawing FROM note_pages WHERE note_id = ? ORDER BY page_number", "i", [$note_id])
    );
} else {
    $note = ["id" => 0, "title" => "", "lecture_date" => date("Y-m-d"), "enrollment_id" => (int) ($_GET["course"] ?? 0)];
    $pages = [];
}

$tools = [
    "pen" => ["Pen", "bi-pen"],
    "marker" => ["Highlighter", "bi-highlighter"],
    "eraser" => ["Eraser: removes whole strokes", "bi-eraser"],
    "text" => ["Text", "bi-type"],
    "line" => ["Line", "bi-slash-lg"],
    "arrow" => ["Arrow", "bi-arrow-up-right"],
    "rect" => ["Rectangle", "bi-square"],
    "oval" => ["Circle", "bi-circle"],
    "hand" => ["Move the page", "bi-arrows-move"],
];
$colors = ["#15201b" => "Black", "#1d4ed8" => "Blue", "#c62828" => "Red", "#0b7a55" => "Green", "#e07b00" => "Orange", "#7b3fc4" => "Purple"];
$sizes = ["thin" => ["Thin", "5px"], "medium" => ["Medium", "9px"], "thick" => ["Thick", "14px"]];

$page_title = $note["title"] ?: "New note";
$active_page = "notes.php";
$page_script = "note_editor.js";
include "includes/header.php";
?>
<form id="noteDetails" class="editor-details">
    <input type="text" id="noteTitle" class="form-control editor-title" aria-label="Note name" placeholder="Name this lecture note" value="<?= e($note["title"]) ?>" maxlength="200" required>
    <select id="noteCourse" class="form-select" aria-label="Course">
        <?php foreach ($enrollments as $course): ?>
        <option value="<?= $course["id"] ?>" <?= $course["id"] === $note["enrollment_id"] ? "selected" : "" ?>><?= e($course["course_code"] . ", " . $course["term"] . " " . $course["year"]) ?></option>
        <?php endforeach; ?>
    </select>
    <input type="date" id="noteDate" class="form-control" aria-label="Lecture date" value="<?= e($note["lecture_date"]) ?>" required>
    <div class="d-flex align-items-center gap-2">
        <button type="submit" class="btn btn-primary">Save</button>
        <span id="saveState" class="save-state" role="status"></span>
    </div>
</form>

<div class="toolbar" role="toolbar" aria-label="Drawing tools">
    <div class="tool-group">
        <?php foreach ($tools as $tool => [$label, $icon]): ?>
        <button type="button" class="tool" data-tool="<?= $tool ?>" aria-pressed="false" aria-label="<?= $label ?>" title="<?= $label ?>"><i class="bi <?= $icon ?>"></i></button>
        <?php endforeach; ?>
    </div>
    <div class="tool-group">
        <?php foreach ($colors as $color => $label): ?>
        <button type="button" class="tool swatch" data-color="<?= $color ?>" style="--color: <?= $color ?>" aria-pressed="false" aria-label="<?= $label ?>" title="<?= $label ?>"></button>
        <?php endforeach; ?>
    </div>
    <div class="tool-group">
        <?php foreach ($sizes as $size => [$label, $dot]): ?>
        <button type="button" class="tool size-dot" data-size="<?= $size ?>" style="--size: <?= $dot ?>" aria-pressed="false" aria-label="<?= $label ?>" title="<?= $label ?>"></button>
        <?php endforeach; ?>
    </div>
    <div class="tool-group">
        <button type="button" class="tool" id="undo" aria-label="Undo" title="Undo (Ctrl+Z)"><i class="bi bi-arrow-counterclockwise"></i></button>
        <button type="button" class="tool" id="redo" aria-label="Redo" title="Redo (Ctrl+Shift+Z)"><i class="bi bi-arrow-clockwise"></i></button>
        <button type="button" class="tool" id="zoomOut" aria-label="Zoom out" title="Zoom out"><i class="bi bi-zoom-out"></i></button>
        <button type="button" class="tool" id="zoomIn" aria-label="Zoom in" title="Zoom in"><i class="bi bi-zoom-in"></i></button>
    </div>
    <select id="paper" class="form-select form-select-sm w-auto" aria-label="Paper">
        <option value="ruled">Ruled</option>
        <option value="grid">Grid</option>
        <option value="plain">Plain</option>
    </select>
</div>

<div class="sheet-area" id="sheetArea">
    <div class="sheet" id="sheet">
        <canvas id="pageCanvas" aria-label="Note page"></canvas>
        <canvas id="liveCanvas"></canvas>
    </div>
</div>

<div class="page-nav">
    <button type="button" class="btn btn-icon" id="previousPage" aria-label="Previous page"><i class="bi bi-chevron-left"></i></button>
    <span id="pageLabel" class="numbers"></span>
    <button type="button" class="btn btn-icon" id="nextPage" aria-label="Next page"><i class="bi bi-chevron-right"></i></button>
    <button type="button" class="btn btn-sm btn-outline-primary" id="addPage">Add page</button>
    <button type="button" class="btn btn-sm btn-quiet-danger" id="deletePage" data-bs-toggle="modal" data-bs-target="#deletePageModal">Delete page</button>
    <button type="button" class="btn btn-sm btn-quiet-danger" id="deleteNote" data-bs-toggle="modal" data-bs-target="#deleteNoteModal" <?= $note_id ? "" : "hidden" ?>>Delete note</button>
</div>

<div class="modal fade" id="deletePageModal" tabindex="-1" aria-labelledby="deletePageTitle" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="deletePageTitle">Delete this page?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">Everything on this page will be lost. This cannot be undone.</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDeletePage" data-bs-dismiss="modal">Delete page</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="deleteNoteModal" tabindex="-1" aria-labelledby="deleteNoteTitle" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" id="deleteNoteForm" action="notes_process.php" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $note_id ?>">
            <div class="modal-header">
                <h2 class="modal-title" id="deleteNoteTitle">Delete this note?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">All its pages will be deleted. This cannot be undone.</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" name="delete" class="btn btn-danger">Delete note</button>
            </div>
        </form>
    </div>
</div>

<script id="noteData" type="application/json"><?= json_encode(["id" => $note["id"], "pages" => $pages], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<?php include "includes/footer.php"; ?>
