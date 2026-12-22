<?php
require_once "includes/app.php";
$user_id = require_login();
$enrollments = get_enrollments($conn, $user_id);
$semester = current_semester();
$cgpa = fetch_one($conn, "SELECT cgpa, credits FROM student_cgpa WHERE user_id = ?", "i", [$user_id]);
$note_count = fetch_one(
    $conn,
    "SELECT COUNT(*) AS total FROM notes JOIN enrollments ON enrollments.id = notes.enrollment_id WHERE enrollments.user_id = ?",
    "i",
    [$user_id]
)["total"];
$all_courses = fetch_all($conn, "SELECT course_code, course_name, credit_hours FROM courses ORDER BY course_code");
$all_faculty = fetch_all($conn, "SELECT DISTINCT name FROM faculty ORDER BY name");

$by_semester = [];
foreach ($enrollments as $enrollment) {
    $by_semester[$enrollment["term"] . " " . $enrollment["year"]][] = $enrollment;
}

$page_title = "Courses";
$active_page = "dashboard.php";
$page_script = "dashboard.js";
include "includes/header.php";
?>
<div class="page-header">
    <h1>Courses</h1>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCourseModal">Add course</button>
</div>

<?php if (!$enrollments): ?>
<p class="empty">You have no courses yet. Add one to start taking notes and tracking grades.</p>
<?php else: ?>
<div class="stats numbers">
    <div><div class="stat"><?= e($cgpa["cgpa"] ?? "None yet") ?></div><div class="stat-label">CGPA</div></div>
    <div><div class="stat"><?= e($cgpa["credits"] ?? 0) ?></div><div class="stat-label">Credits graded</div></div>
    <div><div class="stat"><?= $note_count ?></div><div class="stat-label">Lecture notes</div></div>
</div>

<label for="searchInput" class="visually-hidden">Search courses</label>
<input type="search" id="searchInput" class="form-control mb-4" data-search=".course-item" placeholder="Search by code, name or faculty member">
<p id="noMatches" class="empty" hidden>No courses match your search.</p>

<?php foreach ($by_semester as $semester_name => $semester_courses): ?>
<section class="mb-5" data-search-group>
    <div class="section-header"><h2><?= e($semester_name) ?></h2></div>
    <div class="row g-4">
        <?php foreach ($semester_courses as $course): ?>
        <div class="col-md-6 col-xl-4 course-item">
            <div class="card course-card h-100 <?= course_color($course["course_id"]) ?>">
                <div class="course-top">
                    <span><?= e($course["course_code"]) ?></span>
                    <?php if ($course["letter"] !== null): ?>
                    <span><?= e($course["letter"]) ?><?= $course["is_final"] ? "" : " so far" ?></span>
                    <?php endif; ?>
                </div>
                <div class="card-body d-flex flex-column">
                    <h2 class="card-title"><a class="course-title" href="course.php?id=<?= $course["id"] ?>"><?= e($course["course_name"]) ?></a></h2>
                    <p class="card-text text-secondary mb-3 mt-1"><?= e($course["faculty_name"]) ?>, <?= $course["credit_hours"] ?> <?= $course["credit_hours"] === 1 ? "credit" : "credits" ?></p>
                    <div class="d-flex gap-2 mt-auto">
                        <a class="btn btn-sm btn-outline-primary" href="course.php?id=<?= $course["id"] ?>">Marks</a>
                        <a class="btn btn-sm btn-outline-primary" href="notes.php?course=<?= $course["id"] ?>">Notes</a>
                        <button type="button" class="btn btn-sm btn-icon ms-auto" aria-label="Edit <?= e($course["course_code"]) ?>" data-bs-toggle="modal" data-bs-target="#editCourseModal"
                            data-fill-id="<?= $course["id"] ?>"
                            data-fill-course_code="<?= e($course["course_code"]) ?>"
                            data-fill-course_name="<?= e($course["course_name"]) ?>"
                            data-fill-credit_hours="<?= $course["credit_hours"] ?>"
                            data-fill-term="<?= e($course["term"]) ?>"
                            data-fill-year="<?= $course["year"] ?>"
                            data-fill-faculty_name="<?= e($course["faculty_name"]) ?>"
                            data-fill-faculty_email="<?= e($course["faculty_email"]) ?>"><i class="bi bi-pencil-square"></i></button>
                        <button type="button" class="btn btn-sm btn-icon btn-quiet-danger" aria-label="Remove <?= e($course["course_code"]) ?>" data-bs-toggle="modal" data-bs-target="#deleteCourseModal" data-fill-id="<?= $course["id"] ?>"><i class="bi bi-trash"></i></button>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endforeach; ?>
<?php endif; ?>

<datalist id="courseCodes">
    <?php foreach ($all_courses as $course): ?>
    <option value="<?= e($course["course_code"]) ?>" data-name="<?= e($course["course_name"]) ?>" data-credits="<?= $course["credit_hours"] ?>"><?= e($course["course_name"]) ?></option>
    <?php endforeach; ?>
</datalist>
<datalist id="facultyNames">
    <?php foreach ($all_faculty as $faculty): ?>
    <option value="<?= e($faculty["name"]) ?>"></option>
    <?php endforeach; ?>
</datalist>

<?php foreach (["add" => ["Add course", "create", "Add course"], "edit" => ["Edit course", "edit", "Save changes"]] as $id_prefix => [$heading, $action, $button]): ?>
<div class="modal fade" id="<?= $id_prefix ?>CourseModal" tabindex="-1" aria-labelledby="<?= $id_prefix ?>CourseTitle" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" action="courses_process.php" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="id">
            <div class="modal-header">
                <h2 class="modal-title" id="<?= $id_prefix ?>CourseTitle"><?= $heading ?></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body"><?php include "includes/course_fields.php"; ?></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" name="<?= $action ?>" class="btn btn-primary"><?= $button ?></button>
            </div>
        </form>
    </div>
</div>
<?php endforeach; ?>

<div class="modal fade" id="deleteCourseModal" tabindex="-1" aria-labelledby="deleteCourseTitle" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" action="courses_process.php" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="id">
            <div class="modal-header">
                <h2 class="modal-title" id="deleteCourseTitle">Remove this course?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">Your marks and lecture notes for it will be deleted too. This cannot be undone.</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" name="delete" class="btn btn-danger">Remove course</button>
            </div>
        </form>
    </div>
</div>
<?php include "includes/footer.php"; ?>
