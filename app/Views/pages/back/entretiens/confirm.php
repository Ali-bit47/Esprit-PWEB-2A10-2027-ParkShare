<?php
/**
 * pages/back/entretiens/confirm.php — le technicien confirme un signalement et choisit le matériel nécessaire.
 * Attend : $entretien, $materials (matériel disponible), $technicians (liste vide pour un technicien), $chosen (ids cochés), $errors
 */
$id = $entretien->getId();
?>
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / <a href="<?= url('admin_entretiens') ?>">Entretiens</a> / Confirmer <?= e($entretien->getCode()) ?></div>
        <h1>Confirmer la demande <?= e($entretien->getCode()) ?></h1>
        <p>Vérifiez le signalement, choisissez le matériel dont vous avez besoin, puis confirmez : la demande passe « en cours » et vous en êtes responsable.</p>
    </div>
    <div class="top-actions">
        <a class="btn" href="<?= url('admin_entretiens') ?>"><?= icon('arrow-left') ?> Retour</a>
    </div>
</div>

<div class="p">
    <div class="z"><span>Élément à réparer</span><b><?= e($entretien->getEquipementNom()) ?></b></div>
    <div class="z"><span>Lieu</span><b><?= e($entretien->getLieu() ?: 'Non précisé') ?></b></div>
    <div class="z"><span>Signalée par</span><span><?= e($entretien->getDemandeurNom() ?: 'Compte supprimé') ?> · <?= e(format_date($entretien->getCreatedAt(), true)) ?></span></div>
    <div class="z"><span>Priorité</span><span class="badge badge-prio-<?= e($entretien->getPriorite()) ?>"><?= e($entretien->priorityLabel()) ?></span></div>
    <div class="section-title"><?= e($entretien->getTitre()) ?></div>
    <p><?= nl2br(e($entretien->getDescription())) ?></p>
</div>

<form method="POST" action="<?= url('entretien_confirm', ['id' => $id]) ?>">
    <?= csrf_field() ?>
    <div class="p">
        <div class="section-title">Matériel nécessaire pour réparer</div>
        <?php if (!$materials): ?>
            <p class="muted">Aucun matériel disponible dans le module « Matériel & catégories ». Vous pouvez confirmer sans matériel.</p>
        <?php else: ?>
            <p class="muted">Cochez le matériel que vous allez utiliser (facultatif).</p>
            <div class="check-list">
                <?php foreach ($materials as $m): $mid = (int) $m['id']; ?>
                    <label class="check-item" for="mat-<?= $mid ?>">
                        <input type="checkbox" id="mat-<?= $mid ?>" name="materiel[]" value="<?= $mid ?>" <?= in_array($mid, $chosen, true) ? 'checked' : '' ?>>
                        <span><?= e($m['nom']) ?> <small class="muted">(<?= e($m['reference']) ?>)</small></span>
                    </label>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($technicians): ?>
            <div class="field">
                <label for="technicien_id">Technicien responsable</label>
                <select class="select <?= invalid($errors, 'technicien_id') ?>" id="technicien_id" name="technicien_id">
                    <option value="">Sélectionner</option>
                    <?php foreach ($technicians as $t):
                        $selected = (string) ($_POST['technicien_id'] ?? $entretien->getTechnicienId() ?? '') === (string) $t['id']; ?>
                        <option value="<?= (int) $t['id'] ?>" <?= $selected ? 'selected' : '' ?>><?= e($t['prenom'] . ' ' . $t['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'technicien_id') ?>
            </div>
        <?php endif; ?>

        <div class="form-actions">
            <a class="btn" href="<?= url('admin_entretiens') ?>"><?= icon('x') ?> Annuler</a>
            <button type="submit" class="btn btn-primary"><?= icon('check') ?> OK, confirmer la demande</button>
        </div>
    </div>
</form>
