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

function get_user_courses($conn, $user_id)
{
    return fetch_all($conn, "SELECT * FROM courses WHERE user_id = ? ORDER BY course_code", "i", [$user_id]);
}

function user_owns_course($conn, $user_id, $course_id)
{
    return fetch_one($conn, "SELECT id FROM courses WHERE id = ? AND user_id = ?", "ii", [$course_id, $user_id]) !== null;
}
