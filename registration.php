<?php
require_once "includes/app.php";

if (isset($_SESSION["user"]["id"])) {
    redirect("dashboard.php");
}

$universities = ["North South University", "BRACU", "Dhaka University"];
$departments = ["CSE", "EEE", "BBA", "ARCH", "CEE", "Pharma"];
$academic_years = [
    "Freshman" => "Freshman (1st year)",
    "Sophomore" => "Sophomore (2nd year)",
    "Junior" => "Junior (3rd year)",
    "Senior" => "Senior (4th year)",
    "Graduate" => "Graduate student",
];

$errors = [];
$full_name = text_input($_POST, "full_name", 100);
$email = text_input($_POST, "email", 150);
$student_id = text_input($_POST, "student_id", 20);
$university = text_input($_POST, "university", 100);
$department = text_input($_POST, "department", 50);
$academic_year = text_input($_POST, "academic_year", 20);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    require_valid_post();
    $password = $_POST["password"] ?? "";
    $repeat_password = $_POST["repeat_password"] ?? "";

    if ($full_name === "") {
        $errors[] = "Enter your full name.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Enter a valid email address.";
    }
    if (!ctype_digit($student_id)) {
        $errors[] = "Enter your student ID using numbers only.";
    }
    if (!is_string($password) || strlen($password) < 8) {
        $errors[] = "Use a password of at least 8 characters.";
    } elseif ($password !== $repeat_password) {
        $errors[] = "The two passwords do not match.";
    }
    if (!in_array($university, $universities, true) || !in_array($department, $departments, true) || !isset($academic_years[$academic_year])) {
        $errors[] = "Choose your university, department and academic year.";
    }

    if (!$errors) {
        try {
            run_query(
                $conn,
                "INSERT INTO users (full_name, email, password, student_id, university, department, academic_year) VALUES (?, ?, ?, ?, ?, ?, ?)",
                "sssssss",
                [$full_name, $email, password_hash($password, PASSWORD_DEFAULT), $student_id, $university, $department, $academic_year]
            );
            set_message("Your account is ready. You can log in now.");
            redirect("login.php");
        } catch (mysqli_sql_exception $error) {
            if ($error->getCode() !== DUPLICATE_ENTRY) {
                throw $error;
            }
            $errors[] = "That email or student ID already has an account.";
        }
    }
}

function select_options($options, $selected)
{
    foreach ($options as $value => $label) {
        echo '<option value="' . e($value) . '"' . ($value === $selected ? " selected" : "") . '>' . e($label) . '</option>';
    }
}

$page_title = "Create an account";
include "includes/header.php";
?>
<div class="card">
    <div class="card-body p-4">
        <h1 class="mb-4">Create an account</h1>
        <?php foreach ($errors as $error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endforeach; ?>
        <form action="registration.php" method="post">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label for="full_name" class="form-label">Full name</label>
                <input type="text" id="full_name" name="full_name" class="form-control" value="<?= e($full_name) ?>" maxlength="100" autocomplete="name" required>
            </div>
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" id="email" name="email" class="form-control" value="<?= e($email) ?>" maxlength="150" autocomplete="email" required>
            </div>
            <div class="mb-3">
                <label for="student_id" class="form-label">Student ID</label>
                <input type="text" id="student_id" name="student_id" class="form-control" value="<?= e($student_id) ?>" maxlength="20" inputmode="numeric" required>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input type="password" id="password" name="password" class="form-control" minlength="8" autocomplete="new-password" aria-describedby="passwordHelp" required>
                <div id="passwordHelp" class="form-text">At least 8 characters.</div>
            </div>
            <div class="mb-3">
                <label for="repeat_password" class="form-label">Repeat password</label>
                <input type="password" id="repeat_password" name="repeat_password" class="form-control" minlength="8" autocomplete="new-password" required>
            </div>
            <div class="mb-3">
                <label for="university" class="form-label">University</label>
                <select id="university" name="university" class="form-select" required>
                    <option value="">Choose one</option>
                    <?php select_options(array_combine($universities, $universities), $university); ?>
                </select>
            </div>
            <div class="mb-3">
                <label for="department" class="form-label">Department</label>
                <select id="department" name="department" class="form-select" required>
                    <option value="">Choose one</option>
                    <?php select_options(array_combine($departments, $departments), $department); ?>
                </select>
            </div>
            <div class="mb-4">
                <label for="academic_year" class="form-label">Academic year</label>
                <select id="academic_year" name="academic_year" class="form-select" required>
                    <option value="">Choose one</option>
                    <?php select_options($academic_years, $academic_year); ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary w-100">Create account</button>
        </form>
        <p class="mt-3 mb-0">Already have an account? <a href="login.php">Log in</a></p>
    </div>
</div>
<?php include "includes/footer.php"; ?>
