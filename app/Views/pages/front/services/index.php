<?php /* pages/front/services/index.php — catalogue public des services. Attend : $services (ServiceModel[]) */ $currentPage = 'services'; ?>
<div class="wrap page">
    <div class="page-head">
        <div><h1>Nos services</h1><p>Les services proposés par les prestataires partenaires de ParkShare.</p></div>
        <?php if (AuthController::can('frontoffice')): ?>
            <a class="btn btn-primary" href="<?= url('mes_recommandations') ?>"><?= icon('plus') ?> Suggérer un service</a>
        <?php endif; ?>
    </div>
    <?php if (!$services): ?>
        <div class="card" style="text-align:center;padding:36px 10px">
            <?= icon('search', 24) ?>
            <p style="margin-top:8px">Aucun service n’est disponible pour le moment.</p>
        </div>
    <?php else: ?>
        <div class="place-grid">
            <?php foreach ($services as $s): /** @var ServiceModel $s */ ?>
                <a class="place" href="<?= url('service_show', ['id' => $s->getId()]) ?>" style="display:block">
                    <div class="place-head">
                        <span class="th"><?= icon('tag', 22) ?></span>
                        <div>
                            <h3><?= e($s->getNom()) ?></h3>
                            <p><span class="tag"><?= e(ServiceModel::uniteLabel($s->getUnite())) ?></span> <span class="tag"><?= $s->getNbPrestataires() ?> prestataire<?= $s->getNbPrestataires() > 1 ? 's' : '' ?></span></p>
                        </div>
                    </div>
                    <?php if ($s->getDescription()): ?><p class="muted" style="font-size:13px;margin-top:8px"><?= e(mb_strimwidth(strip_tags($s->getDescription()), 0, 120, '…')) ?></p><?php endif; ?>
                    <div class="place-foot" style="margin-top:14px">
                        <span class="price"><b><?= number_format($s->getPrix(), 2, ',', ' ') ?> TND</b> / <?= mb_strtolower(ServiceModel::uniteLabel($s->getUnite())) ?></span>
                        <span class="btn btn-dark btn-sm">Voir le détail</span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
