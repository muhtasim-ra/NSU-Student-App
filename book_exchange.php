<?php
session_start();

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Book Exchange System</title>
  <style>
    :root {
      --primary-color: #052659;
      --accent-color: #5483b3;
      --light-bg: #f4f9ff;
      --button-color: #3498db;
      --text-dark: #021024;
      --text-light: #ffffff;
    }

    body {
      margin: 0;
      padding: 0;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background-color: var(--light-bg);
      color: var(--text-dark);
    }

    .container {
      max-width: 900px;
      margin: 40px auto;
      padding: 30px;
      background: white;
      border-radius: 12px;
      box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
    }

    h2 {
      margin-bottom: 20px;
      color: var(--primary-color);
      text-align: center;
    }

    input[type="text"],
    input[type="number"] {
      width: 100%;
      padding: 12px;
      margin: 10px 0;
      border: 1px solid #ccc;
      border-radius: 8px;
      font-size: 14px;
    }

    button {
      width: 100%;
      padding: 12px;
      margin-top: 10px;
      font-size: 16px;
      font-weight: bold;
      background-color: var(--button-color);
      color: var(--text-light);
      border: none;
      border-radius: 8px;
      cursor: pointer;
      transition: 0.3s ease;
    }

    button:hover {
      background-color: #2a7cb7;
    }

    .book-list {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 20px;
      margin-top: 30px;
    }

    .book-item {
      background-color: var(--primary-color);
      color: var(--text-light);
      padding: 20px;
      border-radius: 10px;
      text-align: left;
      box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }

    .book-item strong {
      font-size: 18px;
      display: block;
      margin-bottom: 8px;
    }

    .book-item button {
      background-color: var(--accent-color);
      color: var(--text-light);
      margin-top: 12px;
    }

    .book-item button:hover {
      background-color: #3a6e97;
    }

    .sell-form {
      margin-top: 40px;
      border-top: 2px solid #e0e0e0;
      padding-top: 30px;
    }

    .sell-form h3 {
      color: var(--primary-color);
    }

    #search {
      padding: 12px;
      width: 100%;
      border: 1px solid #ccc;
      border-radius: 8px;
      font-size: 14px;
      margin-bottom: 20px;
    }

    .go-back-button {
      display: inline-block;
      background-color: var(--button-color);
      color: white;
      padding: 10px 20px;
      border-radius: 8px;
      font-size: 14px;
      text-decoration: none;
      margin: 20px;
    }

    .go-back-button:hover {
      background-color: #2a7cb7;
    }

    @media (max-width: 600px) {
      .container {
        padding: 20px;
      }
    }
  </style>
</head>
<body>
  <div class="container">
    <h2>📚 Book Exchange System</h2>
    <input type="text" id="search" placeholder="🔍 Search by Title, Author, or Edition..." onkeyup="searchBooks()" />

    <div class="book-list" id="bookList">
      <!-- Books will be loaded here dynamically -->
    </div>

    <div class="sell-form">
      <h3>Sell Your Book</h3>
      <input type="text" id="sellTitle" placeholder="Book Title" required />
      <input type="text" id="sellAuthor" placeholder="Author" required />
      <input type="text" id="sellEdition" placeholder="Edition" required />
      <input type="text" id="sellCondition" placeholder="Condition" required />
      <input type="number" id="sellPrice" placeholder="Price" required />
      <button onclick="addBook()">Add Book</button>
    </div>
  </div>

  <a class="go-back-button" onclick="history.back()">← Go Back</a>

  <script>
    async function loadBooks() {
      let response = await fetch("get_books.php");
      let books = await response.json();
      let bookList = document.getElementById("bookList");
      bookList.innerHTML = "";

      books.forEach(book => {
        let bookDiv = document.createElement("div");
        bookDiv.classList.add("book-item");
        bookDiv.innerHTML = `
          <strong>${book.title}</strong>
          Author: ${book.author}<br>
          Edition: ${book.edition}<br>
          Condition: ${book.book_condition}<br>
          Price: $${book.price}<br>
          <button onclick="placeOrder(${book.id})">Order</button>

        `;
        bookList.appendChild(bookDiv);
      });
    }
    async function placeOrder(bookId) {
      try {
        let response = await fetch("place_order.php", {
          method: "POST",
          headers: {
            "Content-Type": "application/json"
          },
          body: JSON.stringify({ book_id: bookId })
        });

        let result = await response.json();
        alert(result.message);
      } catch (error) {
        alert("An error occurred while placing the order.");
      }
    }

    async function addBook() {
      let title = document.getElementById("sellTitle").value;
      let author = document.getElementById("sellAuthor").value;
      let edition = document.getElementById("sellEdition").value;
      let condition = document.getElementById("sellCondition").value;
      let price = document.getElementById("sellPrice").value;

      if (!title || !author || !edition || !condition || !price) {
        alert("Please fill in all fields.");
        return;
      }

      let bookData = {
        title,
        author,
        edition,
        condition,
        price: parseFloat(price)
      };

      let response = await fetch("add_book.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(bookData)
      });

      let result = await response.json();
      alert(result.message);
      loadBooks();
      document.querySelectorAll('.sell-form input').forEach(input => input.value = '');
    }

    function searchBooks() {
      let input = document.getElementById("search").value.toLowerCase();
      let books = document.getElementsByClassName("book-item");

      for (let book of books) {
        let text = book.innerText.toLowerCase();
        book.style.display = text.includes(input) ? "block" : "none";
      }
    }

    document.addEventListener("DOMContentLoaded", loadBooks);
  </script>
</body>
</html>
