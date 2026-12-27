<?php
  // Réservation de plusieurs places : un seul bouton, qui ouvre un billet par place. Attend $item et $billetsItem.
  $nombreBillets = count($billetsItem);
  $billetsUtilises = count(array_filter(array_column($billetsItem, 'arrive_le')));
  $idBillets = 'billets-' . (int) $item['reservation_id'];
?>
<section class="reservation-billet reservation-billets" id="billet-<?= (int) $item['id'] ?>" aria-label="Mes billets">
  <div class="billet-talon">
    <h3><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7h18v3a2 2 0 0 0 0 4v3H3v-3a2 2 0 0 0 0-4zM15 8v2m0 4v2"/></svg> Mes billets</h3>
    <p class="billet-titre"><?= e($item['titre']) ?></p>
    <p><?= e(dateLisible($item['date_debut'])) ?></p>
    <p class="billet-places"><?= $nombreBillets ?> billets</p>
  </div>
  <div class="billet-corps">
    <?php if ($billetsUtilises): ?><p class="billet-arrivee"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg><span><?= $billetsUtilises === $nombreBillets ? 'Tous les billets sont utilisés' : $billetsUtilises . ' sur ' . $nombreBillets . ($billetsUtilises > 1 ? ' utilisés' : ' utilisé') ?></span></p><?php endif ?>
    <div class="billets-eventail" aria-hidden="true">
      <?php foreach (array_slice($billetsItem, 0, 3) as $apercu): ?><span><svg viewBox="0 0 48 48"><path d="M5 5h15v15H5zM28 5h15v15H28zM5 28h15v15H5zM10.500 10.500h4v4h-4zM33.500 10.500h4v4h-4zM10.500 33.500h4v4h-4zM28 28h6v6h-6zM38 28h5v6M28 39v4h6M39 38h4v5h-4z"/></svg><b><?= e($apercu['numero'] === null ? (string) $apercu['position'] : nomPlace((int) $apercu['numero'])) ?></b></span><?php endforeach ?>
    </div>
    <button type="button" class="billets-ouvrir" data-voir-billets="<?= $idBillets ?>">Voir mes billets</button>
  </div>
</section>
<dialog class="mes-billets" id="<?= $idBillets ?>" aria-labelledby="titre-<?= $idBillets ?>">
  <header>
    <div>
      <h2 id="titre-<?= $idBillets ?>"><?= e($item['titre']) ?></h2>
      <p><?= e(dateLisible($item['date_debut'])) ?> · <?= $nombreBillets ?> billets</p>
    </div>
    <form method="dialog"><button aria-label="Fermer les billets" title="Fermer"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button></form>
  </header>
  <div class="mes-billets-grille" style="--billets:<?= min(4, $nombreBillets) ?>">
    <?php foreach ($billetsItem as $billetPlace) require __DIR__ . '/billet-reservation.php'; ?>
  </div>
</dialog>
