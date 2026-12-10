<!doctype html>
<html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="referrer" content="no-referrer"><title>ParkShare · Parking événement</title><link rel="stylesheet" href="style.css?v=<?= filemtime(dirname(__DIR__) . '/public/style.css') ?>">
<body>
<header><?php require __DIR__ . '/logo.php'; ?></header>
<main>
<?php if ($gestion): ?><a href="index.php">← Tous les événements</a><?php endif ?>
<h1><?= e($event['titre']) ?></h1>
<p><?= e($parkingModele->getNom()) ?> · <?= e(date('d/m/Y H:i', strtotime($debut))) ?> → <?= e($dateFin?->format('d/m/Y H:i')) ?></p>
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
<?php if ($parkingCouvert): ?>
<nav class="recherche" aria-label="Étages">
<?php for ($i=0; $i<$parkingModele->getNiveaux(); $i++): ?>
<a class="bouton <?= $i === $niveau ? '' : 'secondaire' ?>" href="?<?= e(http_build_query($params + ['niveau'=>$i])) ?>"><?= nomNiveau($i) ?></a>
<?php endfor ?>
</nav>
<?php endif ?>
<?php if ($quota && $gestion): ?>
<p><strong><?= count($places) ?></strong> réservées · <strong><?= $attribuees ?></strong> attribuées · <strong><?= count($places)-$attribuees ?></strong> restantes</p>
<?php if ($event['statut'] === 'publie'): ?><p><a href="<?= e($lienInvite) ?>">Ouvrir le lien privé invités</a> · <a href="parking.php?csv=1&amp;id=<?= $id ?>">Exporter CSV</a></p><?php else: ?><p>Le lien invités sera disponible après confirmation.</p><?php endif ?>
<?php endif ?>
<?php if ($maPlace): ?><p class="panneau">Votre place <strong><?= nomPlace((int) $maPlace['numero']) ?></strong> · <?= nomNiveau((int) $maPlace['niveau']) ?></p><?php endif ?>
<figure class="parking-photo">
  <img src="<?= e(illustrationParking($parkingId, $parkingModele->getNiveaux())) ?>" alt="Illustration du parking">
  <figcaption>Photo d’illustration · <?= e($parkingModele->getNom() . ' · ' . descriptionParking($parkingModele->getNiveaux())) ?></figcaption>
</figure>
<?php $selectionManuelle = $peutConfigurer && !$quota; ?>
<form method="post" class="panneau" novalidate data-controle="parking" <?= $selectionManuelle ? 'id="selection-parking"' : '' ?>>
<input type="hidden" name="jeton" value="<?= e($jeton) ?>">
<input type="hidden" name="niveau" value="<?= $niveau ?>">
<div class="plan-parking <?= $parkingCouvert ? 'couvert' : '' ?>">
<?php for ($n=1; $n<=60; $n++):
    $place = $parNiveau[$niveau][$n] ?? null;
    $etat = $place ? ($place['invite'] === null ? 'quota' : 'occupee') : (isset($bloquees[$niveau][$n]) ? 'occupee' : 'libre');
    $choix = !$gestion && !$maPlace && $ouvert && $etat === 'quota';
?>
<label class="case-parking <?= $etat ?>">
<?php if ($choix): ?><input type="radio" name="numero" value="<?= $n ?>"><?php endif ?>
<?php if ($selectionManuelle && $etat === 'libre'): ?><input type="checkbox" name="places[]" value="<?= $n ?>"><?php endif ?>
<?= nomPlace($n) ?></label>
<?php endfor ?>
</div>
<p class="entree-parking">↑ Entrée</p>
<p class="legende-parking"><span class="libre">Libre</span> <span class="occupee">Occupée</span> <span class="quota">Réservée à l’événement</span></p>
<?php if ($peutConfigurer && !$quota): ?>
<input type="hidden" name="parking" value="<?= $parkingId ?>">
<input type="hidden" name="fin" value="<?= e($params['fin']) ?>">
<p><?= 60-count($bloquees[$niveau] ?? []) ?> places libres sur ce plan.</p>
<p>Cliquez sur les places libres du niveau affiché pour les sélectionner.</p>
<p><output id="nombre-places" aria-live="polite">0 place sélectionnée</output></p>
<button name="action" value="quota">Réserver les places</button>
<?php elseif (!$gestion && $maPlace && $ouvert): ?>
<button name="action" value="annuler" class="secondaire">Annuler ma place</button>
<?php elseif (!$gestion && $ouvert && !$maPlace && in_array('quota', array_map(static fn($p)=>$p['invite'] === null ? 'quota' : '', $parNiveau[$niveau] ?? []), true)): ?>
<label>Votre nom <input name="invite"></label>
<button name="action" value="reserver">Confirmer ma place</button>
<?php endif ?>
</form>
<?php if ($selectionManuelle): ?>
<script>
  const selection = document.getElementById('selection-parking');
  const compteur = document.getElementById('nombre-places');
  const boutonReservation = selection.querySelector('button[value="quota"]');
  function compterPlaces() {
    const nombre = selection.querySelectorAll('input[type="checkbox"]:checked').length;
    compteur.value = nombre + (nombre > 1 ? ' places sélectionnées' : ' place sélectionnée');
    boutonReservation.disabled = nombre === 0;
  }
  selection.addEventListener('change', compterPlaces);
  window.addEventListener('pageshow', compterPlaces);
  compterPlaces();
</script>
<?php endif ?>
<?php if ($gestion && $quota): ?>
<h2>Invités</h2><table class="tableau"><thead><tr><th>Invité</th><th>Étage</th><th>Place</th></tr></thead><tbody>
<?php foreach ($places as $place): if ($place['invite'] === null) continue; ?>
<tr><td><?= e($place['invite']) ?></td><td><?= nomNiveau((int) $place['niveau']) ?></td><td><?= nomPlace((int) $place['numero']) ?></td></tr>
<?php endforeach ?>
</tbody></table>
<?php endif ?>
</main><script src="controle-saisie.js" defer></script></body></html>
