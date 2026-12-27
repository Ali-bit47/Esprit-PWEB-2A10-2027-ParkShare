<?php
  // Contenu de la carte agrandie. Il attend dans la page : rien à charger au clic.
  $dureeFiche = dureeEvenement($item->getDateDebut(), $item->dateFin);
  $finFiche = $item->dateFin ? new DateTimeImmutable($item->dateFin) : null;
  $memeJourFiche = $finFiche && ($finFiche->format('Y-m-d') === $dateCarte->format('Y-m-d') || $finFiche->getTimestamp() - $dateCarte->getTimestamp() < 86400);
  $joursFiche = ['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche'];
?>
<template class="fiche-modele">
  <p class="fiche-surtitre"><?= e(categoriesEvenements()[categorieEvenement($item)] === 'Autre' ? 'Événement' : categoriesEvenements()[categorieEvenement($item)]) ?></p>
  <h2 id="fiche-modale-titre"><?= e($item->getTitre()) ?></h2>
  <div class="fiche-texte">
    <p><?= e(descriptionEvenement($item)) ?></p>
    <?php if ($item->infosPratiques !== ''): ?><p><b>À savoir :</b> <?= e($item->infosPratiques) ?></p><?php endif ?>
    <?php if ($item->organisateur !== ''): ?><p><b>Organisé par</b> <?= e($item->organisateur) ?></p><?php endif ?>
  </div>
  <dl class="fiche-faits">
    <div>
      <dt><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 6-8 11-8 11s-8-5-8-11a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>Lieu</dt>
      <dd><?= e($item->getLieu()) ?><?php if ($item->adresse !== '' && $item->adresse !== $item->getLieu()): ?><small><?= e($item->adresse) ?></small><?php endif ?></dd>
    </div>
    <div>
      <dt><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/></svg>Durée</dt>
      <dd><?= e($dureeFiche ?: 'Non précisée') ?><small><?= e($dateCarte->format('H \h i')) ?><?php if ($finFiche && $dureeFiche): ?> – <?= e($finFiche->format($memeJourFiche ? 'H \h i' : 'd/m, H \h i')) ?><?php endif ?></small></dd>
    </div>
    <div>
      <dt><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="6" width="16" height="15" rx="2"/><path d="M8 3v6m8-6v6M4 11h16"/></svg>Date</dt>
      <dd><?= e($dateCarte->format('j') . ' ' . $moisCarte[(int) $dateCarte->format('n') - 1]) ?><small><?= e($joursFiche[(int) $dateCarte->format('N') - 1] . ($dateCarte->format('Y') === date('Y') ? '' : ' · ' . $dateCarte->format('Y'))) ?></small></dd>
    </div>
    <div>
      <dt><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="4"/><path d="M10 16.5v-9h2.8a2.7 2.7 0 0 1 0 5.4H10"/></svg>Places restantes</dt>
      <dd><?= $reste ?: 'Complet' ?><small>sur <?= $item->getCapacite() ?> au total</small></dd>
    </div>
  </dl>
  <div class="fiche-pied">
    <?php if (in_array($monStatut, ['confirmee', 'en_attente'], true)): ?>
      <a class="bouton" href="?page=reservations"><?= $monStatut === 'confirmee' ? 'Voir ma réservation' : 'Vous êtes en attente' ?></a>
    <?php else: ?>
      <a class="bouton" href="?page=detail&amp;id=<?= (int) $item->getId() ?>&amp;reserver=1&amp;places=<?= $placesIA ?>&amp;entree=<?= (int) $entreeIA ?>"><?= $reste ? 'Réserver ma place' : 'Rejoindre la liste d’attente' ?></a>
    <?php endif ?>
    <a class="fiche-page" href="?page=detail&amp;id=<?= (int) $item->getId() ?>">Programme et parking</a>
    <?php $creditEvenement = $item->creditPhoto; require __DIR__ . '/credit-photo-evenement.php'; ?>
  </div>
</template>
