<?php
/**
 * pages/back/recommandations/show.php — détail + modération d'une recommandation.
 * Attend : $recommandation (RecommandationModel), $services (ServiceModel[]), $errors, $old
 */
$r = $recommandation;
$pending = $r->getStatut() === 'en_attente';
$badge = $r->getStatut() === 'approuvee' ? 'badge-actif' : ($r->getStatut() === 'rejetee' ? 'badge-bloque' : 'badge-client');
?>
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / <a href="<?= url('admin_recommandations') ?>">Recommandations</a> / Examen</div>
        <h1><?= e($r->getTitre()) ?></h1>
        <p>Recommandation n° <?= $r->getId() ?> · envoyée le <?= e(format_date($r->getCreatedAt(), true)) ?></p>
    </div>
    <a class="btn" href="<?= url('admin_recommandations') ?>"><?= icon('arrow-left') ?> Retour à la liste</a>
</div>

<?php if (!empty($errors)): ?>
    <p class="note" style="border:1.5px solid #F6C9C4;color:var(--red)"><?= e($errors['general'] ?? 'Une erreur est survenue.') ?></p>
<?php endif; ?>

<div class="two">
    <div>
        <div class="p">
            <h2>Détail de la recommandation</h2>
            <dl class="dl">
                <dt>Titre proposé</dt><dd><b><?= e($r->getTitre()) ?></b></dd>
                <dt>Description</dt><dd><?= nl2br(e($r->getDescription())) ?></dd>
                <dt>Proposée par</dt><dd><?= e(trim($r->getAuteurPrenom() . ' ' . $r->getAuteurNom())) ?> <small class="muted">(<?= e($r->getAuteurEmail()) ?> · <?= e(role_label($r->getAuteurRole())) ?>)</small></dd>
                <dt>Statut</dt><dd><span class="badge <?= $badge ?>"><?= RecommandationModel::statutLabel($r->getStatut()) ?></span></dd>
                <?php if ($r->getReviewedAt()): ?>
                    <dt>Décision</dt><dd>Le <?= e(format_date($r->getReviewedAt(), true)) ?><?= $r->getRelecteurNom() ? ' par ' . e(trim($r->getRelecteurNom())) : '' ?></dd>
                <?php endif; ?>
                <?php if ($r->getCommentaireRelecteur()): ?>
                    <dt>Commentaire</dt><dd><?= nl2br(e($r->getCommentaireRelecteur())) ?></dd>
                <?php endif; ?>
                <?php if ($r->getServiceId()): ?>
                    <dt>Service au catalogue</dt><dd><a href="<?= url('admin_service_show', ['id' => $r->getServiceId()]) ?>"><?= e($r->getServiceNom()) ?></a></dd>
                <?php endif; ?>
                <dt>Email du client</dt><dd><?= e($r->getEmail()) ?></dd>
                <?php if ($r->getEmailNotifie()): ?>
                    <dt>Email de confirmation</dt><dd><span class="badge badge-actif">Déjà envoyé</span></dd>
                <?php endif; ?>
            </dl>
        </div>

        <?php if ($pending): ?>
            <div class="p" style="margin-top:14px">
                <h2>Décision</h2>
                <form class="js-confirm" method="POST" action="<?= url('admin_recommandation_review') ?>"
                      data-confirm="Valider cette décision ?" data-confirm-label="Confirmer">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $r->getId() ?>">
                    <div class="field">
                        <label for="commentaire_relecteur">Commentaire du relecteur <span class="opt">(obligatoire en cas de rejet)</span></label>
                        <textarea class="input" id="commentaire_relecteur" name="commentaire_relecteur" rows="3" maxlength="1000" placeholder="Motif du rejet, ou précision sur l’approbation…"><?= e($old['commentaire'] ?? '') ?></textarea>
                    </div>
                    <div class="form-actions" style="border:none;padding-top:0">
                        <button type="submit" name="decision" value="rejetee" class="btn btn-danger"><?= icon('x') ?> Rejeter</button>
                        <button type="submit" name="decision" value="approuvee" class="btn btn-primary"><?= icon('check') ?> Approuver</button>
                    </div>
                </form>
            </div>
        <?php elseif ($r->getStatut() === 'approuvee' && !$r->getServiceId()): ?>
            <div class="p" style="margin-top:14px">
                <h2>Ajouter au catalogue des services</h2>

                <div class="section-title">Associer à un service existant</div>
                <?php if (!empty($services)): ?>
                    <form method="POST" action="<?= url('admin_recommandation_link_service') ?>" style="margin-bottom:22px">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= $r->getId() ?>">
                        <div class="form-grid">
                            <div class="field">
                                <label for="service_id">Service existant</label>
                                <select class="select" id="service_id" name="service_id" required>
                                    <?php foreach ($services as $s): /** @var ServiceModel $s */ ?>
                                        <option value="<?= $s->getId() ?>"><?= e($s->getNom()) ?> — <?= number_format($s->getPrix(), 2, ',', ' ') ?> TND / <?= mb_strtolower(ServiceModel::uniteLabel($s->getUnite())) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="field" style="display:flex;align-items:flex-end">
                                <button type="submit" class="btn btn-block"><?= icon('check') ?> Associer</button>
                            </div>
                        </div>
                    </form>
                <?php else: ?>
                    <p class="note">Aucun service n’existe encore au catalogue.</p>
                <?php endif; ?>

                <div class="section-title">Créer un nouveau service</div>
                <form class="js-confirm" method="POST" action="<?= url('admin_recommandation_create_service') ?>"
                      data-confirm="Créer le service « <?= e($r->getTitre()) ?> » au catalogue ?" data-confirm-label="Créer">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $r->getId() ?>">
                    <div class="form-grid">
                        <div class="field">
                            <label for="prix">Prix de base (TND)</label>
                            <input class="input" type="number" id="prix" name="prix" value="<?= e($old['prix'] ?? '0.00') ?>" step="0.01" min="0" max="999999.99">
                        </div>
                        <div class="field">
                            <label for="unite">Unité</label>
                            <select class="select" id="unite" name="unite">
                                <?php foreach (ServiceModel::UNITES as $unite): ?>
                                    <option value="<?= e($unite) ?>" <?= ($old['unite'] ?? 'forfait') === $unite ? 'selected' : '' ?>><?= ServiceModel::uniteLabel($unite) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <p class="note">Le service sera créé avec le titre et la description de la recommandation. Si un service du même nom existe déjà, la création sera refusée : associez-le plutôt ci-dessus.</p>
                    <div class="form-actions" style="border:none;padding-top:0">
                        <button type="submit" class="btn btn-primary"><?= icon('plus') ?> Créer le service</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>

    <div>
        <div class="p idcard">
            <div class="avatar"><?= e(initials('', $r->getTitre())) ?></div>
            <h2><?= e($r->getTitre()) ?></h2>
            <div class="muted">par <?= e(trim($r->getAuteurPrenom() . ' ' . $r->getAuteurNom())) ?></div>
            <div class="badges">
                <span class="badge <?= $badge ?>"><?= RecommandationModel::statutLabel($r->getStatut()) ?></span>
            </div>
            <div class="stack">
                <?php if ($r->getServiceId()): ?>
                    <a class="btn btn-primary btn-block" href="<?= url('admin_service_show', ['id' => $r->getServiceId()]) ?>"><?= icon('tag') ?> Voir le service</a>
                <?php elseif ($r->getStatut() === 'approuvee'): ?>
                    <a class="btn btn-primary btn-block" href="<?= url('admin_service_create') ?>"><?= icon('plus') ?> Service créé manuellement</a>
                    <p class="note" style="text-align:left">Ou associez / créez le service depuis le panneau « Ajouter au catalogue ».</p>
                <?php endif; ?>
                <?php if ($r->getStatut() === 'approuvee' && !$r->getEmailNotifie()): ?>
                    <form class="js-confirm" method="POST" action="<?= url('admin_recommandation_resend_email') ?>"
                          data-confirm="Renvoyer l'email de confirmation au client ?" data-confirm-label="Renvoyer">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= $r->getId() ?>">
                        <button type="submit" class="btn btn-primary btn-block"><?= icon('reset') ?> Renvoyer l'email</button>
                    </form>
                <?php endif; ?>
                <a class="btn btn-block" href="<?= url('admin_recommandations', ['statut' => $r->getStatut()]) ?>"><?= icon('search') ?> Même statut</a>
            </div>
        </div>
    </div>
</div>
