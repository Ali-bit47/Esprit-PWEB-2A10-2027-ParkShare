<?php /* Carte d'identité + menu de l'espace personnel (Front Office). Attend : $user, $currentPage */ ?>
<div class="card profile-id">
    <div class="avatar lg"><?= e(initials($user->getPrenom(), $user->getNom())) ?></div>
    <h2><?= e($user->getPrenom() . ' ' . $user->getNom()) ?></h2>
    <div class="muted">@<?= e($user->getUsername()) ?></div>
    <span class="badge badge-<?= e($user->getRole()) ?>"><?= e(role_label($user->getRole())) ?></span>
    <nav class="menu-list">
        <a class="<?= isActive('profile', $currentPage) ?>" href="<?= url('profile') ?>"><?= icon('user') ?> Mon profil</a>
        <a class="<?= isActive('profile_edit', $currentPage) ?>" href="<?= url('profile_edit') ?>"><?= icon('edit') ?> Modifier mes informations</a>
        <a class="<?= isActive('password', $currentPage) ?>" href="<?= url('password') ?>"><?= icon('key') ?> Changer mon mot de passe</a>
        <a href="<?= url('reservations') ?>"><?= icon('calendar') ?> Mes réservations</a>
        <?php if (can('frontoffice')): ?><a class="<?= isActive(['mes_recommandations', 'recommandation_create', 'recommandation_edit'], $currentPage) ?>" href="<?= url('mes_recommandations') ?>"><?= icon('tag') ?> Mes recommandations</a><?php endif; ?>
        <?php if (can('places.publish')): ?><a href="<?= url('places') ?>"><?= icon('parking') ?> Mes places en location</a><?php endif; ?>
    </nav>
</div>
