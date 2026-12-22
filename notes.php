<?php
require_once "includes/app.php";
$user_id = require_login();

$note_types = ["lecture" => "Lecture", "assignment" => "Assignment", "topic" => "Topic", "exam" => "Exam prep"];
$courses = get_user_courses($conn, $user_id);
$course_id = (int) ($_GET["course_id"] ?? 0);
$type = $_GET["type"] ?? "";
if (!is_string($type) || !isset($note_types[$type])) {
    $type = "";
}

$sql = "SELECT notes.*, courses.course_code
        FROM notes
        JOIN courses ON notes.course_id = courses.id
        WHERE notes.user_id = ?";
$value_types = "i";
$values = [$user_id];
if ($course_id) {
    $sql .= " AND notes.course_id = ?";
    $value_types .= "i";
    $values[] = $course_id;
}
$notes = fetch_all($conn, $sql . " ORDER BY notes.created_at DESC, notes.id DESC", $value_types, $values);

// Count before filtering by category, so every category shows its real total.
$type_counts = array_count_values(array_column($notes, "note_type"));
$total_notes = count($notes);
if ($type) {
    $notes = array_filter($notes, fn($note) => $note["note_type"] === $type);
}

function notes_link($course_id, $type)
{
    return e("notes.php?" . http_build_query(array_filter(["course_id" => $course_id, "type" => $type])));
}

$page_title = "Notes";
$active_page = "notes.php";
include "includes/header.php";
?>
<div class="page-header">
    <h1>Notes</h1>
    <?php if ($courses): ?>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addNoteModal">Add note</button>
    <?php endif; ?>
</div>

<?php if (!$courses): ?>
<p class="empty">Notes belong to a course. <a href="dashboard.php">Add a course</a> first.</p>
<?php else: ?>
<div class="row g-4">
    <div class="col-md-4 col-lg-3">
        <h2>Course</h2>
        <div class="list-group mb-4">
            <a href="<?= notes_link(0, $type) ?>" class="list-group-item list-group-item-action <?= $course_id ? "" : "active" ?>">All courses</a>
            <?php foreach ($courses as $course): ?>
            <a href="<?= notes_link($course["id"], $type) ?>" class="list-group-item list-group-item-action <?= (int) $course["id"] === $course_id ? "active" : "" ?>">
                <?= e($course["course_code"]) ?>
                <span class="d-block small"><?= e($course["course_name"]) ?></span>
            </a>
            <?php endforeach; ?>
        </div>
        <h2>Category</h2>
        <div class="list-group">
            <a href="<?= notes_link($course_id, "") ?>" class="list-group-item list-group-item-action d-flex justify-content-between <?= $type ? "" : "active" ?>">All categories <span><?= $total_notes ?></span></a>
            <?php foreach ($note_types as $value => $label): ?>
            <a href="<?= notes_link($course_id, $value) ?>" class="list-group-item list-group-item-action d-flex justify-content-between <?= $type === $value ? "active" : "" ?>"><?= $label ?> <span><?= $type_counts[$value] ?? 0 ?></span></a>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="col-md-8 col-lg-9">
        <?php if (!$notes): ?>
        <p class="empty">No notes here yet.</p>
        <?php endif; ?>
        <div class="row g-4">
            <?php foreach ($notes as $note): ?>
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="badge tag"><?= e($note["course_code"]) ?></span>
                            <span class="small text-secondary"><?= $note_types[$note["note_type"]] ?></span>
                        </div>
                        <h2 class="card-title"><?= e($note["title"]) ?></h2>
                        <p class="small text-secondary"><?= date("j F Y", strtotime($note["created_at"])) ?></p>
                        <p class="card-text"><?= nl2br(e(mb_strimwidth($note["content"], 0, 180, "..."))) ?></p>
                    </div>
                    <div class="card-footer bg-transparent border-0 pt-0 pb-3 d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editNoteModal"
                            data-fill-id="<?= (int) $note["id"] ?>"
                            data-fill-title="<?= e($note["title"]) ?>"
                            data-fill-note_type="<?= e($note["note_type"]) ?>"
                            data-fill-course_id="<?= (int) $note["course_id"] ?>"
                            data-fill-content="<?= e($note["content"]) ?>">Open and edit</button>
                        <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteNoteModal" data-fill-id="<?= (int) $note["id"] ?>">Delete</button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="modal fade" id="addNoteModal" tabindex="-1" aria-labelledby="addNoteTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" action="notes_process.php" method="post">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h2 class="modal-title" id="addNoteTitle">Add note</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body"><?php $id_prefix = "addNoteField"; include "includes/note_fields.php"; ?></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" name="add_note" class="btn btn-primary">Add note</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="editNoteModal" tabindex="-1" aria-labelledby="editNoteTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" action="notes_process.php" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="id">
            <div class="modal-header">
                <h2 class="modal-title" id="editNoteTitle">Edit note</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body"><?php $id_prefix = "editNoteField"; include "includes/note_fields.php"; ?></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" name="update" class="btn btn-primary">Save changes</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="deleteNoteModal" tabindex="-1" aria-labelledby="deleteNoteTitle" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" action="notes_process.php" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="id">
            <div class="modal-header">
                <h2 class="modal-title" id="deleteNoteTitle">Delete this note?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">This cannot be undone.</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" name="delete_note" class="btn btn-danger">Delete note</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
<?php include "includes/footer.php"; ?>
