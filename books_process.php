<?php
require_once "includes/app.php";
$user_id = require_login();
require_valid_post();

function finish($message, $type = "success")
{
    set_message($message, $type);
    redirect("book_exchange.php");
}

if (isset($_POST["add_book"])) {
    $title = text_input($_POST, "title", 200);
    $author = text_input($_POST, "author", 150);
    $edition = text_input($_POST, "edition", 50);
    $book_condition = text_input($_POST, "book_condition", 20);
    $price = number_input($_POST, "price", 0, 100000);
    if ($title === "" || $author === "" || $edition === "" || $price === null || !in_array($book_condition, ["Like new", "Good", "Acceptable"], true)) {
        finish("The book was not listed. Fill in every field, with a price from 0 to 100,000 taka.", "danger");
    }
    run_query(
        $conn,
        "INSERT INTO books (seller_id, title, author, edition, book_condition, price) VALUES (?, ?, ?, ?, ?, ?)",
        "issssd",
        [$user_id, $title, $author, $edition, $book_condition, $price]
    );
    finish("Your book is listed.");
}

$book_id = (int) ($_POST["book_id"] ?? 0);

// FOR UPDATE locks the book until the transaction ends. If two students press Order at the same
// moment, the second one waits here and then sees that the book is already reserved.
[$message, $type] = in_transaction($conn, function () use ($conn, $user_id, $book_id) {
    $book = fetch_one($conn, "SELECT seller_id, status FROM books WHERE id = ? FOR UPDATE", "i", [$book_id]);
    if (!$book) {
        return ["This book is no longer listed.", "danger"];
    }
    $is_seller = $book["seller_id"] === $user_id;

    if (isset($_POST["order"])) {
        if ($is_seller) {
            return ["You cannot order your own book.", "danger"];
        }
        if ($book["status"] !== "available") {
            return ["Another student has already ordered this book.", "danger"];
        }
        run_query($conn, "INSERT INTO orders (book_id, buyer_id) VALUES (?, ?)", "ii", [$book_id, $user_id]);
        run_query($conn, "UPDATE books SET status = 'reserved' WHERE id = ?", "i", [$book_id]);
        return ["The book is reserved for you. Email the seller to arrange the handover.", "success"];
    }

    if (isset($_POST["remove"])) {
        if (!$is_seller || $book["status"] !== "available") {
            return ["Only your own books that nobody has ordered can be removed.", "danger"];
        }
        run_query($conn, "DELETE FROM books WHERE id = ?", "i", [$book_id]);
        return ["Listing removed.", "success"];
    }

    $order = fetch_one($conn, "SELECT id, buyer_id FROM orders WHERE book_id = ? AND status = 'pending'", "i", [$book_id]);

    if (isset($_POST["complete"]) && $order && $is_seller) {
        run_query($conn, "UPDATE orders SET status = 'completed' WHERE id = ?", "i", [$order["id"]]);
        run_query($conn, "UPDATE books SET status = 'sold' WHERE id = ?", "i", [$book_id]);
        return ["Marked as sold.", "success"];
    }
    if (isset($_POST["cancel"]) && $order && ($is_seller || $order["buyer_id"] === $user_id)) {
        run_query($conn, "UPDATE orders SET status = 'cancelled' WHERE id = ?", "i", [$order["id"]]);
        run_query($conn, "UPDATE books SET status = 'available' WHERE id = ?", "i", [$book_id]);
        return ["Order cancelled. The book is available again.", "success"];
    }
    return ["That order has already changed. Check the list below.", "danger"];
});
finish($message, $type);
