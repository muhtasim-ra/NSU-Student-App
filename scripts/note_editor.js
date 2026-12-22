// The handwriting page. A note is a list of pages, and a page is a list of items (strokes, shapes and text).
// Positions use a fixed 1000 x 1414 page (A4 shape), so a note looks the same on every screen.

const PAGE_WIDTH = 1000;
const PAGE_HEIGHT = 1414;
const MARGIN = 20;
const FONT = '"Figtree Variable", system-ui, sans-serif';
const PEN_WIDTHS = { thin: 2.5, medium: 4.5, thick: 8 };
const MARKER_WIDTHS = { thin: 16, medium: 26, thick: 40 };
const TEXT_SIZES = { thin: 22, medium: 30, thick: 44 };
const SHAPES = ["line", "arrow", "rect", "oval"];

const byId = (id) => document.getElementById(id);
const sheet = byId("sheet");
const pageCanvas = byId("pageCanvas"); // finished items
const liveCanvas = byId("liveCanvas"); // the item being drawn right now

const noteData = JSON.parse(byId("noteData").textContent);
let noteId = noteData.id;
let pages = noteData.pages.map((page) => newPage(page.paper, page.drawing));
if (!pages.length) pages.push(newPage("ruled", []));

let pageIndex = 0;
let zoom = 1;
let settings = { tool: "pen", color: "#15201b", size: "thin" };
let drawing = null; // the current pointer action
let textBox = null; // the open text box
let penSeen = false; // once a stylus is used, fingers move the page instead of drawing

function newPage(paper, items) {
    return { paper, items, undo: [], redo: [], version: 0, savedVersion: 0 };
}

const currentPage = () => pages[pageIndex];

/* ---------------------------------------------------------------- Painting */

function paintPaper(ctx, paper) {
    ctx.fillStyle = "#ffffff";
    ctx.fillRect(0, 0, PAGE_WIDTH, PAGE_HEIGHT);
    if (paper === "plain") return;
    ctx.strokeStyle = paper === "grid" ? "#e3ebe7" : "#d3e0da";
    ctx.lineWidth = 1;
    ctx.beginPath();
    const gap = 40;
    for (let y = paper === "grid" ? gap : gap * 2; y < PAGE_HEIGHT; y += gap) {
        ctx.moveTo(0, y);
        ctx.lineTo(PAGE_WIDTH, y);
    }
    if (paper === "grid") {
        for (let x = gap; x < PAGE_WIDTH; x += gap) {
            ctx.moveTo(x, 0);
            ctx.lineTo(x, PAGE_HEIGHT);
        }
    }
    ctx.stroke();
}

// Pen strokes get thicker with pressure. Points are stored as x, y, pressure, x, y, pressure...
function paintPen(ctx, item) {
    const p = item.points;
    const widthAt = (i) => item.width * (0.5 + p[i + 2] / 100);
    ctx.fillStyle = item.color;
    if (p.length <= 6) {
        ctx.beginPath();
        ctx.arc(p[0], p[1], widthAt(0) / 2, 0, Math.PI * 2);
        ctx.fill();
    }
    let fromX = p[0];
    let fromY = p[1];
    for (let i = 3; i < p.length; i += 3) {
        // Curves run between the middles of neighbouring points, which smooths out corners.
        const isLast = i + 3 >= p.length;
        const toX = isLast ? p[i] : (p[i] + p[i + 3]) / 2;
        const toY = isLast ? p[i + 1] : (p[i + 1] + p[i + 4]) / 2;
        ctx.lineWidth = widthAt(i);
        ctx.beginPath();
        ctx.moveTo(fromX, fromY);
        ctx.quadraticCurveTo(p[i], p[i + 1], toX, toY);
        ctx.stroke();
        fromX = toX;
        fromY = toY;
    }
}

function paintMarker(ctx, item) {
    const p = item.points;
    ctx.globalAlpha = 0.3;
    ctx.globalCompositeOperation = "multiply";
    ctx.lineWidth = item.width;
    ctx.beginPath();
    ctx.moveTo(p[0], p[1]);
    if (p.length <= 3) ctx.lineTo(p[0] + 0.1, p[1]);
    for (let i = 3; i < p.length; i += 3) ctx.lineTo(p[i], p[i + 1]);
    ctx.stroke();
}

