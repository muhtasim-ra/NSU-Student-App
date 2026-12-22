<?php
require_once "includes/app.php";
$user_id = require_login();
require_valid_post();

if (isset($_POST["delete"])) {
    run_query(
        $conn,
        "DELETE FROM notes WHERE id = ? AND enrollment_id IN (SELECT id FROM enrollments WHERE user_id = ?)",
        "ii",
        [(int) ($_POST["id"] ?? 0), $user_id]
    );
    set_message("Note deleted.");
}
redirect("notes.php");
