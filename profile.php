<?php
require_once "includes/app.php";
$user_id = require_login();
$user = fetch_one($conn, "SELECT users.*, departments.name AS department FROM users JOIN departments ON departments.id = users.department_id WHERE users.id = ?", "i", [$user_id]);
$courses = get_enrollments($conn, $user_id);
$books = fetch_all($conn, "SELECT title, price FROM books WHERE seller_id = ? AND status <> 'sold' ORDER BY created_at DESC, id DESC", "i", [$user_id]);

$details = [
    "Student ID" => $user["student_id"],
    "Email" => $user["email"],
    "University" => $user["university"],
    "Department" => $user["department"],
    "Academic year" => $user["academic_year"],
];

$page_title = "My profile";
$active_page = "profile.php";
include "includes/header.php";
?>
<div class="page-header"><h1><?= e($user["full_name"]) ?></h1></div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-body">
                <h2 class="mb-3">Details</h2>
                <dl class="row mb-0">
                    <?php foreach ($details as $label => $value): ?>
                    <dt class="col-sm-5"><?= $label ?></dt>
                    <dd class="col-sm-7 text-break"><?= e($value) ?></dd>
                    <?php endforeach; ?>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card mb-4">
            <div class="card-body">
                <h2 class="mb-3">Courses</h2>
                <?php if (!$courses): ?>
                <p class="mb-0 text-secondary">No courses yet.</p>
                <?php endif; ?>
                <?php foreach ($courses as $course): ?>
                <p class="mb-2"><span class="badge tag <?= course_color($course["course_id"]) ?>"><?= e($course["course_code"]) ?></span> <?= e($course["course_name"]) ?> <span class="text-secondary">(<?= e($course["term"] . " " . $course["year"]) ?>)</span></p>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <h2 class="mb-3">Books for sale</h2>
                <?php if (!$books): ?>
                <p class="mb-0 text-secondary">No books listed.</p>
                <?php endif; ?>
                <?php foreach ($books as $book): ?>
                <p class="mb-1"><?= e($book["title"]) ?>, ৳<?= number_format((float) $book["price"]) ?></p>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<?php include "includes/footer.php"; ?>
