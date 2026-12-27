<?php
/**
 * pages/back/interventions/show.php — fiche de travail du technicien :
 * il confirme la demande (matériel choisi), note les travaux effectués (CRUD), choisit les pièces et clôture.
 * Attend : $entretien, $parts, $catalog, $materials (matériel choisi), $works (travaux), $workOld,
 *          $errors, $old (quantités saisies : id pièce => quantité)
 */
$id = $entretien->getId();
$inProgress = $entretien->getStatut() === EntretienModel::STATUS_PROGRESS;
$waiting    = $entretien->getStatut() === EntretienModel::STATUS_PENDING;
?>
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / <a href="<?= url('mes_interventions') ?>">Mes interventions</a> / <?= e($entretien->getCode()) ?></div>
        <h1><?= e($entretien->getTitre()) ?></h1>
        <p><?= e($entretien->getCode()) ?> · <span class="badge badge-<?= e($entretien->getStatut()) ?>"><?= e($entretien->statusLabel()) ?></span>
           <span class="badge badge-prio-<?= e($entretien->getPriorite()) ?>">Priorité <?= e(mb_strtolower($entretien->priorityLabel())) ?></span></p>
    </div>
    <div class="top-actions">
        <a class="btn" href="<?= url('entretien_show', ['id' => $id]) ?>"><?= icon('eye') ?> Fiche complète</a>
        <a class="btn" href="<?= url('mes_interventions') ?>"><?= icon('arrow-left') ?> Retour</a>
    </div>
</div>

<div class="p">
    <div class="z"><span>Élément à réparer</span><b><?= e($entretien->getEquipementNom()) ?></b></div>
    <div class="z"><span>Lieu</span><b><?= e($entretien->getLieu() ?: 'Non précisé') ?></b></div>
    <div class="z"><span>Technicien</span><span><?= e($entretien->getTechnicienNom() ?: 'Non assigné') ?></span></div>
    <div class="section-title">Panne signalée</div>
    <p><?= nl2br(e($entretien->getDescription())) ?></p>
</div>

<?php if ($waiting): ?>
<div class="p">
    <div class="section-title">Étape 1 · Confirmer la demande</div>
    <p class="muted">Confirmez le signalement et choisissez le matériel dont vous avez besoin : la demande passera « en cours » et vous sera assignée.</p>
    <a class="btn btn-primary" href="<?= url('entretien_confirm', ['id' => $id]) ?>"><?= icon('check') ?> Confirmer et choisir le matériel</a>
</div>
<?php endif; ?>

<div class="p">
    <div class="section-title">Matériel choisi</div>
    <?php if (!$materials): ?>
        <p class="muted">Aucun matériel choisi pour cette demande.</p>
    <?php else: ?>
        <ul class="plain-list">
            <?php foreach ($materials as $m): ?><li><?= e($m['nom']) ?> <small class="muted">(<?= e($m['reference']) ?>)</small></li><?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>

<div class="p">
    <div class="section-title">Étape 2 · Travaux effectués</div>
    <?php if (!$works): ?>
        <p class="muted">Aucun travail noté pour le moment. Dites ce que vous avez fait pour réparer le problème.</p>
    <?php endif; ?>
    <?php foreach ($works as $w): ?>
        <div class="work-item">
            <div>
                <small class="muted"><?= e(format_date($w['created_at'], true)) ?> · <?= e(trim(($w['technicien_prenom'] ?? '') . ' ' . ($w['technicien_nom'] ?? '')) ?: 'Compte supprimé') ?></small>
                <p><?= nl2br(e($w['description'])) ?></p>
            </div>
            <?php if ($inProgress): ?>
                <div class="actions">
                    <a class="btn btn-icon" href="<?= url('travail_edit', ['id' => (int) $w['id']]) ?>" title="Modifier" aria-label="Modifier ce travail"><?= icon('edit') ?></a>
                    <form class="inline js-confirm" method="POST" action="<?= url('travail_delete') ?>" data-confirm="Supprimer ce travail ?" data-confirm-label="Supprimer" data-danger="1">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $w['id'] ?>">
                        <button type="submit" class="btn btn-icon btn-danger" title="Supprimer" aria-label="Supprimer ce travail"><?= icon('trash') ?></button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <?php if ($inProgress): ?>
        <form method="POST" action="<?= url('travail_create') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <div class="field full">
                <label for="travail">Ajouter un travail effectué</label>
                <textarea class="input <?= invalid($errors, 'travail') ?>" id="travail" name="description" rows="3" maxlength="1000" placeholder="Ex : remplacement du moteur de la barrière, réglage du capteur…"><?= e($workOld['description'] ?? '') ?></textarea>
                <?= field_error($errors, 'travail') ?>
            </div>
            <button type="submit" class="btn btn-primary"><?= icon('plus') ?> Enregistrer le travail</button>
        </form>
    <?php elseif (!$waiting): ?>
        <p class="muted">La demande est clôturée : les travaux ne se modifient plus.</p>
    <?php else: ?>
        <p class="muted">Confirmez d’abord la demande pour noter les travaux.</p>
    <?php endif; ?>
