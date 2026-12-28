<?php
  // Une réservation à venir. Attend $item, $reservationId, $codesPlaces, $avecBillet et $jeton.
  $debut = strtotime($item['date_debut']);
  $fin = $item['date_fin'] ? strtotime($item['date_fin']) : 0;
  $duree = dureeEvenement($item['date_debut'], $item['date_fin']);
  $horaire = date('H:i', $debut) . ($fin > $debut && $fin - $debut < 86400 ? ' → ' . date('H:i', $fin) : '') . ($duree !== '' ? ' · ' . $duree : '');
  $villeParking = $item['parking_ville'] ?: $item['lieu'];
  $nomParking = $item['parking_id'] ? nomAfficheParking((int) $item['parking_id'], ['nom' => $item['parking_nom'], 'ville' => $villeParking]) : '';
  if (str_starts_with($nomParking, $item['lieu'] . ' · ')) $nomParking = substr($nomParking, strlen($item['lieu'] . ' · '));
  $quantitePlaces = (int) $item['quantite'] . ((int) $item['quantite'] === 1 ? ' place' : ' places');
  $enAttente = $item['reservation'] === 'en_attente';
  $offreActive = $enAttente && !empty($item['offre_jusqua']) && strtotime($item['offre_jusqua']) > time();
  $publie = $item['statut'] === 'publie';
  $itineraire = !$enAttente && $publie ? itineraireReservation($item) : null;
  $numero = preg_replace('/\D/', '', (string) $item['telephone']);
  $photoReference = $item['titre'] === 'Mariage' && lieuNormalise($item['lieu']) === 'sidi bou said';
