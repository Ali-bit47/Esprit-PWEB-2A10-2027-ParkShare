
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
    <form id="form-admin-publication" method="POST" autocomplete="off"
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
            </select>
            <?= field_error($errors, 'forum_id') ?>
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
        <div class="forum-form-actions">
            <a class="btn" href="<?= url('admin_publications') ?>"><?= icon('x') ?> Annuler</a>
            <button class="btn btn-primary" type="submit"><?= icon($publication ? 'check' : 'plus') ?> <?= $publication ? 'Enregistrer' : 'Ajouter' ?></button>
        </div>
    </form>
</div>
