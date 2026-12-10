<?php
/**
 * pages/back/dashboard.php — tableau de bord du Back Office.
 * Attend : $stats (compteurs réels de la table users), $latest (UserModel[])
 * Les blocs marqués « DÉMO » seront branchés par chaque membre sur son module.
 */
$me = current_user();
$total = max(1, $stats['total']);
$roleColors = ['client' => '#E8623D', 'proprietaire' => '#F3C4B4', 'technicien' => '#7C93C3', 'admin' => '#26323A'];
?>
<div class="top">
    <div>
        <h1>Tableau de bord</h1>
        <p>Bonjour <?= e($me['prenom']) ?> · Vue d’ensemble de la plateforme · Grand Tunis</p>
    </div>
    <?php if (can('users.create')): ?>
        <a class="btn btn-primary" href="<?= url('user_create') ?>"><?= icon('user-plus') ?> Ajouter un utilisateur</a>
    <?php endif; ?>
</div>

<?php if (can('users.view')): ?>
<div class="k">
    <div class="t live"><small>Utilisateurs inscrits</small><b><?= number_format($stats['total'], 0, ',', ' ') ?></b><i>+<?= $stats['nouveaux'] ?> ce mois</i></div>
</div>
<div class="row">
        <!-- Bloc réel : module Gestion des utilisateurs -->
        <div class="p">
            <h2>Utilisateurs <span class="livetag">EN DIRECT</span><a href="<?= url('users') ?>">Gérer</a></h2>
            <div class="rolebar">
                <?php foreach ($roleColors as $role => $color): ?>
                    <i style="width:<?= round($stats[$role] / $total * 100, 1) ?>%;background:<?= $color ?>"></i>
                <?php endforeach; ?>
            </div>
            <div class="sum">
                <?php foreach (['client', 'proprietaire', 'technicien', 'admin'] as $role): ?>
                    <div><b><?= $stats[$role] ?></b><?= e(role_label($role)) ?>s</div>
                <?php endforeach; ?>
            </div>
            <?php foreach (array_slice($latest, 0, 3) as $u): ?>
                <div class="tk">
                    <div><b><?= e($u->getPrenom() . ' ' . $u->getNom()) ?></b><small><?= e($u->getEmail()) ?> · inscrit le <?= e(format_date($u->getCreatedAt())) ?></small></div>
                    <span class="badge badge-<?= e($u->getStatut() === 'bloque' ? 'bloque' : $u->getRole()) ?>"><?= e($u->getStatut() === 'bloque' ? 'Bloqué' : role_label($u->getRole())) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
</div>
<?php endif; ?>
