// When a known course code is typed, fill in its shared name and credits.
document.querySelectorAll('[name="course_code"]').forEach((input) => {
    input.addEventListener("input", () => {
        const code = input.value.replace(/\s/g, "").toUpperCase();
        const known = [...document.querySelectorAll("#courseCodes option")].find((option) => option.value === code);
        if (!known) return;
        input.form.elements.course_name.value = known.dataset.name;
        input.form.elements.credit_hours.value = known.dataset.credits;
    });
});
