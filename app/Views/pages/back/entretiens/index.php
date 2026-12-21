<link rel="stylesheet" href="<?= asset('css/entretiens.css') ?>">
<header class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / Maintenance</div>
        <h1>Signalements de maintenance</h1>
        <p><?= $total ?> signalement(s) au total</p>
    </div>
</header>

<section class="p">
    <form class="ent-filters" method="GET" action="index.php">
        <input type="hidden" name="action" value="admin_entretiens">
        <div class="field">
            <label for="ent-q">Recherche</label>
            <input class="input" type="text" id="ent-q" name="q" value="<?= e($filters['q']) ?>" placeholder="Sujet, emplacement, description">
        </div>
        <div class="field">
            <label for="ent-status">Statut</label>
            <select class="select" id="ent-status" name="statut">
                <option value="">Tous les statuts</option>
                <?php foreach (EntretienModel::STATUSES as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $filters['statut'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn btn-primary" type="submit"><?= icon('search') ?> Filtrer</button>
        <?php if ($filters['q'] !== '' || $filters['statut'] !== ''): ?>
            <a class="btn" href="<?= url('admin_entretiens') ?>"><?= icon('x') ?> Effacer</a>
        <?php endif; ?>
    </form>

    <?php if (!$entretiens): ?>
        <div class="ent-empty ent-empty-compact">
            <h2>Aucun signalement trouvé</h2>
            <p>Modifiez les filtres ou attendez un nouveau signalement.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Sujet</th>
                        <th>Signalé par</th>
                        <th>Emplacement</th>
                        <th>Priorité</th>
                        <th>Statut</th>
                        <th>Technicien</th>
                        <th>Date</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($entretiens as $entretien): ?>
                        <tr>
                            <td><strong><?= e($entretien->getTitre()) ?></strong><small class="ent-cell-sub"><?= e($entretien->getCategorieLabel()) ?></small></td>
                            <td><?= e($entretien->getReporterNom()) ?></td>
                            <td><?= e($entretien->getEmplacement()) ?></td>
                            <td><span class="ent-priority is-<?= e($entretien->getPriorite()) ?>"><?= e($entretien->getPrioriteLabel()) ?></span></td>
                            <td><span class="ent-status is-<?= e($entretien->getStatut()) ?>"><?= e($entretien->getStatutLabel()) ?></span></td>
                            <td><?= e($entretien->getTechnicienNom()) ?></td>
                            <td><?= e(format_date($entretien->getCreatedAt(), true)) ?></td>
                            <td><a class="btn btn-sm" href="<?= url('admin_entretien_show', ['id' => $entretien->getId()]) ?>">Ouvrir <?= icon('arrow-right', 14) ?></a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($pages > 1): ?>
            <nav class="ent-pagination" aria-label="Pagination">
                <span>Page <?= $page ?> / <?= $pages ?></span>
                <div>
                    <?php if ($page > 1): ?><a class="btn btn-sm" href="<?= url('admin_entretiens', ['q' => $filters['q'], 'statut' => $filters['statut'], 'page' => $page - 1]) ?>"><?= icon('arrow-left', 14) ?> Précédent</a><?php endif; ?>
                    <?php if ($page < $pages): ?><a class="btn btn-sm" href="<?= url('admin_entretiens', ['q' => $filters['q'], 'statut' => $filters['statut'], 'page' => $page + 1]) ?>">Suivant <?= icon('arrow-right', 14) ?></a><?php endif; ?>
                </div>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
