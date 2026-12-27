<?php /* includes/scripts.php — scripts communs du Front Office + scripts propres à la page ($extraScripts) */ ?>
<!-- ========== Fichiers JavaScript ========== -->
<script src="<?= asset('js/validation.js') ?>"></script>
<script src="<?= asset('js/forms.js') ?>"></script>
<script src="<?= asset('js/app.js') ?>"></script>
<?php foreach ($extraScripts ?? [] as $script): ?>
<script src="<?= asset($script) ?>"></script>
<?php endforeach; ?>
<?php $moderationModule = 'evenements/public/'; require dirname(__DIR__, 3) . '/evenements/views/moderation.php'; ?>
<?php if (!str_contains($content ?? '', 'id="forum-bot"')): // le forum a déjà son assistant ?>
<?php $chatbotModule = 'evenements/public/'; require dirname(__DIR__, 3) . '/evenements/views/chatbot.php'; ?>
<?php endif; ?>