function paintShape(ctx, item) {
    const [x1, y1, x2, y2] = item.box;
    ctx.lineWidth = item.width;
    ctx.beginPath();
    if (item.type === "rect") {
        ctx.rect(x1, y1, x2 - x1, y2 - y1);
    } else if (item.type === "oval") {
        ctx.ellipse((x1 + x2) / 2, (y1 + y2) / 2, Math.abs(x2 - x1) / 2, Math.abs(y2 - y1) / 2, 0, 0, Math.PI * 2);
    } else {
        ctx.moveTo(x1, y1);
        ctx.lineTo(x2, y2);
        if (item.type === "arrow") {
            const angle = Math.atan2(y2 - y1, x2 - x1);
            const head = 12 + item.width * 2;
            for (const turn of [-0.5, 0.5]) {
                ctx.moveTo(x2, y2);
                ctx.lineTo(x2 - head * Math.cos(angle + turn), y2 - head * Math.sin(angle + turn));
            }
        }
    }
    ctx.stroke();
}

// Splits text into lines that fit between its left edge and the right side of the page.
function textLines(ctx, item) {
    ctx.font = `${item.size}px ${FONT}`;
    const maxWidth = PAGE_WIDTH - MARGIN - item.x;
    const lines = [];
    for (const paragraph of item.text.split("\n")) {
        let line = "";
        for (const word of paragraph.split(/(?<=\s)/)) {
            if (line && ctx.measureText((line + word).trimEnd()).width > maxWidth) {
                lines.push(line);
                line = "";
            }
            line += word;
            while (ctx.measureText(line.trimEnd()).width > maxWidth && line.length > 1) {
                let length = line.length - 1;
                while (length > 1 && ctx.measureText(line.slice(0, length)).width > maxWidth) length--;
                lines.push(line.slice(0, length));
                line = line.slice(length);
            }
        }
        lines.push(line);
    }
    return lines;
}

function paintText(ctx, item) {
    ctx.fillStyle = item.color;
    ctx.textBaseline = "middle";
    textLines(ctx, item).forEach((line, i) => ctx.fillText(line, item.x, item.y + item.size * 1.3 * (i + 0.5)));
}

function paintItem(ctx, item) {
    ctx.save();
    ctx.lineCap = "round";
    ctx.lineJoin = "round";
    ctx.strokeStyle = item.color;
    if (item.type === "pen") paintPen(ctx, item);
    else if (item.type === "marker") paintMarker(ctx, item);
    else if (item.type === "text") paintText(ctx, item);
    else paintShape(ctx, item);
    ctx.restore();
}

function contextFor(canvas) {
    const ctx = canvas.getContext("2d");
    ctx.setTransform(canvas.width / PAGE_WIDTH, 0, 0, canvas.height / PAGE_HEIGHT, 0, 0);
    return ctx;
}

function repaint(items = currentPage().items) {
    const ctx = contextFor(pageCanvas);
    paintPaper(ctx, currentPage().paper);
    items.forEach((item) => paintItem(ctx, item));
}

function clearLive() {
    contextFor(liveCanvas).clearRect(0, 0, PAGE_WIDTH, PAGE_HEIGHT);
}

function resize() {
    const width = Math.round(Math.min(byId("sheetArea").clientWidth - 2, 900) * zoom);
    sheet.style.width = width + "px";
    sheet.style.height = Math.round((width * PAGE_HEIGHT) / PAGE_WIDTH) + "px";
    const pixels = Math.min(width * (window.devicePixelRatio || 1), 2400);
    for (const canvas of [pageCanvas, liveCanvas]) {
        canvas.width = Math.round(pixels);
        canvas.height = Math.round((pixels * PAGE_HEIGHT) / PAGE_WIDTH);
    }
    repaint();
}

/* ---------------------------------------------------------------- Changing a page */

// Every change replaces the list of items, so undo only needs to remember the earlier lists.
function changeItems(items) {
    const page = currentPage();
    page.undo.push(page.items);
    page.redo = [];
    page.items = items;
    markChanged();
}