</div>

<div class="p">
    <div class="section-title">Pièces déjà utilisées</div>
    <?php if (!$parts): ?>
        <p class="muted">Aucune pièce enregistrée pour cette demande.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>Pièce</th><th>Quantité</th><th>Prix unitaire</th><th>Coût</th></tr></thead>
                <tbody>
                <?php $total = 0.0; foreach ($parts as $part): $total += (float) $part['cout']; ?>
                    <tr>
                        <td><?= e($part['nom']) ?><br><small class="muted"><?= e($part['reference']) ?></small></td>
                        <td><?= (int) $part['quantite'] ?></td>
                        <td><?= e(PieceModel::money((float) $part['prix_unitaire'])) ?></td>
                        <td><?= e(PieceModel::money((float) $part['cout'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr><td colspan="3"><b>Coût des pièces</b></td><td><b><?= e(PieceModel::money($total)) ?></b></td></tr>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="p">
    <div class="section-title">Étape 3 · Pièces de rechange utilisées</div>
    <?php if (!$inProgress): ?>
        <p class="muted">Le choix des pièces est possible quand la demande est « en cours ».</p>
    <?php elseif (!$catalog): ?>
        <p class="muted">Le catalogue de pièces est vide ou le module Pièces n’est pas installé.</p>
    <?php else: ?>
        <form method="POST" action="<?= url('entretien_pieces') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <?php if (!empty($errors['selection'])): ?>
                <p class="form-message" role="alert"><?= icon('alert') ?> <span><?= e($errors['selection']) ?></span></p>
            <?php endif; ?>
            <p class="muted">Saisissez la quantité pour chaque pièce nécessaire. Laissez vide les autres. Le stock diminue à la validation.</p>
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>Pièce</th><th>Emplacement</th><th>Stock</th><th>Prix unitaire</th><th>Quantité</th></tr></thead>
                    <tbody>
                    <?php foreach ($catalog as $c):
                        $pid   = (int) $c['id'];
                        $stock = (int) $c['quantite'];
                        $level = PieceModel::level($stock, (int) $c['seuil_alerte']);
                    ?>
                        <tr>
                            <td><?= e($c['nom']) ?><br><small class="muted"><?= e($c['reference']) ?></small></td>
                            <td><?= e($c['emplacement'] ?: '—') ?></td>
                            <td><?= $stock ?> <span class="badge badge-stock-<?= e($level) ?>"><?= e(PieceModel::LEVEL_LABELS[$level]) ?></span></td>
                            <td><?= e(PieceModel::money((float) $c['prix_unitaire'])) ?></td>
                            <td>
                                <input class="input" type="number" name="qty[<?= $pid ?>]" id="qty-<?= $pid ?>" min="0" max="<?= $stock ?>"
                                       placeholder="0" aria-label="Quantité de <?= e($c['nom']) ?>"
                                       value="<?= e((string) ($old[$pid] ?? '')) ?>" <?= $stock < 1 ? 'disabled' : '' ?>>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <button type="submit" class="btn btn-primary"><?= icon('check') ?> Valider les pièces choisies</button>
        </form>
    <?php endif; ?>
</div>

<?php if ($inProgress): ?>
<div class="p">
    <div class="section-title">Étape 4 · Terminer</div>
    <form method="POST" action="<?= url('entretien_transition') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <input type="hidden" name="statut" value="<?= e(EntretienModel::STATUS_DONE) ?>">
        <input type="hidden" name="from" value="intervention">
        <p class="muted">Quand la réparation est faite et que vos travaux sont notés, clôturez la demande.</p>
        <div class="form-grid">
            <div class="field">
                <label for="resultat">Résultat de l’intervention</label>
                <select class="select" id="resultat" name="resultat" required>
                    <option value="">Sélectionner</option>
                    <?php foreach (EntretienModel::RESULT_LABELS as $value => $text): ?>
                        <option value="<?= e($value) ?>"><?= e($text) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="commentaire">Commentaire <span class="muted">(facultatif)</span></label>
                <input class="input" type="text" id="commentaire" name="commentaire" maxlength="1000">
            </div>
        </div>
        <button type="submit" class="btn btn-primary"><?= icon('check') ?> Clôturer la demande</button>
    </form>
</div>
<?php endif; ?>
