<?php
require_once "includes/app.php";
$user_id = require_login();
$courses = get_user_courses($conn, $user_id);
$grades = fetch_all(
    $conn,
    "SELECT courses.course_code, courses.course_name, grades.total_score, grades.letter_grade, grades.grade_point
     FROM grades
     JOIN courses ON grades.course_id = courses.id
     WHERE grades.user_id = ?
     ORDER BY courses.course_code",
    "i",
    [$user_id]
);

$page_title = "Grade tracker";
$active_page = "grade_tracker.php";
$page_script = "grade_tracker.js";
include "includes/header.php";
?>
<div class="page-header"><h1>Grade tracker</h1></div>

<?php if (!$courses): ?>
<p class="empty">Grades belong to a course. <a href="dashboard.php">Add a course</a> first.</p>
<?php else: ?>
<div class="row g-4">
    <div class="col-lg-7">
        <form id="gradeForm" class="card">
            <div class="card-body">
                <h2 class="mb-3">Enter marks</h2>
                <div class="mb-3">
                    <label for="course_id" class="form-label">Course</label>
                    <select id="course_id" name="course_id" class="form-select" required>
                        <?php foreach ($courses as $course): ?>
                        <option value="<?= (int) $course["id"] ?>"><?= e($course["course_code"] . " - " . $course["course_name"]) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row">
                    <div class="col-sm-4 mb-3">
                        <label for="attendance" class="form-label">Attendance (10)</label>
                        <input type="number" id="attendance" name="attendance" class="form-control" min="0" max="10" step="0.01" required>
                    </div>
                    <div class="col-sm-4 mb-3">
                        <label for="midterm" class="form-label">Midterm (25)</label>
                        <input type="number" id="midterm" name="midterm" class="form-control" min="0" max="25" step="0.01" required>
                    </div>
                    <div class="col-sm-4 mb-3">
                        <label for="final_exam" class="form-label">Final (35)</label>
                        <input type="number" id="final_exam" name="final_exam" class="form-control" min="0" max="35" step="0.01" required>
                    </div>
                </div>
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="form-label mb-0">Quizzes (each out of 20, averaged)</span>
                        <button type="button" class="btn btn-sm btn-outline-primary" data-add-mark="quizzes" data-max="20" data-label="Quiz">Add quiz</button>
                    </div>
                    <div id="quizzes" class="mark-list"></div>
                </div>
                <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="form-label mb-0">Assignments (each out of 10, averaged)</span>
                        <button type="button" class="btn btn-sm btn-outline-primary" data-add-mark="assignments" data-max="10" data-label="Assignment">Add assignment</button>
                    </div>
                    <div id="assignments" class="mark-list"></div>
                </div>
                <button type="submit" class="btn btn-primary">Save grade</button>
            </div>
        </form>
    </div>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-body">
                <h2 class="mb-3">Saved grades</h2>
                <?php if (!$grades): ?>
                <p class="mb-0 text-secondary">No grades saved yet.</p>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead><tr><th>Course</th><th class="text-end">Score</th><th>Grade</th><th class="text-end">Points</th></tr></thead>
                        <tbody>
                            <?php foreach ($grades as $grade): ?>
                            <tr>
                                <td><?= e($grade["course_code"]) ?></td>
                                <td class="text-end"><?= e($grade["total_score"]) ?></td>
                                <td><?= e($grade["letter_grade"]) ?></td>
                                <td class="text-end"><?= e($grade["grade_point"]) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
<?php include "includes/footer.php"; ?>
