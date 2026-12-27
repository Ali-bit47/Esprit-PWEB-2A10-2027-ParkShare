<?php
declare(strict_types=1);

// "2 heures", "1 heure 30", "45 minutes" or "2 jours et 3 heures". Empty when the end is unknown.
function dureeEvenement(string $debut, ?string $fin): string {
    $minutes = $fin ? intdiv(strtotime($fin) - strtotime($debut), 60) : 0;
    if ($minutes <= 0) return '';
    [$jours, $heures, $reste] = [intdiv($minutes, 1440), intdiv($minutes % 1440, 60), $minutes % 60];
    $compter = static fn (int $n, string $mot): string => $n . ' ' . $mot . ($n > 1 ? 's' : '');
    if ($jours) return $compter($jours, 'jour') . ($heures ? ' et ' . $compter($heures, 'heure') : '');
    if (!$heures) return $compter($reste, 'minute');
    return $compter($heures, 'heure') . ($reste ? ' ' . sprintf('%02d', $reste) : '');
}

// Every event has a description: this simple one is used when nobody wrote it and the AI is unavailable.
function descriptionLocale(string $titre, string $categorie, string $lieu): string {
    $ou = $lieu !== '' ? ' à ' . $lieu : '';
    return sprintf(match ($categorie) {
        'mariage' => '« %s » réunit les mariés et leurs invités%s, pour célébrer ce jour important et partager un moment de joie avec leurs proches.',
        'musique' => '« %s » vous attend%s pour un moment musical à vivre sur place, seul ou entre amis. Installez-vous et laissez-vous porter par les artistes.',
        'sport' => '« %s » vous donne rendez-vous%s. Venez participer ou encourager, et profitez de l’énergie du sport dans une ambiance conviviale.',
        default => '« %s » vous donne rendez-vous%s. Une occasion simple de découvrir, d’échanger et de passer un bon moment avec les autres participants.',
    }, $titre, $ou);
}

function descriptionEvenement(EvenementModel $evenement): string {
    return trim($evenement->description) ?: descriptionLocale($evenement->getTitre(), categorieEvenement($evenement), $evenement->getLieu());
}

// An event saved without a description gets one, written from its own information only.
function completerDescriptionEvenement(array $form): array {
    $texte = static fn (string $champ, int $limite): string => is_string($form[$champ] ?? null) ? mb_substr(trim($form[$champ]), 0, $limite) : '';
    $titre = $texte('titre', 150);
    if ($texte('description', 700) !== '' || $titre === '' || !mb_check_encoding($titre, 'UTF-8')) return $form;
    $categorie = $texte('categorie', 20);
    $lieu = $texte('lieu', 150);
    $reponse = modeleParkShare('Write the description of an event page. The user message is JSON with what is known about the event. Return {"description":"..."}: 2 or 3 French sentences, 160 to 320 characters, warm and plain, speaking to visitors with "vous". '
        .'Say what the event is and what people will enjoy there. Use only the given information: never invent a performer, organizer, price, distance, food, prize, programme or rule, and never say anything about prices, level or fame. '
        .'Leave out the date, the hours and the duration, they are shown next to it. No exclamation mark, no superlative, no title repeated between quotes, no mention of AI.',
        json_encode(array_filter(['titre'=>$titre, 'categorie'=>categoriesEvenements()[$categorie] ?? '', 'lieu'=>$lieu, 'programme'=>$texte('programme', 700),
            'infos_pratiques'=>$texte('infos_pratiques', 400), 'public'=>$texte('public_evenement', 20)]), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), 400);
    $ecrite = is_string($reponse['description'] ?? null) ? trim($reponse['description']) : '';
    $form['description'] = mb_strlen($ecrite) >= 40 && mb_strlen($ecrite) <= 700 && !citeModele($ecrite)
        ? masquerInsultes($ecrite) : descriptionLocale($titre, $categorie, $lieu);
    return $form;
}
