
<link rel="stylesheet" href="<?= asset('css/forum.css') ?>">
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / <a href="<?= url('admin_forum') ?>">Forum &amp; publications</a> / <?= $forum ? 'Modifier' : 'Nouveau thème' ?></div>
        <h1><?= $forum ? 'Modifier le thème' : 'Créer un thème' ?></h1>
        <p>Les thèmes organisent les publications du forum. Un thème fermé reste lisible mais n’accepte plus de publication.</p>
    </div>
</div>
<div class="p forum-admin-form">
    <form id="form-forum" method="POST" action="<?= $forum ? url('forum_edit', ['id' => $forum->getId()]) : url('forum_create') ?>" autocomplete="off">
        <?= csrf_field() ?>
        <div class="field">
            <label for="name">Nom du thème</label>
            <input class="input <?= invalid($errors, 'name') ?>" type="text" id="name" name="name" value="<?= old($old, 'name') ?>" placeholder="Ex : Conseils & entraide">
            <small class="hint" data-counter="name" data-max="<?= ForumController::NAME_MAX ?>"></small>
            <?= field_error($errors, 'name') ?>
        </div>
        <div class="field">
            <label for="description">Description</label>
            <textarea class="input <?= invalid($errors, 'description') ?>" id="description" name="description" rows="4"><?= old($old, 'description') ?></textarea>
            <small class="hint" data-counter="description" data-max="<?= ForumController::DESCRIPTION_MAX ?>"></small>
            <?= field_error($errors, 'description') ?>
        </div>
        <div class="field">
            <label for="status">Statut</label>
            <select class="select <?= invalid($errors, 'status') ?>" id="status" name="status">
                <?php foreach (ForumController::STATUSES as $value => $label): ?>
                    <option value="<?= $value ?>" <?= ($old['status'] ?? 'open') === $value ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
            <?= field_error($errors, 'status') ?>
        </div>
        <div class="forum-form-actions">
            <a class="btn" href="<?= $forum ? url('admin_forum_show', ['id' => $forum->getId()]) : url('admin_forum') ?>"><?= icon('x') ?> Annuler</a>
            <button class="btn btn-primary" type="submit"><?= icon($forum ? 'check' : 'plus') ?> <?= $forum ? 'Enregistrer' : 'Créer le thème' ?></button>
        </div>
    </form>
</div>