function markChanged() {
    currentPage().version++;
    repaint();
    updateButtons();
    scheduleSave();
}

function stepHistory(from, to) {
    closeTextBox();
    const page = currentPage();
    if (!page[from].length) return;
    page[to].push(page.items);
    page.items = page[from].pop();
    markChanged();
}

function distanceToSegment(x, y, x1, y1, x2, y2) {
    const dx = x2 - x1;
    const dy = y2 - y1;
    const t = Math.max(0, Math.min(1, ((x - x1) * dx + (y - y1) * dy) / (dx * dx + dy * dy || 1)));
    return Math.hypot(x - x1 - t * dx, y - y1 - t * dy);
}

function textContains(item, x, y) {
    const ctx = contextFor(pageCanvas);
    const lines = textLines(ctx, item);
    const width = Math.max(...lines.map((line) => ctx.measureText(line).width));
    return x >= item.x - 8 && x <= item.x + width + 8 && y >= item.y && y <= item.y + lines.length * item.size * 1.3;
}

function itemTouches(item, x, y) {
    if (item.type === "text") return textContains(item, x, y);
    const reach = 10 + item.width / 2;
    let outline;
    if (item.points) {
        outline = [];
        for (let i = 0; i < item.points.length; i += 3) outline.push([item.points[i], item.points[i + 1]]);
    } else {
        const [x1, y1, x2, y2] = item.box;
        if (item.type === "rect") {
            outline = [[x1, y1], [x2, y1], [x2, y2], [x1, y2], [x1, y1]];
        } else if (item.type === "oval") {
            outline = Array.from({ length: 33 }, (_, i) => {
                const angle = (i / 32) * Math.PI * 2;
                return [(x1 + x2) / 2 + (Math.cos(angle) * (x2 - x1)) / 2, (y1 + y2) / 2 + (Math.sin(angle) * (y2 - y1)) / 2];
            });
        } else {
            outline = [[x1, y1], [x2, y2]];
        }
    }
    return outline.some(([px, py], i) => distanceToSegment(x, y, ...(outline[i - 1] || [px, py]), px, py) <= reach);
}

/* ---------------------------------------------------------------- Pen, finger and mouse */

function pointFrom(event) {
    const box = sheet.getBoundingClientRect();
    const scale = PAGE_WIDTH / box.width;
    const limit = (value, max) => Math.max(0, Math.min(max, Math.round(value * scale * 10) / 10));
    return {
        x: limit(event.clientX - box.left, PAGE_WIDTH),
        y: limit(event.clientY - box.top, PAGE_HEIGHT),
        // A mouse or finger has no real pressure, so it always draws at normal width.
        pressure: event.pointerType === "pen" ? Math.round(event.pressure * 100) : 50,
    };
}

function addPoint(item, point) {
    const p = item.points;
    if (p.length && Math.hypot(point.x - p[p.length - 3], point.y - p[p.length - 2]) < 2) return;
    p.push(point.x, point.y, point.pressure);
}

function eraseAt(point) {
    const kept = drawing.items.filter((item) => !itemTouches(item, point.x, point.y));
    if (kept.length === drawing.items.length) return;
    drawing.items = kept;
    repaint(kept);
}

sheet.addEventListener("pointerdown", (event) => {
    if (event.target === textBox?.element || event.button > 0) return;
    if (drawing) {
        // A stylus takes over from a resting palm. Any other extra pointer is ignored.
        if (event.pointerType !== "pen" || drawing.pointerType === "pen") return;
        cancelDrawing();
    }
    event.preventDefault();
    if (textBox) {
        closeTextBox();
        return;
    }
    if (event.pointerType === "pen") penSeen = true;

    const point = pointFrom(event);
    const isPan = settings.tool === "hand" || (penSeen && event.pointerType === "touch");
    const tool = isPan ? "hand" : event.pointerType === "pen" && event.buttons === 32 ? "eraser" : settings.tool;
    if (tool === "text") {
        openTextBox(point);
        return;
    }

    sheet.setPointerCapture(event.pointerId);
    drawing = { id: event.pointerId, pointerType: event.pointerType, tool, lastX: event.clientX, lastY: event.clientY };
    if (tool === "eraser") {
        drawing.items = currentPage().items;
        eraseAt(point);
    } else if (tool === "pen" || tool === "marker") {
        const widths = tool === "pen" ? PEN_WIDTHS : MARKER_WIDTHS;
        drawing.item = { type: tool, color: settings.color, width: widths[settings.size], points: [] };
        addPoint(drawing.item, point);
        paintLive();
    } else if (SHAPES.includes(tool)) {
        drawing.item = { type: tool, color: settings.color, width: PEN_WIDTHS[settings.size], box: [point.x, point.y, point.x, point.y] };
    }
});

