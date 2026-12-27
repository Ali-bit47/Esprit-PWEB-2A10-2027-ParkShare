<?php
  // Champs de contact. Attend $contact (valeurs), $prefixeContact (id uniques) et $contactAvecEmail.
  $champsContact = [
      'prenom' => ['Prénom', 'autocomplete="given-name" autocapitalize="words"', ''],
      'nom' => ['Nom', 'autocomplete="family-name" autocapitalize="words"', ''],
      'telephone' => ['Téléphone', 'type="tel" inputmode="tel" autocomplete="tel-national" placeholder="22 123 456"', '8 chiffres, sans l’indicatif.'],
  ];
  if ($contactAvecEmail) $champsContact['email'] = ['E-mail', 'type="text" inputmode="email" autocomplete="email" autocapitalize="none" spellcheck="false" placeholder="vous@exemple.com"', 'Pour recevoir la confirmation, et un rappel 14 jours avant si vous réservez à l’avance.'];
?>
<div class="reservation-champs">
  <?php foreach ($champsContact as $nomChamp => [$libelleChamp, $attributsChamp, $aideChamp]): $idChamp = $prefixeContact . '-' . $nomChamp; ?>
    <div class="champ-contact <?= $nomChamp === 'email' ? 'ps-email' : '' ?>" data-champ="<?= $nomChamp ?>">
      <label for="<?= $idChamp ?>"><?= $libelleChamp ?><?php if ($nomChamp === 'email'): ?> <span>(facultatif)</span><?php endif ?></label>
      <div class="champ-saisie">
        <?php if ($nomChamp === 'telephone'): ?><span class="champ-prefixe" aria-hidden="true">+216</span><?php endif ?>
        <input id="<?= $idChamp ?>" name="<?= $nomChamp ?>" <?= $attributsChamp ?> aria-describedby="<?= $idChamp ?>-aide <?= $idChamp ?>-erreur" value="<?= e($contact[$nomChamp] ?? '') ?>">
        <?php if ($nomChamp === 'telephone'): ?><span class="champ-compteur" data-compteur aria-hidden="true"></span><?php endif ?>
        <svg class="champ-valide" viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
      </div>
      <div class="champ-message">
        <small id="<?= $idChamp ?>-aide"><?= $aideChamp ?></small>
        <p class="champ-erreur" id="<?= $idChamp ?>-erreur" aria-live="polite"></p>
      </div>
      <?php if ($nomChamp === 'email'): ?><button type="button" class="champ-correction" data-correction hidden></button><?php endif ?>
    </div>
  <?php endforeach ?>
</div>
