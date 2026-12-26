<?php
/**
 * pages/back/prestataires/show.php — fiche détaillée d'un prestataire.
 * Attend : $prestataire (PrestataireModel, services chargés)
 */
$services = $prestataire->getServices();
?>
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / <a href="<?= url('admin_prestataires') ?>">Prestataires</a> / Fiche</div>
        <h1><?= e($prestataire->getNom()) ?></h1>
        <p>Prestataire n° <?= $prestataire->getId() ?> · créé le <?= e(format_date($prestataire->getCreatedAt(), true)) ?></p>
    </div>
    <a class="btn" href="<?= url('admin_prestataires') ?>"><?= icon('arrow-left') ?> Retour à la liste</a>
</div>

<div class="two">
    <div>
        <div class="p">
            <h2>Informations<?php if (can('prestataires.manage')): ?> <a href="<?= url('admin_prestataire_edit', ['id' => $prestataire->getId()]) ?>">Modifier</a><?php endif; ?></h2>
            <dl class="dl">
                <dt>Nom</dt><dd><?= e($prestataire->getNom()) ?></dd>
                <dt>Adresse email</dt><dd><a href="mailto:<?= e($prestataire->getEmail()) ?>"><?= e($prestataire->getEmail()) ?></a></dd>
                <dt>Téléphone</dt><dd><a href="tel:<?= e($prestataire->getTelephone()) ?>"><?= e($prestataire->getTelephone()) ?></a></dd>
                <dt>Adresse</dt><dd><?= $prestataire->getAdresse() ? e($prestataire->getAdresse()) : '<span class="muted">—</span>' ?></dd>
                <dt>Site web</dt><dd><?= $prestataire->getSiteWeb() ? '<a href="' . e($prestataire->getSiteWeb()) . '" target="_blank" rel="noopener">' . e($prestataire->getSiteWeb()) . '</a>' : '<span class="muted">—</span>' ?></dd>
                <dt>Description</dt><dd><?= $prestataire->getDescription() ? nl2br(e($prestataire->getDescription())) : '<span class="muted">—</span>' ?></dd>
                <dt>Statut</dt><dd><span class="badge <?= $prestataire->getStatut() === 'actif' ? 'badge-actif' : 'badge-bloque' ?>"><?= PrestataireModel::statutLabel($prestataire->getStatut()) ?></span></dd>
                <dt>Dernière modification</dt><dd><?= e(format_date($prestataire->getUpdatedAt(), true)) ?></dd>
            </dl>
        </div>

        <div class="p" style="margin-top:14px">
            <h2>Services proposés<?php if (can('prestataires.manage')): ?> <a href="<?= url('admin_prestataire_edit', ['id' => $prestataire->getId()]) ?>">Gérer</a><?php endif; ?></h2>
            <?php if (!$services): ?>
                <p class="empty" style="padding:18px 10px"><?= icon('tag', 20) ?><br>Aucun service associé pour le moment.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data">
                        <thead><tr><th>Service</th><th>Unité</th><th style="text-align:right">Prix de base</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($services as $s): /** @var ServiceModel $s */ ?>
                            <tr>
                                <td><b><?= e($s->getNom()) ?></b></td>
                                <td><?= ServiceModel::uniteLabel($s->getUnite()) ?></td>
                                <td class="nowrap" style="text-align:right"><?= number_format($s->getPrix(), 2, ',', ' ') ?> TND</td>
                                <td><div class="actions"><a class="btn btn-icon" href="<?= url('admin_service_show', ['id' => $s->getId()]) ?>" title="Voir le service" aria-label="Voir <?= e($s->getNom()) ?>"><?= icon('eye') ?></a></div></td>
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
            <div class="avatar"><?= e(initials('', $prestataire->getNom())) ?></div>
            <h2><?= e($prestataire->getNom()) ?></h2>
            <div class="muted"><?= e($prestataire->getEmail()) ?></div>
            <div class="badges">
                <span class="badge <?= $prestataire->getStatut() === 'actif' ? 'badge-actif' : 'badge-bloque' ?>"><?= PrestataireModel::statutLabel($prestataire->getStatut()) ?></span>
                <span class="badge badge-client"><?= $prestataire->getNbServices() ?> service<?= $prestataire->getNbServices() > 1 ? 's' : '' ?></span>
            </div>
            <div class="stack">
                <?php if (can('prestataires.manage')): ?>
                    <a class="btn btn-primary btn-block" href="<?= url('admin_prestataire_edit', ['id' => $prestataire->getId()]) ?>"><?= icon('edit') ?> Modifier</a>
                    <form class="js-confirm" method="POST" action="<?= url('admin_prestataire_delete') ?>" data-confirm="Supprimer définitivement ce prestataire ?" data-confirm-label="Supprimer" data-danger="1">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= $prestataire->getId() ?>">
                        <button type="submit" class="btn btn-danger btn-block"><?= icon('trash') ?> Supprimer</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
