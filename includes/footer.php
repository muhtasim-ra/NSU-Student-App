</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script src="scripts/app.js"></script>
<?php if (isset($page_script)): ?>
<script src="scripts/<?= e($page_script) ?>"></script>
<?php endif; ?>
</body>
</html>
