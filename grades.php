<?php
require_once "includes/app.php";
$user_id = require_login();
$enrollments = get_enrollments($conn, $user_id);
$cgpa = fetch_one($conn, "SELECT cgpa, credits FROM student_cgpa WHERE user_id = ?", "i", [$user_id]);

// The window functions add up everything from the first semester to the current row.
// Only a student's best attempt at a course counts towards the CGPA.
$semesters = fetch_all(
    $conn,
    "WITH semester_totals AS (
        SELECT semester_id,
               SUM(credit_hours) AS credits,
               SUM(points * credit_hours) AS grade_points,
               SUM(CASE WHEN attempt_rank = 1 THEN credit_hours ELSE 0 END) AS counted_credits,
               SUM(CASE WHEN attempt_rank = 1 THEN points * credit_hours ELSE 0 END) AS counted_points
        FROM final_grades
        WHERE user_id = ?
        GROUP BY semester_id
     )
     SELECT semesters.term, semesters.year, semester_totals.credits,
            ROUND(semester_totals.grade_points / semester_totals.credits, 2) AS gpa,
            ROUND(SUM(counted_points) OVER (ORDER BY semesters.year, semesters.term)
                / NULLIF(SUM(counted_credits) OVER (ORDER BY semesters.year, semesters.term), 0), 2) AS running_cgpa
     FROM semester_totals
     JOIN semesters ON semesters.id = semester_totals.semester_id
     ORDER BY semesters.year, semesters.term",
    "i",
    [$user_id]
);

$page_title = "Grades";
$active_page = "grades.php";
include "includes/header.php";
?>
<div class="page-header">
    <h1>Grades</h1>
    <a class="btn btn-outline-primary" href="cgpa_calculator.php">Plan my CGPA</a>
</div>

<?php if (!$enrollments): ?>
<p class="empty">Grades belong to a course. <a href="dashboard.php">Add a course</a> first.</p>
<?php else: ?>
<div class="stats numbers">
    <div><div class="stat"><?= e($cgpa["cgpa"] ?? "None yet") ?></div><div class="stat-label">CGPA</div></div>
    <div><div class="stat"><?= e($cgpa["credits"] ?? 0) ?></div><div class="stat-label">Credits graded</div></div>
</div>
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-body">
                <h2 class="mb-3">Courses</h2>
                <div class="table-responsive">
                    <table class="table align-middle mb-0 numbers">
                        <thead><tr><th>Course</th><th>Semester</th><th class="text-end">Score</th><th>Grade</th></tr></thead>
                        <tbody>
                            <?php foreach ($enrollments as $course): ?>
                            <tr>
                                <td><a href="course.php?id=<?= $course["id"] ?>"><?= e($course["course_code"]) ?></a></td>
                                <td><?= e($course["term"] . " " . $course["year"]) ?></td>
                                <td class="text-end"><?= $course["score"] === null ? "" : (float) $course["score"] . "%" ?></td>
                                <td><?= e($course["letter"] ?? "No marks yet") ?><?= $course["letter"] !== null && !$course["is_final"] ? " so far" : "" ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-body">
                <h2 class="mb-3">Semesters</h2>
                <?php if (!$semesters): ?>
                <p class="mb-0 text-secondary">A semester appears here once a course has all its marks or an official grade.</p>
                <?php else: ?>
                <table class="table mb-0 numbers">
                    <thead><tr><th>Semester</th><th class="text-end">Credits</th><th class="text-end">GPA</th><th class="text-end">CGPA</th></tr></thead>
                    <tbody>
                        <?php foreach ($semesters as $row): ?>
                        <tr>
                            <td><?= e($row["term"] . " " . $row["year"]) ?></td>
                            <td class="text-end"><?= e($row["credits"]) ?></td>
                            <td class="text-end"><?= e($row["gpa"]) ?></td>
                            <td class="text-end"><?= e($row["running_cgpa"]) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <p class="form-text mb-0">If you retake a course, only the better grade counts towards your CGPA.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
<?php include "includes/footer.php"; ?>
