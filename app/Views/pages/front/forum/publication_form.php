<?php
require_once __DIR__ . '/_icons.php';






$action = $publication ? url('publication_edit', ['id' => $publication->getId()]) : url('publication_create');
?>
<link rel="stylesheet" href="<?= asset('css/forum.css') ?>">
<div class="wrap page forum-page">
    <nav class="forum-breadcrumb" aria-label="Fil d’Ariane"><a href="<?= url('forum') ?>">Forum</a><span>/</span><span><?= $publication ? 'Modifier une publication' : 'Nouvelle publication' ?></span></nav>
    <header class="page-head">
        <div>
            <h1><?= $publication ? 'Modifier la publication' : 'Partager avec la communauté' ?></h1>
            <p><?= $publication
                ? 'Vous pouvez modifier votre publication pendant ' . PublicationController::EDIT_WINDOW_HOURS . ' heures après sa création.'
                : 'Choisissez un thème et rédigez votre message. Les réservations et paiements passent toujours par ParkShare : ne partagez pas vos coordonnées.' ?></p>
        </div>
    </header>

    <?php if (!$forums): ?>
        <div class="forum-empty"><p>Aucun thème n’est ouvert pour le moment.</p><a class="btn" href="<?= url('forum') ?>">Retour au forum</a></div>
    <?php else: ?>
        <form class="forum-form" id="form-publication" method="POST" action="<?= $action ?>" enctype="multipart/form-data"
              data-banned="<?= e(json_encode(array_values($bannedWords))) ?>" autocomplete="off">
            <?= csrf_field() ?>
            <?php if (!empty($errors['global'])): ?>
                <div class="forum-notice is-error"><?= icon('alert') ?> <?= e($errors['global']) ?></div>
            <?php endif; ?>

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
                <input class="input <?= invalid($errors, 'title') ?>" id="title" name="title" type="text" value="<?= old($old, 'title') ?>"
                       placeholder="Ex : Se garer près du stade de Radès un soir de match">
                <small class="hint" data-counter="title" data-max="<?= PublicationController::TITLE_MAX ?>"></small>
                <?= field_error($errors, 'title') ?>
            </div>
            <div class="field">
                <label for="content">Votre message</label>
                <textarea class="input <?= invalid($errors, 'content') ?>" id="content" name="content" rows="10"><?= old($old, 'content') ?></textarea>
                <small class="hint" data-counter="content" data-max="<?= PublicationController::CONTENT_MAX ?>">
                    Entre <?= PublicationController::CONTENT_MIN ?> et <?= PublicationController::CONTENT_MAX ?> caractères.
                </small>
                <?= field_error($errors, 'content') ?>
                <small class="forum-warning" id="contact-warning" hidden>
                    <?= icon('alert', 14) ?> Votre message semble contenir un numéro, un email ou un lien : il sera vérifié par un modérateur avant d’être visible.
                </small>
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
                <a class="btn" href="<?= $publication ? url('publication_show', ['id' => $publication->getId()]) : url('forum') ?>"><?= icon('x') ?> Annuler</a>
                <button class="btn btn-primary" type="submit"><?= icon($publication ? 'check' : 'plus') ?> <?= $publication ? 'Enregistrer' : 'Publier' ?></button>
            </div>
        </form>
    <?php endif; ?>
</div>
