<?php
$etat = $controle['etat'];
$details = in_array($etat, ['valide', 'utilise'], true);
[$libelle, $icone] = match (true) {
    $arriveeValidee => ['Arrivée validée', '✓'],
    $etat === 'valide' => ['Billet valide', '✓'],
    $etat === 'utilise' => ['Billet déjà utilisé', '◷'],
    $etat === 'annule' => ['Billet annulé', '×'],
    default => ['Billet invalide', '×'],
};
$ton = $arriveeValidee ? 'valide' : $etat;
?>
<header class="controle-marque"><img src="../../app/Views/assets/img/logo.png" alt="ParkShare"></header>
<?php if ($details): ?>
<img class="controle-photo" src="<?= e(photoEvenement($controle)) ?>" alt="">
<?php endif ?>
<section class="controle-corps" <?php if ($details && $controle['arrive_le']): ?>
  data-arrivee-reservation="<?= (int) $controle['reservation_id'] ?>"
  data-arrivee-heure="<?= e(date('H \h i', strtotime($controle['arrive_le']))) ?>"
<?php endif ?>>
  <h2 id="titre-controle-billet" tabindex="-1">Contrôle des billets</h2>
  <p class="controle-statut controle-statut-<?= e($ton) ?>" role="status"><span aria-hidden="true"><?= e($icone) ?></span> <?= e($libelle) ?></p>
  <?php if ($details): ?>
    <ul class="controle-infos">
      <li><?= e($controle['titre']) ?></li>
      <li><?= e(($controle['adresse_lieu'] ?? '') ?: $controle['lieu']) ?></li>
      <?php if ($controle['parking_id']): ?><li><?= e(nomAfficheParking((int) $controle['parking_id'], $controle)) ?></li><?php endif ?>
      <li><?= e(dateLisible($controle['date_debut'])) ?></li>
    </ul>
    <p class="controle-places"><?= $controle['places'] ? e(implode(' / ', $controle['places'])) : 'Place non attribuée' ?></p>
    <?php if ($controle['arrive_le']): ?><p class="controle-arrivee">Arrivée validée à <?= e(date('H \h i', strtotime($controle['arrive_le']))) ?></p><?php endif ?>
  <?php else: ?>
    <p><?= $etat === 'annule' ? 'Cette réservation a été annulée.' : 'Ce code ne correspond à aucun billet actif pour cet événement.' ?></p>
  <?php endif ?>
  <button type="button" class="<?= $etat === 'valide' ? '' : 'secondaire' ?>" data-controle-action="<?= $etat === 'valide' ? 'valider' : 'suivant' ?>">
    <?= $etat === 'valide' ? 'Valider l’arrivée' : 'Scanner un autre billet' ?>
  </button>
  <p class="controle-erreur" role="status"></p>
</section>
