<?php
declare(strict_types=1);
require __DIR__.'/../config/bootstrap.php';
ouvrirSession();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function repondreJson(int $code, array $donnees): never {
    http_response_code($code);
    exit(json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['jeton']) || !hash_equals($_SESSION['jeton'], (string) ($_POST['jeton'] ?? ''))) {
    repondreJson(403, ['error'=>'Actualisez la page, puis réessayez.']);
}
$profil = profilEvenements();
$compte = !empty($_SESSION['user_id']) ? (string) ($_SESSION['role'] ?? '') : '';
// Another profile or account never sees the previous person's conversation.
$proprietaire = $profil.'|'.(int) ($_SESSION['user_id'] ?? 0);
if (($_POST['mode'] ?? '') === 'effacer') {
    unset($_SESSION['chatbot']);
    $_SESSION['chatbot_fil'] = ($_SESSION['chatbot_fil'] ?? 0) + 1;
    repondreJson(200, ['ok'=>true]);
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
$conversation = ($memoire['proprietaire'] ?? '') === $proprietaire ? $memoire['tours'] : [];
session_write_close();

$page = is_string($_POST['page'] ?? null) && isset(guideParkShare()['pages'][$_POST['page']]) ? $_POST['page'] : '';
$reponse = repondreChatbot(connexion(), $texte, $conversation, $page, $profil, $compte);

// Off-topic turns are not remembered, so they cannot steer the next answers.
if (!$reponse['hors_sujet']) {
    ouvrirSession();
    // A new chat started during this answer stays empty.
    if (($_SESSION['chatbot_fil'] ?? 0) === $fil) $_SESSION['chatbot'] = ['proprietaire'=>$proprietaire, 'tours'=>array_slice([...$conversation,
        ['personne'=>mb_substr($texte, 0, 300), 'assistant'=>mb_substr($reponse['reponse'], 0, 300)]], -6)];
    session_write_close();
}
repondreJson(200, $reponse);
