<?php $modeAssistant = $carteEvenements ? 'recherche' : ($admin && $page === '' ? 'gestion' : 'creation'); $creationIA = $modeAssistant === 'creation' ?>
<?php $iconeMicro = '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3m-3 0h6"/></svg>' ?>
<?php if ($creationIA): ?><button type="button" class="ps-magic" data-open-helper aria-haspopup="dialog" aria-controls="ps-helper">✦ Créer avec l’IA</button>
<button type="button" class="ps-magic ps-voix" data-dicter aria-haspopup="dialog" aria-controls="ps-helper" hidden><?= $iconeMicro ?> Remplir à la voix</button><?php endif ?>
<dialog id="ps-helper" aria-labelledby="ps-heading" data-mode="<?= $modeAssistant ?>" data-token="<?= e($jeton) ?>">
  <form method="dialog">
    <button type="button" aria-label="Fermer" class="ps-close">×</button>
    <strong>✦ ParkShare · <?= assistantConfigure()?'Assistant IA':'Mode local' ?></strong>
    <h2 id="ps-heading"><?= ['recherche' => 'Quelle sortie vous tente ?', 'gestion' => 'Quel événement cherchez-vous ?', 'creation' => 'Décrivez votre événement'][$modeAssistant] ?></h2>
    <textarea <?= $creationIA ? '' : 'required' ?> maxlength="<?= $creationIA ? 1500 : 700 ?>" rows="4" dir="auto" aria-labelledby="ps-heading" placeholder="<?= ['recherche' => 'Nheb concert fi Tunis ce week-end, zouz blayes près de l’entrée', 'gestion' => 'Le tournoi de jeux vidéo à Tunis, encore en brouillon', 'creation' => 'Précisez votre idée ici ou utilisez les champs déjà remplis.'][$modeAssistant] ?>"></textarea>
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
    <?php if (assistantConfigure()): ?><small><?= ['recherche' => 'Votre texte et la liste des événements publiés seront transmis', 'gestion' => 'Votre texte et la liste des événements, brouillons compris, seront transmis', 'creation' => 'Votre texte sera transmis'][$modeAssistant] ?> à un service d’IA externe. Évitez les données personnelles.</small><?php endif ?>
    <output aria-live="polite"></output>
    <?php if ($creationIA): ?><div id="ps-photo-web"></div><?php endif ?>
    <div id="ps-titles"></div>
    <button type="submit"><?= $creationIA ? 'Préparer le brouillon' : 'Rechercher' ?> →</button>
  </form>
</dialog>
<script src="dictee.js?v=<?= filemtime(dirname(__DIR__) . '/public/dictee.js') ?>" defer></script>
