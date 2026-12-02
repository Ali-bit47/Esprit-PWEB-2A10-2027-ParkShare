<?php /* Forum category form: expects $forum, $errors and $old. */ ?>
<link rel="stylesheet" href="<?= asset('css/forum.css') ?>">
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / <a href="<?= url('admin_forum') ?>">Forum &amp; publications</a> / <?= $forum ? 'Modifier' : 'Nouveau thème' ?></div>
        <h1><?= $forum ? 'Modifier un thème' : 'Créer un thème' ?></h1>
        <p>Les thèmes organisent les publications du forum.</p>
    </div>
</div>
<div class="p forum-admin-form">
    <form method="POST" action="<?= $forum ? url('forum_edit', ['id' => $forum->getId()]) : url('forum_create') ?>">
        <?= csrf_field() ?>
        <div class="field">
            <label for="name">Nom du thème</label>
            <input class="input <?= invalid($errors, 'name') ?>" type="text" id="name" name="name" maxlength="80" value="<?= old($old, 'name') ?>">
            <?= field_error($errors, 'name') ?>
        </div>
        <div class="field">
            <label for="description">Description</label>
            <textarea class="input <?= invalid($errors, 'description') ?>" id="description" name="description" rows="4" maxlength="500"><?= old($old, 'description') ?></textarea>
            <?= field_error($errors, 'description') ?>
        </div>
        <div class="forum-form-actions">
            <a class="btn" href="<?= url('admin_forum') ?>"><?= icon('x') ?> Annuler</a>
            <button class="btn btn-primary" type="submit"><?= icon($forum ? 'check' : 'plus') ?> <?= $forum ? 'Enregistrer' : 'Créer le thème' ?></button>
        </div>
    </form>
</div>
