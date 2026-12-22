<?php
require_once "includes/app.php";
$user_id = require_login();
$enrollments = get_enrollments($conn, $user_id);
$selected_id = (int) ($_GET["course"] ?? 0);
$oldest_first = ($_GET["sort"] ?? "") === "oldest";
$search = text_input($_GET, "search", 100);

$sql = "SELECT notes.id, notes.title, notes.lecture_date, notes.updated_at, courses.id AS course_id, courses.course_code,
               first_page.id AS image_id,
               (SELECT COUNT(*) FROM note_pages WHERE note_pages.note_id = notes.id) AS page_count
        FROM notes
        JOIN enrollments ON enrollments.id = notes.enrollment_id
        JOIN courses ON courses.id = enrollments.course_id
        LEFT JOIN note_pages AS first_page ON first_page.note_id = notes.id AND first_page.page_number = 1
        WHERE enrollments.user_id = ?";
$types = "i";
$values = [$user_id];
if ($selected_id) {
    $sql .= " AND enrollments.id = ?";
    $types .= "i";
    $values[] = $selected_id;
}
if ($search !== "") {
    // Looks in the note's name and in anything typed on its pages.
    $sql .= " AND (notes.title LIKE ? OR EXISTS (SELECT 1 FROM note_pages WHERE note_pages.note_id = notes.id AND note_pages.typed_text LIKE ?))";
    $types .= "ss";
    $pattern = "%" . addcslashes($search, "%_\\") . "%";
    array_push($values, $pattern, $pattern);
}
$direction = $oldest_first ? "ASC" : "DESC";
$notes = fetch_all($conn, $sql . " ORDER BY notes.lecture_date $direction, notes.id $direction", $types, $values);

$by_date = [];
foreach ($notes as $note) {
    $by_date[$note["lecture_date"]][] = $note;
}

$page_title = "Notes";
$active_page = "notes.php";
include "includes/header.php";
?>
<div class="page-header">
    <h1>Notes</h1>
    <?php if ($enrollments): ?>
    <a class="btn btn-primary" href="note_editor.php<?= $selected_id ? "?course=" . $selected_id : "" ?>">New note</a>
    <?php endif; ?>
</div>

<?php if (!$enrollments): ?>
<p class="empty">Notes belong to a course. <a href="dashboard.php">Add a course</a> first.</p>
<?php else: ?>
<form method="get" class="row g-2 mb-4">
    <div class="col-12 col-md">
        <input type="search" name="search" class="form-control" aria-label="Search notes" placeholder="Search names and typed text" value="<?= e($search) ?>" maxlength="100">
    </div>
    <div class="col-6 col-md-auto">
        <select name="course" class="form-select" aria-label="Course" onchange="this.form.submit()">
            <option value="">All courses</option>
            <?php foreach ($enrollments as $course): ?>
            <option value="<?= $course["id"] ?>" <?= $course["id"] === $selected_id ? "selected" : "" ?>><?= e($course["course_code"] . ", " . $course["term"] . " " . $course["year"]) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-6 col-md-auto">
        <select name="sort" class="form-select" aria-label="Order" onchange="this.form.submit()">
            <option value="">Newest first</option>
            <option value="oldest" <?= $oldest_first ? "selected" : "" ?>>Oldest first</option>
        </select>
    </div>
    <div class="col-12 col-md-auto"><button type="submit" class="btn btn-outline-primary w-100">Search</button></div>
</form>

<?php if (!$notes): ?>
<p class="empty"><?= $search !== "" ? "No notes match your search." : "No notes here yet. Start one with New note." ?></p>
<?php endif; ?>

<?php foreach ($by_date as $date => $day_notes): ?>
<section>
    <h2 class="note-day"><?= date("l, j F Y", strtotime($date)) ?></h2>
    <div class="note-grid">
        <?php foreach ($day_notes as $note): ?>
        <div class="note-item">
            <a class="note-card" href="note_editor.php?id=<?= $note["id"] ?>">
                <?php if ($note["image_id"]): ?>
                <img class="note-thumb" src="note_image.php?id=<?= $note["image_id"] ?>&amp;v=<?= strtotime($note["updated_at"]) ?>" alt="" loading="lazy">
                <?php else: ?>
                <span class="note-thumb"></span>
                <?php endif; ?>
                <span class="d-block fw-semibold mt-2 break-text"><?= e($note["title"]) ?></span>
                <span class="d-flex align-items-center gap-2 mt-1 small text-secondary"><span class="badge tag <?= course_color($note["course_id"]) ?>"><?= e($note["course_code"]) ?></span><?= $note["page_count"] ?> <?= $note["page_count"] === 1 ? "page" : "pages" ?></span>
            </a>
        </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endforeach; ?>
<?php endif; ?>
<?php include "includes/footer.php"; ?>
