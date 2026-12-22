<?php
require_once "includes/app.php";
$user_id = require_login();
$courses = get_user_courses($conn, $user_id);

$page_title = "My courses";
$active_page = "dashboard.php";
$page_script = "dashboard.js";
include "includes/header.php";
?>
<div class="page-header">
    <h1>My courses</h1>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCourseModal">Add course</button>
</div>

<?php if (!$courses): ?>
<p class="empty">You have no courses yet. Add one to start taking notes and tracking grades.</p>
<?php else: ?>
<label for="searchInput" class="visually-hidden">Search courses</label>
<input type="search" id="searchInput" class="form-control mb-4" placeholder="Search by course code, name or instructor">
<p id="noMatches" class="empty" hidden>No courses match your search.</p>
<div class="row g-4">
    <?php foreach ($courses as $course): ?>
    <div class="col-md-6 col-lg-4 course-item">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2">
                    <span class="badge tag"><?= e($course["course_code"]) ?></span>
                    <span class="small text-secondary"><?= e($course["credit_hours"]) ?> <?= (int) $course["credit_hours"] === 1 ? "credit" : "credits" ?></span>
                </div>
                <h2 class="card-title"><?= e($course["course_name"]) ?></h2>
                <p class="card-text mb-0"><?= e($course["instructor_name"]) ?></p>
                <p class="card-text small text-secondary"><?= e($course["instructor_email"]) ?></p>
            </div>
            <div class="card-footer bg-transparent border-0 pt-0 pb-3 d-flex gap-2">
                <a class="btn btn-sm btn-outline-primary" href="notes.php?course_id=<?= (int) $course["id"] ?>">Notes</a>
                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editCourseModal"
                    data-fill-id="<?= (int) $course["id"] ?>"
                    data-fill-course_code="<?= e($course["course_code"]) ?>"
                    data-fill-course_name="<?= e($course["course_name"]) ?>"
                    data-fill-credit_hours="<?= e($course["credit_hours"]) ?>"
                    data-fill-instructor_name="<?= e($course["instructor_name"]) ?>"
                    data-fill-instructor_email="<?= e($course["instructor_email"]) ?>">Edit</button>
                <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteCourseModal" data-fill-id="<?= (int) $course["id"] ?>">Delete</button>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="modal fade" id="addCourseModal" tabindex="-1" aria-labelledby="addCourseTitle" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" action="courses_process.php" method="post">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h2 class="modal-title" id="addCourseTitle">Add course</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body"><?php $id_prefix = "add"; include "includes/course_fields.php"; ?></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" name="create" class="btn btn-primary">Add course</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="editCourseModal" tabindex="-1" aria-labelledby="editCourseTitle" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" action="courses_process.php" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="id">
            <div class="modal-header">
                <h2 class="modal-title" id="editCourseTitle">Edit course</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body"><?php $id_prefix = "edit"; include "includes/course_fields.php"; ?></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" name="edit" class="btn btn-primary">Save changes</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="deleteCourseModal" tabindex="-1" aria-labelledby="deleteCourseTitle" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" action="courses_process.php" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="id">
            <div class="modal-header">
                <h2 class="modal-title" id="deleteCourseTitle">Delete this course?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">Its notes and saved grade will be deleted too. This cannot be undone.</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" name="delete" class="btn btn-danger">Delete course</button>
            </div>
        </form>
    </div>
</div>
<?php include "includes/footer.php"; ?>
