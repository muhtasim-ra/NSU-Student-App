<?php // Fields shared by the "Add course" and "Edit course" popups. $id_prefix keeps their ids different. ?>
<div class="mb-3">
    <label for="<?= $id_prefix ?>Code" class="form-label">Course code</label>
    <input type="text" id="<?= $id_prefix ?>Code" name="course_code" class="form-control" maxlength="20" required>
</div>
<div class="mb-3">
    <label for="<?= $id_prefix ?>Name" class="form-label">Course name</label>
    <input type="text" id="<?= $id_prefix ?>Name" name="course_name" class="form-control" maxlength="150" required>
</div>
<div class="mb-3">
    <label for="<?= $id_prefix ?>Credits" class="form-label">Credit hours</label>
    <input type="number" id="<?= $id_prefix ?>Credits" name="credit_hours" class="form-control" min="1" max="6" required>
</div>
<div class="mb-3">
    <label for="<?= $id_prefix ?>Instructor" class="form-label">Instructor name</label>
    <input type="text" id="<?= $id_prefix ?>Instructor" name="instructor_name" class="form-control" maxlength="100" required>
</div>
<div>
    <label for="<?= $id_prefix ?>Email" class="form-label">Instructor email</label>
    <input type="email" id="<?= $id_prefix ?>Email" name="instructor_email" class="form-control" maxlength="150" required>
</div>
