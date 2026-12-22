<?php
require_once "includes/app.php";
require_login();
$selected_id = (int) ($_GET["faculty"] ?? 0);

$faculty_list = fetch_all(
    $conn,
    "SELECT faculty.id, faculty.name, departments.name AS department,
            COALESCE(faculty_ratings.review_count, 0) AS review_count, faculty_ratings.average_rating
     FROM faculty
     JOIN departments ON departments.id = faculty.department_id
     LEFT JOIN faculty_ratings ON faculty_ratings.faculty_id = faculty.id
     ORDER BY faculty.name"
);
$courses = fetch_all($conn, "SELECT id, course_code, course_name FROM courses ORDER BY course_code");

// Reviewer names are left out on purpose, so reviews stay anonymous to other students.
$sql = "SELECT faculty.name AS faculty_name, courses.id AS course_id, courses.course_code, reviews.rating, reviews.review
        FROM reviews
        JOIN faculty ON faculty.id = reviews.faculty_id
        JOIN courses ON courses.id = reviews.course_id";
$order = " ORDER BY reviews.created_at DESC, reviews.id DESC LIMIT 50";
$reviews = $selected_id
    ? fetch_all($conn, $sql . " WHERE reviews.faculty_id = ?" . $order, "i", [$selected_id])
    : fetch_all($conn, $sql . $order);

$page_title = "Faculty reviews";
$active_page = "faculty_reviews.php";
include "includes/header.php";
?>
<div class="page-header">
    <h1>Faculty reviews</h1>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#reviewModal">Write a review</button>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="list-group">
            <a class="list-group-item list-group-item-action list-link <?= $selected_id ? "" : "fw-bold" ?>" href="faculty_reviews.php">All faculty</a>
            <?php foreach ($faculty_list as $faculty): ?>
            <a class="list-group-item list-group-item-action list-link d-flex justify-content-between gap-3 <?= $faculty["id"] === $selected_id ? "fw-bold" : "" ?>" href="faculty_reviews.php?faculty=<?= $faculty["id"] ?>">
                <span class="break-text"><?= e($faculty["name"]) ?><span class="d-block small text-secondary fw-normal"><?= e($faculty["department"]) ?></span></span>
                <span class="text-end text-nowrap numbers">
                    <?php if ($faculty["review_count"]): ?>
                    <?= e($faculty["average_rating"]) ?> / 5
                    <span class="d-block small text-secondary fw-normal"><?= $faculty["review_count"] ?> <?= $faculty["review_count"] === 1 ? "review" : "reviews" ?></span>
                    <?php else: ?>
                    <span class="small text-secondary fw-normal">No reviews</span>
                    <?php endif; ?>
                </span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="col-lg-8">
        <?php if (!$reviews): ?><p class="empty pt-0">No reviews yet.</p><?php endif; ?>
        <?php foreach ($reviews as $review): ?>
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between gap-3 mb-2">
                    <h2><?= e($review["faculty_name"]) ?></h2>
                    <strong class="text-nowrap"><?= $review["rating"] ?> / 5</strong>
                </div>
                <span class="badge tag mb-2 <?= course_color($review["course_id"]) ?>"><?= e($review["course_code"]) ?></span>
                <p class="card-text"><?= nl2br(e($review["review"])) ?></p>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="modal fade" id="reviewModal" tabindex="-1" aria-labelledby="reviewModalTitle" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" action="reviews_process.php" method="post">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h2 class="modal-title" id="reviewModalTitle">Write a review</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="faculty_id" class="form-label">Faculty member</label>
                    <select id="faculty_id" name="faculty_id" class="form-select" required>
                        <option value="">Choose one</option>
                        <?php foreach ($faculty_list as $faculty): ?>
                        <option value="<?= $faculty["id"] ?>" <?= $faculty["id"] === $selected_id ? "selected" : "" ?>><?= e($faculty["name"] . " (" . $faculty["department"] . ")") ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="course_id" class="form-label">Course</label>
                    <select id="course_id" name="course_id" class="form-select" required>
                        <option value="">Choose one</option>
                        <?php foreach ($courses as $course): ?>
                        <option value="<?= $course["id"] ?>"><?= e($course["course_code"] . " - " . $course["course_name"]) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <fieldset class="mb-3">
                    <legend class="form-label">Rating (5 is best)</legend>
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                    <div class="form-check form-check-inline">
                        <input type="radio" class="form-check-input" id="rating<?= $i ?>" name="rating" value="<?= $i ?>" required>
                        <label class="form-check-label" for="rating<?= $i ?>"><?= $i ?></label>
                    </div>
                    <?php endfor; ?>
                </fieldset>
                <label for="review" class="form-label">Review</label>
                <textarea id="review" name="review" class="form-control" rows="4" maxlength="2000" required></textarea>
                <div class="form-text">Other students will not see your name.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Submit review</button>
            </div>
        </form>
    </div>
</div>
<?php include "includes/footer.php"; ?>
