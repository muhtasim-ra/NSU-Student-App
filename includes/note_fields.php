<?php // Fields shared by the "Add note" and "Edit note" popups. $id_prefix keeps their ids different. ?>
<div class="mb-3">
    <label for="<?= $id_prefix ?>Title" class="form-label">Title</label>
    <input type="text" id="<?= $id_prefix ?>Title" name="title" class="form-control" maxlength="200" required>
</div>
<div class="row">
    <div class="col-md-7 mb-3">
        <label for="<?= $id_prefix ?>Course" class="form-label">Course</label>
        <select id="<?= $id_prefix ?>Course" name="course_id" class="form-select" required>
            <?php foreach ($courses as $course): ?>
            <option value="<?= (int) $course["id"] ?>" <?= (int) $course["id"] === $course_id ? "selected" : "" ?>><?= e($course["course_code"] . " - " . $course["course_name"]) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-5 mb-3">
        <label for="<?= $id_prefix ?>Type" class="form-label">Category</label>
        <select id="<?= $id_prefix ?>Type" name="note_type" class="form-select" required>
            <?php foreach ($note_types as $value => $label): ?>
            <option value="<?= $value ?>"><?= $label ?></option>
            <?php endforeach; ?>
        </select>
    </div>
</div>
<div>
    <label for="<?= $id_prefix ?>Content" class="form-label">Note</label>
    <textarea id="<?= $id_prefix ?>Content" name="content" class="form-control" rows="10" maxlength="15000" required></textarea>
</div>
