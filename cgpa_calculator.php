<?php
require_once "includes/app.php";
$user_id = require_login();
$saved = fetch_one($conn, "SELECT cgpa, credits FROM student_cgpa WHERE user_id = ?", "i", [$user_id]);
$grade_scale = fetch_all($conn, "SELECT letter, min_score, points FROM grade_scale ORDER BY min_score DESC");

$page_title = "CGPA calculator";
$active_page = "cgpa_calculator.php";
$page_script = "cgpa_calculator.js";
include "includes/header.php";
?>
<div class="page-header"><h1>CGPA calculator</h1></div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card mb-4">
            <div class="card-body">
                <h2 class="mb-3">Your record so far</h2>
                <div class="row">
                    <div class="col-sm-6 mb-3">
                        <label for="manualCGPA" class="form-label">Current CGPA</label>
                        <input type="number" id="manualCGPA" class="form-control" placeholder="3.20" value="<?= e($saved["cgpa"] ?? "") ?>" min="0" max="4" step="0.01">
                    </div>
                    <div class="col-sm-6 mb-3">
                        <label for="manualCredits" class="form-label">Completed credits</label>
                        <input type="number" id="manualCredits" class="form-control" placeholder="60" value="<?= e($saved["credits"] ?? "") ?>" min="0" step="0.5">
                    </div>
                </div>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <h2 class="mb-3">Grades you expect</h2>
                <div id="courseList"></div>
                <button type="button" id="addCourse" class="btn btn-outline-primary">Add course</button>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card mb-4">
            <div class="card-body" aria-live="polite">
                <h2 class="mb-3">Result</h2>
                <div class="stat numbers" id="overallCGPA">0.00</div>
                <p class="mb-0 text-secondary numbers">CGPA over <span id="overallCredits">0</span> credits</p>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <h2 class="mb-3">NSU grading scale</h2>
                <table class="table table-sm mb-0">
                    <thead><tr><th>Minimum score</th><th>Grade</th><th>Points</th></tr></thead>
                    <tbody>
                        <?php foreach ($grade_scale as $grade): ?>
                        <tr><td><?= (float) $grade["min_score"] ?></td><td><?= e($grade["letter"]) ?></td><td><?= e($grade["points"]) ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include "includes/footer.php"; ?>
