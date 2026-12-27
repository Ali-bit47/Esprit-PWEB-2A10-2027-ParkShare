<?php $iconeMicro = '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3m-3 0h6"/></svg>' ?>
<?php if (!$carteEvenements): ?><button type="button" class="ps-magic" data-open-helper aria-haspopup="dialog" aria-controls="ps-helper">✦ Créer avec l’IA</button>
<button type="button" class="ps-magic ps-voix" data-dicter aria-haspopup="dialog" aria-controls="ps-helper" hidden><?= $iconeMicro ?> Remplir à la voix</button><?php endif ?>
<dialog id="ps-helper" aria-labelledby="ps-heading" data-mode="<?= $carteEvenements?'recherche':'creation' ?>" data-token="<?= e($jeton) ?>">
  <form method="dialog">
    <button type="button" aria-label="Fermer" class="ps-close">×</button>
    <strong>✦ ParkShare · <?= parkShareToken()?'Assistant IA':'Mode local' ?></strong>
    <h2 id="ps-heading"><?= $carteEvenements?'Quelle sortie vous tente ?':'Décrivez votre événement' ?></h2>
    <textarea <?= $carteEvenements ? 'required' : '' ?> maxlength="<?= $carteEvenements ? 700 : 1500 ?>" rows="4" dir="auto" aria-labelledby="ps-heading" placeholder="<?= $carteEvenements?'Nheb concert fi Tunis ce week-end, zouz blayes près de l’entrée':'Précisez votre idée ici ou utilisez les champs déjà remplis.' ?>"></textarea>
    <div class="ps-dictee" data-dictee hidden>
      <button type="button" class="ps-micro"><?= $iconeMicro ?> <span>Dicter</span></button>
      <select aria-label="Langue de la dictée">
        <option value="fr-FR">Français</option>
        <option value="ar-TN" lang="ar">العربية (تونس)</option>
        <option value="en-US" lang="en">English</option>
      </select>
      <p role="status"></p>
      <small>Votre voix est transcrite par le service vocal de votre navigateur, qui reçoit le son. ParkShare ne l’enregistre pas.</small>
    </div>
    <?php if (!$carteEvenements): ?><p>Les champs déjà remplis servent de contexte. Vous pourrez relire les suggestions avant de les appliquer.</p><?php endif ?>
    <small><?= parkShareToken()?($carteEvenements ? 'Votre texte et la liste des événements publiés seront transmis à un service d’IA externe. Évitez les données personnelles.' : 'Votre texte sera transmis à un service d’IA externe. Évitez les données personnelles.'):'Suggestions par mots-clés. IA distante non configurée.' ?></small>
    <output aria-live="polite"></output>
    <?php if (!$carteEvenements): ?><div id="ps-photo-web"></div><?php endif ?>
    <div id="ps-titles"></div>
    <button type="submit"><?= $carteEvenements?'Rechercher':'Préparer le brouillon' ?> →</button>
  </form>
</dialog>
<script src="dictee.js?v=<?= filemtime(dirname(__DIR__) . '/public/dictee.js') ?>" defer></script>
