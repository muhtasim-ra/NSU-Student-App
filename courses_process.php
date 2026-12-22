<?php
require_once "includes/app.php";
$user_id = require_login();
require_valid_post();
$enrollment_id = (int) ($_POST["id"] ?? 0);

if (isset($_POST["delete"])) {
    // Matching user_id as well means students can only remove their own courses.
    run_query($conn, "DELETE FROM enrollments WHERE id = ? AND user_id = ?", "ii", [$enrollment_id, $user_id]);
    set_message("Course removed.");
    redirect("dashboard.php");
}

$course_code = strtoupper(str_replace(" ", "", text_input($_POST, "course_code", 20)));
$course_name = text_input($_POST, "course_name", 150);
$credit_hours = (int) number_input($_POST, "credit_hours", 1, 6);
$term = text_input($_POST, "term", 10);
$year = (int) number_input($_POST, "year", 2000, 2100);
$faculty_name = text_input($_POST, "faculty_name", 100);
$faculty_email = text_input($_POST, "faculty_email", 150);

if ($course_code === "" || $course_name === "" || !$credit_hours || !$year || $faculty_name === ""
    || !in_array($term, ["Spring", "Summer", "Fall"], true)
    || ($faculty_email !== "" && !filter_var($faculty_email, FILTER_VALIDATE_EMAIL))) {
    set_message("The course was not saved. Check that every field is filled in correctly.", "danger");
    redirect("dashboard.php");
}

// Uses the faculty member with this name, or adds a new one in the student's department.
function find_or_add_faculty($conn, $user_id, $name, $email)
{
    $faculty = fetch_one($conn, "SELECT id FROM faculty WHERE name = ? ORDER BY id LIMIT 1", "s", [$name]);
    if ($faculty) {
        $faculty_id = $faculty["id"];
    } else {
        $user = fetch_one($conn, "SELECT department_id FROM users WHERE id = ?", "i", [$user_id]);
        $faculty_id = find_or_add($conn, "INSERT INTO faculty (name, department_id) VALUES (?, ?)", "si", [$name, $user["department_id"]]);
    }
    if ($email !== "") {
        // Fills in a missing email, but never replaces one that another student may rely on.
        run_query($conn, "UPDATE faculty SET email = ? WHERE id = ? AND email IS NULL", "si", [$email, $faculty_id]);
    }
    return $faculty_id;
}

try {
    // Several tables change together, so either all of it is saved or none of it.
    $message = in_transaction($conn, function () use ($conn, $user_id, $enrollment_id, $course_code, $course_name, $credit_hours, $term, $year, $faculty_name, $faculty_email) {
        $course_id = find_or_add(
            $conn,
            "INSERT INTO courses (course_code, course_name, credit_hours) VALUES (?, ?, ?)",
            "ssi",
            [$course_code, $course_name, $credit_hours]
        );
        $semester_id = find_or_add($conn, "INSERT INTO semesters (year, term) VALUES (?, ?)", "is", [$year, $term]);
        $faculty_id = find_or_add_faculty($conn, $user_id, $faculty_name, $faculty_email);

        if (isset($_POST["create"])) {
            run_query(
                $conn,
                "INSERT INTO enrollments (user_id, course_id, semester_id, faculty_id) VALUES (?, ?, ?, ?)",
                "iiii",
                [$user_id, $course_id, $semester_id, $faculty_id]
            );
            $new_id = mysqli_insert_id($conn);
            // A common starting point. Students can change it on the course page.
            foreach (["Attendance" => 10, "Quizzes" => 20, "Assignments" => 10, "Midterm" => 25, "Final" => 35] as $name => $weight) {
                run_query($conn, "INSERT INTO grade_components (enrollment_id, name, weight) VALUES (?, ?, ?)", "isd", [$new_id, $name, $weight]);
            }
            return "Course added.";
        }

        run_query(
            $conn,
            "UPDATE enrollments SET course_id = ?, semester_id = ?, faculty_id = ? WHERE id = ? AND user_id = ?",
            "iiiii",
            [$course_id, $semester_id, $faculty_id, $enrollment_id, $user_id]
        );

        // The name and credits are shared, so only the one student taking a course may correct them.
        $students = fetch_all($conn, "SELECT DISTINCT user_id FROM enrollments WHERE course_id = ?", "i", [$course_id]);
        if (count($students) === 1 && $students[0]["user_id"] === $user_id) {
            run_query($conn, "UPDATE courses SET course_name = ?, credit_hours = ? WHERE id = ?", "sii", [$course_name, $credit_hours, $course_id]);
        }
        return "Course updated.";
    });
    set_message($message);
} catch (mysqli_sql_exception $error) {
    if ($error->getCode() !== DUPLICATE_ENTRY) {
        throw $error;
    }
    set_message("You already have " . $course_code . " in " . $term . " " . $year . ".", "danger");
}
redirect("dashboard.php");
