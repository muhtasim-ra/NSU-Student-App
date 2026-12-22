<?php
define("JSON_RESPONSE", true);
require_once "includes/app.php";
$user_id = require_login();
require_valid_post();

$book_id = (int) (json_input()["book_id"] ?? 0);
$book = fetch_one($conn, "SELECT seller_id FROM books WHERE id = ?", "i", [$book_id]);

if (!$book) {
    send_json(["error" => "This book is no longer listed."], 404);
}
if ($book["seller_id"] === $user_id) {
    send_json(["error" => "You cannot order your own book."], 422);
}

try {
    run_query($conn, "INSERT INTO orders (user_id, book_id) VALUES (?, ?)", "ii", [$user_id, $book_id]);
} catch (mysqli_sql_exception $error) {
    if ($error->getCode() !== DUPLICATE_ENTRY) {
        throw $error;
    }
    send_json(["error" => "You have already ordered this book."], 409);
}
send_json(["message" => "Order placed."]);
