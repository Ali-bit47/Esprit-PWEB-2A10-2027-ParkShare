<?php
declare(strict_types=1);

// Bad words become stars. Shared by both parts of the site; the browser uses the same pattern (public/moderation.php).

function motifMotInterdit(string $mot): string {
    static $variantes = [
        'a'=>'aàáâäãå@4', 'c'=>'cç', 'e'=>'eéèêë3€', 'i'=>'iíìîï1!|', 'o'=>'oóòôö0', 's'=>'s$5', 'u'=>'uúùûü',
        'ا'=>'اأإآ', 'ي'=>'يى', 'ة'=>'ةه', 'ك'=>'كک',
    ];
    // Dots, dashes, Arabic stretching and invisible characters slipped between two letters.
    $separateur = "[._\\-ـ\u{200B}\u{200C}\u{200D}\u{2060}\u{FEFF}]{0,2}";
    $expressions = [];
    foreach (explode(' ', $mot) as $partie) {
        preg_match_all('/(.)\1*/u', $partie, $groupes, PREG_SET_ORDER);
        $lettres = [];
        foreach ($groupes as $rang => [$groupe, $lettre]) {
            $nombre = mb_strlen($groupe);
            $motif = '[' . ($variantes[$lettre] ?? $lettre) . ']{' . $nombre . ',8}\p{M}{0,4}';
            // f*ck: a letter inside the word may already be hidden.
            $interieur = $rang > 0 && $rang < count($groupes) - 1;
            $lettres[] = $interieur ? '(?:' . $motif . '|\*{1,' . $nombre . '})' : $motif;
        }
        $expressions[] = implode($separateur, $lettres);
    }
    return implode('\s+', $expressions);
}

// Several patterns, because one with every word is too large for PHP. Group 1 = normal words to leave alone ("pique-nique").
function motifsInsultes(): array {
    static $motifs;
    if ($motifs !== null) return $motifs;
    $liste = json_decode((string) file_get_contents(dirname(__DIR__) . '/config/mots-interdits.json'), true, 8, JSON_THROW_ON_ERROR);
    $debut = '(?<![\p{L}\p{M}])';
    $fin = '(?![\p{L}\p{M}])';
    $permis = $debut . '((?:' . implode('|', array_map('motifMotInterdit', $liste['permis'])) . ')s?)' . $fin . '|';
    $motifs = [];
    foreach (array_chunk([...$liste['mots'], ...$liste['partout']], 20) as $groupe) {
        $entiers = [];
        foreach ($groupe as $mot) {
            $arabe = preg_match('/\p{Arabic}/u', $mot) === 1;
            $entiers[] = ($arabe && mb_strlen($mot) > 2 ? '(?:يا|وال|ال|و)?' : '') . motifMotInterdit($mot) . ($arabe ? '' : 's?');
            // "f u c k"
            if (!str_contains($mot, ' ') && mb_strlen($mot) > 2) $entiers[] = implode('\s{1,2}', mb_str_split($mot));
        }
        $motifs[] = $permis . $debut . '(?:' . implode('|', $entiers) . ')' . $fin;
    }
    foreach (array_chunk($liste['partout'], 20) as $groupe) {
        $motifs[] = $permis . '[\p{L}\p{M}]{0,20}(?:' . implode('|', array_map('motifMotInterdit', $groupe)) . ')[\p{L}\p{M}]{0,20}';
    }
    return $motifs;
}

function masquerInsultes(string $texte, array $autres = []): string {
    foreach (motifsInsultes() as $motif) {
        $texte = preg_replace_callback('~' . $motif . '~iu', static fn (array $m): string =>
            // Two real letters at least: "455" in a phone number is not a word.
            ($m[1] ?? '') !== '' || preg_match_all('/\p{L}/u', $m[0]) < 2 ? $m[0] : preg_replace('/\S/u', '*', $m[0]), $texte) ?? $texte;
    }
    $mots = array_filter(array_slice($autres, 0, 20), static fn ($mot) => is_string($mot) && preg_match('/^[\pL\pM0-9]{2,32}$/uD', $mot));
    if (!$mots) return $texte;
    return preg_replace_callback('/(?<![\pL\pM0-9])(?:' . implode('|', $mots) . ')(?![\pL\pM0-9])/iu',
        static fn (array $m): string => str_repeat('*', mb_strlen($m[0])), $texte) ?? $texte;
}

// Changing these values would break sign-in, contact details, tickets or links.
function champSansModeration(string $nom): bool {
    return preg_match('/password|jeton|token|mail|telephone|url|lien|credit_photo|billet|^action$|^contexte$/i', $nom) === 1;
}

function modererChamps(array $champs): array {
    foreach ($champs as $nom => $valeur) {
        if (champSansModeration((string) $nom)) continue;
        if (is_array($valeur)) $champs[$nom] = modererChamps($valeur);
        elseif (is_string($valeur)) $champs[$nom] = masquerInsultes($valeur);
    }
    return $champs;
}

// Called once at the start of each request, before any controller reads the form.
function modererRequete(): void {
    $_POST = modererChamps($_POST);
    foreach (['q', 'lieu'] as $nom) {
        if (is_string($_GET[$nom] ?? null)) $_GET[$nom] = masquerInsultes($_GET[$nom]);
    }
}
