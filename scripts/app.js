// Helpers shared by every page.

function showMessage(text, type = "success") {
    const box = document.createElement("div");
    box.className = "alert alert-" + type;
    box.textContent = text;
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
