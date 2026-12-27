<?php /* partials/scripts.php — scripts communs du Back Office + scripts propres à la page */ ?>
<!-- ========== Fichiers JavaScript ========== -->
<script src="<?= asset('js/validation.js') ?>"></script>
<script src="<?= asset('js/forms.js') ?>"></script>
<script src="<?= asset('js/app.js') ?>"></script>
<?php foreach ($extraScripts ?? [] as $script): ?>
<script src="<?= asset($script) ?>"></script>
<?php endforeach; ?>
<?php $moderationModule = 'evenements/public/'; require dirname(__DIR__, 3) . '/evenements/views/moderation.php'; ?>
<?php $chatbotModule = 'evenements/public/'; require dirname(__DIR__, 3) . '/evenements/views/chatbot.php'; ?>
</body>
</html>
