<link rel="stylesheet" href="<?= asset('css/entretiens.css') ?>">
<div class="ent-admin-page">
    <div class="crumb"><a href="<?= url('admin_entretiens') ?>">Maintenance</a> / <?= e($entretien->getTitre()) ?></div>
    <header class="top">
        <div>
            <div class="ent-tags">
                <span class="ent-status is-<?= e($entretien->getStatut()) ?>"><?= e($entretien->getStatutLabel()) ?></span>
                <span class="ent-priority is-<?= e($entretien->getPriorite()) ?>"><?= e($entretien->getPrioriteLabel()) ?></span>
            </div>
            <h1><?= e($entretien->getTitre()) ?></h1>
            <p>Signalé par <?= e($entretien->getReporterNom()) ?> le <?= e(format_date($entretien->getCreatedAt(), true)) ?></p>
        </div>
    </header>

    <div class="ent-admin-grid">
        <div class="ent-admin-main">
            <section class="p">
                <h2 class="ent-section-title">Détails du signalement</h2>
                <dl class="ent-facts">
                    <div><dt>Catégorie</dt><dd><?= e($entretien->getCategorieLabel()) ?></dd></div>
                    <div><dt>Emplacement</dt><dd><?= e($entretien->getEmplacement()) ?></dd></div>
                    <div><dt>Technicien assigné</dt><dd><?= e($entretien->getTechnicienNom()) ?></dd></div>
                </dl>
                <div class="ent-description">
                    <h3>Description</h3>
                    <p><?= nl2br(e($entretien->getDescription())) ?></p>
                </div>
            </section>

            <section class="p ent-timeline">
                <h2 class="ent-section-title">Historique des traitements</h2>
                <?php if (!$traitements): ?>
                    <p class="muted">Aucun traitement n’a encore été enregistré.</p>
                <?php else: ?>
                    <?php foreach ($traitements as $traitement): ?>
                        <article class="ent-treatment">
                            <div class="ent-treatment-head">
                                <strong><?= e($traitement->getAuteurNom()) ?></strong>
                                <time><?= e(format_date($traitement->getCreatedAt(), true)) ?></time>
                            </div>
                            <p><?= nl2br(e($traitement->getDescription())) ?></p>
                            <small><?= e($traitement->getAncienStatutLabel()) ?> → <?= e($traitement->getNouveauStatutLabel()) ?></small>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>
        </div>

        <aside class="ent-admin-side">
            <?php if ($isAdmin || $entretien->getTechnicienId() === null): ?>
                <?php if ($entretien->getStatut() !== 'termine'): ?>
                    <section class="p">
                        <h2 class="ent-section-title">Attribution</h2>
                        <form method="POST" action="<?= url('entretien_assign') ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= $entretien->getId() ?>">
                            <?php if ($isAdmin): ?>
                                <?php if ($techniciens): ?>
                                    <div class="field">
                                        <label for="technicien_id">Technicien</label>
                                        <select class="select" id="technicien_id" name="technicien_id">
                                            <option value="">Choisir un technicien</option>
                                            <?php foreach ($techniciens as $technicien): ?>
                                                <option value="<?= (int) $technicien['id'] ?>" <?= $entretien->getTechnicienId() === (int) $technicien['id'] ? 'selected' : '' ?>><?= e($technicien['prenom'] . ' ' . $technicien['nom']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <button class="btn btn-primary btn-block" type="submit">Attribuer</button>
                                <?php else: ?>
                                    <p class="muted">Aucun technicien actif n’est disponible pour cette attribution.</p>
                                <?php endif; ?>
                            <?php else: ?>
                                <p class="muted">Vous pouvez prendre en charge ce signalement.</p>
                                <button class="btn btn-primary btn-block" type="submit">Me l’attribuer</button>
                            <?php endif; ?>
                        </form>
                    </section>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($allowedStatuses && ($isAdmin || $entretien->getTechnicienId() === (int) (current_user()['id'] ?? 0))): ?>
                <section class="p">
                    <h2 class="ent-section-title">Ajouter un compte rendu</h2>
                    <form method="POST" action="<?= url('traitement_create') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= $entretien->getId() ?>">
                        <div class="field">
                            <label for="statut">Nouveau statut</label>
                            <select class="select" id="statut" name="statut">
                                <?php foreach ($allowedStatuses as $status): ?>
                                    <option value="<?= e($status) ?>"><?= e(EntretienModel::STATUSES[$status]) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field">
                            <label for="traitement-description">Compte rendu</label>
                            <textarea class="input" id="traitement-description" name="description" rows="5"></textarea>
                        </div>
                        <button class="btn btn-primary btn-block" type="submit">Enregistrer le traitement</button>
                    </form>
                </section>
            <?php endif; ?>
        </aside>
    </div>
</div>
