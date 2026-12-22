// The "Make a practice quiz" form. Photos are shrunk and book pages are turned into pictures here,
// in the browser, so uploads stay small and only the chosen pages leave the student's computer.

const MAX_IMAGES = 20;
const MAX_IMAGE_SIDE = 1568; // pixels on the longer side: sharp enough to read handwriting

const form = document.getElementById("quizForm");
let openBook = null;

function canvasToJpeg(canvas) {
    return new Promise((resolve, reject) => {
        canvas.toBlob((blob) => (blob ? resolve(blob) : reject(new Error("A picture could not be prepared."))), "image/jpeg", 0.8);
    });
}

async function shrinkPhoto(file) {
    let photo;
    try {
        photo = await createImageBitmap(file);
    } catch {
        throw new Error(`"${file.name}" could not be opened. Save it as JPEG or PNG and try again.`);
    }
    const scale = Math.min(1, MAX_IMAGE_SIDE / Math.max(photo.width, photo.height));
    const canvas = document.createElement("canvas");
    canvas.width = Math.round(photo.width * scale);
    canvas.height = Math.round(photo.height * scale);
    const context = canvas.getContext("2d");
    context.fillStyle = "white"; // JPEG has no transparency
    context.fillRect(0, 0, canvas.width, canvas.height);
    context.drawImage(photo, 0, 0, canvas.width, canvas.height);
    photo.close();
    return canvasToJpeg(canvas);
}

async function loadBook(file) {
    const pdfjs = await import("./vendor/pdfjs/pdf.min.js");
    pdfjs.GlobalWorkerOptions.workerSrc = new URL("scripts/vendor/pdfjs/pdf.worker.min.js", document.baseURI).href;
    return pdfjs.getDocument({ data: await file.arrayBuffer(), isEvalSupported: false }).promise;
}

async function drawBookPage(book, pageNumber) {
    const page = await book.getPage(pageNumber);
    const size = page.getViewport({ scale: 1 });
    const viewport = page.getViewport({ scale: MAX_IMAGE_SIDE / Math.max(size.width, size.height) });
    const canvas = document.createElement("canvas");
    canvas.width = Math.round(viewport.width);
    canvas.height = Math.round(viewport.height);
    await page.render({ canvasContext: canvas.getContext("2d"), viewport }).promise;
    page.cleanup();
    return canvasToJpeg(canvas);
}

if (form) {
    const course = document.getElementById("course");
    const photos = document.getElementById("photos");
    const bookInput = document.getElementById("book");
    const bookPages = document.getElementById("bookPages");
    const bookInfo = document.getElementById("bookInfo");
    const firstPage = document.getElementById("firstPage");
    const lastPage = document.getElementById("lastPage");
    const button = document.getElementById("makeQuiz");
    const progress = document.getElementById("progress");

    // Show only the notes that belong to the chosen course.
    function showCourseNotes() {
        let shown = 0;
        for (const row of document.querySelectorAll("#noteList [data-enrollment]")) {
            const matches = row.dataset.enrollment === course.value;
            row.hidden = !matches;
            if (!matches) row.querySelector("input").checked = false;
            shown += matches ? 1 : 0;
        }
        document.getElementById("noNotes").hidden = shown > 0;
    }
    course.addEventListener("change", showCourseNotes);
    showCourseNotes();

    bookInput.addEventListener("change", async () => {
        openBook?.destroy();
        openBook = null;
        bookPages.hidden = true;
        const file = bookInput.files[0];
        if (!file) return;
        button.disabled = true;
        progress.textContent = "Opening the book...";
        try {
            openBook = await loadBook(file);
            firstPage.max = lastPage.max = openBook.numPages;
            firstPage.value = 1;
            lastPage.value = Math.min(5, openBook.numPages);
            bookInfo.textContent = `This PDF has ${openBook.numPages} pages. Count from its first page, not the printed page numbers.`;
            bookPages.hidden = false;
        } catch (error) {
            bookInput.value = "";
            showMessage(error.name === "PasswordException" ? "This PDF is locked with a password. Choose an unlocked copy." : "This PDF could not be opened.", "danger");
        }
        progress.textContent = "";
        button.disabled = false;
    });

    form.addEventListener("submit", async (event) => {
        event.preventDefault();
        const from = Number(firstPage.value);
        const to = Number(lastPage.value);
        if (openBook && !(from >= 1 && from <= to && to <= openBook.numPages)) {
            showMessage(`Choose book pages between 1 and ${openBook.numPages}.`, "danger");
            return;
        }
        const notePages = [...form.querySelectorAll('[name="note_ids[]"]:checked')].reduce((total, box) => total + Number(box.dataset.pages), 0);
        const total = notePages + photos.files.length + (openBook ? to - from + 1 : 0);
        if (total === 0 || total > MAX_IMAGES) {
            showMessage(total ? `A quiz can use up to ${MAX_IMAGES} pages and photos in total. You chose ${total}.` : "Choose at least one note, photo or book page.", "danger");
            return;
        }

        button.disabled = true;
        try {
            const data = new FormData(form);
            for (const [index, photo] of [...photos.files].entries()) {
                progress.textContent = `Preparing photo ${index + 1} of ${photos.files.length}...`;
                data.append("photos[]", await shrinkPhoto(photo), `photo${index + 1}.jpg`);
            }
            if (openBook) {
                data.append("book_name", bookInput.files[0].name.replace(/\.pdf$/i, "").slice(0, 150));
                for (let page = from; page <= to; page++) {
                    progress.textContent = `Preparing book page ${page}...`;
                    data.append("book_pages[]", await drawBookPage(openBook, page), `page${page}.jpg`);
                    data.append("book_page_numbers[]", page);
                }
            }
            progress.textContent = "Writing your quiz. This can take a minute or two, so keep this page open.";
            const result = await postData("quiz_create.php", data);
            window.location.href = "quiz.php?id=" + result.quiz_id;
        } catch (error) {
            showMessage(error.message, "danger");
            progress.textContent = "";
            button.disabled = false;
        }
    });
}
