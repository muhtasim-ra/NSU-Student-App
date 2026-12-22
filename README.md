# NSU Student App

A student portal with courses, handwritten lecture notes, marks and CGPA, a second-hand book exchange and faculty reviews. It uses PHP and MySQL.

This project was built during the DBMS course at North South University.

## Features

- **Courses:** grouped by semester, with a shared list of courses and faculty.
- **Notes:** write by hand or draw with a pen, finger or mouse. There is a highlighter, eraser, shapes, typed text, several pages per note and automatic saving. Notes are sorted by lecture date.
- **Quizzes:** an AI writes practice questions from your notes, photos of handwriting and pages of a PDF book. You add your own API key.
- **Grades:** enter marks with each course's own weights and see your grade so far, semester GPA and CGPA.
- **Books:** list a book, order one, and confirm or cancel the sale.
- **Faculty reviews:** average ratings and anonymous reviews.

## Try it online

You can run the app as a private website, with nothing to install.

1. Open [this link](https://codespaces.new/muhtasim-ra/NSU-Student-App/tree/feature/try-online?quickstart=1), sign in to GitHub and choose **Create codespace**. The first start takes a few minutes.
2. When the app is ready, it opens in a new tab. If it does not, choose the **Ports** tab at the bottom, then the globe icon beside port 8080. If the page shows an error, run `bash .devcontainer/start.sh` in the **Terminal** tab.
3. Log in as `student1@example.com` with the password `password123`.

Only you can open the website, and only while the codespace is running. It uses the free GitHub Codespaces hours that come with your account. When you finish, stop it at <https://github.com/codespaces>. Your data stays until you delete the codespace.

To turn on AI quizzes there, edit `config.php` in the codespace as described below.

## Run it with XAMPP

You need PHP 8.1 or newer, which comes with current versions of XAMPP.

1. Put this folder inside `xampp/htdocs`.
2. Start **Apache** and **MySQL** in the XAMPP control panel.
3. Open <http://localhost/phpmyadmin>, choose **Import**, and import `database/schema.sql` and then `database/quiz_schema.sql`.
4. To try it with example data, import `database/sample_data.sql` as well.
5. Open `http://localhost/` followed by the folder name.

With the example data you can log in as `student1@example.com`, `student2@example.com` or `student3@example.com`. The password for all of them is `password123`. Do not use the example data on a public website.

If your MySQL has a password, copy `config.example.php` to `config.php` and change the values there. `config.php` is never uploaded to GitHub.

If you already have a `studentapp` database from an earlier version, export a copy, then remove it before importing. Its tables do not match this version.

The page design loads Bootstrap, its icons and a font from the internet, so you need to be online.

## Turn on AI quizzes

The app does not include an AI. Everything else works without one.

1. Create an API key with [Claude](https://platform.claude.com/), [OpenAI](https://platform.openai.com/) or [Gemini](https://aistudio.google.com/).
2. Copy `config.example.php` to `config.php` if you have not already.
3. In the `ai` section, set `provider` to `anthropic`, `openai` or `gemini`, and paste your key into `api_key`.

One key serves every student, and you pay for what they use. `daily_limit` sets how many quizzes each student can ask for in 24 hours. Set `model` to use a different model from that service; it must be able to read images. The default Claude model needs an account that allows 30-day data retention.

To use a model on your own computer, such as one in Ollama, set `provider` to `compatible`, and fill in `base_url` and `model`.

The chosen notes, photos and book pages are sent to that service. The app keeps the finished quiz but not the uploaded photos or book. If a quiz fails, the reason is in the PHP error log.

## The database

[docs/database.md](docs/database.md) explains the design: the ER diagram, normalisation, views, transactions, triggers and an index comparison.

## How the code is organised

| Path | What it holds |
|---|---|
| `.devcontainer/` | The setup for trying it online |
| `database/` | The tables, the example data and the index comparison |
| `docs/` | How the database is designed |
| `includes/` | Login checks, form protection, shared functions and the page layout |
| `includes/ai/` | The connection to the AI service, and the instructions for writing quizzes |
| `scripts/` | JavaScript. `note_editor.js` is the handwriting page. `vendor/pdfjs` is Mozilla's PDF reader. |
| `styles/style.css` | The theme used by every page |
| `*_process.php`, `save_note.php`, `save_note_page.php` | Saving data |
| Other `.php` files | One page each |
