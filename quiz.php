<?php
require_once "includes/app.php";
require_once "includes/quiz_data.php";
$user_id = require_login();

$quiz = get_quiz($conn, $user_id, (int) ($_GET["id"] ?? 0));
if (!$quiz) {
    set_message("That quiz was not found.", "danger");
    redirect("quizzes.php");
}
$questions = get_quiz_questions($conn, $quiz["id"]);

$page_title = $quiz["title"];
$active_page = "quizzes.php";
include "includes/header.php";
?>
<div class="page-header">
    <div>
        <h1><?= e($quiz["title"]) ?></h1>
        <p class="text-secondary mb-0"><?= e($quiz["course_code"]) ?>, <?= count($questions) ?> questions</p>
    </div>
    <a href="quizzes.php" class="btn btn-outline-primary">All quizzes</a>
</div>

<form action="quiz_submit.php" method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="quiz_id" value="<?= (int) $quiz["id"] ?>">
    <?php foreach ($questions as $question): ?>
    <fieldset class="card mb-3">
        <div class="card-body">
            <legend class="fs-6 fw-semibold"><?= (int) $question["position"] ?>. <?= nl2br(e($question["question"])) ?></legend>
            <?php foreach ($question["options"] as $option): ?>
            <div class="form-check my-2">
                <input type="radio" class="form-check-input" id="option<?= (int) $option["id"] ?>" name="answers[<?= (int) $question["id"] ?>]" value="<?= (int) $option["id"] ?>">
                <label class="form-check-label" for="option<?= (int) $option["id"] ?>"><?= e($option["option_text"]) ?></label>
            </div>
            <?php endforeach; ?>
        </div>
    </fieldset>
    <?php endforeach; ?>
    <button type="submit" class="btn btn-primary">Check my answers</button>
    <span class="text-secondary small ms-2">Skipped questions count as wrong.</span>
</form>
<?php include "includes/footer.php"; ?>
