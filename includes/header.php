<?php
// Shared top of every page. Set $page_title first, and $active_page for logged-in pages.
$nav_links = [
    "dashboard.php" => "Courses",
    "notes.php" => "Notes",
    "grade_tracker.php" => "Grades",
    "cgpa_calculator.php" => "CGPA",
    "book_exchange.php" => "Books",
    "faculty_reviews.php" => "Faculty reviews",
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
    <link href="styles/style.css" rel="stylesheet">
</head>
<body>
<?php if ($logged_in): ?>
<nav class="navbar navbar-expand-lg navbar-dark app-navbar">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">NSU Student App</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Show menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto">
                <?php foreach ($nav_links as $page => $label): ?>
                <li class="nav-item">
                    <a class="nav-link <?= $page === $active_page ? "active" : "" ?>" <?= $page === $active_page ? 'aria-current="page"' : "" ?> href="<?= $page ?>"><?= $label ?></a>
                </li>
                <?php endforeach; ?>
            </ul>
            <div class="d-flex align-items-center gap-3">
                <a class="nav-link text-white user-name <?= $active_page === "profile.php" ? "active" : "" ?>" href="profile.php"><?= e($_SESSION["user"]["full_name"]) ?></a>
                <form action="logout.php" method="post">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-outline-light">Log out</button>
                </form>
            </div>
        </div>
    </div>
</nav>
<?php endif; ?>
<main class="container py-4 <?= $logged_in ? "" : "guest-page" ?>">
    <div id="messageArea" role="status">
        <?php if ($message): ?>
        <div class="alert alert-<?= e($message["type"]) ?>"><?= e($message["text"]) ?></div>
        <?php endif; ?>
    </div>
