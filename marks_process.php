<?php
require_once "includes/app.php";
$user_id = require_login();
require_valid_post();

$enrollment_id = (int) ($_POST["enrollment_id"] ?? 0);
if (!fetch_one($conn, "SELECT id FROM enrollments WHERE id = ? AND user_id = ?", "ii", [$enrollment_id, $user_id])) {
    set_message("That course was not found.", "danger");
    redirect("dashboard.php");
}

function finish($enrollment_id, $message, $type = "success")
{
    set_message($message, $type);
    redirect("course.php?id=" . $enrollment_id);
}

if (isset($_POST["save_final"])) {
    $letter = text_input($_POST, "final_letter", 2);
    if ($letter !== "" && !fetch_one($conn, "SELECT letter FROM grade_scale WHERE letter = ?", "s", [$letter])) {
        finish($enrollment_id, "Choose a grade from the list.", "danger");
    }
    run_query($conn, "UPDATE enrollments SET final_letter = ? WHERE id = ?", "si", [$letter === "" ? null : $letter, $enrollment_id]);
    finish($enrollment_id, "Official grade saved.");
}

if (isset($_POST["delete_mark"])) {
    run_query(
        $conn,
        "DELETE FROM marks WHERE id = ? AND component_id IN (SELECT id FROM grade_components WHERE enrollment_id = ?)",
        "ii",
        [(int) ($_POST["mark_id"] ?? 0), $enrollment_id]
    );
    finish($enrollment_id, "Mark deleted.");
}

if (isset($_POST["add_mark"]) || isset($_POST["edit_mark"])) {
    $title = text_input($_POST, "title", 100);
    $max_score = number_input($_POST, "max_score", 0.01, 1000);
    $score = number_input($_POST, "score", 0, $max_score ?? 0);
    if ($title === "" || $score === null || $max_score === null) {
        finish($enrollment_id, "The mark was not saved. The score must be between 0 and the full marks.", "danger");
    }
    if (isset($_POST["add_mark"])) {
        // Selecting from grade_components adds nothing if the component belongs to another course.
        run_query(
            $conn,
            "INSERT INTO marks (component_id, title, score, max_score) SELECT id, ?, ?, ? FROM grade_components WHERE id = ? AND enrollment_id = ?",
            "sddii",
            [$title, $score, $max_score, (int) ($_POST["component_id"] ?? 0), $enrollment_id]
        );
        finish($enrollment_id, "Mark added.");
    }
    run_query(
        $conn,
        "UPDATE marks SET title = ?, score = ?, max_score = ? WHERE id = ? AND component_id IN (SELECT id FROM grade_components WHERE enrollment_id = ?)",
        "sddii",
        [$title, $score, $max_score, (int) ($_POST["mark_id"] ?? 0), $enrollment_id]
    );
    finish($enrollment_id, "Mark updated.");
}

if (isset($_POST["save_weights"])) {
    $ids = $_POST["component_ids"] ?? [];
    $names = $_POST["names"] ?? [];
    $weights = $_POST["weights"] ?? [];
    $parts = [];
    $total = 0;
    foreach (is_array($names) && is_array($weights) && is_array($ids) ? array_keys($names) : [] as $key) {
        $name = text_input($names, $key, 50);
        $weight = number_input($weights, $key, 0.01, 100);
        if ($name === "" || $weight === null) {
            finish($enrollment_id, "The weights were not saved. Give every part a name and a weight.", "danger");
        }
        $parts[] = ["id" => (int) ($ids[$key] ?? 0), "name" => $name, "weight" => $weight];
        $total += $weight;
    }
    if (abs($total - 100) > 0.001) {
        finish($enrollment_id, "The weights were not saved. They must add up to 100.", "danger");
    }

    try {
        in_transaction($conn, function () use ($conn, $enrollment_id, $parts) {
            $kept_ids = array_column($parts, "id");
            foreach (fetch_all($conn, "SELECT id FROM grade_components WHERE enrollment_id = ?", "i", [$enrollment_id]) as $component) {
                if (!in_array($component["id"], $kept_ids, true)) {
                    run_query($conn, "DELETE FROM grade_components WHERE id = ?", "i", [$component["id"]]);
                }
            }
            foreach ($parts as $part) {
                if ($part["id"]) {
                    run_query($conn, "UPDATE grade_components SET name = ?, weight = ? WHERE id = ? AND enrollment_id = ?", "sdii", [$part["name"], $part["weight"], $part["id"], $enrollment_id]);
                } else {
                    run_query($conn, "INSERT INTO grade_components (enrollment_id, name, weight) VALUES (?, ?, ?)", "isd", [$enrollment_id, $part["name"], $part["weight"]]);
                }
            }
        });
    } catch (mysqli_sql_exception $error) {
        if ($error->getCode() !== DUPLICATE_ENTRY) {
            throw $error;
        }
        finish($enrollment_id, "The weights were not saved. Two parts have the same name.", "danger");
    }
    finish($enrollment_id, "Weights saved.");
}

redirect("course.php?id=" . $enrollment_id);
