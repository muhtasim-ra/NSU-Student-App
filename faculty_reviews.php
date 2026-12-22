<?php
require_once "includes/app.php";
require_login();
$faculty_list = fetch_all($conn, "SELECT id, name, department FROM faculty ORDER BY name");

$page_title = "Faculty reviews";
$active_page = "faculty_reviews.php";
$page_script = "faculty_reviews.js";
include "includes/header.php";
?>
<div class="page-header"><h1>Faculty reviews</h1></div>

<div class="row g-4">
    <div class="col-lg-5">
        <form id="reviewForm" class="card">
            <div class="card-body">
                <h2 class="mb-3">Write a review</h2>
                <div class="mb-3">
                    <label for="faculty_id" class="form-label">Faculty member</label>
                    <select id="faculty_id" name="faculty_id" class="form-select" required>
                        <option value="">Choose one</option>
                        <?php foreach ($faculty_list as $faculty): ?>
                        <option value="<?= (int) $faculty["id"] ?>"><?= e($faculty["name"] . " (" . $faculty["department"] . ")") ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="course" class="form-label">Course code</label>
                    <input type="text" id="course" name="course" class="form-control" maxlength="50" placeholder="CSE311" required>
                </div>
                <fieldset class="mb-3">
                    <legend class="form-label fs-6">Rating (5 is best)</legend>
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                    <div class="form-check form-check-inline">
                        <input type="radio" class="form-check-input" id="rating<?= $i ?>" name="rating" value="<?= $i ?>" required>
                        <label class="form-check-label" for="rating<?= $i ?>"><?= $i ?></label>
                    </div>
                    <?php endfor; ?>
                </fieldset>
                <div class="mb-4">
                    <label for="review" class="form-label">Review</label>
                    <textarea id="review" name="review" class="form-control" rows="4" maxlength="2000" aria-describedby="reviewHelp" required></textarea>
                    <div id="reviewHelp" class="form-text">Other students will not see your name.</div>
                </div>
                <button type="submit" class="btn btn-primary">Submit review</button>
            </div>
        </form>
    </div>
    <div class="col-lg-7">
        <h2 class="mb-3">Recent reviews</h2>
        <p id="noReviews" class="empty" hidden>No reviews yet.</p>
        <div id="reviews"></div>
    </div>
</div>
<?php include "includes/footer.php"; ?>
