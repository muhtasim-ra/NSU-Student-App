const searchInput = document.getElementById("searchInput");

if (searchInput) {
    searchInput.addEventListener("input", () => {
        const search = searchInput.value.trim().toLowerCase();
        let matches = 0;
        document.querySelectorAll(".course-item").forEach((item) => {
            const found = item.querySelector(".card-body").textContent.toLowerCase().includes(search);
            item.hidden = !found;
            if (found) matches++;
        });
        document.getElementById("noMatches").hidden = matches > 0;
    });
}
