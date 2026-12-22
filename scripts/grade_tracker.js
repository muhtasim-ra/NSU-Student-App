document.querySelectorAll("[data-add-mark]").forEach((button) => {
    button.addEventListener("click", () => {
        const list = document.getElementById(button.dataset.addMark);
        const input = createElement("input", "form-control");
        input.type = "number";
        input.name = button.dataset.addMark + "[]";
        input.min = 0;
        input.max = button.dataset.max;
        input.step = "0.01";
        input.required = true;
        input.setAttribute("aria-label", button.dataset.label + " " + (list.children.length + 1));
        list.appendChild(input);
        input.focus();
    });
});

const gradeForm = document.getElementById("gradeForm");
if (gradeForm) {
    gradeForm.addEventListener("submit", async (event) => {
        event.preventDefault();
        try {
            await postData("save_grade.php", new FormData(gradeForm));
            location.reload(); // shows the saved message and the updated table
        } catch (error) {
            showMessage(error.message, "danger");
        }
    });
}
