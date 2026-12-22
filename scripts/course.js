const weightRows = document.getElementById("weightRows");
const weightsForm = document.getElementById("weightsForm");

function updateTotal() {
    let total = 0;
    weightRows.querySelectorAll('[name="weights[]"]').forEach((input) => (total += Number(input.value)));
    total = Math.round(total * 100) / 100;
    document.getElementById("weightTotal").textContent = total + " out of 100";
    weightsForm.querySelector('[name="save_weights"]').disabled = total !== 100;
}

weightRows.addEventListener("click", (event) => {
    const button = event.target.closest("button");
    if (!button || weightRows.children.length === 1) return;
    button.closest(".weight-row").remove();
    updateTotal();
});

document.getElementById("addWeight").addEventListener("click", () => {
    const row = weightRows.lastElementChild.cloneNode(true);
    row.querySelector('[name="component_ids[]"]').value = "";
    row.querySelector('[name="names[]"]').value = "";
    row.querySelector('[name="weights[]"]').value = "";
    weightRows.appendChild(row);
    row.querySelector('[name="names[]"]').focus();
    updateTotal();
});

weightsForm.addEventListener("input", updateTotal);
updateTotal();
