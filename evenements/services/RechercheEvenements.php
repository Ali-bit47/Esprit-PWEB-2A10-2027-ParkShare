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

// Without the AI service: town, date, status and words of the description are read here. The best matches win.
function evenementsDecrits(array $evenements, string $texte): array {
    $reste = lieuNormalise($texte);
    $aide = aideLocale($texte);
    $garder = [];
    foreach (['a_valider'=>'a valider|en attente|a approuver|pending', 'brouillon'=>'brouillons?|drafts?',
        'annule'=>'annulee?s?|cancell?ed', 'publie'=>'publiee?s?|published'] as $statut=>$motif) {
        if (!preg_match("/\\b($motif)\\b/u", $reste)) continue;
        $garder[] = static fn (EvenementModel $ev): bool => $ev->getStatut() === $statut;
        $reste = preg_replace("/\\b($motif)\\b/u", ' ', $reste);
        break;
    }
    if (preg_match('/\b(passee?s?|terminee?s?|past|finished)\b/u', $reste)) {
        $garder[] = static fn (EvenementModel $ev): bool => strtotime($ev->getDateDebut()) < time();
        $reste = preg_replace('/\b(passee?s?|terminee?s?|past|finished)\b/u', ' ', $reste);
    }
    if (preg_match('/\b(complets?|full)\b/u', $reste)) {
        $garder[] = static fn (EvenementModel $ev): bool => placesRestantesEvenement($ev) === 0;
        $reste = preg_replace('/\b(complets?|full)\b/u', ' ', $reste);
    }
    $mois = ['janvier','fevrier','mars','avril','mai','juin','juillet','aout','septembre','octobre','novembre','decembre'];
    foreach ($mois as $i=>$nom) {
        if (!preg_match("/\\b$nom\\b/", $reste)) continue;
        $garder[] = static fn (EvenementModel $ev): bool => (int) date('n', strtotime($ev->getDateDebut())) === $i + 1;
        $reste = preg_replace("/\\b(\\d{1,2} )?$nom( \\d{4})?\\b/", ' ', $reste);
        break;
    }
    if (!empty($aide['date'])) $garder[] = static fn (EvenementModel $ev): bool => str_starts_with($ev->getDateDebut(), $aide['date']);
    if (!empty($aide['lieu'])) {
        $villes = $aide['lieu'] === 'Grand Tunis' ? ['tunis','ariana','ben arous','manouba','la marsa','carthage','rades','ez zahra','les berges du lac'] : [lieuNormalise($aide['lieu'])];
        $garder[] = static fn (EvenementModel $ev): bool => (bool) array_filter($villes, static fn (string $ville): bool => str_contains(lieuNormalise($ev->getLieu()), $ville));
    }
    foreach ($garder as $filtre) $evenements = array_values(array_filter($evenements, $filtre));
    $mots = array_diff(motsRecherche($reste), motsRecherche($aide['lieu'] ?? ''), ['week','end','weekend','demain','tomorrow','encore','deja','place','grand']);
    if (!$mots) return $garder ? $evenements : [];
    $theme = themePhotoEvenement($reste);
    $notes = [];
    foreach ($evenements as $ev) {
        $note = $theme !== '' && in_array($theme, themesEvenement($ev), true) ? count($mots) : 0;
        foreach ($mots as $mot) $note += evenementCorrespond($ev, $mot) ? 1 : 0;
        if (!$note && ($aide['categorie'] ?? 'autre') !== 'autre' && categorieEvenement($ev) === $aide['categorie']) $note = 1;
        if ($note) $notes[$ev->getId()] = $note;
    }
    if (!$notes) return [];
    $seuil = max($notes);
    return array_values(array_filter($evenements, static fn (EvenementModel $ev): bool => ($notes[$ev->getId()] ?? 0) === $seuil));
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
