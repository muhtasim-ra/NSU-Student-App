<?php
require_once "includes/app.php";
require_once "includes/quiz_data.php";
require_once "includes/ai/quiz_writer.php";
$user_id = require_login();

$courses = get_enrollments($conn, $user_id);
$ai_ready = ai_settings($config) !== null;
$notes = fetch_all(
    $conn,
    "SELECT notes.id, notes.enrollment_id, notes.title, notes.lecture_date, COUNT(note_pages.id) AS page_count
     FROM notes
     JOIN enrollments ON enrollments.id = notes.enrollment_id
     JOIN note_pages ON note_pages.note_id = notes.id
     WHERE enrollments.user_id = ?
     GROUP BY notes.id, notes.enrollment_id, notes.title, notes.lecture_date
     ORDER BY notes.lecture_date DESC, notes.id DESC",
    "i",
    [$user_id]
);
$quizzes = fetch_all(
    $conn,
    "SELECT quizzes.id, quizzes.title, quizzes.material, quizzes.difficulty, quizzes.created_at, courses.id AS course_id, courses.course_code,
            (SELECT COUNT(*) FROM quiz_questions WHERE quiz_questions.quiz_id = quizzes.id) AS question_count,
            COUNT(quiz_scores.attempt_id) AS attempt_count,
            MAX(quiz_scores.score) AS best_score
     FROM quizzes
     JOIN enrollments ON enrollments.id = quizzes.enrollment_id
     JOIN courses ON courses.id = enrollments.course_id
     LEFT JOIN quiz_scores ON quiz_scores.quiz_id = quizzes.id
     WHERE enrollments.user_id = ?
     GROUP BY quizzes.id, quizzes.title, quizzes.material, quizzes.difficulty, quizzes.created_at, courses.id, courses.course_code
     ORDER BY quizzes.created_at DESC, quizzes.id DESC",
    "i",
    [$user_id]
);

$page_title = "Quizzes";
$active_page = "quizzes.php";
$page_script = "quizzes.js";
include "includes/header.php";
?>
<div class="page-header">
    <h1>Quizzes</h1>
</div>

<?php if (!$ai_ready): ?>
<div class="alert alert-info">
    New quizzes need an AI service, and this app does not have one yet. The person who runs the app can add their own API key in <code>config.php</code>. The README explains how.
