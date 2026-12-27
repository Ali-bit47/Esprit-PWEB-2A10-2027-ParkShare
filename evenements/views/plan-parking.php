<?php
// Plan du parking, tous étages compris. Quatre usages : choisir ses places, gérer celles de l’événement, accepter une invitation,
// ou, dans le formulaire d’événement, donner un aperçu ou modifier les places ($vuePlan vaut alors « apercu » ou « modification »).
$vuePlan ??= $selectionManuelle ? 'selection' : ($editionPlan ? 'edition' : ($gestion ? 'gestion' : 'invite'));
$dansFormulaire = in_array($vuePlan, ['apercu', 'modification'], true);
$legendePlan = [
    'selection' => ['libre' => 'Libre', 'occupee' => 'Occupée', 'choisie' => 'Votre choix'],
    'edition' => ['libre' => 'Libre', 'occupee' => 'Occupée', 'attribuee' => 'Déjà attribuée', 'choisie' => 'Gardée pour l’événement'],
    'modification' => ['libre' => 'Libre', 'occupee' => 'Occupée', 'attribuee' => 'Déjà attribuée', 'choisie' => 'Pour l’événement'],
    'gestion' => ['quota' => 'Gardée pour l’événement', 'attribuee' => 'Déjà attribuée', 'occupee' => 'Occupée', 'libre' => 'Libre'],
    'apercu' => empty($creneauValide) ? ['neutre' => 'Emplacement']
        : ['libre' => 'Libre', 'occupee' => 'Occupée'] + ($parNiveau ? ['quota' => 'Gardée pour l’événement', 'attribuee' => 'Déjà attribuée'] : []),
    'invite' => $maPlace ? ['choisie' => 'Votre place', 'occupee' => 'Indisponible'] : ['libre' => 'Libre', 'occupee' => 'Indisponible', 'choisie' => 'Votre choix'],
][$vuePlan];

