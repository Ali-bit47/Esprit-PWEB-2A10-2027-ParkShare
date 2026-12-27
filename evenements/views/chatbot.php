<?php
// Assistant affiché sur toutes les pages. Le site principal passe $chatbotModule = 'evenements/public/'.
$chatbotModule ??= '';
$chatbotSurSite = $chatbotModule !== '';
$chatbotDossier = dirname(__DIR__) . '/public/';
$_SESSION['jeton'] ??= bin2hex(random_bytes(16));
require_once dirname(__DIR__) . '/config/site.php';
$chatbotProfil = profilEvenements();
$chatbotCompte = !empty($_SESSION['user_id']) ? (string) ($_SESSION['role'] ?? '') : '';
$chatbotSuggestions = match (true) {
    $chatbotSurSite && $chatbotCompte === 'admin' => ['gerer-utilisateurs'=>'Gérer les utilisateurs', 'trouver-evenement'=>'Trouver un événement', 'mot-de-passe'=>'Changer mon mot de passe'],
    $chatbotSurSite && $chatbotCompte !== '' => ['reserver'=>'Réserver une place', 'creer-evenement'=>'Créer un événement', 'modifier-profil'=>'Modifier mon profil'],
    $chatbotSurSite => ['decouvrir'=>'Découvrir ParkShare', 'creer-compte'=>'Créer un compte', 'reserver'=>'Réserver une place'],
    $chatbotProfil === 'Admin' => ['admin-valider'=>'Valider une proposition', 'admin-creer-evenement'=>'Créer un événement', 'admin-participants'=>'Enregistrer les arrivées'],
    default => ['creer-evenement'=>'Créer un événement', 'reserver'=>'Réserver une place', 'billet'=>'Retrouver mon billet', 'decouvrir'=>'Découvrir ParkShare'],
};
$chatbotVersion = static fn (string $fichier): string => e($chatbotModule . $fichier . '?v=' . filemtime($chatbotDossier . $fichier));
?>
<link rel="stylesheet" href="<?= $chatbotVersion('chatbot.css') ?>">
<div id="ps-chatbot"
     data-jeton="<?= e($_SESSION['jeton']) ?>"
     data-module="<?= e($chatbotModule) ?>"
     data-site="<?= $chatbotSurSite ? '' : '../../' ?>"
     data-ici="<?= $chatbotSurSite ? 'compte' : 'module' ?>"
     data-profil="<?= e($chatbotProfil) ?>"
     data-compte="<?= e($chatbotCompte) ?>"
     data-personne="<?= e($chatbotProfil . '|' . (int) ($_SESSION['user_id'] ?? 0)) ?>"
     data-guide="<?= $chatbotVersion('guide-parkshare.json') ?>">
  <button type="button" id="ps-chat-ouvrir" aria-expanded="false" aria-controls="ps-chat">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v11H9l-5 4z"/><path d="M8.5 9.5h7M8.5 12.5h4"/></svg>
    <span>Besoin d’aide ?</span>
  </button>
  <div id="ps-chat" role="dialog" aria-labelledby="ps-chat-titre" hidden>
    <div class="ps-chat-tete">
      <strong id="ps-chat-titre">Assistant ParkShare</strong>
      <button type="button" data-chat-effacer title="Effacer cette conversation et recommencer">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg> Nouveau chat
      </button>
      <button type="button" data-chat-son aria-pressed="true" title="Lire à voix haute les réponses aux questions posées au micro" aria-label="Réponses à voix haute">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9v6h4l5 4V5L8 9z"/><path class="ps-son-onde" d="M16.5 9a4 4 0 0 1 0 6M19 6.5a8 8 0 0 1 0 11"/><path class="ps-son-coupe" d="m17 9.5 5 5m0-5-5 5"/></svg>
      </button>
      <button type="button" data-chat-fermer title="Fermer" aria-label="Fermer l’assistant">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
      </button>
    </div>
    <div class="ps-chat-journal" role="log" aria-live="polite" tabindex="0" aria-label="Conversation"></div>
    <div class="ps-chat-idees" aria-label="Tutoriels proposés">
      <?php foreach ($chatbotSuggestions as $visite => $libelle): ?><button type="button" data-visite="<?= e($visite) ?>"><?= e($libelle) ?></button><?php endforeach ?>
    </div>
    <form class="ps-chat-saisie">
      <textarea rows="1" maxlength="500" dir="auto" aria-label="Votre question" placeholder="Posez une question sur ParkShare" autocomplete="off"></textarea>
      <button type="submit" aria-label="Envoyer"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19V5m-6 6 6-6 6 6"/></svg></button>
      <div class="ps-chat-dictee" data-dictee data-pause="2200" hidden>
        <button type="button" class="ps-chat-micro"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3m-3 0h6"/></svg> <span>Dicter</span></button>
        <select aria-label="Langue de la dictée">
          <option value="fr-FR">Français</option>
          <option value="ar-TN" lang="ar">العربية (تونس)</option>
          <option value="en-US" lang="en">English</option>
        </select>
        <p role="status"></p>
      </div>
      <small>Vos messages sont transmis à un service d’IA externe. La dictée et la lecture utilisent le service vocal du navigateur. N’écrivez jamais de mot de passe.</small>
    </form>
  </div>
</div>
<script src="<?= $chatbotVersion('dictee.js') ?>" defer></script>
<script src="<?= $chatbotVersion('chatbot.js') ?>" defer></script>