?>
<article class="reservation-ligne <?= $avecBillet ? 'avec-billet' : '' ?>" id="reservation-<?= $reservationId ?>">
  <section class="reservation-carte">
    <div class="reservation-visuel">
      <?php if ($photoReference): ?>
        <div class="reservation-photo reservation-photo-reference" role="img" aria-label="Mariage à Sidi Bou Saïd"></div>
      <?php else: ?>
        <img class="reservation-photo" src="<?= e(photoEvenement($item)) ?>" alt="">
      <?php endif ?>
      <span class="reservation-compte"><?= e(dansCombien($item['date_debut'])) ?></span>
    </div>
    <div class="reservation-contenu">
      <div class="reservation-titre">
        <h3><?= e($item['titre']) ?></h3>
        <span class="badge <?= e($item['reservation']) ?>"><?= $enAttente ? '' : '✓ ' ?><?= e($statuts[$item['reservation']]) ?></span>
      </div>
      <dl class="reservation-faits">
        <div>
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 5.5h14v14H5zM5 10h14M9 3v4M15 3v4"/></svg>
          <dt>Date</dt>
          <dd><?= e(dateLongue($item['date_debut'])) ?><small><?= e($horaire) ?></small></dd>
        </div>
        <div>
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s6.5-6 6.5-11a6.5 6.5 0 0 0-13 0c0 5 6.5 11 6.5 11z"/><circle cx="12" cy="10" r="2.3"/></svg>
          <dt>Lieu</dt>
          <dd><?= e($item['lieu']) ?><?php if ($nomParking !== ''): ?><small><?= e($nomParking) ?></small><?php endif ?></dd>
        </div>
        <div>
          <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="4"/><path d="M10 16.5v-9h2.6a2.7 2.7 0 0 1 0 5.4H10"/></svg>
          <dt><?= (int) $item['quantite'] > 1 ? 'Places' : 'Place' ?></dt>
          <dd><?= e($codesPlaces ?: $quantitePlaces) ?><small><?= e($codesPlaces ? $quantitePlaces : ($offreActive ? 'À confirmer avant ' . date('H:i', strtotime($item['offre_jusqua'])) : ($enAttente ? 'Sur liste d’attente' : ''))) ?></small></dd>
        </div>
        <?php if (trim($item['prenom'] . $item['nom_participant']) !== ''): ?>
          <div>
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.7"/><path d="M4.8 20a7.2 7.2 0 0 1 14.4 0"/></svg>
            <dt>Au nom de</dt>
            <dd><?= e($item['prenom'] . ' ' . $item['nom_participant']) ?><?php if (strlen($numero) === 8): ?><small>+216 <?= e(substr($numero, 0, 2) . ' ' . substr($numero, 2, 3) . ' ' . substr($numero, 5)) ?></small><?php endif ?></dd>
          </div>
        <?php endif ?>
      </dl>
      <?php if ($offreActive || (!$enAttente && $publie)): ?>
        <div class="reservation-liens">
          <?php if ($offreActive): ?>
            <form method="post"><?php champsAction('confirmer-offre', $reservationId, $jeton) ?><button>Confirmer ma place</button></form>
          <?php else: ?>
            <?php if ($itineraire): ?>
              <a class="bouton secondaire" href="<?= e($itineraire) ?>" target="_blank" rel="noopener noreferrer"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m4 11 16-7-7 16-2-7z"/></svg> Itinéraire vers le parking</a>
            <?php endif ?>
            <a class="bouton secondaire" href="?page=calendrier&amp;id=<?= $reservationId ?>" target="_blank" rel="noopener noreferrer"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 5.5h14v14H5zM5 10h14M9 3v4M15 3v4M12 12.5v4.5M9.8 14.8h4.4"/></svg> Ajouter au calendrier</a>
            <?php if (reservationModifiable($item)): ?>
              <a class="bouton secondaire" href="?page=changer-places&amp;id=<?= $reservationId ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9h15l-4-4M20 15H5l4 4"/></svg> Changer de place</a>
            <?php endif ?>
          <?php endif ?>
        </div>
      <?php endif ?>
      <?php if (!$enAttente && ($item['acces_photo'] || $item['acces_consigne'])): ?>
        <details class="reservation-acces">
          <summary>Accès au parking</summary>
          <?php if ($item['acces_photo']): ?><img src="<?= e($item['acces_photo']) ?>" alt="Entrée du parking" loading="lazy"><?php endif ?>
          <?php if ($item['acces_consigne']): ?><p><?= e($item['acces_consigne']) ?></p><?php endif ?>
        </details>
      <?php endif ?>
      <div class="reservation-edition">
        <?php if ($publie && !$item['arrive_le']): ?>
          <details class="reservation-coordonnees">
            <summary>Modifier mes coordonnées</summary>
            <form method="post" class="coordonnees-form" novalidate data-coordonnees>
              <?php champsAction('modifier-coordonnees', $reservationId, $jeton) ?>
              <?php $contact = ['prenom' => $item['prenom'], 'nom' => $item['nom_participant'], 'telephone' => $item['telephone']]; $prefixeContact = 'contact-' . $reservationId; $contactAvecEmail = false; require __DIR__ . '/champs-coordonnees.php'; ?>
              <div class="actions">
                <button>Enregistrer</button>
                <button type="reset" class="secondaire" data-fermer-coordonnees>Annuler</button>
              </div>
            </form>
          </details>
        <?php endif ?>
        <div class="reservation-fin">
          <button type="button" class="bouton-liberer" data-liberer="liberer-<?= $reservationId ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg> <?= $enAttente ? 'Quitter la liste d’attente' : ((int) $item['quantite'] > 1 ? 'Libérer mes places' : 'Libérer ma place') ?></button>
          <?php if ($enAttente): ?><a class="bouton secondaire" href="?page=evenements" data-retour-etape title="Revenir en arrière. Votre demande ne change pas.">Annuler</a><?php endif ?>
        </div>
      </div>
    </div>
  </section>
  <?php if ($avecBillet) require __DIR__ . $vueBillet; ?>
  <dialog class="dialogue-liberer" id="liberer-<?= $reservationId ?>" aria-labelledby="titre-liberer-<?= $reservationId ?>">
    <span class="dialogue-icone"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></span>
    <h2 id="titre-liberer-<?= $reservationId ?>"><?= $enAttente ? 'Quitter la liste d’attente ?' : ((int) $item['quantite'] > 1 ? 'Libérer vos places ?' : 'Libérer votre place ?') ?></h2>
    <p>
      <?php if ($enAttente): ?>
        Vous perdrez votre rang pour « <?= e($item['titre']) ?> ».
      <?php else: ?>
        Votre réservation pour « <?= e($item['titre']) ?> » sera annulée et <strong><?= e($codesPlaces ?: $quantitePlaces) ?></strong> <?= (int) $item['quantite'] > 1 ? 'redeviendront disponibles' : 'redeviendra disponible' ?> pour les autres. <?= (int) $item['quantite'] > 1 ? 'Vos billets ne fonctionneront plus.' : 'Votre billet ne fonctionnera plus.' ?>
      <?php endif ?>
    </p>
    <div class="actions">
      <form method="dialog"><button class="secondaire" autofocus><?= $enAttente ? 'Rester sur la liste' : 'Garder ma réservation' ?></button></form>
      <form method="post" data-confirmer-liberer><?php champsAction('annuler', $reservationId, $jeton) ?><button><?= $enAttente ? 'Quitter la liste' : ((int) $item['quantite'] > 1 ? 'Libérer mes places' : 'Libérer ma place') ?></button></form>
    </div>
  </dialog>
</article>
