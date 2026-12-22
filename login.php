<?php
require_once "includes/app.php";

if (isset($_SESSION["user"]["id"])) {
    redirect("dashboard.php");
}

$error = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    require_valid_post();
    $email = text_input($_POST, "email", 150);
    $password = $_POST["password"] ?? "";

    $user = fetch_one($conn, "SELECT id, full_name, password FROM users WHERE email = ?", "s", [$email]);

    if ($user && is_string($password) && password_verify($password, $user["password"])) {
        session_regenerate_id(true);
        $_SESSION["user"] = ["id" => $user["id"], "full_name" => $user["full_name"]];
        redirect("dashboard.php");
    }
    $error = "The email or password is incorrect.";
}

$page_title = "Log in";
include "includes/header.php";
?>
<div class="card">
    <div class="card-body p-4">
        <h1 class="mb-4">Log in to NSU Student App</h1>
        <?php if ($error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>
        <form action="login.php" method="post">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" id="email" name="email" class="form-control" value="<?= e($email) ?>" autocomplete="email" required>
            </div>
            <div class="mb-4">
                <label for="password" class="form-label">Password</label>
                <input type="password" id="password" name="password" class="form-control" autocomplete="current-password" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Log in</button>
        </form>
        <p class="mt-3 mb-0">New here? <a href="registration.php">Create an account</a></p>
    </div>
</div>
<?php include "includes/footer.php"; ?>