sheet.addEventListener("pointermove", (event) => {
    if (!drawing || drawing.id !== event.pointerId) return;
    if (drawing.tool === "hand") {
        byId("sheetArea").scrollBy({ left: drawing.lastX - event.clientX, behavior: "instant" });
        window.scrollBy({ top: drawing.lastY - event.clientY, behavior: "instant" });
        drawing.lastX = event.clientX;
        drawing.lastY = event.clientY;
        return;
    }
    // Fast strokes send several points per event. Using all of them keeps handwriting smooth.
    const moves = event.getCoalescedEvents?.() || [];
    for (const point of (moves.length ? moves : [event]).map(pointFrom)) {
        if (drawing.tool === "eraser") eraseAt(point);
        else if (drawing.item.points) addPoint(drawing.item, point);
        else drawing.item.box = [drawing.item.box[0], drawing.item.box[1], point.x, point.y];
    }
    if (drawing.item) paintLive();
});

function paintLive() {
    clearLive();
    paintItem(contextFor(liveCanvas), drawing.item);
}

function cancelDrawing() {
    drawing = null;
    clearLive();
    repaint();
}

sheet.addEventListener("pointerup", (event) => {
    if (!drawing || drawing.id !== event.pointerId) return;
    const { tool, item, items } = drawing;
    drawing = null;
    clearLive();
    if (tool === "eraser") {
        if (items !== currentPage().items) changeItems(items);
    } else if (item && (item.points || Math.hypot(item.box[2] - item.box[0], item.box[3] - item.box[1]) > 4)) {
        changeItems([...currentPage().items, item]);
    }
});
sheet.addEventListener("pointercancel", (event) => {
    if (drawing?.id === event.pointerId) cancelDrawing();
});
sheet.addEventListener("contextmenu", (event) => event.preventDefault());

/* ---------------------------------------------------------------- Text tool */

// Opens a text box at a point. Pressing on existing text edits it.
function openTextBox(point) {
    const existing = currentPage().items.findLast((item) => item.type === "text" && textContains(item, point.x, point.y));
    const size = TEXT_SIZES[settings.size];
    const item = existing || {
        type: "text",
        color: settings.color,
        size,
        x: Math.min(point.x, PAGE_WIDTH - 120),
        y: Math.max(0, Math.min(point.y - size * 0.65, PAGE_HEIGHT - size * 1.5)),
        text: "",
    };
    if (existing) repaint(currentPage().items.filter((other) => other !== existing));

    const scale = sheet.clientWidth / PAGE_WIDTH;
    const element = document.createElement("textarea");
    element.setAttribute("aria-label", "Text on the page");
    element.value = item.text;
    element.style.cssText = `left:${item.x * scale}px; top:${item.y * scale}px; font-size:${item.size * scale}px; color:${item.color}`;
    // The box is only as big as its text, so the rest of the page stays free to press on.
    const fitText = () => {
        const ctx = contextFor(pageCanvas);
        ctx.font = `${item.size}px ${FONT}`;
        const longest = Math.max(...element.value.split("\n").map((line) => ctx.measureText(line).width));
        element.style.width = Math.min(longest + item.size, PAGE_WIDTH - MARGIN - item.x) * scale + "px";
        element.style.height = "0";
        element.style.height = element.scrollHeight + "px";
    };
    element.addEventListener("input", fitText);
    element.addEventListener("keydown", (event) => {
        if (event.key === "Escape") closeTextBox();
    });
    sheet.append(element);
    textBox = { element, item, existing };
    fitText();
    element.focus();
}

