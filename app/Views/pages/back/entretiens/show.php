<?php
/**
 * pages/back/entretiens/show.php — fiche d'une demande : détails, suivi (historique) et actions.
 * Attend : $entretien, $history, $technicians, $parts, $materials (matériel choisi), $works (travaux effectués), $partOptions, $errors, $old
 */
$id = $entretien->getId();
$next = EntretienModel::nextStatuses($entretien->getStatut());
$failedStatus = (string) ($old['statut'] ?? '');
?>
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / <a href="<?= url('admin_entretiens') ?>">Entretiens</a> / <?= e($entretien->getCode()) ?></div>
        <h1><?= e($entretien->getTitre()) ?></h1>
        <p><?= e($entretien->getCode()) ?> · <span class="badge badge-<?= e($entretien->getStatut()) ?>"><?= e($entretien->statusLabel()) ?></span>
           <span class="badge badge-prio-<?= e($entretien->getPriorite()) ?>">Priorité <?= e(mb_strtolower($entretien->priorityLabel())) ?></span></p>
    </div>
    <div class="top-actions">
        <?php if ($entretien->isOpen() && can('interventions.work')): ?>
            <a class="btn" href="<?= url('intervention', ['id' => $id]) ?>"><?= icon('wrench') ?> Espace intervention</a>
        <?php endif; ?>
        <?php if ($entretien->isOpen()): ?>
            <a class="btn" href="<?= url('entretien_edit', ['id' => $id]) ?>"><?= icon('edit') ?> Modifier</a>
        <?php endif; ?>
        <a class="btn" href="<?= url('admin_entretiens') ?>"><?= icon('arrow-left') ?> Retour</a>
    </div>
</div>

<div class="p">
    <div class="z"><span>Élément à réparer</span><b><?= e($entretien->getEquipementNom()) ?></b></div>
    <div class="z"><span>Lieu</span><b><?= e($entretien->getLieu() ?: 'Non précisé') ?></b></div>
    <div class="z"><span>Signalée par</span><span><?= e($entretien->getDemandeurNom() ?: 'Compte supprimé') ?></span></div>
    <div class="z"><span>Signalée le</span><span><?= e(format_date($entretien->getCreatedAt(), true)) ?></span></div>
    <div class="z"><span>Technicien</span><span><?= e($entretien->getTechnicienNom() ?: 'Non assigné') ?></span></div>
    <div class="z"><span>Début de l’intervention</span><span><?= e(format_date($entretien->getDateDebut(), true)) ?></span></div>
    <div class="z"><span>Clôture</span><span><?= e(format_date($entretien->getDateCloture(), true)) ?></span></div>
    <?php if ($entretien->getResultat()): ?>
        <div class="z"><span>Résultat</span><b><?= e(EntretienModel::RESULT_LABELS[$entretien->getResultat()] ?? $entretien->getResultat()) ?></b></div>
    <?php endif; ?>
    <div class="section-title">Description</div>
    <p><?= nl2br(e($entretien->getDescription())) ?></p>
</div>

