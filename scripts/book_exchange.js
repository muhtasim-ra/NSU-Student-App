const bookList = document.getElementById("bookList");
const searchBox = document.getElementById("search");
const sellForm = document.getElementById("sellForm");
let books = [];

function createBookCard(book) {
    const column = createElement("div", "col-md-6");
    const card = createElement("div", "card h-100");
    const body = createElement("div", "card-body d-flex flex-column");

    const top = createElement("div", "d-flex justify-content-between mb-2");
    top.append(
        createElement("span", "badge tag", book.book_condition),
        createElement("strong", "", "৳" + Number(book.price).toLocaleString("en-IN"))
    );

    const button = createElement("button", "btn btn-sm btn-outline-primary mt-auto align-self-start", "Order");
    button.type = "button";
    if (book.is_mine) {
        button.textContent = "Your listing";
        button.disabled = true;
    } else if (book.is_ordered) {
        button.textContent = "Ordered";
        button.disabled = true;
    } else {
        button.setAttribute("aria-label", "Order " + book.title);
        button.addEventListener("click", () => placeOrder(book.id, button));
    }

    body.append(
        top,
        createElement("h2", "card-title", book.title),
        createElement("p", "card-text mb-0", book.author + ", " + book.edition + " edition"),
        createElement("p", "card-text small text-secondary", "Sold by " + book.seller_name),
        button
    );
    card.append(body);
    column.append(card);
    return column;
}

function showBooks() {
    const search = searchBox.value.trim().toLowerCase();
    const found = books.filter((book) => `${book.title} ${book.author} ${book.edition}`.toLowerCase().includes(search));
    bookList.replaceChildren(...found.map(createBookCard));
    document.getElementById("noBooks").hidden = found.length > 0;
}

async function loadBooks() {
    try {
        books = await getJson("get_books.php");
        showBooks();
    } catch (error) {
        showMessage(error.message, "danger");
    }
}

async function placeOrder(bookId, button) {
    button.disabled = true;
    try {
        const result = await postData("place_order.php", { book_id: bookId });
        showMessage(result.message);
    } catch (error) {
        showMessage(error.message, "danger");
    }
    loadBooks();
}

sellForm.addEventListener("submit", async (event) => {
    event.preventDefault();
    try {
        const result = await postData("add_book.php", Object.fromEntries(new FormData(sellForm)));
        sellForm.reset();
        showMessage(result.message);
        loadBooks();
    } catch (error) {
        showMessage(error.message, "danger");
    }
});

searchBox.addEventListener("input", showBooks);
loadBooks();
