<?php
/** @var PlaceModel[] $places */
?>
<div class="wrap page">
    <div class="page-head">
        <div>
            <h1>Mes places</h1>
            <p>Gérez vos annonces et leur disponibilité.</p>
        </div>
        <a class="btn btn-primary" href="<?= url('place_create') ?>"><?= icon('plus') ?> Publier une place</a>
    </div>

    <?php if (!$places): ?>
        <div class="card empty">Vous n’avez pas encore publié de place.</div>
    <?php else: ?>
        <div class="place-grid">
            <?php foreach ($places as $place): ?>
                <article class="place">
                    <div class="place-head">
                        <span class="th"><?= icon('parking', 22) ?></span>
                        <div>
                            <h3><?= e($place->getTitle()) ?></h3>
                            <p><?= e($place->getCity()) ?> · <?= e($place->getAddress()) ?></p>
                        </div>
                    </div>
                    <p><span class="badge <?= $place->getStatus() === 'active' ? 'badge-actif' : 'badge-bloque' ?>"><?= $place->getStatus() === 'active' ? 'Publiée' : 'Désactivée' ?></span></p>
                    <div class="place-foot">
                        <span class="price"><b><?= e(number_format($place->getHourlyRate(), 3, ',', ' ')) ?> DT</b> / heure</span>
                        <div class="actions">
                            <a class="btn btn-icon" href="<?= url('place_show', ['id' => $place->getId()]) ?>" aria-label="Voir <?= e($place->getTitle()) ?>"><?= icon('eye') ?></a>
                            <a class="btn btn-icon" href="<?= url('place_edit', ['id' => $place->getId()]) ?>" aria-label="Modifier <?= e($place->getTitle()) ?>"><?= icon('edit') ?></a>
                            <form class="inline" method="POST" action="<?= url('place_toggle') ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $place->getId() ?>">
                                <button class="btn btn-sm" type="submit"><?= $place->getStatus() === 'active' ? 'Désactiver' : 'Réactiver' ?></button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
