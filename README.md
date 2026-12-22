# NSU Student App

A student portal for courses, notes, grades, CGPA, second-hand books and faculty reviews. It uses PHP and MySQL.

It began as a first-year group project by three students for the DBMS course at North South University.

## Run it with XAMPP

1. Put this folder inside `xampp/htdocs`.
2. Start **Apache** and **MySQL** in the XAMPP control panel.
3. Open <http://localhost/phpmyadmin>, choose **Import**, and import `database/schema.sql`.
4. To try it with example data, import `database/sample_data.sql` as well.
5. Open `http://localhost/` followed by the folder name.

With the example data you can log in as `student1@example.com` or `student2@example.com`. The password for both is `password123`. Do not use the example data on a public website.

If your MySQL has a password, copy `config.example.php` to `config.php` and change the values there. `config.php` is never uploaded to GitHub.

If you already have an older `studentapp` database, export a copy and then rename or remove it before importing. Its tables will not match this version.

## How it is organised

| Path | What it holds |
|---|---|
| `database/` | The tables and the example data |
| `includes/` | Login checks, form protection, the shared page layout and the grading scale |
| `scripts/` | JavaScript for each page |
| `styles/style.css` | The theme used by every page |
| `*_process.php`, `save_grade.php`, `add_book.php`, `place_order.php`, `submit_review.php` | Saving data |
| `get_books.php`, `get_reviews.php` | Loading data |
| Other `.php` files | One page each |

There is no page for adding faculty members yet. Add them to the `faculty` table in phpMyAdmin.
