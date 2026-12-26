<?php /* pages/front/services/show.php — détail public d'un service. Attend : $service (ServiceModel, prestataires chargés) */ $currentPage = 'services'; $prestataires = $service->getPrestataires(); ?>
<div class="wrap page">
    <div class="page-head">
        <div><h1><?= e($service->getNom()) ?></h1><p>Service proposé par <?= $service->getNbPrestataires() ?> prestataire<?= $service->getNbPrestataires() > 1 ? 's' : '' ?> · à partir de <b><?= number_format($service->getPrix(), 2, ',', ' ') ?> TND</b> / <?= mb_strtolower(ServiceModel::uniteLabel($service->getUnite())) ?></p></div>
        <a class="btn" href="<?= url('services') ?>"><?= icon('arrow-left') ?> Tous les services</a>
    </div>

    <div class="card" style="margin-bottom:16px">
        <h2 style="font-size:16px;margin-bottom:8px">Description</h2>
        <p><?= $service->getDescription() ? nl2br(e($service->getDescription())) : '<span class="muted">Aucune description pour le moment.</span>' ?></p>
    </div>

    <div class="page-head" style="margin-bottom:12px"><h2 style="font-size:20px">Prestataires proposant ce service</h2></div>
    <?php if (!$prestataires): ?>
        <div class="card" style="text-align:center;padding:28px 10px">
            <p class="muted">Aucun prestataire actif ne propose ce service pour le moment.</p>
        </div>
    <?php else: ?>
        <div class="place-grid">
            <?php foreach ($prestataires as $p): /** @var PrestataireModel $p */ ?>
                <div class="place">
                    <div class="place-head">
                        <span class="th"><?= icon('users', 22) ?></span>
                        <div>
                            <h3><?= e($p->getNom()) ?></h3>
                            <p><?= e($p->getTelephone()) ?></p>
                        </div>
                    </div>
                    <?php if ($p->getDescription()): ?><p class="muted" style="font-size:13px;margin-top:8px"><?= e(mb_strimwidth(strip_tags($p->getDescription()), 0, 120, '…')) ?></p><?php endif; ?>
                    <div class="place-foot" style="margin-top:14px">
                        <span class="muted" style="font-size:13px"><?= e($p->getEmail()) ?></span>
                        <a class="btn btn-dark btn-sm" href="mailto:<?= e($p->getEmail()) ?>">Contacter</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (AuthController::can('frontoffice')): ?>
        <p class="note" style="margin-top:20px">Vous cherchez un autre service ? <a href="<?= url('recommandation_create') ?>"><b>Suggérez-le-nous</b></a> — nous l’ajouterons au catalogue après examen.</p>
    <?php endif; ?>
</div>