function closeTextBox() {
    if (!textBox) return;
    const { element, item, existing } = textBox;
    textBox = null;
    const text = element.value.trimEnd();
    element.remove();
    if (text === item.text) {
        repaint();
        return;
    }
    const others = currentPage().items.filter((other) => other !== existing);
    changeItems(text ? [...others, { ...item, text }] : others);
}

/* ---------------------------------------------------------------- Toolbar and pages */

function updateButtons() {
    for (const [name, value] of Object.entries(settings)) {
        document.querySelectorAll(`[data-${name}]`).forEach((button) => button.setAttribute("aria-pressed", button.dataset[name] === value));
    }
    const page = currentPage();
    byId("undo").disabled = !page.undo.length;
    byId("redo").disabled = !page.redo.length;
    byId("zoomOut").disabled = zoom <= 0.5;
    byId("zoomIn").disabled = zoom >= 2.5;
    byId("paper").value = page.paper;
    byId("pageLabel").textContent = `Page ${pageIndex + 1} of ${pages.length}`;
    byId("previousPage").disabled = pageIndex === 0;
    byId("nextPage").disabled = pageIndex === pages.length - 1;
    byId("deletePage").hidden = pages.length === 1;
    sheet.style.cursor = settings.tool === "hand" ? "grab" : settings.tool === "text" ? "text" : "crosshair";
}

for (const name of Object.keys(settings)) {
    document.querySelectorAll(`[data-${name}]`).forEach((button) => {
        button.addEventListener("click", () => {
            closeTextBox();
            settings = { ...settings, [name]: button.dataset[name] };
            updateButtons();
        });
    });
}

function showPage(index) {
    closeTextBox();
    pageIndex = index;
    repaint();
    updateButtons();
}

function setZoom(value) {
    closeTextBox();
    zoom = value;
    resize();
    updateButtons();
}

byId("undo").addEventListener("click", () => stepHistory("undo", "redo"));
byId("redo").addEventListener("click", () => stepHistory("redo", "undo"));
byId("zoomIn").addEventListener("click", () => setZoom(zoom + 0.25));
byId("zoomOut").addEventListener("click", () => setZoom(zoom - 0.25));
byId("previousPage").addEventListener("click", () => showPage(pageIndex - 1));
byId("nextPage").addEventListener("click", () => showPage(pageIndex + 1));
byId("paper").addEventListener("change", (event) => {
    closeTextBox();
    currentPage().paper = event.target.value;
    markChanged();
});
byId("addPage").addEventListener("click", () => {
    closeTextBox();
    pages.splice(pageIndex + 1, 0, newPage(currentPage().paper, []));
    renumberFrom(pageIndex + 1);
    showPage(pageIndex + 1);
    byId("sheetArea").scrollIntoView({ block: "start", behavior: "instant" });
    scheduleSave();
});
byId("confirmDeletePage").addEventListener("click", () => {
    closeTextBox();
    pages.splice(pageIndex, 1);
    pagesRemoved = true;
    renumberFrom(pageIndex);
    showPage(Math.min(pageIndex, pages.length - 1));
    scheduleSave();
});

// Pages after an added or deleted page get a new number, so they need saving again.
function renumberFrom(index) {
    pages.slice(index).forEach((page) => page.version++);
}

document.addEventListener("keydown", (event) => {
    if (!(event.ctrlKey || event.metaKey)) return;
    const key = event.key.toLowerCase();
    if (key === "s") {
        event.preventDefault();
        saveByHand();
    } else if ((key === "z" || key === "y") && !event.target.closest("input, textarea")) {
        event.preventDefault();
        if (key === "y" || event.shiftKey) stepHistory("redo", "undo");
        else stepHistory("undo", "redo");
    }
});

/* ---------------------------------------------------------------- Saving */

let pagesRemoved = false;
let detailsChanged = false;
let saveTimer = null;
let saving = null;

function hasUnsavedWork() {
    return detailsChanged || pagesRemoved || textBox !== null || pages.some((page) => page.version !== page.savedVersion);
}

