<?php // Fields shared by the "Add course" and "Edit course" popups. $id_prefix keeps their ids different. ?>
<div class="row">
    <div class="col-sm-7 mb-3">
        <label for="<?= $id_prefix ?>Code" class="form-label">Course code</label>
        <input type="text" id="<?= $id_prefix ?>Code" name="course_code" class="form-control" list="courseCodes" maxlength="20" autocomplete="off" placeholder="CSE311" required>
    </div>
    <div class="col-sm-5 mb-3">
        <label for="<?= $id_prefix ?>Credits" class="form-label">Credits</label>
        <input type="number" id="<?= $id_prefix ?>Credits" name="credit_hours" class="form-control" min="1" max="6" required>
    </div>
</div>
<div class="mb-3">
    <label for="<?= $id_prefix ?>Name" class="form-label">Course name</label>
    <input type="text" id="<?= $id_prefix ?>Name" name="course_name" class="form-control" maxlength="150" required>
    <div class="form-text">The name and credits are shared by everyone taking this course.</div>
</div>
<div class="row">
    <div class="col-sm-7 mb-3">
        <label for="<?= $id_prefix ?>Term" class="form-label">Semester</label>
        <select id="<?= $id_prefix ?>Term" name="term" class="form-select" required>
            <?php foreach (["Spring", "Summer", "Fall"] as $term): ?>
            <option <?= $term === $semester["term"] ? "selected" : "" ?>><?= $term ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-sm-5 mb-3">
        <label for="<?= $id_prefix ?>Year" class="form-label">Year</label>
        <input type="number" id="<?= $id_prefix ?>Year" name="year" class="form-control" min="2000" max="2100" value="<?= $semester["year"] ?>" required>
    </div>
</div>
<div class="mb-3">
    <label for="<?= $id_prefix ?>Faculty" class="form-label">Faculty member</label>
    <input type="text" id="<?= $id_prefix ?>Faculty" name="faculty_name" class="form-control" list="facultyNames" maxlength="100" autocomplete="off" required>
</div>
<div>
    <label for="<?= $id_prefix ?>Email" class="form-label">Faculty email (optional)</label>
    <input type="email" id="<?= $id_prefix ?>Email" name="faculty_email" class="form-control" maxlength="150">
</div>
