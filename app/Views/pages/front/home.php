<?php $me = current_user(); ?>
<section class="wrap home-section">
    <div class="home-intro">
        <h1>ParkShare</h1>
        <p class="sub"><?= $me ? 'Bonjour ' . e($me['prenom']) . '.' : 'Découvrez les événements et réservez vos places.' ?></p>
        <a class="btn btn-primary" href="evenements/public/index.php?page=evenements">Voir les événements</a>
    </div>
</section>