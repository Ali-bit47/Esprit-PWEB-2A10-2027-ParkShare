<?php
declare(strict_types=1);

// Words of a request that say nothing about the event itself.
function motsRecherche(string $texte): array {
    $vides = ['une','des','les','aux','avec','dans','pour','par','sur','qui','que','est','ces','cette','mon','mes','moi','nous','vous',
        'evenement','evenements','sortie','sorties','cherche','chercher','recherche','trouve','trouver','trouvez','montre','voir','veux','voudrais','aimerais',
        'prochain','prochaine','prochains','the','and','for','with','some','any','find','show','search','want','looking','event','events','near','about','nheb'];
    $mots = preg_split('/[^\pL\pN]+/u', lieuNormalise($texte), -1, PREG_SPLIT_NO_EMPTY);
    $mots = array_filter($mots, static fn (string $mot): bool => mb_strlen($mot) > 2 && !in_array($mot, $vides, true));
    // "jeux" and "jeu", "concerts" and "concert" must match.
    return array_values(array_unique(array_map(static fn (string $mot): string => mb_strlen($mot) > 3 ? rtrim($mot, 'sx') : $mot, $mots)));
}

function themesEvenement(EvenementModel $evenement): array {
    return array_filter([themePhotoEvenement($evenement->getTitre()), themePhotoEvenement($evenement->description)]);
}

// Matches a title fragment, all the words anywhere in the event, or the same theme ("video game" and "FIFA 27").
function evenementCorrespond(EvenementModel $evenement, string $recherche): bool {
    $recherche = lieuNormalise($recherche);
    if ($recherche === '' || str_contains(lieuNormalise($evenement->getTitre()), $recherche)) return true;
    $mots = motsRecherche($recherche);
    $theme = themePhotoEvenement($recherche);
    // "événement" alone names nothing, so it hides nothing.
    if (!$mots && $theme === '') return mb_strlen($recherche) > 2;
    $texte = lieuNormalise(implode(' ', [$evenement->getTitre(), $evenement->getLieu(), $evenement->description,
        categoriesEvenements()[categorieEvenement($evenement)]]));
    $absents = array_filter($mots, static fn (string $mot): bool => !preg_match('/(?<![\pL\pN])'.preg_quote($mot, '/').'/u', $texte));
    if ($mots && !$absents) return true;
    return $theme !== '' && in_array($theme, themesEvenement($evenement), true);
}

function evenementsAVenir(PDO $db): array {
    return array_values(array_filter(array_map('evenementDepuisLigne', evenements($db)),
        static fn (EvenementModel $ev): bool => $ev->getStatut() === 'publie' && strtotime($ev->getDateDebut()) > time()));
}

// What Claude reads to choose events by meaning. Only published information is included.
function evenementsPourAssistant(array $evenements): array {
    return array_map(static fn (EvenementModel $ev): array => ['id'=>$ev->getId(), 'titre'=>$ev->getTitre(),
        'categorie'=>categorieEvenement($ev), 'description'=>mb_substr($ev->description, 0, 200)], array_slice($evenements, 0, 80));
}

// Returns the matching events, or null when the request names no subject (only a town, a date, a category...).
function choisirEvenements(array $evenements, string $texte, string $sujet, string $lieu, ?array $ai): ?array {
    if (!motsRecherche($sujet) && themePhotoEvenement($sujet) === '') $sujet = '';
    if (is_array($ai['evenements'] ?? null)) {
        $ids = array_map('intval', array_filter($ai['evenements'], 'is_numeric'));
        $choisis = array_values(array_filter($evenements, static fn (EvenementModel $ev): bool => in_array($ev->getId(), $ids, true)));
        if ($choisis && ($sujet !== '' || count($choisis) < count($evenements))) return $choisis;
    }
    $chercher = static fn (string $mots): array => array_values(array_filter($evenements,
        static fn (EvenementModel $ev): bool => evenementCorrespond($ev, $mots)));
    if ($sujet !== '') return $chercher($sujet);
    $theme = themePhotoEvenement($texte);
    // A whole category ("concerts", "sport") is already covered by the category filter.
    if (in_array($theme, ['wedding ceremony', 'concert stage', 'sports competition'], true)) return null;
    if ($theme !== '') return $chercher($texte);
    $mots = array_diff(motsRecherche($texte), motsRecherche($lieu));
    return $mots ? ($chercher(implode(' ', $mots)) ?: null) : null;
}
