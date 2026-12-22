<?php
define("JSON_RESPONSE", true);
require_once "includes/app.php";
$user_id = require_login();
require_valid_post();

$data = json_input();
$title = text_input($data, "title", 200);
$author = text_input($data, "author", 150);
$edition = text_input($data, "edition", 50);
$book_condition = text_input($data, "book_condition", 50);
$price = number_input($data, "price", 0, 100000);

if ($title === "" || $author === "" || $edition === "" || $book_condition === "" || $price === null) {
    send_json(["error" => "Fill in every field, with a price from 0 to 100,000 taka."], 422);
}

run_query(
    $conn,
    "INSERT INTO books (seller_id, title, author, edition, book_condition, price) VALUES (?, ?, ?, ?, ?, ?)",
    "issssd",
    [$user_id, $title, $author, $edition, $book_condition, $price]
);
send_json(["message" => "Your book is listed."]);
