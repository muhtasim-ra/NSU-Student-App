<?php
define("JSON_RESPONSE", true);
require_once "includes/app.php";
$user_id = require_login();

send_json(fetch_all(
    $conn,
    "SELECT books.id, books.title, books.author, books.edition, books.book_condition, books.price,
            users.full_name AS seller_name,
            books.seller_id = ? AS is_mine,
            orders.id IS NOT NULL AS is_ordered
     FROM books
     JOIN users ON books.seller_id = users.id
     LEFT JOIN orders ON orders.book_id = books.id AND orders.user_id = ?
     ORDER BY books.created_at DESC, books.id DESC",
    "ii",
    [$user_id, $user_id]
));
