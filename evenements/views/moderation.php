<?php
// Étoiles sur les gros mots, sur toutes les pages. Le site principal passe $moderationModule = 'evenements/public/'.
$moderationModule ??= '';
$moderationVersion = max(filemtime(dirname(__DIR__) . '/config/mots-interdits.json'), filemtime(dirname(__DIR__) . '/controllers/Moderation.php'));
?>
<script src="<?= $moderationModule ?>moderation.js?v=<?= filemtime(dirname(__DIR__) . '/public/moderation.js') ?>" data-motif="<?= $moderationModule ?>moderation.php?v=<?= $moderationVersion ?>" defer></script>
