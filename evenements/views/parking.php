<!doctype html>
<html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="only light"><meta name="referrer" content="no-referrer"><title>Parking de l’événement · ParkShare</title><?php require __DIR__ . '/tete-styles.php' ?>
<body id="top" class="<?= $admin ? 'back admin' : 'front participant' ?> page-parking">
<?php if ($brouillonEnregistre): ?>
<script>
try { localStorage.removeItem(<?= json_encode('parkshare:proposition:' . $profil, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>); } catch {}
</script>
<?php endif ?>
<?php $sousMenu = $gestion; require __DIR__ . '/entete.php' ?>
<main>
<?php if ($organisateur): ?><a href="index.php?page=mes-propositions">← Suivre mes propositions</a>
<?php elseif ($gestion): ?><a href="index.php">← Tous les événements</a><?php endif ?>
<?php
$selectionManuelle = $peutConfigurer && !$quota;
$tarif = tarifParking($parkingModele->getNiveaux());
$prixPlace = (int) round($tarif * $duree / 3600);
$memeJour = $dateFin && $dateFin->format('Y-m-d') === substr($debut, 0, 10);
?>
<div class="parking-titre">
  <h1><?= e($event['titre']) ?></h1>
  <p><strong><?= e($parkingModele->getNom()) ?></strong> · <?= e(dateLongue($debut)) ?>, <?= e(date('H:i', strtotime($debut))) ?> → <?= $dateFin ? e(($memeJour ? '' : dateLongue($dateFin->format('Y-m-d')) . ', ') . $dateFin->format('H:i')) : '' ?></p>
</div>
<?php if ($message): ?><p class="panneau" role="status"><?= e($message) ?></p><?php endif ?>
<?php if ($peutConfigurer && !$quota && empty($event['parking_propose_id'])): ?>
<form method="get" class="recherche">
<input type="hidden" name="id" value="<?= $id ?>">
<label>Parking <select name="parking" onchange="this.form.requestSubmit()">
<?php foreach ($parkings as $pid=>$p): ?><option value="<?= $pid ?>" <?= $parkingId === $pid ? 'selected' : '' ?>><?= e(nomAfficheParking($pid, $p) . ' · ' . descriptionParking((int) $p['niveaux'])) ?></option><?php endforeach ?>
</select></label>
<label>Fin du créneau <input type="datetime-local" name="fin" value="<?= e($params['fin']) ?>"></label>
<button class="secondaire">Voir les places libres</button>
</form>
<?php endif ?>
<?php if ($quota && $organisateur && $event['statut'] === 'brouillon'): ?>
<section class="panneau proposition-recap" aria-labelledby="titre-recap">
  <h2 id="titre-recap">Récapitulatif avant validation</h2>
  <dl>
    <dt>Lieu de l’événement</dt><dd><?= e(($event['adresse_lieu'] ?? '') ?: $event['lieu']) ?></dd>
    <dt>Créneau</dt><dd><?= e(date('d/m/Y à H:i', strtotime($debut))) ?> → <?= e($dateFin?->format('d/m/Y à H:i')) ?></dd>
    <dt>Parking</dt><dd><?= e($parkingModele->getNom()) ?></dd>
    <dt>Places sélectionnées (<?= count($places) ?>)</dt>
    <dd><?php foreach ($parNiveau as $etage => $placesNiveau): ?>
      <div><?= e(nomNiveau((int) $etage)) ?> · <?= e(implode(', ', array_map('nomPlace', array_keys($placesNiveau)))) ?></div>
    <?php endforeach ?></dd>
    <dt>Coût estimé</dt><dd><?= $quota['total_millimes'] === null ? 'Non renseigné' : montantDT((int) $quota['total_millimes']) ?></dd>
  </dl>
  <form method="post">
    <input type="hidden" name="jeton" value="<?= e($jeton) ?>">
    <button name="action" value="envoyer-proposition">Envoyer pour validation</button>
    <a class="bouton secondaire" href="index.php?page=revision&amp;id=<?= $id ?>">Modifier les informations</a>
  </form>
</section>
<?php endif ?>
<?php if ($gestion): ?>
  <?php if ($duree): ?>
  <section class="prix-calcul" aria-label="Prix par place : <?= e(montantDT($tarif)) ?> par heure, pendant <?= e(dureeCourte($duree)) ?>, soit <?= e(montantDT($prixPlace)) ?>">
    <div><strong><?= e(montantDT($tarif)) ?></strong><span>par heure et par place</span></div>
    <b aria-hidden="true">×</b>
    <div><strong><?= e(dureeCourte($duree)) ?></strong><span>durée de l’événement</span></div>
    <b aria-hidden="true">=</b>
    <div class="prix-place"><strong><?= e(montantDT($prixPlace)) ?></strong><span>par place</span></div>
  </section>
  <?php else: ?><p class="panneau" role="status">Choisissez une fin après le début pour voir le prix.</p><?php endif ?>
<?php endif ?>
<form method="post" class="parking-choix" novalidate data-controle="parking" <?= $selectionManuelle ? 'id="selection-parking"' : ($editionPlan ? 'id="edition-plan-parking"' : '') ?>
  data-tarif="<?= $tarif ?>" data-duree="<?= $duree ?>" data-cle="<?= e($id . ':' . $parkingId . ':' . ($params['fin'] ?? '')) ?>">
<input type="hidden" name="jeton" value="<?= e($jeton) ?>">
<input type="hidden" name="niveau" value="<?= $niveau ?>">
<?php if ($editionPlan): ?><input type="hidden" name="plan_initial" value="<?= e(implode(',', array_keys($parNiveau[$niveau] ?? []))) ?>"><?php endif ?>
<?php require __DIR__ . '/plan-parking.php'; ?>
<aside class="parking-recu" aria-label="<?= $selectionManuelle ? 'Votre sélection' : 'Résumé' ?>">
  <figure>
    <?php $visuel = visuelParking($parkingId, $parkingModele->getNiveaux(), $parking['ville'] ?? ''); ?>
    <img src="<?= e($visuel['image']) ?>" alt="<?= e($visuel['legende']) ?>">
    <figcaption><?php require __DIR__ . '/credit-parking.php'; ?></figcaption>
  </figure>
  <div class="recu-corps">
  <?php if ($selectionManuelle): ?>
    <input type="hidden" name="parking" value="<?= $parkingId ?>">
    <input type="hidden" name="fin" value="<?= e($params['fin']) ?>">
    <div class="recu-titre"><h2>Votre sélection</h2><button type="button" class="recu-effacer" data-tout-effacer hidden>Tout effacer</button></div>
    <p class="recu-vide" data-aucune-place>Cliquez sur les places vertes du plan.</p>
    <div class="recu-places" data-places-choisies></div>
    <details class="recu-hasard" data-hasard hidden>
      <summary>Choisir pour moi</summary>
      <div>
        <label>Nombre de places <input type="number" min="1" max="60" value="10" inputmode="numeric" data-hasard-nombre></label>
        <?php if ($parkingCouvert): ?><label>Où <select data-hasard-etage><option value="tous">Tous les étages</option><option value="actuel">Étage affiché</option></select></label><?php endif ?>
        <button type="button" class="secondaire" data-hasard-lancer>Choisir</button>
        <p data-hasard-message role="status"></p>
      </div>
    </details>
    <div class="recu-total">
      <p id="nombre-places" aria-live="polite" data-detail-total>0 place</p>
      <output id="total-parking" data-total><?= montantDT(0) ?></output>
    </div>
    <button name="action" value="quota">Réserver les places</button>
  <?php elseif ($editionPlan): ?>
    <h2>Modifier · <?= e(nomNiveau($niveau)) ?></h2>
    <p>Cochez les places à garder pour l’événement. Enregistrez avant de changer d’étage.</p>
    <div class="recu-total" data-autres-places="<?= count($places) - count(array_filter($parNiveau[$niveau] ?? [], static fn ($p) => $p['invite'] === null && $p['reservation_id'] === null && $p['cle_invite'] === null)) ?>">
      <p data-detail-total aria-live="polite"><?= count($places) ?> places</p>
      <output data-total><?= montantDT((int) ($quota['total_millimes'] ?? 0)) ?></output>
    </div>
    <button name="action" value="modifier-plan">Enregistrer le plan</button>
    <a class="bouton secondaire" href="?<?= e(http_build_query(['id'=>$id, 'niveau'=>$niveau])) ?>">Annuler</a>
  <?php elseif ($gestion): ?>
    <h2>Places de l’événement</h2>
    <dl class="recu-chiffres">
      <div><dt>Gardées</dt><dd><?= count($places) ?></dd></div><div><dt>Attribuées</dt><dd><?= $attribuees ?></dd></div><div><dt>Restantes</dt><dd><?= count($places) - $attribuees ?></dd></div>
    </dl>
    <?php if ($quota['total_millimes'] !== null): ?>
      <div class="recu-total"><p>Total estimé</p><output><?= e(montantDT((int) $quota['total_millimes'])) ?></output></div>
    <?php endif ?>
    <?php if ($planModifiable): ?><a class="bouton" href="?<?= e(http_build_query($params + ['niveau'=>$niveau, 'modifier'=>'1'])) ?>" data-lien-etage>Modifier le plan</a><?php endif ?>
    <?php if ($event['statut'] === 'publie'): ?><p><a href="<?= e($lienInvite) ?>">Ouvrir le lien privé invités</a></p><p><a href="parking.php?csv=1&amp;id=<?= $id ?>">Exporter CSV</a></p><?php else: ?><p>Le lien invités sera disponible après confirmation.</p><?php endif ?>
  <?php elseif ($maPlace): ?>
    <h2>Votre place</h2>
    <p class="recu-ma-place"><?= e(nomNiveau((int) $maPlace['niveau'])) ?> · <?= nomPlace((int) $maPlace['numero']) ?></p>
    <?php if ($ouvert): ?><button name="action" value="annuler" class="secondaire">Annuler ma place</button><?php endif ?>
  <?php elseif ($ouvert && count($places) > $attribuees): ?>
    <h2>Choisissez votre place</h2>
    <p data-place-invite aria-live="polite">Cliquez sur une place verte du plan.</p>
    <label>Votre nom <input name="invite" autocomplete="name"></label>
    <button name="action" value="reserver">Confirmer ma place</button>
  <?php else: ?>
    <h2>Aucune place disponible</h2>
    <p><?= $ouvert ? 'Toutes les places sont attribuées.' : 'Les réservations de ce créneau sont closes.' ?></p>
  <?php endif ?>
  </div>
</aside>
<?php if ($selectionManuelle): ?>
<div class="barre-total" data-barre-total hidden>
  <p><strong data-barre-prix></strong><span data-barre-detail></span></p>
  <button name="action" value="quota">Réserver</button>
</div>
<?php endif ?>
</form>
<?php if ($gestion && $quota): ?>
<h2 id="titre-invites">Invités</h2><div class="tableau" role="region" aria-labelledby="titre-invites" tabindex="0"><table><thead><tr><th>Invité</th><th>Étage</th><th>Place</th></tr></thead><tbody>
<?php foreach ($places as $place): if ($place['invite'] === null) continue; ?>
<tr><td><?= e($place['invite']) ?></td><td><?= nomNiveau((int) $place['niveau']) ?></td><td><?= nomPlace((int) $place['numero']) ?></td></tr>
<?php endforeach ?>
</tbody></table></div>
<?php endif ?>
</main>
<?php require __DIR__ . '/pied.php' ?><script src="plan-etages.js?v=<?= filemtime(dirname(__DIR__) . '/public/plan-etages.js') ?>" defer></script><script src="plan-parking.js?v=<?= filemtime(dirname(__DIR__) . '/public/plan-parking.js') ?>" defer></script><?php if ($nomsReserves): ?><script src="infobulles.js?v=<?= filemtime(dirname(__DIR__) . '/public/infobulles.js') ?>" defer></script><?php endif ?><script src="controle-saisie.js?v=<?= filemtime(dirname(__DIR__) . '/public/controle-saisie.js') ?>" defer></script><?php require __DIR__ . '/moderation.php'; if ($gestion) require __DIR__ . '/chatbot.php'; ?></body></html>
