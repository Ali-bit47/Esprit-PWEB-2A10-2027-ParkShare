<?php
declare(strict_types=1);
require __DIR__.'/../config/bootstrap.php';
ouvrirSession();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if (!isset($_SESSION['jeton']) || !hash_equals($_SESSION['jeton'],(string)($_POST['jeton']??''))) {
    http_response_code(403);
    exit(json_encode(['error'=>'Actualisez la page.']));
}
$texte=trim((string)($_POST['texte']??''));
if (($_POST['mode'] ?? '') === 'photo') {
    if (mb_strlen($texte) < 3 || mb_strlen($texte) > 150 || str_contains($texte, chr(0))) {
        http_response_code(422);
        exit(json_encode(['error'=>'Saisissez un titre.']));
    }
    $recherches = array_filter($_SESSION['recherches_photo'] ?? [], fn ($t) => $t > time() - 60);
    if (count($recherches) >= 15) {
        http_response_code(429);
        exit(json_encode(['error'=>'Réessayez dans une minute.']));
    }
    $_SESSION['recherches_photo'] = [...$recherches, time()];
    session_write_close();
    $categorie = is_string($_POST['categorie'] ?? null) ? $_POST['categorie'] : '';
    $photos = photosPourTitre($texte, $categorie);
    exit(json_encode($photos ? ['photos'=>$photos]
        : ['photos'=>[], 'image_suggestion'=>visuelEvenementParSujet($texte, ['categorie'=>$categorie], null)],
        JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR));
}
$creation = ($_POST['mode'] ?? '') === 'creation';
$gestion = ($_POST['mode'] ?? '') === 'gestion';
if ($gestion) {
    // Les brouillons et les événements annulés ne sont montrés qu’aux comptes qui gèrent les événements.
    chargerSite();
    if (!peutGererEvenements()) {
        http_response_code(403);
        exit(json_encode(['error'=>'Cette recherche est réservée à la gestion des événements.']));
    }
}
$retouches = [
    'titre' => ['Brainstorm three substantially different French titles for the same event. Preserve facts but vary the words and structure. Never repeat the input or make a capitalization or punctuation-only change.', 150],
    'court' => ['Shorten this event description in French, preserving its facts. Use at most 250 characters.', 250],
];
$retouche = $retouches[(string) ($_POST['mode'] ?? '')] ?? null;
$contexte = [];
if ($creation && is_string($_POST['contexte'] ?? null) && strlen($_POST['contexte']) <= 12000) {
    $champs = json_decode($_POST['contexte'], true);
    foreach (['titre'=>150, 'categorie'=>30, 'lieu'=>200, 'date'=>10, 'heure'=>5, 'date_fin'=>10,
        'heure_fin'=>5, 'description'=>700, 'organisateur_public'=>100, 'infos_pratiques'=>400, 'parking'=>200,
        'programme'=>900, 'acces_evenement'=>20, 'public_evenement'=>20, 'acces_pmr'=>5] as $cle => $limite) {
        $valeur = $champs[$cle] ?? '';
        if (is_string($valeur) && trim($valeur) !== '') $contexte[$cle] = masquerInsultes(mb_substr(trim($valeur), 0, $limite));
    }
}
if ((!$texte && !array_intersect_key($contexte, array_flip(['titre','categorie','description','infos_pratiques']))) || mb_strlen($texte)>($creation ? 1500 : 700) || str_contains($texte,chr(0))) {
    http_response_code(422);
    exit(json_encode(['error'=>'Décrivez votre idée en '.($creation ? 1500 : 700).' caractères maximum.']));
}
$recent=array_filter($_SESSION['assistant']??[],fn($t)=>$t>time()-60);
if (count($recent)>=8) {
    http_response_code(429);
    exit(json_encode(['error'=>'Réessayez dans une minute.']));
}
$_SESSION['assistant']=[...$recent,time()];
session_write_close();
try {
    if ($retouche) {
        [$instruction, $maximum] = $retouche;
        if (($_POST['mode'] ?? '') === 'titre') {
            $reponse = modeleParkShare($instruction . ' Return JSON with an array "titres" of three strings, each at most 150 characters.', $texte);
            $normaliser = static fn (string $titre): string => preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower(lieuNormalise($titre)));
            $vus = [$normaliser($texte) => true];
            $titres = [];
            foreach ((array) ($reponse['titres'] ?? []) as $titre) {
                if (!is_string($titre)) continue;
                $titre = masquerInsultes(mb_strcut(trim($titre), 0, $maximum));
                $cle = $normaliser($titre);
                if ($cle === '' || isset($vus[$cle])) continue;
                $vus[$cle] = true;
                $titres[] = $titre;
                if (count($titres) === 3) break;
            }
            if (!$titres) {
                http_response_code(503);
                exit(json_encode(['error'=>'L’assistant n’a pas proposé de titre différent. Réessayez.']));
            }
            exit(json_encode(['titres'=>$titres], JSON_THROW_ON_ERROR));
        }
        $suggestion = modeleParkShare($instruction . ' Return a JSON object with one string key "texte".', $texte)['texte'] ?? null;
        if (!is_string($suggestion) || trim($suggestion) === '') {
            http_response_code(503);
            exit(json_encode(['error'=>'L’assistant est indisponible pour cette retouche.']));
        }
        exit(json_encode(['texte'=>masquerInsultes(mb_substr(trim($suggestion), 0, $maximum))], JSON_THROW_ON_ERROR));
    }
    if ($gestion) exit(json_encode(assistantGestion($texte, array_map('evenementDepuisLigne', evenements(connexion()))), JSON_THROW_ON_ERROR));
    echo json_encode(assistantEvenement($texte, $creation, $contexte, $creation && ($_POST['photo'] ?? '') === '1',
        $creation ? [] : evenementsAVenir(connexion())),JSON_THROW_ON_ERROR);
} catch (DomainException $e) {
    http_response_code(422);
    echo json_encode(['error'=>$e->getMessage()]);
}
