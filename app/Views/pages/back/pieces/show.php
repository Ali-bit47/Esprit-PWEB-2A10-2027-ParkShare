<?php
/** pages/back/pieces/show.php — fiche d'une pièce, mouvements et historique. Attend : $piece, $movements, $errors, $old */
$id = $piece->getId();
?>
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / <a href="<?= url('admin_pieces') ?>">Pièces & stock</a> / <?= e($piece->getReference()) ?></div>
        <h1><?= e($piece->getNom()) ?></h1>
        <p><?= e($piece->getReference()) ?> · <span class="badge badge-stock-<?= e($piece->getLevel()) ?>"><?= e($piece->levelLabel()) ?></span></p>
    </div>
    <div class="top-actions">
        <a class="btn" href="<?= url('piece_edit', ['id' => $id]) ?>"><?= icon('edit') ?> Modifier</a>
        <a class="btn" href="<?= url('admin_pieces') ?>"><?= icon('arrow-left') ?> Retour</a>
    </div>
</div>

<div class="p">
    <div class="z"><span>Stock actuel</span><b><?= $piece->getQuantite() ?></b></div>
    <div class="z"><span>Seuil d’alerte</span><span><?= $piece->getSeuilAlerte() ?></span></div>
    <div class="z"><span>Prix unitaire</span><span><?= e(PieceModel::money($piece->getPrixUnitaire())) ?></span></div>
    <div class="z"><span>Valeur du stock</span><span><?= e(PieceModel::money($piece->stockValue())) ?></span></div>
    <div class="z"><span>Emplacement</span><span><?= e($piece->getEmplacement() ?: 'Non précisé') ?></span></div>
    <?php if ($piece->getDescription() !== ''): ?>
        <div class="section-title">Description</div>
        <p><?= nl2br(e($piece->getDescription())) ?></p>
    <?php endif; ?>
</div>

<div class="p">
    <div class="section-title">Mouvement de stock</div>
    <form method="POST" action="<?= url('piece_movement') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <div class="form-grid">
            <div class="field">
                <label for="type">Type</label>
                <select class="select <?= invalid($errors, 'type') ?>" id="type" name="type">
                    <?php foreach (PieceModel::TYPE_LABELS as $value => $label): ?>
                        <option value="<?= e($value) ?>" <?= ($old['type'] ?? 'entree') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'type') ?>
            </div>
            <div class="field">
                <label for="quantite">Quantité</label>
                <input class="input <?= invalid($errors, 'quantite') ?>" type="number" id="quantite" name="quantite" min="1" value="<?= old($old, 'quantite', '1') ?>">
                <?= field_error($errors, 'quantite') ?>
            </div>
            <div class="field full">
                <label for="commentaire">Commentaire <span class="muted">(facultatif)</span></label>
                <input class="input <?= invalid($errors, 'commentaire') ?>" type="text" id="commentaire" name="commentaire" maxlength="255" value="<?= old($old, 'commentaire') ?>" placeholder="Ex : livraison fournisseur">
                <?= field_error($errors, 'commentaire') ?>
            </div>
        </div>
        <button type="submit" class="btn btn-primary"><?= icon('check') ?> Enregistrer le mouvement</button>
    </form>
</div>

<div class="p">
    <div class="section-title">Historique</div>
    <?php if (!$movements): ?>
        <p class="muted">Aucun mouvement enregistré.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>Date</th><th>Type</th><th>Quantité</th><th>Par</th><th>Commentaire</th></tr></thead>
                <tbody>
                <?php foreach ($movements as $m): ?>
                    <tr>
                        <td><?= e(format_date($m['created_at'], true)) ?></td>
                        <td><span class="badge badge-<?= e($m['type']) ?>"><?= e(PieceModel::TYPE_LABELS[$m['type']] ?? $m['type']) ?></span></td>
                        <td><?= ($m['type'] === 'sortie' ? '−' : '+') . (int) $m['quantite'] ?></td>
                        <td><?= e(trim(($m['auteur_prenom'] ?? '') . ' ' . ($m['auteur_nom'] ?? '')) ?: 'Compte supprimé') ?></td>
                        <td>
                            <?= e($m['commentaire']) ?>
                            <?php if (!empty($m['entretien_id'])): ?><a href="<?= url('entretien_show', ['id' => (int) $m['entretien_id']]) ?>"><?= e(EntretienModel::code((int) $m['entretien_id'])) ?></a><?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <?php if (AuthController::hasRole('admin')): ?>
        <form class="inline js-confirm" method="POST" action="<?= url('piece_delete') ?>" data-confirm="Supprimer « <?= e($piece->getNom()) ?> » et tout son historique de mouvements ?" data-confirm-label="Supprimer" data-danger="1">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <button type="submit" class="btn btn-danger"><?= icon('trash') ?> Supprimer la pièce</button>
        </form>
    <?php endif; ?>
</div>
