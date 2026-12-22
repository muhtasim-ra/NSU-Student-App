# NSU Student App

A student portal with courses, handwritten lecture notes, marks and CGPA, a second-hand book exchange and faculty reviews. It uses PHP and MySQL.

This project was built during the DBMS course at North South University.

## Features

- **Courses:** grouped by semester, with a shared list of courses and faculty.
- **Notes:** write by hand or draw with a pen, finger or mouse. There is a highlighter, eraser, shapes, typed text, several pages per note and automatic saving. Notes are sorted by lecture date.
- **Grades:** enter marks with each course's own weights and see your grade so far, semester GPA and CGPA.
- **Books:** list a book, order one, and confirm or cancel the sale.
- **Faculty reviews:** average ratings and anonymous reviews.

## Run it with XAMPP

You need PHP 8.1 or newer, which comes with current versions of XAMPP.

1. Put this folder inside `xampp/htdocs`.
2. Start **Apache** and **MySQL** in the XAMPP control panel.
3. Open <http://localhost/phpmyadmin>, choose **Import**, and import `database/schema.sql`.
4. To try it with example data, import `database/sample_data.sql` as well.
5. Open `http://localhost/` followed by the folder name.

With the example data you can log in as `student1@example.com`, `student2@example.com` or `student3@example.com`. The password for all of them is `password123`. Do not use the example data on a public website.

If your MySQL has a password, copy `config.example.php` to `config.php` and change the values there. `config.php` is never uploaded to GitHub.

If you already have a `studentapp` database from an earlier version, export a copy, then remove it before importing. Its tables do not match this version.

The page design loads Bootstrap, its icons and a font from the internet, so you need to be online.

## The database

[docs/database.md](docs/database.md) explains the design: the ER diagram, normalisation, views, transactions, triggers and an index comparison.

## How the code is organised

| Path | What it holds |
|---|---|
| `database/` | The tables, the example data and the index comparison |
| `docs/` | How the database is designed |
| `includes/` | Login checks, form protection, shared functions and the page layout |
| `scripts/` | JavaScript. `note_editor.js` is the handwriting page. |
| `styles/style.css` | The theme used by every page |
| `*_process.php`, `save_note.php`, `save_note_page.php` | Saving data |
| Other `.php` files | One page each |
