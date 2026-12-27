<?php
declare(strict_types=1);
require __DIR__.'/../config/bootstrap.php';
ouvrirSession();
chargerSite();
require __DIR__.'/../views/helpers.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function repondreJson(int $code, array $donnees): never {
    http_response_code($code);
    exit(json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['jeton']) || !hash_equals($_SESSION['jeton'], (string) ($_POST['jeton'] ?? ''))) {
    repondreJson(403, ['error'=>'Actualisez la page, puis réessayez.']);
}
$compte = compteEvenements();
$role = $compte !== '0' ? (string) ($_SESSION['role'] ?? '') : '';
if (($_POST['mode'] ?? '') === 'effacer') {
    unset($_SESSION['chatbot'], $_SESSION['chatbot_reservation']);
    $_SESSION['chatbot_fil'] = ($_SESSION['chatbot_fil'] ?? 0) + 1;
    repondreJson(200, ['ok'=>true]);
}
// La demande en cours. Commencée sans compte, elle continue après la connexion ; jamais celle d’un autre compte.
$encours = $_SESSION['chatbot_reservation'] ?? null;
if ($encours && ($encours['cree'] < time() - DUREE_DEMANDE_CHATBOT || !in_array($encours['compte'], [$compte, '0'], true))) $encours = null;

// Garde la suite de la demande, sauf si la personne a commencé une nouvelle conversation entre-temps.
function envoyerDemande(array $reponse, string $question, string $compte): never {
    $titres = ($reponse['carte']['type'] ?? '') === 'evenements' ? implode(', ', array_column($reponse['carte']['evenements'], 'titre')) : '';
    $_SESSION['chatbot_reservation'] = $reponse['attente'];
    $tours = ($_SESSION['chatbot']['compte'] ?? '') === $compte ? $_SESSION['chatbot']['tours'] : [];
    $_SESSION['chatbot'] = ['compte'=>$compte, 'tours'=>array_slice([...$tours, ['personne'=>mb_substr($question, 0, 300), 'assistant'=>mb_substr($reponse['reponse'].($titres ? " [$titres]" : ''), 0, 400)]], -6)];
    session_write_close();
    unset($reponse['attente'], $reponse['garder']);
    repondreJson(200, $reponse);
}
$mode = $_POST['mode'] ?? '';
if (in_array($mode, ['choix', 'reprendre', 'confirmer'], true)) {
    $langue = $encours['langue'] ?? 'fr';
    $etape = is_string($_POST['etape'] ?? null) ? $_POST['etape'] : '';
    $db = connexion();
    if ($mode === 'confirmer') {
        try {
            // La session reste verrouillée : un double clic ne réserve pas deux fois.
            $reponse = confirmerDemande($db, $compte, $langue, $encours, $etape, $_POST);
        } catch (DomainException $erreur) {
            repondreJson(422, ['error'=>$erreur->getMessage(), 'champ'=>true]);
        }
        $fait = $reponse['attente'] === null;
        if ($fait) verifierRappels();
        envoyerDemande($reponse, 'Confirmer', $compte);
    }
    if (!$encours || ($mode === 'choix' && !hash_equals($encours['etape'], $etape))) {
        envoyerDemande(['langue'=>$langue, 'hors_sujet'=>false, 'reponse'=>phraseChatbot($langue, 'expiree'), 'action'=>null, 'carte'=>null, 'choix'=>[], 'etape'=>'', 'attente'=>null], '…', $compte);
    }
    $demande = array_intersect_key($encours, array_flip(['type', 'evenements', 'recherche', 'places', 'cote', 'accepte', 'equipement', 'attente']));
    if ($mode === 'choix') {
        $nombre = static fn (string $champ): int => (int) filter_var($_POST[$champ] ?? 0, FILTER_VALIDATE_INT, ['options'=>['default'=>0, 'min_range'=>1, 'max_range'=>4294967295]]);
        if ($nombre('evenement')) $demande = ['evenements'=>[$nombre('evenement')], 'recherche'=>'', 'attente'=>false] + $demande;
        if ($nombre('places')) $demande = ['places'=>$nombre('places'), 'attente'=>$nombre('attente') === 1] + $demande;
        if ($nombre('separees')) $demande['accepte'] = true;
        if ($nombre('abandon')) $demande['type'] = 'abandon';
    }
    envoyerDemande(repondreDemande($db, $compte, $langue, $demande), mb_substr(is_string($_POST['texte'] ?? null) ? $_POST['texte'] : '', 0, 80), $compte);
}
$texte = trim(is_string($_POST['texte'] ?? null) ? $_POST['texte'] : '');
if ($texte === '' || mb_strlen($texte) > 500 || str_contains($texte, chr(0))) {
    repondreJson(422, ['error'=>'Écrivez votre question en 500 caractères maximum.']);
}
$recents = array_filter($_SESSION['chatbot_appels'] ?? [], static fn ($t) => $t > time() - 60);
if (count($recents) >= 15) repondreJson(429, ['error'=>'Beaucoup de questions d’un coup ! Réessayez dans une minute.']);
$_SESSION['chatbot_appels'] = [...$recents, time()];
$memoire = $_SESSION['chatbot'] ?? [];
$fil = $_SESSION['chatbot_fil'] ?? 0;
// Another account never sees the previous person's conversation.
$conversation = ($memoire['compte'] ?? '') === $compte ? $memoire['tours'] : [];
session_write_close();

$page = is_string($_POST['page'] ?? null) && isset(guideParkShare()['pages'][$_POST['page']]) ? $_POST['page'] : '';
$reponse = repondreChatbot(connexion(), $texte, $conversation, $page, $compte, $role, $encours);
if (array_key_exists('attente', $reponse)) {
    ouvrirSession();
    if (($_SESSION['chatbot_fil'] ?? 0) === $fil) envoyerDemande($reponse, $texte, $compte);
    session_write_close();
    unset($reponse['attente'], $reponse['garder']);
    repondreJson(200, $reponse);
}

// Off-topic turns are not remembered, so they cannot steer the next answers.
if (!$reponse['hors_sujet']) {
    ouvrirSession();
    // A new chat started during this answer stays empty.
    if (($_SESSION['chatbot_fil'] ?? 0) === $fil) $_SESSION['chatbot'] = ['compte'=>$compte, 'tours'=>array_slice([...$conversation,
        ['personne'=>mb_substr($texte, 0, 300), 'assistant'=>mb_substr($reponse['reponse'], 0, 300)]], -6)];
    session_write_close();
}
repondreJson(200, $reponse);
