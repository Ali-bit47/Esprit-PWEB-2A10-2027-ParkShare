<?php
// Réponse affichée dans le cadre du scanner.
$etat = $arriveeValidee ? 'arrive' : $controle['etat'];
[$libelle, $icone] = match ($etat) {
    'arrive' => ['Arrivée validée', 'm5 12.500 4.500 4.500L19 7.500'],
    'valide' => ['Billet valide', 'm5 12.500 4.500 4.500L19 7.500'],
    'utilise' => ['Billet déjà utilisé', 'M12 6.500V12l4 2.500'],
    'autre' => ['Autre événement', 'M12 6v7m0 4.200v.1'],
    'annule' => ['Billet annulé', 'm7 7 10 10M17 7 7 17'],
    default => ['Billet invalide', 'm7 7 10 10M17 7 7 17'],
};
$arrivee = !empty($controle['arrive_le']) ? strtotime($controle['arrive_le']) : null;
$detail = match ($etat) {
    'arrive' => date('H \h i', $arrivee),
    'utilise' => 'Arrivée validée ' . (date('Y-m-d', $arrivee) === date('Y-m-d') ? '' : 'le ' . date('d/m', $arrivee) . ' ') . 'à ' . date('H \h i', $arrivee),
    'autre' => $controle['titre'] . ' · ' . dateLisible($controle['date_debut']),
    'annule' => 'Cette réservation a été annulée.',
    'invalide' => 'Ce code ne correspond à aucun billet actif.',
    default => '',
};
?>
<div class="scan-resultat scan-<?= e($etat) ?>" data-etat="<?= e($etat) ?>" <?php if (isset($controle['reservation_id'])): ?>data-reservation="<?= (int) $controle['reservation_id'] ?>"<?php endif ?>>
  <span class="scan-symbole"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= $icone ?>"/></svg></span>
  <p class="scan-verdict" tabindex="-1"><?= e($libelle) ?></p>
  <?php if (!empty($controle['nom_complet'])): ?><p class="scan-nom"><?= e($controle['nom_complet']) ?></p><?php endif ?>
  <?php if ($etat !== 'autre' && !empty($controle['places'])): ?>
    <ul class="scan-places"><?php foreach ($controle['places'] as $place): ?><li><?= e($place) ?></li><?php endforeach ?></ul>
  <?php elseif (!isset($controle['position']) && in_array($etat, ['valide', 'arrive', 'utilise'], true)): ?>
    <p class="scan-detail"><?= (int) $controle['quantite'] ?> <?= (int) $controle['quantite'] === 1 ? 'place' : 'places' ?></p>
  <?php endif ?>
  <?php if (isset($controle['position']) && in_array($etat, ['valide', 'arrive', 'utilise'], true)): ?>
    <p class="scan-detail">Billet <?= $controle['position'] ?> sur <?= $controle['total'] ?></p>
  <?php elseif ($etat === 'valide' && !empty($controle['arrivees'])): ?>
    <p class="scan-detail"><?= $controle['arrivees'] ?> sur <?= $controle['total'] ?> déjà <?= $controle['arrivees'] > 1 ? 'arrivées' : 'arrivée' ?></p>
  <?php endif ?>
  <?php if ($detail !== ''): ?><p class="scan-detail"><?= e($detail) ?></p><?php endif ?>
  <div class="scan-actions">
    <?php if ($etat === 'valide'): ?><button type="button" data-controle-action="valider">Valider l’arrivée</button><?php endif ?>
    <?php if ($etat === 'autre'): ?><a class="bouton" href="index.php?page=participants&amp;id=<?= (int) $controle['id'] ?>">Ouvrir cet événement</a><?php endif ?>
    <button type="button" class="secondaire" data-controle-action="suivant"><?= $etat === 'valide' ? 'Ignorer' : 'Billet suivant' ?></button>
  </div>
  <p class="scan-erreur" role="status"></p>
</div>