$etages = [];
for ($i = 0; $i < $parkingModele->getNiveaux(); $i++) {
    $cases = [];
    for ($n = 1; $n <= 60; $n++) {
        $place = $parNiveau[$i][$n] ?? null;
        $attribuee = $place && ($place['invite'] !== null || $place['reservation_id'] !== null || $place['cle_invite'] !== null);
        $cases[$n] = match (true) {
            $vuePlan === 'apercu' && !$creneauValide => 'neutre',
            $maPlace && (int) $maPlace['niveau'] === $i && (int) $maPlace['numero'] === $n => 'choisie',
            $vuePlan === 'invite' => $place && !$attribuee ? 'libre' : 'occupee',
            $attribuee => 'attribuee',
            $place !== null => in_array($vuePlan, ['edition', 'modification'], true) ? 'libre' : 'quota',
            isset($bloquees[$i][$n]) => 'occupee',
            default => 'libre',
        };
    }
    $libres = count(array_keys($cases, 'libre', true));
    $gardees = count($parNiveau[$i] ?? []);
    $etages[$i] = ['cases' => $cases, 'libres' => $libres, 'gardees' => $gardees,
        'resume' => $vuePlan === 'apercu' && !$creneauValide ? '60 places' : (in_array($vuePlan, ['gestion', 'edition'], true) ? $gardees . ' pour l’événement' : $libres . ' libre' . ($libres > 1 ? 's' : '')),
        'remplissage' => !in_array($vuePlan, ['selection', 'apercu', 'modification'], true) || $libres + $gardees === 0 ? '' : match (true) {
            $libres === 60 => 'Entièrement libre',
            $libres <= 12 => 'Presque plein',
            default => 'Places au choix',
        }];
}
?>
<svg class="plan-symboles" aria-hidden="true"><symbol id="voiture" viewBox="0 0 24 44"><path d="M5 6c0-3 3-5 7-5s7 2 7 5l1 9v20c0 5-3 8-8 8s-8-3-8-8V15z"/><path class="vitre" d="M7 13c2-2 8-2 10 0l-1 6H8zM8 33h8l1 4c-3 2-7 2-10 0z"/><path d="M3 15l-2 2M21 15l2 2" fill="none" stroke="currentColor" stroke-width="2"/></symbol></svg>
<section class="plan-carte" aria-label="Plan du parking" <?= $editionPlan ? '' : 'data-plan-etages' ?>>
  <div class="plan-entete">
    <h2 data-nom-etage><?= e(nomNiveau($niveau)) ?></h2>
    <p data-resume-etage aria-live="polite"><?= e(implode(' · ', array_filter([$etages[$niveau]['resume'], $etages[$niveau]['remplissage']]))) ?></p>
    <ul class="plan-legende" aria-label="Légende">
      <?php foreach ($legendePlan as $etat => $nom): ?><li><i class="<?= $etat ?>" aria-hidden="true"><?php if (in_array($etat, ['occupee', 'attribuee'], true)): ?><svg><use href="#voiture"/></svg><?php endif ?></i><?= e($nom) ?></li><?php endforeach ?>
    </ul>
  </div>
  <div class="plan-corps <?= $parkingCouvert ? 'avec-etages' : '' ?>">
    <?php if ($parkingCouvert): ?>
      <nav class="plan-ascenseur" aria-label="Étages">
        <?php foreach ($etages as $i => $etage): $pris = 60 - $etage['libres']; ?>
          <<?= $dansFormulaire ? 'button type="button"' : 'a href="?' . e(http_build_query($params + ['niveau' => $i])) . '"' ?> data-etage="<?= $i ?>" <?= $i === $niveau ? 'aria-current="true"' : '' ?>
             data-resume="<?= e(implode(' · ', array_filter([$etage['resume'], $etage['remplissage']]))) ?>">
            <strong><?= e(nomNiveau($i)) ?></strong>
            <?php if (isset($legendePlan['libre'])): ?><span class="etage-jauge <?= $pris >= 48 ? 'pleine' : ($pris ? 'partagee' : '') ?>" aria-hidden="true"><i style="width:<?= round($pris / 60 * 100) ?>%"></i></span><?php endif ?>
            <small><?= e($etage['resume']) ?></small>
            <em data-choisies-etage hidden></em>
          </<?= $dansFormulaire ? 'button' : 'a' ?>>
        <?php endforeach ?>
      </nav>
    <?php endif ?>
    <div tabindex="-1" class="plan-defilant plan-scene <?= $parkingCouvert ? 'interieur' : 'exterieur' ?>">
      <?php foreach ($etages as $i => $etage): if ($editionPlan && $i !== $niveau) continue; ?>
        <div class="plan-etage" data-plan-etage="<?= $i ?>" role="group" aria-label="<?= e(nomNiveau($i)) ?>" <?= $i === $niveau ? '' : 'hidden' ?>>
          <?php for ($rangee = 0; $rangee < 6; $rangee++): ?>
            <?php if ($rangee % 2): ?><div class="plan-voie" aria-hidden="true"><span>→</span><span>→</span><span>→</span></div><?php endif ?>
            <div class="plan-rangee">
              <?php for ($n = $rangee * 10 + 1; $n <= $rangee * 10 + 10; $n++):
                  $etat = $etage['cases'][$n];
                  $nomComplet = nomNiveau($i) . ' ' . nomPlace($n);
                  $code = $i . ':' . $n;
                  $reservePar = $etat === 'attribuee' ? trim((string) ($nomsReserves[$code] ?? '')) : '';
                  $saisie = match (true) {
                      $etat !== 'libre' => '',
                      in_array($vuePlan, ['selection', 'modification'], true) => 'type="checkbox" name="places[]" value="' . $code . '"' . (isset($selectionGardee[$code]) ? ' checked' : ''),
                      $vuePlan === 'edition' => 'type="checkbox" name="places[]" value="' . $n . '"' . (isset($parNiveau[$i][$n]) ? ' checked' : ''),
                      $vuePlan === 'invite' && $ouvert && !$maPlace => 'type="radio" name="numero" value="' . $code . '"',
                      default => '',
                  }; ?>
                <?php if ($saisie !== ''): ?>
                  <label class="place libre"><input <?= $saisie ?> aria-label="<?= e($nomComplet) ?>" data-nom="<?= e(nomPlace($n)) ?>"><span><?= nomPlace($n) ?></span></label>
                <?php else: ?>
                  <div class="place <?= $etat ?>" role="img" aria-label="<?= e($nomComplet . ' : ' . ($reservePar !== '' ? 'réservée par ' . $reservePar : $legendePlan[$etat] ?? 'Indisponible')) ?>"<?php if ($reservePar !== ''): ?> tabindex="0" data-infobulle="<?= e($reservePar) ?>" data-infobulle-lieu="<?= e('Place réservée · ' . $nomComplet) ?>"<?php endif ?>><?php if (in_array($etat, ['occupee', 'attribuee'], true)): ?><svg aria-hidden="true"><use href="#voiture"/></svg><?php endif ?><span><?= nomPlace($n) ?></span></div>
                <?php endif ?>
              <?php endfor ?>
            </div>
          <?php endfor ?>
          <p class="plan-entree"><?= $i ? '↓ Rampe vers ' . e(nomNiveau($i - 1)) : '↑ Entrée' ?></p>
        </div>
      <?php endforeach ?>
    </div>
  </div>
  <?php if (in_array($vuePlan, ['selection', 'modification'], true) || ($vuePlan === 'apercu' && $creneauValide)): ?><p class="plan-note">Occupation simulée pour la démonstration.</p><?php endif ?>
</section>
