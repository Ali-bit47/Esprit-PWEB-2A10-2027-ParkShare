<?php

echo $layout === 'front' ? '<div class="wrap page pl">' : '<div class="pl">';
?>
<link rel="stylesheet" href="<?= asset('css/places.css') ?>">
    <div class="pl-head">
        <div>
            <?php if ($layout === 'admin'): ?><div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / Places et réservations</div><?php endif; ?>
            <h1><?= $showOwner ? 'Places et réservations' : 'Mes parkings' ?></h1>
            <p><?= count($parkings) ?> parking<?= count($parkings) > 1 ? 's' : '' ?> · dessinez le plan de chacun : places, entrée et sortie.</p>
        </div>
        <div class="pl-actions">
            <a class="btn" href="<?= url($showOwner ? 'admin_reservations' : 'reservations_recues') ?>"><?= icon('calendar', 14) ?> Réservations<?= $showOwner ? '' : ' reçues' ?></a>
            <a class="btn btn-primary" href="<?= url('place_create') ?>"><?= icon('plus', 14) ?> Nouveau parking</a>
        </div>
    </div>

    <?php if (!$parkings): ?>
        <p class="pl-card pl-empty">Aucun parking pour le moment.<br><a href="<?= url('place_create') ?>"><b>Publier mon premier parking</b></a></p>
    <?php else: ?>
        <div class="pl-card pl-table-wrap">
            <table class="pl-table">
                <thead><tr><th>Parking</th><?php if ($showOwner): ?><th>Propriétaire</th><?php endif; ?><th>Type</th><th>Tarif</th><th>Places</th><th>Plan</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($parkings as $p): $ph = $p->getPhotoUrl(); ?>
                    <tr>
                        <td>
                            <div class="pl-who">
                                <?php if ($ph): ?><img class="pl-thumb" src="<?= e($ph) ?>" alt="" loading="lazy"><?php else: ?><span class="pl-thumb"><?= icon('parking', 20) ?></span><?php endif; ?>
                                <div><b><?= e($p->getNom()) ?></b><small><?= e($p->getAdresse()) ?> · <?= e($p->getQuartier()) ?></small></div>
                            </div>
                        </td>
                        <?php if ($showOwner): ?><td><?= $p->getOwnerNom() !== '' ? e($p->getOwnerNom()) : '<span class="pl-muted">Administrateur</span>' ?></td><?php endif; ?>
                        <td><?= e($p->getTypeLabel()) ?><?= $p->isGarde() ? ' <span class="badge badge-ok">Gardé</span>' : '' ?></td>
                        <td><b><?= e($p->getPrixHeureFormate()) ?></b>/h</td>
                        <td><?= $p->getNbPlaces() ?></td>
                        <td><?= $p->hasPlan() ? '<span class="badge badge-ok">' . $p->getLignes() . ' × ' . $p->getColonnes() . '</span>' : '<span class="badge badge-warn">À dessiner</span>' ?></td>
                        <td>
                            <div class="pl-row-actions">
                                <a class="btn btn-sm btn-primary" href="<?= url('place_plan', ['id' => $p->getId()]) ?>"><?= icon('parking', 13) ?> Plan</a>
                                <a class="btn btn-icon" href="<?= url('place_edit', ['id' => $p->getId()]) ?>" title="Modifier" aria-label="Modifier <?= e($p->getNom()) ?>"><?= icon('edit') ?></a>
                                <form class="inline js-confirm" method="POST" action="<?= url('place_delete') ?>"
                                      data-confirm="Supprimer « <?= e($p->getNom()) ?> », ses places et ses réservations ?" data-confirm-label="Supprimer" data-danger="1">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= $p->getId() ?>">
                                    <button type="submit" class="btn btn-icon btn-danger" title="Supprimer" aria-label="Supprimer <?= e($p->getNom()) ?>"><?= icon('trash') ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
