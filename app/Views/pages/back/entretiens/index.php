<?php
/**
 * pages/back/entretiens/index.php — liste des demandes d'entretien.
 * Attend : $entretiens (EntretienModel[]), $total, $page, $pages, $filters, $stats, $technicians
 */
$query = array_filter($filters, fn($v) => $v !== '' && $v !== 0);
?>
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / Entretiens</div>
        <h1>Entretiens & traitements</h1>
        <p><?= $stats['en_attente'] + $stats['en_cours'] ?> demande(s) ouverte(s) · <?= $stats['urgents'] ?> urgente(s)</p>
    </div>
    <div class="top-actions">
        <a class="btn" href="<?= url('entretien_etat') ?>"><?= icon('eye') ?> Vue par état</a>
        <?php if (AuthController::hasRole('admin')): ?>
            <a class="btn btn-primary" href="<?= url('entretien_create') ?>"><?= icon('plus') ?> Nouvelle demande</a>
        <?php endif; ?>
    </div>
</div>

<div class="chips-stats">
    <a class="chip <?= $filters['statut'] === '' ? 'active' : '' ?>" href="<?= url('admin_entretiens') ?>">Toutes <b><?= $stats['total'] ?></b></a>
    <a class="chip <?= $filters['statut'] === 'en_attente' ? 'active' : '' ?>" href="<?= url('admin_entretiens', ['statut' => 'en_attente']) ?>">En attente <b><?= $stats['en_attente'] ?></b></a>
    <a class="chip <?= $filters['statut'] === 'en_cours' ? 'active' : '' ?>" href="<?= url('admin_entretiens', ['statut' => 'en_cours']) ?>">En cours <b><?= $stats['en_cours'] ?></b></a>
    <a class="chip <?= $filters['statut'] === 'traite' ? 'active' : '' ?>" href="<?= url('admin_entretiens', ['statut' => 'traite']) ?>">Traitées (30 j) <b><?= $stats['traites_30j'] ?></b></a>
</div>

<div class="p">
    <form class="toolbar" method="GET" action="index.php" autocomplete="off">
        <input type="hidden" name="action" value="admin_entretiens">
        <div class="field grow">
            <label for="q">Recherche</label>
            <input class="input" type="text" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Titre, lieu ou élément (barrière, caméra…)">
        </div>
        <div class="field">
            <label for="f-statut">Statut</label>
            <select class="select" id="f-statut" name="statut">
                <option value="">Tous</option>
                <?php foreach (EntretienModel::STATUS_LABELS as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $filters['statut'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="f-priorite">Priorité</label>
            <select class="select" id="f-priorite" name="priorite">
                <option value="">Toutes</option>
                <?php foreach (EntretienModel::PRIORITY_LABELS as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $filters['priorite'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="f-technicien">Technicien</label>
            <select class="select" id="f-technicien" name="technicien_id">
                <option value="">Tous</option>
                <?php foreach ($technicians as $t): ?>
                    <option value="<?= (int) $t['id'] ?>" <?= $filters['technicien_id'] === (int) $t['id'] ? 'selected' : '' ?>><?= e($t['prenom'] . ' ' . $t['nom']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn"><?= icon('search') ?> Filtrer</button>
        <?php if ($query): ?><a class="btn btn-icon" href="<?= url('admin_entretiens') ?>" title="Réinitialiser" aria-label="Réinitialiser les filtres"><?= icon('reset') ?></a><?php endif; ?>
    </form>

    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Demande</th><th>Élément</th><th>Lieu</th><th>Priorité</th><th>Statut</th><th>Technicien</th><th>Signalée le</th><th></th></tr></thead>
            <tbody>
            <?php if (!$entretiens): ?>
                <tr><td colspan="8" class="empty"><?= icon('wrench', 20) ?><br>Aucune demande ne correspond aux filtres.</td></tr>
            <?php endif; ?>
            <?php foreach ($entretiens as $e): ?>
                <tr>
                    <td><a href="<?= url('entretien_show', ['id' => $e->getId()]) ?>"><b><?= e($e->getTitre()) ?></b></a><br><small class="muted"><?= e($e->getCode()) ?></small></td>
                    <td><?= e($e->getEquipementNom()) ?></td>
                    <td><?= e($e->getLieu() ?: '—') ?></td>
                    <td><span class="badge badge-prio-<?= e($e->getPriorite()) ?>"><?= e($e->priorityLabel()) ?></span></td>
                    <td><span class="badge badge-<?= e($e->getStatut()) ?>"><?= e($e->statusLabel()) ?></span></td>
                    <td><?= e($e->getTechnicienNom() ?: 'Non assigné') ?></td>
                    <td><?= e(format_date($e->getCreatedAt())) ?></td>
                    <td>
                        <div class="actions">
                            <?php if ($e->getStatut() === EntretienModel::STATUS_PENDING && can('interventions.work')
                                && (!$e->getTechnicienId() || $e->getTechnicienId() === (int) $_SESSION['user_id'])): ?>
                                <a class="btn btn-primary" href="<?= url('entretien_confirm', ['id' => $e->getId()]) ?>" title="Confirmer et choisir le matériel"><?= icon('check') ?> Confirmer</a>
                            <?php endif; ?>
                            <a class="btn btn-icon" href="<?= url('entretien_show', ['id' => $e->getId()]) ?>" title="Voir la demande" aria-label="Voir <?= e($e->getCode()) ?>"><?= icon('eye') ?></a>
                            <?php if ($e->isOpen()): ?>
                                <a class="btn btn-icon" href="<?= url('entretien_edit', ['id' => $e->getId()]) ?>" title="Modifier" aria-label="Modifier <?= e($e->getCode()) ?>"><?= icon('edit') ?></a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="pagination">
        <span><?= $total ?> résultat(s) · page <?= $page ?> / <?= $pages ?></span>
        <?php if ($pages > 1): ?>
            <nav aria-label="Pagination">
                <?php if ($page > 1): ?><a href="<?= url('admin_entretiens', array_merge($query, ['page' => $page - 1])) ?>" aria-label="Page précédente"><?= icon('arrow-left', 14) ?></a><?php endif; ?>
                <?php for ($i = 1; $i <= $pages; $i++): ?>
                    <?php if ($i === $page): ?><span class="cur"><?= $i ?></span>
                    <?php else: ?><a href="<?= url('admin_entretiens', array_merge($query, ['page' => $i])) ?>"><?= $i ?></a><?php endif; ?>
                <?php endfor; ?>
                <?php if ($page < $pages): ?><a href="<?= url('admin_entretiens', array_merge($query, ['page' => $page + 1])) ?>" aria-label="Page suivante"><?= icon('arrow-right', 14) ?></a><?php endif; ?>
            </nav>
        <?php endif; ?>
    </div>
</div>
