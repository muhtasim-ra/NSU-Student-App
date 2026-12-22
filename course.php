<?php
require_once "includes/app.php";
$user_id = require_login();
$enrollment_id = (int) ($_GET["id"] ?? 0);
$course = get_enrollment($conn, $user_id, $enrollment_id);
if (!$course) {
    set_message("That course was not found.", "danger");
    redirect("dashboard.php");
}

$components = fetch_all(
    $conn,
    "SELECT grade_components.id, grade_components.name, grade_components.weight, component_scores.earned
     FROM grade_components
     LEFT JOIN component_scores ON component_scores.component_id = grade_components.id
     WHERE grade_components.enrollment_id = ?
     ORDER BY grade_components.id",
    "i",
    [$enrollment_id]
);
$marks = [];
foreach (fetch_all(
    $conn,
    "SELECT marks.* FROM marks JOIN grade_components ON grade_components.id = marks.component_id WHERE grade_components.enrollment_id = ? ORDER BY marks.id",
    "i",
    [$enrollment_id]
) as $mark) {
    $marks[$mark["component_id"]][] = $mark;
}
$history = fetch_all(
    $conn,
    "SELECT mark_history.*, grade_components.name AS component_name
     FROM mark_history
     JOIN grade_components ON grade_components.id = mark_history.component_id
     WHERE grade_components.enrollment_id = ?
     ORDER BY mark_history.id DESC LIMIT 10",
    "i",
    [$enrollment_id]
);
$letters = array_column(fetch_all($conn, "SELECT letter FROM grade_scale ORDER BY min_score DESC"), "letter");

// Shows 20 instead of 20.00, but keeps 17.5.
function short_number($number)
{
    return (string) (float) $number;
}

