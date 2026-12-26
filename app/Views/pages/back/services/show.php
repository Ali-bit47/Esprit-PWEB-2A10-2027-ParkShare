<?php
/**
 * pages/back/services/show.php — fiche détaillée d'un service.
 * Attend : $service (ServiceModel, prestataires chargés)
 */
$prestataires = $service->getPrestataires();
?>
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / <a href="<?= url('admin_services') ?>">Services</a> / Fiche</div>
        <h1><?= e($service->getNom()) ?></h1>
        <p>Service n° <?= $service->getId() ?> · créé le <?= e(format_date($service->getCreatedAt(), true)) ?></p>
    </div>
    <a class="btn" href="<?= url('admin_services') ?>"><?= icon('arrow-left') ?> Retour à la liste</a>
</div>

<div class="two">
    <div>
        <div class="p">
            <h2>Informations<?php if (can('services.manage')): ?> <a href="<?= url('admin_service_edit', ['id' => $service->getId()]) ?>">Modifier</a><?php endif; ?></h2>
            <dl class="dl">
                <dt>Nom</dt><dd><?= e($service->getNom()) ?></dd>
                <dt>Description</dt><dd><?= $service->getDescription() ? nl2br(e($service->getDescription())) : '<span class="muted">—</span>' ?></dd>
                <dt>Prix de base</dt><dd><b><?= number_format($service->getPrix(), 2, ',', ' ') ?> TND</b> / <?= ServiceModel::uniteLabel($service->getUnite()) ?></dd>
                <dt>Unité</dt><dd><?= ServiceModel::uniteLabel($service->getUnite()) ?></dd>
                <dt>Statut</dt><dd><span class="badge <?= $service->getStatut() === 'actif' ? 'badge-actif' : 'badge-bloque' ?>"><?= ServiceModel::statutLabel($service->getStatut()) ?></span></dd>
                <dt>Dernière modification</dt><dd><?= e(format_date($service->getUpdatedAt(), true)) ?></dd>
            </dl>
        </div>

        <div class="p" style="margin-top:14px">
            <h2>Prestataires proposant ce service<?php if (can('services.manage')): ?> <a href="<?= url('admin_service_edit', ['id' => $service->getId()]) ?>">Gérer</a><?php endif; ?></h2>
            <?php if (!$prestataires): ?>
                <p class="empty" style="padding:18px 10px"><?= icon('users', 20) ?><br>Aucun prestataire ne propose ce service pour le moment.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data">
                        <thead><tr><th>Prestataire</th><th>Contact</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($prestataires as $p): /** @var PrestataireModel $p */ ?>
                            <tr>
                                <td>
                                    <a class="who-cell" href="<?= url('admin_prestataire_show', ['id' => $p->getId()]) ?>">
                                        <span class="avatar"><?= e(initials('', $p->getNom())) ?></span>
                                        <span><b><?= e($p->getNom()) ?></b></span>
                                    </a>
                                </td>
                                <td><?= e($p->getEmail()) ?><br><small class="muted"><?= e($p->getTelephone()) ?></small></td>
                                <td><div class="actions"><a class="btn btn-icon" href="<?= url('admin_prestataire_show', ['id' => $p->getId()]) ?>" title="Voir le prestataire" aria-label="Voir <?= e($p->getNom()) ?>"><?= icon('eye') ?></a></div></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div>
        <div class="p idcard">
            <div class="avatar"><?= e(initials('', $service->getNom())) ?></div>
            <h2><?= e($service->getNom()) ?></h2>
            <div class="muted"><?= number_format($service->getPrix(), 2, ',', ' ') ?> TND / <?= ServiceModel::uniteLabel($service->getUnite()) ?></div>
            <div class="badges">
                <span class="badge <?= $service->getStatut() === 'actif' ? 'badge-actif' : 'badge-bloque' ?>"><?= ServiceModel::statutLabel($service->getStatut()) ?></span>
                <span class="badge badge-client"><?= $service->getNbPrestataires() ?> prestataire<?= $service->getNbPrestataires() > 1 ? 's' : '' ?></span>
            </div>
            <div class="stack">
                <?php if (can('services.manage')): ?>
                    <a class="btn btn-primary btn-block" href="<?= url('admin_service_edit', ['id' => $service->getId()]) ?>"><?= icon('edit') ?> Modifier</a>
                    <form class="js-confirm" method="POST" action="<?= url('admin_service_delete') ?>" data-confirm="Supprimer définitivement ce service ?" data-confirm-label="Supprimer" data-danger="1">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= $service->getId() ?>">
                        <button type="submit" class="btn btn-danger btn-block"><?= icon('trash') ?> Supprimer</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
