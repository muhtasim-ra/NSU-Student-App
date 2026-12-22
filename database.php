<?php
// The only place in the app that connects to MySQL.
$config_file = is_file(__DIR__ . "/config.php") ? "/config.php" : "/config.example.php";
$config = require __DIR__ . $config_file;

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$conn = mysqli_connect(
    $config["db_host"],
    $config["db_user"],
    $config["db_password"],
    $config["db_name"],
    $config["db_port"]
);
mysqli_set_charset($conn, "utf8mb4");

// Runs one query with its values kept separate from the SQL, which prevents SQL injection.
// $types has one letter per value: i = whole number, d = decimal, s = text.
function run_query($conn, $sql, $types = "", $values = [])
{
    $stmt = mysqli_prepare($conn, $sql);
    if ($types !== "") {
        mysqli_stmt_bind_param($stmt, $types, ...$values);
    }
    mysqli_stmt_execute($stmt);
    return $stmt;
}

function fetch_all($conn, $sql, $types = "", $values = [])
{
    $result = mysqli_stmt_get_result(run_query($conn, $sql, $types, $values));
    return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

function fetch_one($conn, $sql, $types = "", $values = [])
{
    return fetch_all($conn, $sql, $types, $values)[0] ?? null;
}
