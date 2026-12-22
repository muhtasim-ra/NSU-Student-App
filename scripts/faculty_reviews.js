const reviewForm = document.getElementById("reviewForm");

function createReviewCard(review) {
    const card = createElement("div", "card mb-3");
    const body = createElement("div", "card-body");
    const top = createElement("div", "d-flex justify-content-between mb-2");
    top.append(
        createElement("span", "badge tag", review.course),
        createElement("strong", "", review.rating + " out of 5")
    );
    body.append(
        top,
        createElement("h2", "card-title", review.faculty_name),
        createElement("p", "card-text", review.review)
    );
    card.append(body);
    return card;
}

async function loadReviews() {
    try {
        const reviews = await getJson("get_reviews.php");
        document.getElementById("reviews").replaceChildren(...reviews.map(createReviewCard));
        document.getElementById("noReviews").hidden = reviews.length > 0;
    } catch (error) {
        showMessage(error.message, "danger");
    }
}

reviewForm.addEventListener("submit", async (event) => {
    event.preventDefault();
    try {
        const result = await postData("submit_review.php", Object.fromEntries(new FormData(reviewForm)));
        reviewForm.reset();
        showMessage(result.message);
        loadReviews();
    } catch (error) {
        showMessage(error.message, "danger");
    }
});

loadReviews();
