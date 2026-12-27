<?php
$niveauxDisponibles = [];
$placesActuelles = [];
$equipementsPlan = [];
$libellesEquipement = equipementsParking();
$placesARestaurer = $page === 'detail' ? array_fill_keys($saisieReservation['places_plan'] ?? [], true) : [];
$limiteRestauration = (int) ($reste ?? PHP_INT_MAX);
$nombreNiveaux = (int) ($parkingPlan['niveaux'] ?? 0);
for ($niveauPlan = 0; $niveauPlan < $nombreNiveaux; $niveauPlan++) {
    $niveauxDisponibles[$niveauPlan] = [];
}
$parkingCouvertPlan = $nombreNiveaux > 1;
$variantePlan = (int) ($parkingPlan['parking_id'] ?? 0) % 3;
$lectureSeule = !empty($apercuPlan) && ($afficherApercuPlan ?? false);
foreach (($lectureSeule ? $apercuPlan : $planSuggestion) as $place) {
    $niveauxDisponibles[(int) $place['niveau']][(int) $place['numero']] = !$lectureSeule || (bool) $place['disponible'];
    $typePlace = $place['equipement'] ?? '';
    if (isset($libellesEquipement[$typePlace])) $equipementsPlan[$place['niveau']][$place['numero']] = $typePlace;
    if (!empty($place['actuelle'])) $placesActuelles[(int) $place['niveau']][(int) $place['numero']] = true;
}
?>
<section class="choix-plan reservation-plan <?= $parkingCouvertPlan ? 'plan-interieur' : 'plan-exterieur' ?> plan-variante-<?= $variantePlan ?>" aria-labelledby="<?= $lectureSeule ? 'titre-apercu-plan' : ($page === 'changer-places' ? 'titre-plan' : 'titre-choix-places') ?>">
  <?php if ($lectureSeule): ?><h2 id="titre-apercu-plan">Plan du parking</h2><?php elseif ($page === 'changer-places'): ?><h2 id="titre-plan">Plan du parking</h2><?php endif ?>
  <div class="plan-barre">
  <?php if (count($niveauxDisponibles) > 1): ?>
    <div class="plan-niveaux" role="group" aria-label="Niveau du parking" hidden>
      <?php foreach ($niveauxDisponibles as $niveau => $placesLibres): ?>
        <button type="button" class="secondaire" data-niveau="<?= $niveau ?>" aria-pressed="false"><?= e(nomNiveau($niveau)) ?></button>
      <?php endforeach ?>
    </div>
  <?php else: ?>
    <span class="plan-niveau-unique"><?= e(nomNiveau((int) array_key_first($niveauxDisponibles))) ?></span>
  <?php endif ?>
  <?php if (!$lectureSeule): ?>
  <div class="actions">
    <button type="button" class="secondaire plan-interrupteur" id="suggestion-places" aria-pressed="false">Places voisines <span aria-hidden="true"></span></button>
    <output id="message-plan" aria-live="polite"></output>
  </div>
  <?php endif ?>
  </div>
  <div class="plan-secteurs" role="group" aria-label="Zones du plan" hidden>
    <?php foreach (['A–B', 'C–D', 'E–F'] as $secteur => $nomSecteur): ?>
      <button type="button" data-secteur="<?= $secteur ?>" aria-pressed="false"><?= e($nomSecteur) ?> <small data-libres-secteur></small></button>
    <?php endforeach ?>
  </div>
  <?php if ($equipementsPlan): ?>
    <div class="plan-equipements" role="group" aria-label="Repérer un équipement" hidden>
      <span>Repérer</span>
      <?php foreach (['' => 'Toutes'] + $libellesEquipement as $code => $nom): ?>
        <button type="button" class="secondaire" data-equipement-filtre="<?= e($code) ?>" aria-pressed="<?= $code === '' ? 'true' : 'false' ?>"><?= e($nom) ?></button>
      <?php endforeach ?>
    </div>
  <?php endif ?>
  <?php foreach ($niveauxDisponibles as $niveau => $placesLibres): ?>
    <fieldset class="niveau-plan" data-plan-niveau="<?= $niveau ?>">
      <legend><?= e(nomNiveau($niveau)) ?></legend>
      <div class="plan-defilant"><div class="plan-parking">
        <?php for ($numero = 1; $numero <= 60; $numero++): $secteur = intdiv($numero - 1, 20); $typePlace = $equipementsPlan[$niveau][$numero] ?? ''; ?>
          <?php if (in_array($numero, [11, 31, 51], true)): ?>
            <div class="plan-allee" data-plan-secteur="<?= $secteur ?>" aria-hidden="true"><span><?= $numero === 11 ? 'Entrée' : 'Allée' ?></span><i></i><strong><?= e(nomNiveau($niveau)) ?></strong><i></i><span>→</span></div>
          <?php endif ?>
          <?php if ($lectureSeule && !empty($placesLibres[$numero])): ?>
            <span class="case-parking libre" data-plan-secteur="<?= $secteur ?>" data-equipement="<?= e($typePlace) ?>"><?= e(nomPlace($numero)) ?><?php if ($typePlace): ?><small><?= e($libellesEquipement[$typePlace]) ?></small><?php endif ?></span>
          <?php elseif (!empty($placesLibres[$numero])): ?>
            <?php $restauree = isset($placesARestaurer[$niveau . ':' . $numero]) && $limiteRestauration > 0;
              if ($restauree) $limiteRestauration--; ?>
            <label class="case-parking libre" data-plan-secteur="<?= $secteur ?>" data-equipement="<?= e($typePlace) ?>">
              <input type="checkbox" name="places_plan[]" value="<?= $niveau ?>:<?= $numero ?>" <?= ($restauree || !empty($placesActuelles[$niveau][$numero])) ? 'checked' : '' ?> data-place-libelle="<?= e(nomNiveau($niveau) . ' · ' . nomPlace($numero)) ?>" aria-label="<?= e(nomNiveau($niveau) . ' ' . nomPlace($numero) . ($typePlace ? ' · ' . $libellesEquipement[$typePlace] : '')) ?>">
              <?= e(nomPlace($numero)) ?><?php if ($typePlace): ?><small><?= e($libellesEquipement[$typePlace]) ?></small><?php endif ?>
            </label>
          <?php else: ?>
            <span class="case-parking occupee" data-plan-secteur="<?= $secteur ?>" data-equipement="<?= e($typePlace) ?>"><?= e(nomPlace($numero)) ?><?php if ($typePlace): ?><small><?= e($libellesEquipement[$typePlace]) ?></small><?php endif ?></span>
          <?php endif ?>
        <?php endfor ?>
      </div></div>
    </fieldset>
  <?php endforeach ?>
  <div class="legende-plan">
    <strong>Légende</strong>
    <span class="libre">Place libre</span><span class="occupee">Place occupée</span><?php if (!$lectureSeule): ?><span class="choisie">Place sélectionnée</span><?php endif ?>
    <?php if (!$lectureSeule): ?><output id="compteur-plan" aria-live="polite"></output><?php endif ?>
  </div>
  <?php if (!$lectureSeule && $page === 'detail'): ?>
    <dialog class="dialogue-voisines" aria-labelledby="titre-voisines">
      <h2 id="titre-voisines">Places voisines</h2>
      <label data-demande-voisines>Combien de places côte à côte ?
        <input type="number" min="1" value="2" inputmode="numeric" data-quantite-voisines>
      </label>
      <p data-message-voisines aria-live="polite"></p>
      <div class="actions">
        <button type="button" class="secondaire" data-annuler-voisines>Annuler</button>
        <button type="button" data-confirmer-voisines>Rechercher</button>
      </div>
    </dialog>
  <?php endif ?>
</section>
