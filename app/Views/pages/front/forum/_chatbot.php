<?php require_once __DIR__ . '/_icons.php'; ?>
<div class="fb-bot" id="forum-bot">
    <button type="button" class="fb-bot-toggle" id="bot-toggle" aria-expanded="false" aria-controls="bot-panel"><?= forum_icon('bot', 22) ?><span>Assistant</span></button>
    <section class="fb-bot-panel" id="bot-panel" hidden aria-label="Assistant du forum">
        <header>
            <span class="fb-bot-avatar"><?= forum_icon('bot', 18) ?></span>
            <div><strong>Assistant ParkShare</strong><small>Questions sur le forum et le stationnement</small></div>
            <button type="button" id="bot-close" aria-label="Fermer l’assistant"><?= forum_icon('x', 16) ?></button>
        </header>
        <div class="fb-bot-messages" id="bot-messages" aria-live="polite">
            <div class="fb-bot-msg is-bot">Bonjour ! Posez-moi une question : comment publier, ajouter une image, les règles du forum, les tarifs à Ennasr…</div>
        </div>
        <div class="fb-bot-suggestions">
            <button type="button" data-ask="Comment publier ?">Comment publier ?</button>
            <button type="button" data-ask="Quelles sont les règles ?">Les règles</button>
            <button type="button" data-ask="Stationnement match Radès">Match à Radès</button>
            <button type="button" class="fb-bot-other" id="bot-other">Autre…</button>
        </div>
        <form id="bot-form" method="POST" action="<?= url('forum_chatbot') ?>" autocomplete="off">
            <?= csrf_field() ?>
            <label class="sr-only" for="bot-message">Votre question</label>
            <input class="input" id="bot-message" name="message" type="text" placeholder="Écrivez votre question…">
            <button type="submit" aria-label="Envoyer"><?= forum_icon('send', 16) ?></button>
        </form>
        <small class="field-error" id="bot-error"></small>
    </section>
</div>
