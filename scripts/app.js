// Helpers shared by every page.

function showMessage(text, type = "success") {
    const box = createElement("div", "alert alert-" + type, text);
    const area = document.getElementById("messageArea");
    area.replaceChildren(box);
    area.scrollIntoView({ block: "center" });
}

// Creates an element. Text is set with textContent, so it can never run as code.
function createElement(tag, className, text = "") {
    const element = document.createElement(tag);
    element.className = className;
    element.textContent = text;
    return element;
}

async function readJson(response) {
    const data = await response.json();
    if (!response.ok) {
        throw new Error(data.error || "Something went wrong. Please try again.");
    }
    return data;
}

async function getJson(url) {
    return readJson(await fetch(url));
}

// Gets the current form token. This also keeps a long editing session logged in.
async function refreshToken() {
    const { csrf_token } = await getJson("get_token.php");
    document.querySelector('meta[name="csrf-token"]').content = csrf_token;
}

// Sends either a FormData object or a plain object as JSON.
async function postData(url, data) {
    const headers = { "X-CSRF-Token": document.querySelector('meta[name="csrf-token"]').content };
    let body = data;
    if (!(data instanceof FormData)) {
        headers["Content-Type"] = "application/json";
        body = JSON.stringify(data);
    }
    return readJson(await fetch(url, { method: "POST", headers, body }));
}

// Edit and delete buttons: copy each data-fill-NAME value into the field called NAME in the popup.
document.addEventListener("show.bs.modal", (event) => {
    const button = event.relatedTarget;
    if (!button) return;
    for (const { name, value } of button.attributes) {
        if (!name.startsWith("data-fill-")) continue;
        const field = event.target.querySelector(`[name="${name.slice(10)}"]`);
        if (field) field.value = value;
    }
});

// Search boxes: <input data-search=".item"> hides every .item that does not contain the typed text.
document.querySelectorAll("[data-search]").forEach((input) => {
    input.addEventListener("input", () => {
        const search = input.value.trim().toLowerCase();
        let matches = 0;
        document.querySelectorAll(input.dataset.search).forEach((item) => {
            const found = (item.dataset.searchText || item.textContent).toLowerCase().includes(search);
            item.hidden = !found;
            if (found) matches++;
        });
        document.getElementById("noMatches").hidden = matches > 0;
        document.querySelectorAll("[data-search-group]").forEach((group) => {
            group.hidden = !group.querySelector(input.dataset.search + ":not([hidden])");
        });
    });
});