function scheduleSave() {
    byId("saveState").textContent = "Not saved";
    clearTimeout(saveTimer);
    saveTimer = setTimeout(() => save().catch(() => {}), 2500);
}

function pageImage(page) {
    const canvas = document.createElement("canvas");
    canvas.width = PAGE_WIDTH;
    canvas.height = PAGE_HEIGHT;
    const ctx = canvas.getContext("2d");
    paintPaper(ctx, page.paper);
    page.items.forEach((item) => paintItem(ctx, item));
    return canvas.toDataURL("image/jpeg", 0.8).split(",")[1];
}

async function sendChanges() {
    const details = {
        note_id: noteId,
        title: byId("noteTitle").value.trim() || "Untitled note",
        enrollment_id: byId("noteCourse").value,
        lecture_date: byId("noteDate").value,
    };
    if (!noteId || detailsChanged) {
        detailsChanged = false;
        try {
            noteId = (await postData("save_note.php", details)).note_id;
        } catch (error) {
            detailsChanged = true;
            throw error;
        }
        history.replaceState(null, "", "note_editor.php?id=" + noteId);
        byId("deleteNoteForm").elements.id.value = noteId;
        byId("deleteNote").hidden = false;
    }
    // Work on a copy of the list, because pages can be added or removed while saving.
    for (const page of [...pages]) {
        const index = pages.indexOf(page);
        if (index === -1 || page.version === page.savedVersion) continue;
        const version = page.version;
        await postData("save_note_page.php", {
            note_id: noteId,
            page_number: index + 1,
            paper: page.paper,
            drawing: page.items,
            typed_text: page.items.filter((item) => item.type === "text").map((item) => item.text).join("\n"),
            image: pageImage(page),
        });
        page.savedVersion = version;
    }
    // Leftover pages are dropped last, once everything that moved up is safely stored.
    if (pagesRemoved) {
        pagesRemoved = false;
        try {
            await postData("save_note.php", { ...details, note_id: noteId, page_count: pages.length });
        } catch (error) {
            pagesRemoved = true;
            throw error;
        }
    }
}

// Runs one save at a time. Changes made during a save are picked up by the next one.
async function save() {
    clearTimeout(saveTimer);
    while (saving) await saving.catch(() => {});
    byId("saveState").textContent = "Saving...";
    saving = refreshToken().then(sendChanges);
    try {
        await saving;
        byId("saveState").textContent = "Saved";
    } catch (error) {
        byId("saveState").textContent = "Not saved";
        const lostConnection = error instanceof TypeError;
        showMessage((lostConnection ? "The app could not be reached." : error.message) + " Your work is still on this page. Keep it open and press Save to try again.", "danger");
        throw error;
    } finally {
        saving = null;
    }
    if (hasUnsavedWork()) scheduleSave();
}

async function saveByHand() {
    closeTextBox();
    if (!byId("noteDetails").reportValidity()) return;
    detailsChanged = true;
    try {
        await save();
        byId("messageArea").replaceChildren();
    } catch {
        // save() has already shown the error
    }
}

byId("noteDetails").addEventListener("submit", (event) => {
    event.preventDefault();
    saveByHand();
});
byId("noteDetails").addEventListener("input", () => {
    detailsChanged = true;
    if (byId("noteDetails").checkValidity()) scheduleSave();
});
byId("deleteNoteForm").addEventListener("submit", () => {
    clearTimeout(saveTimer);
    window.removeEventListener("beforeunload", warnBeforeLeaving);
});

function warnBeforeLeaving(event) {
    if (hasUnsavedWork()) event.preventDefault();
}
window.addEventListener("beforeunload", warnBeforeLeaving);

// Keeps the login alive during a long lecture, even with no writing for a while.
setInterval(() => refreshToken().catch(() => {}), 5 * 60 * 1000);

/* ---------------------------------------------------------------- Start */

new ResizeObserver(() => {
    if (!textBox) resize();
}).observe(byId("sheetArea"));
updateButtons();
document.fonts.load(`30px ${FONT}`).then(() => repaint());
