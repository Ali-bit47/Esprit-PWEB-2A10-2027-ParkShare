<?php /* Publication form: expects $publication, $forums, $errors and $old. */ ?>
<link rel="stylesheet" href="<?= asset('css/forum.css') ?>">
<div class="wrap page forum-page">
    <nav class="forum-breadcrumb" aria-label="Fil d’Ariane"><a href="<?= url('forum') ?>">Forum</a><span>/</span><span><?= e($publication ? 'Modifier une publication' : 'Nouvelle publication') ?></span></nav>
    <header class="page-head">
        <div><h1><?= $publication ? 'Modifier la publication' : 'Partager avec la communauté' ?></h1><p>Choisissez un thème et rédigez votre message.</p></div>
    </header>

    <?php if (!$forums): ?>
        <div class="forum-empty"><p>Aucun forum n’est disponible pour le moment.</p><a class="btn" href="<?= url('forum') ?>">Retour au forum</a></div>
    <?php else: ?>
        <form class="forum-form" method="POST" action="<?= $publication ? url('publication_edit', ['id' => $publication->getId()]) : url('publication_create') ?>">
            <?= csrf_field() ?>
            <div class="field">
                <label for="forum_id">Thème</label>
                <select class="select <?= invalid($errors, 'forum_id') ?>" id="forum_id" name="forum_id">
                    <option value="">Choisir un forum</option>
                    <?php foreach ($forums as $forum): ?>
                        <option value="<?= $forum->getId() ?>" <?= (string) ($old['forum_id'] ?? '') === (string) $forum->getId() ? 'selected' : '' ?>><?= e($forum->getName()) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'forum_id') ?>
            </div>
            <div class="field">
                <label for="title">Titre</label>
                <input class="input <?= invalid($errors, 'title') ?>" id="title" name="title" type="text" maxlength="160" value="<?= old($old, 'title') ?>">
                <?= field_error($errors, 'title') ?>
            </div>
            <div class="field">
                <label for="content">Votre message</label>
                <textarea class="input <?= invalid($errors, 'content') ?>" id="content" name="content" rows="10" maxlength="10000"><?= old($old, 'content') ?></textarea>
                <small class="hint">Entre 10 et 10 000 caractères.</small>
                <?= field_error($errors, 'content') ?>
            </div>
            <div class="forum-form-actions">
                <a class="btn" href="<?= url('forum') ?>"><?= icon('x') ?> Annuler</a>
                <button class="btn btn-primary" type="submit"><?= icon($publication ? 'check' : 'plus') ?> <?= $publication ? 'Enregistrer' : 'Publier' ?></button>
            </div>
        </form>
    <?php endif; ?>
</div>
