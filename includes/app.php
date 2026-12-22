<?php
// Loaded first by every page: session, login checks, form protection and shared helpers.

define("DUPLICATE_ENTRY", 1062); // MySQL error number for breaking a UNIQUE rule

// Log the real error, but never show database details to visitors.
set_exception_handler(function ($error) {
    error_log($error);
    if (defined("JSON_RESPONSE")) {
        send_json(["error" => "Something went wrong. Please try again."], 500);
    }
    http_response_code(500);
    echo "Something went wrong. Please try again. If you are setting up the app, check that MySQL is running and database/schema.sql has been imported.";
});

session_set_cookie_params(["httponly" => true, "samesite" => "Lax"]);
session_start();

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

require_once __DIR__ . "/../database.php";

// Makes text safe to print inside HTML.
function e($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES, "UTF-8");
}

function redirect($page)
{
    header("Location: " . $page);
    exit();
}

function send_json($data, $status = 200)
{
    http_response_code($status);
    header("Content-Type: application/json");
    echo json_encode($data);
    exit();
}

// Stops the request with an error, as JSON or as a normal page.
function stop_with_error($message, $status)
{
    if (defined("JSON_RESPONSE")) {
        send_json(["error" => $message], $status);
    }
    http_response_code($status);
    exit(e($message));
}

// Returns the logged-in user's id, or stops the request.
function require_login()
{
    if (!isset($_SESSION["user"]["id"])) {
        if (defined("JSON_RESPONSE")) {
            send_json(["error" => "Please log in first."], 401);
        }
        redirect("login.php");
    }
    return $_SESSION["user"]["id"];
}

// Hidden field that proves a form came from this site.
function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . e($_SESSION["csrf_token"]) . '">';
}

function require_valid_post()
{
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        stop_with_error("This page only accepts form submissions.", 405);
    }
    $token = $_POST["csrf_token"] ?? $_SERVER["HTTP_X_CSRF_TOKEN"] ?? "";
    if (!is_string($token) || !hash_equals($_SESSION["csrf_token"], $token)) {
        stop_with_error("This form has expired. Go back, refresh the page and try again.", 403);
    }
}

// Reads one text value from a form or JSON body. Returns "" if missing or longer than allowed.
function text_input($data, $name, $max_length)
{
    $value = $data[$name] ?? "";
    if (!is_scalar($value)) {
        return "";
    }
    $value = trim((string) $value);
    return mb_strlen($value) <= $max_length ? $value : "";
}

// Reads one number. Returns null if it is missing or outside the range.
function number_input($data, $name, $min, $max)
{
    $value = $data[$name] ?? null;
    if (!is_numeric($value) || $value < $min || $value > $max) {
        return null;
    }
    return (float) $value;
}

function json_input()
{
    $data = json_decode(file_get_contents("php://input"), true);
    return is_array($data) ? $data : [];
}

// A message shown once on the next page.
function set_message($text, $type = "success")
{
    $_SESSION["message"] = ["text" => $text, "type" => $type];
}

// Adds a row, or finds the existing one with the same unique value. Returns its id either way.
function find_or_add($conn, $insert_sql, $types, $values)
{
    run_query($conn, $insert_sql . " ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)", $types, $values);
    return mysqli_insert_id($conn);
}

function in_transaction($conn, $work)
{
    mysqli_begin_transaction($conn);
    try {
        $result = $work();
        mysqli_commit($conn);
        return $result;
    } catch (Throwable $error) {
        mysqli_rollback($conn);
        throw $error;
    }
}

// NSU trimesters: Spring is January to April, Summer is May to August, Fall is September to December.
function current_semester()
{
    $month = (int) date("n");
    $term = $month <= 4 ? "Spring" : ($month <= 8 ? "Summer" : "Fall");
    return ["term" => $term, "year" => (int) date("Y")];
}

// Every course the student takes or took, newest semester first.
// Pass an enrollment id to get only that one (still only if it belongs to the student).
function get_enrollments($conn, $user_id, $enrollment_id = null)
{
    $sql = "SELECT enrollments.id, enrollments.course_id, enrollments.final_letter,
                   courses.course_code, courses.course_name, courses.credit_hours,
                   semesters.term, semesters.year,
                   faculty.name AS faculty_name, faculty.email AS faculty_email,
                   enrollment_grades.score, enrollment_grades.weight_marked, enrollment_grades.letter,
                   enrollment_grades.points, enrollment_grades.is_final
            FROM enrollments
            JOIN courses ON courses.id = enrollments.course_id
            JOIN semesters ON semesters.id = enrollments.semester_id
            JOIN faculty ON faculty.id = enrollments.faculty_id
            JOIN enrollment_grades ON enrollment_grades.enrollment_id = enrollments.id
            WHERE enrollments.user_id = ?";
    $types = "i";
    $values = [$user_id];
    if ($enrollment_id !== null) {
        $sql .= " AND enrollments.id = ?";
        $types .= "i";
        $values[] = $enrollment_id;
    }
    return fetch_all($conn, $sql . " ORDER BY semesters.year DESC, semesters.term DESC, courses.course_code", $types, $values);
}

function get_enrollment($conn, $user_id, $enrollment_id)
{
    return get_enrollments($conn, $user_id, $enrollment_id)[0] ?? null;
}

// Gives each course its own colour on every page.
function course_color($course_id)
{
    return "course-color-" . ($course_id % 6);
}
