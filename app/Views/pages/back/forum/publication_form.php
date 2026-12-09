<?php require_once __DIR__ . '/../../front/forum/_icons.php'; ?>
<link rel="stylesheet" href="<?= asset('css/forum.css') ?>">
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / <a href="<?= url('admin_publications') ?>">Publications</a> / <?= $publication ? 'Modifier' : 'Ajouter' ?></div>
        <h1><?= $publication ? 'Modifier la publication' : 'Ajouter une publication' ?></h1>
        <p><?= $publication
            ? 'Auteur : ' . e($publication->getAuthorName()) . ' (@' . e($publication->getAuthorUsername()) . ') · publiée le ' . e(format_date($publication->getCreatedAt(), true))
            : 'Publiée en votre nom. Un modérateur peut publier dans un thème fermé (annonces officielles).' ?></p>
    </div>
</div>
<div class="p forum-admin-form">
    <form id="form-admin-publication" method="POST" autocomplete="off" enctype="multipart/form-data"
          action="<?= $publication ? url('admin_publication_edit', ['id' => $publication->getId()]) : url('admin_publication_create') ?>"
          data-banned="<?= e(json_encode(array_values($bannedWords))) ?>">
        <?= csrf_field() ?>
        <div class="field">
            <label for="forum_id">Thème</label>
            <select class="select <?= invalid($errors, 'forum_id') ?>" id="forum_id" name="forum_id">
                <option value="">Choisir un thème</option>
                <?php foreach ($forums as $forum): ?>
                    <option value="<?= $forum->getId() ?>" <?= (string) ($old['forum_id'] ?? '') === (string) $forum->getId() ? 'selected' : '' ?>>
                        <?= e($forum->getName()) ?><?= $forum->isOpen() ? '' : ' (fermé)' ?>
                    </option>
                <?php endforeach; ?>
                <option value="other" <?= (string) ($old['forum_id'] ?? '') === 'other' ? 'selected' : '' ?>>Autre… (écrire un thème)</option>
            </select>
            <?= field_error($errors, 'forum_id') ?>
        </div>
        <div class="field fb-new-forum" id="new-forum-field">
            <label for="new_forum">Nom du thème <span class="muted">(si vous choisissez « Autre… »)</span></label>
            <input class="input <?= invalid($errors, 'new_forum') ?>" type="text" id="new_forum" name="new_forum" value="<?= old($old, 'new_forum') ?>" placeholder="Ex : Parkings à Sousse">
            <?= field_error($errors, 'new_forum') ?>
        </div>
        <div class="field">
            <label for="title">Titre</label>
            <input class="input <?= invalid($errors, 'title') ?>" type="text" id="title" name="title" value="<?= old($old, 'title') ?>">
            <small class="hint" data-counter="title" data-max="<?= PublicationController::TITLE_MAX ?>"></small>
            <?= field_error($errors, 'title') ?>
        </div>
        <div class="field">
            <label for="content">Message</label>
            <textarea class="input <?= invalid($errors, 'content') ?>" id="content" name="content" rows="9"><?= old($old, 'content') ?></textarea>
            <small class="hint" data-counter="content" data-max="<?= PublicationController::CONTENT_MAX ?>"></small>
            <?= field_error($errors, 'content') ?>
        </div>
        <div class="field">
            <label for="status">Statut</label>
            <select class="select <?= invalid($errors, 'status') ?>" id="status" name="status">
                <?php foreach (PublicationController::STATUSES as $value => $label): ?>
                    <option value="<?= $value ?>" <?= ($old['status'] ?? 'published') === $value ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
            <?= field_error($errors, 'status') ?>
        </div>
        <div class="field">
            <span class="field-label">Image <span class="muted">(facultative : JPG, PNG, WEBP ou GIF, 2 Mo maximum)</span></span>
            <?php if ($publication && $publication->getImage()): ?>
                <div class="fb-current-image">
                    <img src="<?= e($publication->getImage()) ?>" alt="Image actuelle">
                    <label class="check"><input type="checkbox" name="remove_image" value="1"> Retirer l’image</label>
                </div>
            <?php endif; ?>
            <div class="fb-file">
                <label class="fb-file-btn" for="image" title="Ajouter une photo"><?= forum_icon('image', 22) ?><span>Ajouter une photo</span></label>
                <input class="sr-only" type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
                <span class="fb-file-name" id="image-name">Aucune image choisie</span>
            </div>
            <div class="fb-image-preview" id="image-preview" hidden>
                <img alt="Aperçu de l’image">
                <button type="button" class="fb-image-remove" id="image-remove" aria-label="Retirer l’image">×</button>
            </div>
            <?= field_error($errors, 'image') ?>
        </div>
        <div class="forum-form-actions">
            <a class="btn" href="<?= url('admin_publications') ?>"><?= icon('x') ?> Annuler</a>
            <button class="btn btn-primary" type="submit"><?= icon($publication ? 'check' : 'plus') ?> <?= $publication ? 'Enregistrer' : 'Ajouter' ?></button>
        </div>
    </form>
</div>