<?php if ($entretien->isOpen()): ?>
<div class="p">
    <div class="section-title">Assignation</div>
    <form class="toolbar" method="POST" action="<?= url('entretien_assign') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <div class="field grow">
            <label for="assign-tech">Technicien</label>
            <select class="select" id="assign-tech" name="technicien_id">
                <option value="">Sélectionner</option>
                <?php foreach ($technicians as $t): ?>
                    <option value="<?= (int) $t['id'] ?>" <?= $entretien->getTechnicienId() === (int) $t['id'] ? 'selected' : '' ?>><?= e($t['prenom'] . ' ' . $t['nom']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn"><?= icon('user') ?> Assigner</button>
    </form>
</div>

<div class="p">
    <div class="section-title">Faire avancer la demande</div>
    <?php foreach ($next as $to):
        $isStart  = $to === EntretienModel::STATUS_PROGRESS;
        $isDone   = $to === EntretienModel::STATUS_DONE;
        $isCancel = $to === EntretienModel::STATUS_CANCELLED;
        $formErrors = $failedStatus === $to ? $errors : [];
        $formOld    = $failedStatus === $to ? $old : [];
        $label = $isStart ? 'Démarrer l’intervention' : ($isDone ? 'Clôturer la demande' : 'Annuler la demande');
        if ($isStart): ?>
            <div class="step-form">
                <h3>Confirmer la demande</h3>
                <p class="muted">Le technicien confirme la demande, choisit le matériel nécessaire et prend l’intervention en charge.</p>
                <a class="btn btn-primary" href="<?= url('entretien_confirm', ['id' => $id]) ?>"><?= icon('check') ?> Confirmer et choisir le matériel</a>
            </div>
            <?php continue;
        endif;
    ?>
        <form class="step-form<?= $isCancel ? ' js-confirm' : '' ?>" method="POST" action="<?= url('entretien_transition') ?>"
              <?= $isCancel ? 'data-confirm="Annuler la demande ' . e($entretien->getCode()) . ' ?" data-confirm-label="Annuler la demande" data-danger="1"' : '' ?>>
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="statut" value="<?= e($to) ?>">
            <h3><?= e($label) ?></h3>
            <?php if (!empty($formErrors['statut'])): ?><p class="form-message" role="alert"><?= icon('alert') ?> <span><?= e($formErrors['statut']) ?></span></p><?php endif; ?>
            <div class="form-grid">
                <?php if ($isStart): ?>
                    <div class="field">
                        <label for="tech-<?= e($to) ?>">Technicien</label>
                        <select class="select <?= invalid($formErrors, 'technicien_id') ?>" id="tech-<?= e($to) ?>" name="technicien_id">
                            <option value="">Sélectionner</option>
                            <?php foreach ($technicians as $t):
                                $selected = (string) ($formOld['technicien_id'] ?? $entretien->getTechnicienId() ?? '') === (string) $t['id']; ?>
                                <option value="<?= (int) $t['id'] ?>" <?= $selected ? 'selected' : '' ?>><?= e($t['prenom'] . ' ' . $t['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= field_error($formErrors, 'technicien_id') ?>
                    </div>
                <?php endif; ?>
                <?php if ($isDone): ?>
                    <div class="field">
                        <label for="resultat">Résultat de l’intervention</label>
                        <select class="select <?= invalid($formErrors, 'resultat') ?>" id="resultat" name="resultat">
                            <option value="">Sélectionner</option>
                            <?php foreach (EntretienModel::RESULT_LABELS as $value => $text): ?>
                                <option value="<?= e($value) ?>" <?= ($formOld['resultat'] ?? '') === $value ? 'selected' : '' ?>><?= e($text) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= field_error($formErrors, 'resultat') ?>
                    </div>
                <?php endif; ?>
                <div class="field <?= $isCancel ? 'full' : '' ?>">
                    <label for="comment-<?= e($to) ?>">Commentaire <span class="muted">(facultatif)</span></label>
                    <input class="input <?= invalid($formErrors, 'commentaire') ?>" type="text" id="comment-<?= e($to) ?>" name="commentaire" maxlength="1000" value="<?= old($formOld, 'commentaire') ?>">
                    <?= field_error($formErrors, 'commentaire') ?>
                </div>
            </div>
            <button type="submit" class="btn <?= $isCancel ? 'btn-danger' : 'btn-primary' ?>"><?= icon($isCancel ? 'x' : ($isDone ? 'check' : 'wrench')) ?> <?= e($label) ?></button>
        </form>
    <?php endforeach; ?>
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
    <div class="section-title">Travaux effectués</div>
    <?php if (!$works): ?>
        <p class="muted">Le technicien n’a encore noté aucun travail.</p>
    <?php else: ?>
        <ol class="timeline">
            <?php foreach ($works as $w): ?>
                <li>
                    <small class="muted"><?= e(format_date($w['created_at'], true)) ?> · <?= e(trim(($w['technicien_prenom'] ?? '') . ' ' . ($w['technicien_nom'] ?? '')) ?: 'Compte supprimé') ?></small>
                    <p><?= nl2br(e($w['description'])) ?></p>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
</div>

<div class="p">
    <div class="section-title">Pièces utilisées</div>
    <?php if (!$parts): ?>
        <p class="muted">Aucune pièce de rechange déclarée pour cette demande.</p>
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

    <?php if ($partOptions): ?>
        <form class="toolbar" method="POST" action="<?= url('entretien_piece') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <div class="field grow">
                <label for="piece_id">Pièce utilisée</label>
                <select class="select" id="piece_id" name="piece_id">
                    <option value="">Sélectionner</option>
                    <?php foreach ($partOptions as $opt): ?>
                        <option value="<?= (int) $opt['id'] ?>"><?= e($opt['nom'] . ' (' . $opt['reference'] . ') — stock : ' . $opt['quantite']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="piece-qty">Quantité</label>
                <input class="input" type="number" id="piece-qty" name="quantite" min="1" value="1">
            </div>
            <button type="submit" class="btn"><?= icon('plus') ?> Ajouter la pièce</button>
        </form>
    <?php elseif ($entretien->getStatut() === EntretienModel::STATUS_PROGRESS): ?>
        <p class="muted">Aucune pièce disponible en stock.</p>
    <?php endif; ?>
</div>

<div class="p">
    <div class="section-title">Suivi</div>
    <ol class="timeline">
        <?php foreach (array_reverse($history) as $h): ?>
            <li>
                <span class="badge badge-<?= e($h['nouveau_statut']) ?>"><?= e(EntretienModel::STATUS_LABELS[$h['nouveau_statut']] ?? $h['nouveau_statut']) ?></span>
                <small class="muted"><?= e(format_date($h['created_at'], true)) ?> · <?= e(trim(($h['auteur_prenom'] ?? '') . ' ' . ($h['auteur_nom'] ?? '')) ?: 'Compte supprimé') ?></small>
                <?php if ($h['commentaire'] !== ''): ?><p><?= e($h['commentaire']) ?></p><?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>

    <?php if (AuthController::hasRole('admin')): ?>
        <form class="inline js-confirm" method="POST" action="<?= url('entretien_delete') ?>" data-confirm="Supprimer définitivement <?= e($entretien->getCode()) ?> et son historique ?" data-confirm-label="Supprimer" data-danger="1">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <button type="submit" class="btn btn-danger"><?= icon('trash') ?> Supprimer</button>
        </form>
    <?php endif; ?>
</div>
