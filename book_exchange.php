<?php
require_once "includes/app.php";
$user_id = require_login();

$books = fetch_all(
    $conn,
    "SELECT books.*, users.full_name AS seller_name
     FROM books
     JOIN users ON users.id = books.seller_id
     WHERE books.status = 'available' AND books.seller_id <> ?
     ORDER BY books.created_at DESC, books.id DESC
     LIMIT 100",
    "i",
    [$user_id]
);
$my_books = fetch_all(
    $conn,
    "SELECT books.*, buyers.full_name AS buyer_name, buyers.email AS buyer_email
     FROM books
     LEFT JOIN orders ON orders.book_id = books.id AND orders.status = 'pending'
     LEFT JOIN users AS buyers ON buyers.id = orders.buyer_id
     WHERE books.seller_id = ?
     ORDER BY books.created_at DESC, books.id DESC",
    "i",
    [$user_id]
);
$my_orders = fetch_all(
    $conn,
    "SELECT books.id AS book_id, books.title, books.price, users.full_name AS seller_name, users.email AS seller_email
     FROM orders
     JOIN books ON books.id = orders.book_id
     JOIN users ON users.id = books.seller_id
     WHERE orders.buyer_id = ? AND orders.status = 'pending'
     ORDER BY orders.id DESC",
    "i",
    [$user_id]
);

function taka($price)
{
    return "৳" . number_format((float) $price, fmod((float) $price, 1) ? 2 : 0);
}

// One button that sends one action for one book.
function book_button($book_id, $action, $label, $class = "btn-outline-primary")
{
    return '<form action="books_process.php" method="post">' . csrf_field()
        . '<input type="hidden" name="book_id" value="' . (int) $book_id . '">'
        . '<button type="submit" name="' . $action . '" class="btn btn-sm ' . $class . '">' . $label . '</button></form>';
}

$page_title = "Books";
$active_page = "book_exchange.php";
include "includes/header.php";
?>
<div class="page-header">
    <h1>Books</h1>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#sellModal">Sell a book</button>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <label for="search" class="visually-hidden">Search books</label>
        <input type="search" id="search" class="form-control mb-4" data-search=".book-item" placeholder="Search by title, author or edition">
        <p id="noMatches" class="empty" <?= $books ? "hidden" : "" ?>>No books found.</p>
        <div class="row g-3">
            <?php foreach ($books as $book): ?>
            <div class="col-md-6 book-item" data-search-text="<?= e($book["title"] . " " . $book["author"] . " " . $book["edition"]) ?>">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <h2 class="card-title"><?= e($book["title"]) ?></h2>
                        <p class="card-text text-secondary mt-1 mb-3"><?= e($book["author"]) ?><br>Edition: <?= e($book["edition"]) ?><br><?= e($book["book_condition"]) ?>, sold by <?= e($book["seller_name"]) ?></p>
                        <div class="d-flex justify-content-between align-items-center mt-auto">
                            <strong class="numbers"><?= taka($book["price"]) ?></strong>
                            <?= book_button($book["id"], "order", "Order") ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-body">
                <h2 class="mb-3">My orders</h2>
                <?php if (!$my_orders): ?><p class="mb-0 text-secondary">No open orders.</p><?php endif; ?>
                <?php foreach ($my_orders as $order): ?>
                <div class="mb-3">
                    <div class="fw-semibold break-text"><?= e($order["title"]) ?>, <?= taka($order["price"]) ?></div>
                    <p class="small mb-2 break-text">Seller: <?= e($order["seller_name"]) ?>, <a href="mailto:<?= e($order["seller_email"]) ?>"><?= e($order["seller_email"]) ?></a></p>
                    <?= book_button($order["book_id"], "cancel", "Cancel order") ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <h2 class="mb-3">My listings</h2>
                <?php if (!$my_books): ?><p class="mb-0 text-secondary">You have not listed any books.</p><?php endif; ?>
                <?php foreach ($my_books as $book): ?>
                <div class="mb-3">
                    <div class="fw-semibold break-text"><?= e($book["title"]) ?>, <?= taka($book["price"]) ?></div>
                    <?php if ($book["status"] === "reserved"): ?>
                    <p class="small mb-2 break-text">Ordered by <?= e($book["buyer_name"]) ?>, <a href="mailto:<?= e($book["buyer_email"]) ?>"><?= e($book["buyer_email"]) ?></a></p>
                    <div class="d-flex gap-2"><?= book_button($book["id"], "complete", "Mark as sold") . book_button($book["id"], "cancel", "Cancel order") ?></div>
                    <?php elseif ($book["status"] === "available"): ?>
                    <p class="small mb-2 text-secondary">Waiting for a buyer</p>
                    <?= book_button($book["id"], "remove", "Remove") ?>
                    <?php else: ?>
                    <p class="small mb-0 text-secondary">Sold</p>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="sellModal" tabindex="-1" aria-labelledby="sellModalTitle" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" action="books_process.php" method="post">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h2 class="modal-title" id="sellModalTitle">Sell a book</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="title" class="form-label">Title</label>
                    <input type="text" id="title" name="title" class="form-control" maxlength="200" required>
                </div>
                <div class="mb-3">
                    <label for="author" class="form-label">Author</label>
                    <input type="text" id="author" name="author" class="form-control" maxlength="150" required>
                </div>
                <div class="row">
                    <div class="col-sm-6 mb-3">
                        <label for="edition" class="form-label">Edition</label>
                        <input type="text" id="edition" name="edition" class="form-control" maxlength="50" required>
                    </div>
                    <div class="col-sm-6 mb-3">
                        <label for="book_condition" class="form-label">Condition</label>
                        <select id="book_condition" name="book_condition" class="form-select" required>
                            <option>Like new</option>
                            <option selected>Good</option>
                            <option>Acceptable</option>
                        </select>
                    </div>
                </div>
                <label for="price" class="form-label">Price in taka</label>
                <input type="number" id="price" name="price" class="form-control" min="0" max="100000" step="0.01" required>
                <div class="form-text">A student who orders your book will see your name and email.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" name="add_book" class="btn btn-primary">List book</button>
            </div>
        </form>
    </div>
</div>
<?php include "includes/footer.php"; ?>
