<?php /* partials/scripts.php — scripts communs du Back Office + scripts propres à la page */ ?>
<!-- ========== Fichiers JavaScript ========== -->
<script src="<?= asset('js/validation.js') ?>"></script>
<script src="<?= asset('js/forms.js') ?>"></script>
<script src="<?= asset('js/app.js') ?>"></script>
<script src="<?= asset('js/live-search.js') ?>"></script>
<?php foreach ($extraScripts ?? [] as $script): ?>
<script src="<?= asset($script) ?>"></script>
<?php endforeach; ?>
</body>
</html>
