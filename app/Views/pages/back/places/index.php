<?php
/** @var PlaceModel[] $places */
?>
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / Places</div>
        <h1>Gestion des places de parking</h1>
        <p><?= count($places) ?> annonce(s) · activez ou désactivez les annonces publiées.</p>
    </div>
</div>

<div class="p">
    <div class="table-wrap">
        <table class="data">
            <thead>
                <tr><th>Place</th><th>Propriétaire</th><th>Tarif</th><th>Réservations confirmées</th><th>État</th><th></th></tr>
            </thead>
            <tbody>
                <?php if (!$places): ?>
                    <tr><td class="empty" colspan="6">Aucune place publiée.</td></tr>
                <?php endif; ?>
                <?php foreach ($places as $place): ?>
                    <tr>
                        <td>
                            <a href="<?= url('place_show', ['id' => $place->getId()]) ?>"><b><?= e($place->getTitle()) ?></b></a>
                            <small class="muted"><?= e($place->getCity()) ?> · <?= e($place->getAddress()) ?></small>
                        </td>
                        <td><?= e($place->getOwnerName()) ?></td>
                        <td><?= e(number_format($place->getHourlyRate(), 3, ',', ' ')) ?> DT / h</td>
                        <td><?= $place->getReservationCount() ?></td>
                        <td><span class="badge <?= $place->getStatus() === 'active' ? 'badge-actif' : 'badge-bloque' ?>"><?= $place->getStatus() === 'active' ? 'Publiée' : 'Désactivée' ?></span></td>
                        <td>
                            <form class="inline js-confirm" method="POST" action="<?= url('place_toggle') ?>"
                                  data-confirm="<?= $place->getStatus() === 'active' ? 'Désactiver' : 'Réactiver' ?> cette place ?"
                                  data-confirm-label="<?= $place->getStatus() === 'active' ? 'Désactiver' : 'Réactiver' ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $place->getId() ?>">
                                <input type="hidden" name="back" value="admin_places">
                                <button class="btn btn-sm" type="submit"><?= $place->getStatus() === 'active' ? 'Désactiver' : 'Réactiver' ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
