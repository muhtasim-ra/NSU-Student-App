<?php
require_once "includes/app.php";
require_login();

$page_title = "Book exchange";
$active_page = "book_exchange.php";
$page_script = "book_exchange.js";
include "includes/header.php";
?>
<div class="page-header"><h1>Book exchange</h1></div>

<div class="row g-4">
    <div class="col-lg-8">
        <label for="search" class="visually-hidden">Search books</label>
        <input type="search" id="search" class="form-control mb-4" placeholder="Search by title, author or edition">
        <p id="noBooks" class="empty" hidden>No books found.</p>
        <div id="bookList" class="row g-4"></div>
    </div>
    <div class="col-lg-4">
        <form id="sellForm" class="card">
            <div class="card-body">
                <h2 class="mb-3">Sell a book</h2>
                <div class="mb-3">
                    <label for="title" class="form-label">Title</label>
                    <input type="text" id="title" name="title" class="form-control" maxlength="200" required>
                </div>
                <div class="mb-3">
                    <label for="author" class="form-label">Author</label>
                    <input type="text" id="author" name="author" class="form-control" maxlength="150" required>
                </div>
                <div class="mb-3">
                    <label for="edition" class="form-label">Edition</label>
                    <input type="text" id="edition" name="edition" class="form-control" maxlength="50" required>
                </div>
                <div class="mb-3">
                    <label for="book_condition" class="form-label">Condition</label>
                    <select id="book_condition" name="book_condition" class="form-select" required>
                        <option>Like new</option>
                        <option selected>Good</option>
                        <option>Acceptable</option>
                    </select>
                </div>
                <div class="mb-4">
                    <label for="price" class="form-label">Price (৳)</label>
                    <input type="number" id="price" name="price" class="form-control" min="0" max="100000" step="0.01" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">List book</button>
            </div>
        </form>
    </div>
</div>
<?php include "includes/footer.php"; ?>
