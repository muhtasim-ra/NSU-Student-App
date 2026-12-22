const courseList = document.getElementById("courseList");

function addCourse() {
    const row = document.createElement("div");
    row.className = "row g-2 mb-3 course";
    // Fixed HTML only. Nothing typed by a user is placed in it.
    row.innerHTML = `
        <div class="col-sm-4"><input type="text" class="form-control" placeholder="Course code" aria-label="Course code"></div>
        <div class="col-6 col-sm-3"><input type="number" class="form-control grade" placeholder="Points" aria-label="Grade points" min="0" max="4" step="0.1"></div>
        <div class="col-6 col-sm-3"><input type="number" class="form-control credits" placeholder="Credits" aria-label="Credits" min="0" step="0.5"></div>
        <div class="col-sm-2"><button type="button" class="btn btn-icon btn-quiet-danger" aria-label="Remove course"><i class="bi bi-trash"></i></button></div>`;
    row.querySelector("button").addEventListener("click", () => {
        row.remove();
        updateCGPA();
    });
    courseList.appendChild(row);
}

// Reads a number. Empty, invalid or out-of-range values return null.
function readNumber(input) {
    return input.value === "" || !input.validity.valid ? null : Number(input.value);
}

function updateCGPA() {
    let credits = readNumber(document.getElementById("manualCredits")) ?? 0;
    let points = credits * (readNumber(document.getElementById("manualCGPA")) ?? 0);

    document.querySelectorAll(".course").forEach((row) => {
        const grade = readNumber(row.querySelector(".grade"));
        const courseCredits = readNumber(row.querySelector(".credits"));
        if (grade !== null && courseCredits !== null) {
            credits += courseCredits;
            points += grade * courseCredits;
        }
    });

    document.getElementById("overallCGPA").textContent = credits > 0 ? (points / credits).toFixed(2) : "0.00";
    document.getElementById("overallCredits").textContent = credits;
}

document.getElementById("addCourse").addEventListener("click", addCourse);
document.addEventListener("input", updateCGPA);
addCourse();
updateCGPA();
