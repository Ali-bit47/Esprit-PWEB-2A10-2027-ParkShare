<?php
  // Un billet. Attend $item et, quand la réservation compte plusieurs places, $billetPlace.
  $billetPlace ??= null;
  $codeBillet = $billetPlace['code'] ?? $item['billet'];
  $arriveeBillet = $billetPlace ? $billetPlace['arrive_le'] : $item['arrive_le'];
  $placeBillet = $billetPlace ? ($billetPlace['place'] ?: 'Place ' . $billetPlace['position']) : ($placesBillets[$item['reservation_id']] ?? '');
  $nomBillet = $billetPlace ? 'Billet ' . $billetPlace['position'] . ' sur ' . $billetPlace['total'] : 'Mon billet';
  $photoBilletReference = $item['titre'] === 'Mariage' && lieuNormalise($item['lieu']) === 'sidi bou said';
  $lienQr = lienPublicBillet((int) $item['id'], $codeBillet);
?>
<section class="reservation-billet" <?php if (!$billetPlace): ?>id="billet-<?= (int) $item['id'] ?>"<?php endif ?> aria-label="<?= e($nomBillet) ?>">
  <div class="billet-talon">
    <h3><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7h18v3a2 2 0 0 0 0 4v3H3v-3a2 2 0 0 0 0-4zM15 8v2m0 4v2"/></svg> <?= e($nomBillet) ?></h3>
    <p class="billet-titre" data-billet-titre><?= e($item['titre']) ?></p>
    <p><?= e(dateLisible($item['date_debut'])) ?></p>
    <?php if ($placeBillet !== ''): ?><p class="billet-places" data-billet-places><?= e(str_replace(' · ', "\u{a0}·\u{a0}", $placeBillet)) ?></p><?php endif ?>
  </div>
  <div class="billet-corps">
    <?php if ($arriveeBillet): ?><p class="billet-arrivee"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg><span>Arrivée enregistrée<small><?= e(dateLisible($arriveeBillet)) ?></small></span></p><?php endif ?>
    <div class="qr-billet" data-billet="<?= e($lienQr) ?>"></div>
    <button type="button" class="billet-agrandir" data-agrandir-billet hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg> Afficher en grand</button>
    <div class="billet-code">
      <span>Code du billet</span>
      <code><?= e($codeBillet) ?></code>
      <button type="button" data-copier-code-billet class="secondaire" aria-label="Copier le code du billet" title="Copier le code du billet" hidden>
        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/></svg>
      </button>
      <span data-copie-billet-statut role="status"></span>
    </div>
    <div class="actions" data-document-billet data-lieu="<?= e($item['lieu']) ?>"
         data-photo="<?= e($photoBilletReference ? 'images/billet-mariage-reference.png' : photoEvenement($item)) ?>"
         <?= $photoBilletReference ? 'data-photo-reference' : '' ?> data-titre="<?= e($item['titre']) ?>" data-date="<?= e(dateLisible($item['date_debut'])) ?>"
         data-parking="<?= e($item['parking_nom'] ?: $item['lieu']) ?>" data-places="<?= e($placeBillet) ?>"
         <?php if ($billetPlace): ?>data-fichier="billet-parkshare-<?= $billetPlace['position'] ?>-sur-<?= $billetPlace['total'] ?>.pdf"<?php endif ?>
         data-consigne="<?= e($item['acces_consigne'] ?? '') ?>" data-code="<?= e($lienQr) ?>" data-reference-billet="<?= e($codeBillet) ?>">
      <button type="button" class="secondaire" data-billet-pdf aria-label="Télécharger le PDF<?= $billetPlace ? ' de la place ' . e($placeBillet) : '' ?>" title="Télécharger le PDF" hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v11M7.5 10.5 12 15l4.5-4.5M5 19.5h14"/></svg></button>
      <button type="button" class="secondaire" data-billet-partage aria-label="Partager le billet<?= $billetPlace ? ' de la place ' . e($placeBillet) : '' ?>" title="Partager le billet" hidden><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="17.5" cy="5.5" r="2.6"/><circle cx="6.5" cy="12" r="2.6"/><circle cx="17.5" cy="18.5" r="2.6"/><path d="m8.8 10.7 6.4-3.8M8.8 13.3l6.4 3.8"/></svg></button>
      <output data-billet-statut aria-live="polite"></output>
    </div>
  </div>
</section>
<?php $billetPlace = null ?>
