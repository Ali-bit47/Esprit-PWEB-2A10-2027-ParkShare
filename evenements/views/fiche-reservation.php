<aside class="reservation-fiche" aria-label="Détails de l’événement">
      <?php if ($evenementFiche['titre'] === 'Mariage' && lieuNormalise($evenementFiche['lieu']) === 'sidi bou said'): ?>
        <div class="reservation-fiche-photo photo-reference-mariage" role="img" aria-label="Terrasse de mariage à Sidi Bou Saïd"></div>
      <?php else: ?>
        <img class="reservation-fiche-photo" src="<?= e(photoEvenement($evenementFiche)) ?>" alt="">
      <?php endif ?>
      <h1><?= e($evenementFiche['titre']) ?></h1>
      <p><span aria-hidden="true">⌖</span> <?= e(($evenementFiche['adresse_lieu'] ?? '') ?: $evenementFiche['lieu']) ?></p>
      <p><span aria-hidden="true">▦</span> <?= e((new DateTimeImmutable($evenementFiche['date_debut']))->format('d/m/Y à H \h i')) ?><?php if (!empty($evenementFiche['date_fin'])):
        $finFiche = new DateTimeImmutable($evenementFiche['date_fin']);
        $memeJour = $finFiche->format('Y-m-d') === substr($evenementFiche['date_debut'], 0, 10);
      ?> → <?= e($finFiche->format($memeJour ? 'H \h i' : 'd/m/Y à H \h i')) ?><?php endif ?></p>
      <?php if ($dureeFiche = dureeEvenement($evenementFiche['date_debut'], $evenementFiche['date_fin'] ?? null)): ?><p><span aria-hidden="true">◷</span> Durée : <?= e($dureeFiche) ?></p><?php endif ?>
      <strong><?= e($indicationPlaces) ?></strong>
      <?php $options = json_decode($evenementFiche['options_publiques'] ?? '{}', true) ?: []; ?>
      <?php $creditEvenement = $options['credit_photo'] ?? null; require __DIR__ . '/credit-photo-evenement.php'; ?>
        <section class="fiche-infos-publiques">
          <h2>À propos de l’événement</h2>
          <?php if (!empty($evenementFiche['organisateur_public'])): ?><p><b>Organisé par</b> <?= e($evenementFiche['organisateur_public']) ?></p><?php endif ?>
          <p><?= e(trim($evenementFiche['description'] ?? '') ?: descriptionLocale($evenementFiche['titre'], $evenementFiche['categorie'] ?? '', $evenementFiche['lieu'])) ?></p>
          <?php if (!empty($evenementFiche['infos_pratiques'])): ?><h3>Infos pratiques</h3><p><?= e($evenementFiche['infos_pratiques']) ?></p><?php endif ?>
          <?php foreach ([
            ($options['acces_evenement'] ?? '') === 'gratuit' ? 'Entrée gratuite' : (($options['acces_evenement'] ?? '') === 'payant' ? 'Entrée payante' : (($options['acces_evenement'] ?? '') === 'invitation' ? 'Sur invitation' : '')),
            ['tout-public'=>'Tout public', 'familles'=>'En famille', 'enfants'=>'Enfants', 'adultes'=>'Adultes'][$options['public_evenement'] ?? ''] ?? '',
            !empty($options['acces_pmr']) ? 'Accès PMR confirmé' : '',
          ] as $info): ?><?php if ($info): ?><p><?= e($info) ?></p><?php endif ?><?php endforeach ?>
          <?php if (!empty($options['programme'])): ?>
            <h3>Programme</h3>
            <ul><?php foreach (preg_split('/\R/u', $options['programme'], -1, PREG_SPLIT_NO_EMPTY) as $etape): ?><li><?= e($etape) ?></li><?php endforeach ?></ul>
          <?php endif ?>
          <?php if (!empty($options['description_ar'])): ?><p dir="rtl" lang="ar"><?= e($options['description_ar']) ?></p><?php endif ?>
          <?php if (preg_match('~^https?://~i', $options['lien_inscription'] ?? '')): ?>
            <p><a href="<?= e($options['lien_inscription']) ?>" target="_blank" rel="noopener noreferrer">S’inscrire à l’événement ↗</a></p>
          <?php endif ?>
        </section>
      <?php if ($parkingPlan): ?>
        <div class="reservation-fiche-parking">
          <?php $visuel = visuelParking((int) $parkingPlan['parking_id'], (int) $parkingPlan['niveaux'], $parkingPlan['ville'] ?? $evenementFiche['lieu']); ?>
          <img src="<?= e($visuel['image']) ?>" alt="<?= e($visuel['legende']) ?>">
          <?php require __DIR__ . '/credit-parking.php'; ?>
          <h2><?= e($nomParkingPlan) ?></h2>
          <p><?= e(descriptionParking((int) $parkingPlan['niveaux'])) ?></p>
        </div>
      <?php endif ?>
    </aside>
