<?php
// Shared top of every page. Set $page_title first, and $active_page for logged-in pages.
$nav_links = [
    "dashboard.php" => ["Courses", "bi-grid"],
    "notes.php" => ["Notes", "bi-pencil"],
    "quizzes.php" => ["Quizzes", "bi-patch-question"],
    "grades.php" => ["Grades", "bi-bar-chart"],
    "cgpa_calculator.php" => ["CGPA calculator", "bi-calculator"],
    "book_exchange.php" => ["Books", "bi-book"],
    "faculty_reviews.php" => ["Faculty reviews", "bi-chat-square-text"],
];
$logged_in = isset($_SESSION["user"]["id"]);
$message = $_SESSION["message"] ?? null;
unset($_SESSION["message"]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e($_SESSION["csrf_token"]) ?>">
    <title><?= e($page_title) ?> | NSU Student App</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@fontsource-variable/figtree@5.3.1/index.css" rel="stylesheet">
    <link href="styles/style.css" rel="stylesheet">
</head>
<body class="<?= $logged_in ? "with-sidebar" : "" ?>">
<?php if ($logged_in): ?>
<header class="mobile-bar d-lg-none">
    <a class="brand" href="dashboard.php">NSU Student</a>
    <button class="btn btn-icon" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Open menu"><i class="bi bi-list"></i></button>
</header>
<aside class="sidebar offcanvas-lg offcanvas-start" id="sidebar" tabindex="-1" aria-label="Main menu">
    <div class="d-flex justify-content-between align-items-center">
        <a class="brand" href="dashboard.php">NSU Student</a>
        <button type="button" class="btn btn-icon d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Close menu"><i class="bi bi-x-lg"></i></button>
    </div>
    <nav>
        <?php foreach ($nav_links as $page => [$label, $icon]): ?>
        <a class="side-link <?= $page === $active_page ? "active" : "" ?>" <?= $page === $active_page ? 'aria-current="page"' : "" ?> href="<?= $page ?>"><i class="bi <?= $icon ?>" aria-hidden="true"></i><?= $label ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="mt-auto">
        <a class="side-link <?= $active_page === "profile.php" ? "active" : "" ?>" href="profile.php"><i class="bi bi-person" aria-hidden="true"></i><span class="text-truncate"><?= e($_SESSION["user"]["full_name"]) ?></span></a>
        <form action="logout.php" method="post">
            <?= csrf_field() ?>
            <button type="submit" class="side-link"><i class="bi bi-box-arrow-right" aria-hidden="true"></i>Log out</button>
        </form>
    </div>
</aside>
<?php endif; ?>
<main class="<?= $logged_in ? "page" : "guest-page" ?>">
    <div id="messageArea" role="status">
        <?php if ($message): ?>
        <div class="alert alert-<?= e($message["type"]) ?>"><?= e($message["text"]) ?></div>
        <?php endif; ?>
    </div>