</div>
<?php elseif (!$courses): ?>
<p class="empty">Quizzes belong to a course. <a href="dashboard.php">Add a course</a> first.</p>
<?php else: ?>
<form id="quizForm" class="card mb-5">
    <div class="card-body">
        <h2 class="card-title mb-3">Make a practice quiz</h2>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="course" class="form-label">Course</label>
                <select id="course" name="enrollment_id" class="form-select" required>
                    <?php foreach ($courses as $course): ?>
                    <option value="<?= (int) $course["id"] ?>"><?= e($course["course_code"] . ", " . $course["term"] . " " . $course["year"]) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 mb-3">
                <label for="questionCount" class="form-label">Questions</label>
                <input type="number" id="questionCount" name="question_count" class="form-control" min="3" max="20" value="10" required>
            </div>
            <div class="col-md-2 col-6 mb-3">
                <label for="style" class="form-label">Type</label>
                <select id="style" name="style" class="form-select">
                    <option value="mixed">Mixed</option>
                    <option value="multiple_choice">Multiple choice</option>
                    <option value="true_false">True or false</option>
                </select>
            </div>
            <div class="col-md-2 col-6 mb-3">
                <label for="difficulty" class="form-label">Difficulty</label>
                <select id="difficulty" name="difficulty" class="form-select">
                    <option value="easy">Easy</option>
                    <option value="medium" selected>Medium</option>
                    <option value="hard">Hard</option>
                </select>
            </div>
        </div>

        <fieldset class="mb-3">
            <legend class="form-label fs-6">Notes from this app</legend>
            <div id="noteList">
                <?php foreach ($notes as $note): ?>
                <div class="form-check" data-enrollment="<?= (int) $note["enrollment_id"] ?>">
                    <input type="checkbox" class="form-check-input" id="note<?= (int) $note["id"] ?>" name="note_ids[]" value="<?= (int) $note["id"] ?>" data-pages="<?= (int) $note["page_count"] ?>">
                    <label class="form-check-label" for="note<?= (int) $note["id"] ?>">
                        <?= e($note["title"]) ?>
                        <span class="text-secondary small"><?= date("j M Y", strtotime($note["lecture_date"])) ?>, <?= (int) $note["page_count"] ?> <?= (int) $note["page_count"] === 1 ? "page" : "pages" ?></span>
                    </label>
                </div>
                <?php endforeach; ?>
            </div>
            <p id="noNotes" class="text-secondary small mb-0" hidden>You have no notes for this course yet.</p>
        </fieldset>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="photos" class="form-label">Photos of written notes</label>
                <input type="file" id="photos" class="form-control" accept="image/*" multiple>
            </div>
            <div class="col-md-6 mb-3">
                <label for="book" class="form-label">Reference book (PDF)</label>
                <input type="file" id="book" class="form-control" accept="application/pdf,.pdf">
                <div id="bookPages" class="row g-2 mt-1" hidden>
                    <div class="col-6">
                        <label for="firstPage" class="form-label small">From PDF page</label>
                        <input type="number" id="firstPage" class="form-control" min="1" value="1">
                    </div>
                    <div class="col-6">
                        <label for="lastPage" class="form-label small">To PDF page</label>
                        <input type="number" id="lastPage" class="form-control" min="1" value="1">
                    </div>
                    <p id="bookInfo" class="text-secondary small mb-0"></p>
                </div>
            </div>
        </div>

        <p class="text-secondary small">Use up to 20 pages and photos in total. They are sent to the AI service this app uses, and uploads are not kept afterwards.</p>
        <button type="submit" id="makeQuiz" class="btn btn-primary">Make quiz</button>
        <span id="progress" class="ms-2 text-secondary" role="status"></span>
    </div>
</form>
<?php endif; ?>

<h2 class="mb-3">Your quizzes</h2>
<?php if (!$quizzes): ?>
<p class="empty">You have not made any quizzes yet.</p>
<?php endif; ?>
<div class="row g-4">
    <?php foreach ($quizzes as $quiz): ?>
    <div class="col-md-6 col-lg-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2">
                    <span class="badge tag <?= course_color($quiz["course_id"]) ?>"><?= e($quiz["course_code"]) ?></span>
                    <span class="small text-secondary"><?= ucfirst($quiz["difficulty"]) ?></span>
                </div>
                <h3 class="card-title h5"><?= e($quiz["title"]) ?></h3>
                <p class="small text-secondary mb-2"><?= date("j F Y", strtotime($quiz["created_at"])) ?>, from <?= e($quiz["material"]) ?></p>
                <p class="card-text">
                    <?= (int) $quiz["question_count"] ?> questions.
                    <?php if ($quiz["attempt_count"]): ?>
                    Best score: <strong><?= (int) $quiz["best_score"] ?> of <?= (int) $quiz["question_count"] ?></strong>
                    <?php else: ?>
                    Not tried yet.
                    <?php endif; ?>
                </p>
            </div>
            <div class="card-footer bg-transparent border-0 pt-0 pb-3 d-flex gap-2">
                <a href="quiz.php?id=<?= (int) $quiz["id"] ?>" class="btn btn-sm btn-primary"><?= $quiz["attempt_count"] ? "Try again" : "Start" ?></a>
                <button type="button" class="btn btn-sm btn-quiet-danger" data-bs-toggle="modal" data-bs-target="#deleteQuizModal" data-fill-id="<?= (int) $quiz["id"] ?>">Delete</button>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="modal fade" id="deleteQuizModal" tabindex="-1" aria-labelledby="deleteQuizTitle" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" action="quiz_delete.php" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="id">
            <div class="modal-header">
                <h2 class="modal-title" id="deleteQuizTitle">Delete this quiz?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">Its questions and your scores will be deleted too. This cannot be undone.</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger">Delete quiz</button>
            </div>
        </form>
    </div>
</div>
<?php include "includes/footer.php"; ?>
