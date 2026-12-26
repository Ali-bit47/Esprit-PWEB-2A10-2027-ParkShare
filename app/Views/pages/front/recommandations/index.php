<?php /* pages/front/recommandations/index.php — « Mes recommandations ». Attend : $recommandations (RecommandationModel[]), $user */ $currentPage = 'mes_recommandations'; ?>
<div class="wrap page">
    <div class="page-head">
        <div><h1>Mes recommandations</h1><p>Suggérez un nouveau service et suivez son examen par l’équipe ParkShare.</p></div>
        <a class="btn btn-primary" href="<?= url('recommandation_create') ?>"><?= icon('plus') ?> Nouvelle recommandation</a>
    </div>
    <div class="profile-grid">
        <?php require __DIR__ . '/../_profile_menu.php'; ?>
        <div>
            <?php if (!$recommandations): ?>
                <div class="card empty" style="text-align:center;padding:36px 10px">
                    <?= icon('tag', 24) ?>
                    <p style="margin-top:8px">Vous n’avez encore envoyé aucune recommandation.</p>
                    <p class="muted" style="margin-top:6px">Un service vous manque ? Proposez-le, nous l’étudierons.</p>
                </div>
            <?php else: ?>
                <?php foreach ($recommandations as $r): /** @var RecommandationModel $r */ ?>
                    <?php $pending = $r->getStatut() === 'en_attente'; ?>
                    <div class="card" style="margin-bottom:14px">
                        <div class="page-head" style="margin-bottom:8px">
                            <div>
                                <h2 style="font-size:18px"><?= e($r->getTitre()) ?></h2>
                                <p class="muted" style="font-size:12px">Envoyée le <?= e(format_date($r->getCreatedAt(), true)) ?></p>
                            </div>
                            <span class="badge <?= $r->getStatut() === 'approuvee' ? 'badge-actif' : ($r->getStatut() === 'rejetee' ? 'badge-bloque' : 'badge-client') ?>"><?= RecommandationModel::statutLabel($r->getStatut()) ?></span>
                        </div>
                        <p><?= nl2br(e($r->getDescription())) ?></p>
                        <?php if ($r->getCommentaireRelecteur()): ?>
                            <p class="note" style="margin-top:12px"><b>Commentaire de l’équipe<?= $r->getRelecteurNom() ? ' (' . e(trim($r->getRelecteurNom())) . ')' : '' ?> :</b><br><?= nl2br(e($r->getCommentaireRelecteur())) ?></p>
                        <?php endif; ?>
                        <?php if ($r->getStatut() === 'approuvee' && $r->getServiceId()): ?>
                            <p style="margin-top:12px"><?= icon('check-circle', 16) ?> Ce service est maintenant disponible : <a href="<?= url('service_show', ['id' => $r->getServiceId()]) ?>"><b><?= e($r->getServiceNom()) ?></b></a></p>
                        <?php elseif ($r->getStatut() === 'approuvee'): ?>
                            <p class="muted" style="margin-top:12px"><?= icon('check-circle', 16) ?> Recommandation approuvée — le service sera bientôt ajouté au catalogue.</p>
                        <?php endif; ?>
                        <?php if ($pending): ?>
                            <div style="display:flex;gap:8px;margin-top:14px">
                                <a class="btn btn-sm" href="<?= url('recommandation_edit', ['id' => $r->getId()]) ?>"><?= icon('edit', 14) ?> Modifier</a>
                                <form class="inline js-confirm" method="POST" action="<?= url('recommandation_delete') ?>"
                                      data-confirm="Supprimer cette recommandation ?" data-confirm-label="Supprimer" data-danger="1">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= $r->getId() ?>">
                                    <button type="submit" class="btn btn-sm btn-danger"><?= icon('trash', 14) ?> Supprimer</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
