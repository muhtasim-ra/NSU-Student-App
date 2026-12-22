<?php
require_once "includes/app.php";
require_once "includes/quiz_data.php";
$user_id = require_login();

$attempt = fetch_one($conn, "SELECT * FROM quiz_scores WHERE attempt_id = ?", "i", [(int) ($_GET["attempt"] ?? 0)]);
$quiz = $attempt ? get_quiz($conn, $user_id, $attempt["quiz_id"]) : null;
if (!$quiz) {
    set_message("That result was not found.", "danger");
    redirect("quizzes.php");
}
$questions = get_quiz_questions($conn, $quiz["id"]);
$answers = array_column(
    fetch_all($conn, "SELECT question_id, option_id FROM quiz_answers WHERE attempt_id = ?", "i", [$attempt["attempt_id"]]),
    "option_id",
    "question_id"
);
$attempts = fetch_all($conn, "SELECT * FROM quiz_scores WHERE quiz_id = ? ORDER BY submitted_at DESC, attempt_id DESC", "i", [$quiz["id"]]);

$page_title = "Result: " . $quiz["title"];
$active_page = "quizzes.php";
include "includes/header.php";
?>
<div class="page-header">
    <div>
        <h1>You got <?= (int) $attempt["score"] ?> of <?= (int) $attempt["question_count"] ?> right</h1>
        <p class="text-secondary mb-0"><?= e($quiz["title"]) ?>, <?= e($quiz["course_code"]) ?></p>
    </div>
    <div class="d-flex gap-2">
        <a href="quiz.php?id=<?= (int) $quiz["id"] ?>" class="btn btn-primary">Try again</a>
        <a href="quizzes.php" class="btn btn-outline-primary">All quizzes</a>
    </div>
</div>

<?php foreach ($questions as $question): ?>
<?php
$chosen_id = $answers[$question["id"]] ?? null;
$is_right = $chosen_id !== null && $question["options"][$chosen_id]["is_correct"];
?>
<section class="card mb-3">
    <div class="card-body">
        <p class="mb-1">
            <?php if ($is_right): ?>
            <span class="badge text-bg-success">Right</span>
            <?php elseif ($chosen_id !== null): ?>
            <span class="badge text-bg-danger">Wrong</span>
            <?php else: ?>
            <span class="badge text-bg-secondary">Skipped</span>
            <?php endif; ?>
        </p>
        <h2 class="fs-6 fw-semibold"><?= (int) $question["position"] ?>. <?= nl2br(e($question["question"])) ?></h2>
        <ul class="list-unstyled mb-2">
            <?php foreach ($question["options"] as $option): ?>
            <li class="my-1 <?= $option["is_correct"] ? "fw-semibold text-success-emphasis" : "" ?>">
                <?= e($option["option_text"]) ?>
                <?php if ($option["is_correct"]): ?><span class="small">(correct answer)</span><?php endif; ?>
                <?php if ($option["id"] === $chosen_id && !$option["is_correct"]): ?><span class="small text-danger-emphasis">(your answer)</span><?php endif; ?>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php if ($question["explanation"] !== ""): ?>
        <p class="mb-1"><?= nl2br(e($question["explanation"])) ?></p>
        <?php endif; ?>
        <?php if ($question["source"] !== ""): ?>
        <p class="small text-secondary mb-0">From: <?= e($question["source"]) ?></p>
        <?php endif; ?>
    </div>
</section>
<?php endforeach; ?>
<p class="small text-secondary">An AI wrote these questions and can make mistakes. Check your notes or book if an answer looks wrong.</p>

<?php if (count($attempts) > 1): ?>
<h2>All your tries</h2>
<ul class="list-group">
    <?php foreach ($attempts as $row): ?>
    <li class="list-group-item d-flex justify-content-between">
        <a href="quiz_result.php?attempt=<?= (int) $row["attempt_id"] ?>"><?= date("j F Y, g:i A", strtotime($row["submitted_at"])) ?></a>
        <span><?= (int) $row["score"] ?> of <?= (int) $row["question_count"] ?></span>
    </li>
    <?php endforeach; ?>
</ul>
<?php endif; ?>
<?php include "includes/footer.php"; ?>