$page_title = $course["course_code"];
$active_page = "dashboard.php";
$page_script = "course.js";
include "includes/header.php";
?>
<div class="page-header">
    <div>
        <span class="badge tag mb-2 <?= course_color($course["course_id"]) ?>"><?= e($course["course_code"]) ?></span>
        <h1><?= e($course["course_name"]) ?></h1>
        <p><?= e($course["term"] . " " . $course["year"] . ", " . $course["faculty_name"]) ?></p>
    </div>
    <a class="btn btn-outline-primary" href="notes.php?course=<?= $enrollment_id ?>">Lecture notes</a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="section-header">
            <h2>Marks</h2>
            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#weightsModal">Change weights</button>
        </div>
        <?php foreach ($components as $component): ?>
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between gap-3">
                    <h2><?= e($component["name"]) ?></h2>
                    <span class="text-secondary numbers text-nowrap"><?= $component["earned"] === null ? "No marks yet" : short_number(round($component["earned"], 2)) ?> / <?= short_number($component["weight"]) ?></span>
                </div>
                <?php foreach ($marks[$component["id"]] ?? [] as $mark): ?>
                <div class="d-flex align-items-center gap-2 mt-2">
                    <span class="break-text"><?= e($mark["title"]) ?></span>
                    <span class="ms-auto numbers text-nowrap"><?= short_number($mark["score"]) ?> out of <?= short_number($mark["max_score"]) ?></span>
                    <button type="button" class="btn btn-sm btn-icon" aria-label="Edit <?= e($mark["title"]) ?>" data-bs-toggle="modal" data-bs-target="#markModal"
                        data-fill-mark_id="<?= $mark["id"] ?>"
                        data-fill-title="<?= e($mark["title"]) ?>"
                        data-fill-score="<?= short_number($mark["score"]) ?>"
                        data-fill-max_score="<?= short_number($mark["max_score"]) ?>"><i class="bi bi-pencil-square"></i></button>
                    <form action="marks_process.php" method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="enrollment_id" value="<?= $enrollment_id ?>">
                        <input type="hidden" name="mark_id" value="<?= $mark["id"] ?>">
                        <button type="submit" name="delete_mark" class="btn btn-sm btn-icon btn-quiet-danger" aria-label="Delete <?= e($mark["title"]) ?>"><i class="bi bi-trash"></i></button>
                    </form>
                </div>
                <?php endforeach; ?>
                <form action="marks_process.php" method="post" class="row g-2 mt-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="enrollment_id" value="<?= $enrollment_id ?>">
                    <input type="hidden" name="component_id" value="<?= $component["id"] ?>">
                    <div class="col-12 col-sm">
                        <input type="text" name="title" class="form-control form-control-sm" aria-label="Name" maxlength="100" value="<?= e($component["name"] . " " . (count($marks[$component["id"]] ?? []) + 1)) ?>" required>
                    </div>
                    <div class="col-4 col-sm-2"><input type="number" name="score" class="form-control form-control-sm" aria-label="Score" placeholder="Score" min="0" max="1000" step="0.01" required></div>
                    <div class="col-4 col-sm-2"><input type="number" name="max_score" class="form-control form-control-sm" aria-label="Out of" placeholder="Out of" min="0.01" max="1000" step="0.01" required></div>
                    <div class="col-4 col-sm-auto"><button type="submit" name="add_mark" class="btn btn-sm btn-outline-primary w-100">Add</button></div>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-body">
                <h2 class="mb-3">Grade</h2>
                <?php if ($course["letter"] === null): ?>
                <p class="text-secondary">Add a mark to see your grade.</p>
                <?php else: ?>
                <div class="stat"><?= e($course["letter"]) ?></div>
                <p class="text-secondary numbers mb-0">
                    <?php if ($course["final_letter"] !== null): ?>
                    Official grade
                    <?php elseif ($course["is_final"]): ?>
                    <?= short_number($course["score"]) ?> out of 100
                    <?php else: ?>
                    <?= short_number($course["score"]) ?>% on the <?= short_number($course["weight_marked"]) ?> marks graded so far
                    <?php endif; ?>
                </p>
                <?php endif; ?>
                <hr>
                <form action="marks_process.php" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="enrollment_id" value="<?= $enrollment_id ?>">
                    <label for="final_letter" class="form-label">Official grade</label>
                    <div class="d-flex gap-2">
                        <select id="final_letter" name="final_letter" class="form-select">
                            <option value="">Not published</option>
                            <?php foreach ($letters as $letter): ?>
                            <option <?= $letter === $course["final_letter"] ? "selected" : "" ?>><?= $letter ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" name="save_final" class="btn btn-outline-primary">Save</button>
                    </div>
                    <div class="form-text">This replaces the calculated grade in your CGPA.</div>
                </form>
            </div>
        </div>
        <?php if ($history): ?>
        <div class="card">
            <div class="card-body">
                <h2 class="mb-3">Recent changes</h2>
                <?php foreach ($history as $change): ?>
                <p class="mb-2 small numbers">
                    <span class="fw-semibold break-text"><?= e($change["title"]) ?></span><br>
                    <?= e($change["old_result"]) ?> <?= $change["new_result"] === null ? "was deleted" : "changed to " . e($change["new_result"]) ?>
                </p>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="modal fade" id="markModal" tabindex="-1" aria-labelledby="markModalTitle" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" action="marks_process.php" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="enrollment_id" value="<?= $enrollment_id ?>">
            <input type="hidden" name="mark_id">
            <div class="modal-header">
                <h2 class="modal-title" id="markModalTitle">Edit mark</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <label for="markTitle" class="form-label">Name</label>
                <input type="text" id="markTitle" name="title" class="form-control mb-3" maxlength="100" required>
                <div class="row">
                    <div class="col"><label for="markScore" class="form-label">Score</label><input type="number" id="markScore" name="score" class="form-control" min="0" max="1000" step="0.01" required></div>
                    <div class="col"><label for="markMax" class="form-label">Out of</label><input type="number" id="markMax" name="max_score" class="form-control" min="0.01" max="1000" step="0.01" required></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" name="edit_mark" class="btn btn-primary">Save changes</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="weightsModal" tabindex="-1" aria-labelledby="weightsModalTitle" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" id="weightsForm" action="marks_process.php" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="enrollment_id" value="<?= $enrollment_id ?>">
            <div class="modal-header">
                <h2 class="modal-title" id="weightsModalTitle">Change weights</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="text-secondary">Copy these from your course outline. They must add up to 100. Removing a part also deletes its marks.</p>
                <div id="weightRows">
                    <?php foreach ($components as $component): ?>
                    <div class="d-flex gap-2 mb-2 weight-row">
                        <input type="hidden" name="component_ids[]" value="<?= $component["id"] ?>">
                        <input type="text" name="names[]" class="form-control" aria-label="Name" maxlength="50" value="<?= e($component["name"]) ?>" required>
                        <input type="number" name="weights[]" class="form-control w-auto" aria-label="Weight" min="0.01" max="100" step="0.01" value="<?= short_number($component["weight"]) ?>" required>
                        <button type="button" class="btn btn-icon btn-quiet-danger" aria-label="Remove"><i class="bi bi-trash"></i></button>
                    </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" id="addWeight" class="btn btn-sm btn-outline-primary">Add part</button>
                <p class="mt-3 mb-0 numbers" aria-live="polite">Total: <strong id="weightTotal"></strong></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" name="save_weights" class="btn btn-primary">Save weights</button>
            </div>
        </form>
    </div>
</div>
<?php include "includes/footer.php"; ?>
