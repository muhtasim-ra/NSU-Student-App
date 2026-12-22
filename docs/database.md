# Database design

The database is the main part of this project. `database/schema.sql` creates everything described here. It has been tested on MySQL 8.4 and on MariaDB 10.4.

## Tables

```mermaid
erDiagram
    departments ||--o{ users : "has"
    departments ||--o{ faculty : "has"
    users ||--o{ enrollments : "takes"
    courses ||--o{ enrollments : "is taken in"
    semesters ||--o{ enrollments : "is when"
    faculty ||--o{ enrollments : "teaches"
    grade_scale |o--o{ enrollments : "official grade"
    enrollments ||--o{ grade_components : "is graded by"
    grade_components ||--o{ marks : "has"
    grade_components ||--o{ mark_history : "records changes"
    enrollments ||--o{ notes : "has"
    notes ||--o{ note_pages : "has"
    users ||--o{ books : "sells"
    books ||--o{ orders : "is ordered in"
    users ||--o{ orders : "buys"
    users ||--o{ reviews : "writes"
    faculty ||--o{ reviews : "receives"
    courses ||--o{ reviews : "is about"
```

`enrollments` is the centre: one student taking one course in one semester. Notes, marks and grades all connect through it.

## Normalisation

| Before | Problem | Now |
|---|---|---|
| Every student had their own `courses` row with the course name, credits, and the instructor's name and email | The same facts were stored once per student and could disagree | `courses` and `faculty` hold each fact once. `enrollments` links them to students. |
| `grades` stored averages, the total, the letter and the grade point | Everything after the marks can be calculated, so it could go out of date | `marks` stores only raw results. Views calculate the rest. |
| Mark weights were fixed in the PHP code | Every course had to be graded the same way | `grade_components` stores the weights of each course |
| The grading scale was in the PHP code | SQL could not use it | `grade_scale` is a table |
| Reviews named the course as free text | "CSE311" and "cse 311" were different courses | `reviews.course_id` points to `courses` |
| Departments were free text on each user | Spelling could differ | `departments` is a table |

`note_pages.typed_text` repeats words that are also inside the drawing data. This is deliberate, because SQL cannot search the drawing data easily.

## Rules the database enforces

- A student cannot take the same course twice in one semester (`UNIQUE`).
- A score cannot be negative or higher than its full marks (`CHECK`).
- A student can review a faculty member once per course (`UNIQUE`).
- Removing a course from a student also removes its marks and notes (`ON DELETE CASCADE`).

One rule is checked in PHP instead: the weights of a course must add up to 100. A `CHECK` can only look at one row.

## Views

| View | What it gives |
|---|---|
| `component_scores` | Points earned in each part of a course |
| `enrollment_scores` | Percentage so far, and how much of the course has marks |
| `enrollment_grades` | Letter grade and points, and whether the grade is final |
| `final_grades` | Final grades only, with each student's attempts at a course ranked |
| `student_cgpa` | CGPA and credits |
| `faculty_ratings` | Average rating and number of reviews |

If a student retakes a course, only the better grade counts. This follows [NSU's rule](https://northsouth.ac.bd/controller-office). `final_grades` does it with the window function `ROW_NUMBER()`. An F counts as 0 until the course is passed.

`grades.php` uses `SUM() OVER (ORDER BY ...)` to show how the CGPA changes from semester to semester.

## Transactions

If two students press **Order** at the same moment, only one should get the book. `books_process.php` does this:

1. Start a transaction.
2. Read the book with `SELECT ... FOR UPDATE`, which locks its row. A second student has to wait at this line.
3. If the book is still available, add the order and mark the book as reserved.
4. Commit. The second student now continues, sees that the book is reserved, and is told so.

Adding a course also uses a transaction, because it can change five tables.

## Triggers

`marks_after_update` and `marks_after_delete` copy the old result into `mark_history`. This happens in the database, so a change is recorded even if it was made in phpMyAdmin.

## Index

The book page lists the newest available books. The index on `books (status, created_at)` finds them already in order. With 20,000 extra books on MySQL 8.4:

| | Rows read | Extra sorting | Time |
|---|---|---|---|
| Without the index | 20,003 | Yes | 8.3 ms |
| With the index | 100 | No | 0.3 ms |

Run `database/index_demo.sql` to see both plans. It undoes its test data at the end.
