<?php

require_once __DIR__ . '/_icons.php';
$user = current_user();
$selected = $forum && $forum->isOpen() ? $forum->getId() : 0;
?>
<?php $compose = $compose ?? ''; ?>
<form class="fb-card fb-composer<?= $compose !== '' ? ' is-expanded' : '' ?>" id="form-publication" method="POST" action="<?= url('publication_create') ?>"
      enctype="multipart/form-data" data-banned="<?= e(json_encode(array_values($bannedWords))) ?>" autocomplete="off">
    <?= csrf_field() ?>
    <input type="hidden" name="from" value="<?= $forum ? 'topic' : 'feed' ?>">
    <div class="fb-composer-top">
        <span class="avatar soft fb-avatar"><?= e(initials((string) ($user['prenom'] ?? ''), (string) ($user['nom'] ?? ''))) ?></span>
        <div class="field fb-grow">
            <label class="sr-only" for="title">Titre</label>
            <input class="input fb-composer-title" type="text" id="title" name="title" value="<?= e($compose) ?>" placeholder="Quoi de neuf, <?= e((string) ($user['prenom'] ?? '')) ?> ? Donnez un titre à votre publication">
            <small class="field-error" data-for="title"></small>
        </div>
    </div>
    <div class="fb-composer-more">
        <div class="field">
            <label class="sr-only" for="content">Message</label>
            <textarea class="input" id="content" name="content" rows="3" placeholder="Partagez une astuce, une question, une expérience de stationnement…"></textarea>
            <small class="hint" data-counter="content" data-max="<?= PublicationController::CONTENT_MAX ?>"></small>
            <small class="field-error" data-for="content"></small>
            <small class="forum-warning" id="contact-warning" hidden><?= icon('alert', 14) ?> Votre message semble contenir un numéro, un email ou un lien : il sera vérifié par un modérateur avant d’être visible.</small>
        </div>
        <div class="fb-image-preview" id="image-preview" hidden>
            <img alt="Aperçu de l’image">
            <button type="button" class="fb-image-remove" id="image-remove" aria-label="Retirer l’image"><?= forum_icon('x', 14) ?></button>
        </div>
        <small class="field-error" data-for="image"></small>
    </div>
    <div class="fb-composer-bar">
        <label class="fb-tool" for="image" title="Ajouter une photo"><?= forum_icon('image', 22) ?> Photo</label>
        <input class="sr-only" type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
        <div class="field fb-topic">
            <label class="sr-only" for="forum_id">Thème</label>
            <select class="select" id="forum_id" name="forum_id">
                <option value="">Choisir un thème</option>
                <?php foreach ($openForums as $f): ?>
                    <option value="<?= $f->getId() ?>" <?= $selected === $f->getId() ? 'selected' : '' ?>><?= e($f->getName()) ?></option>
                <?php endforeach; ?>
                <option value="other">Autre… (écrire un thème)</option>
            </select>
            <small class="field-error" data-for="forum_id"></small>
        </div>
        <div class="field fb-new-forum" id="new-forum-field">
            <label class="sr-only" for="new_forum">Nom du thème</label>
            <input class="input" type="text" id="new_forum" name="new_forum" placeholder="Si « Autre… » : nom du nouveau thème (ex : Parkings à Sousse)">
            <small class="field-error" data-for="new_forum"></small>
        </div>
        <button class="btn btn-primary" type="submit"><?= forum_icon('send', 16) ?> Publier</button>
    </div>
</form>
