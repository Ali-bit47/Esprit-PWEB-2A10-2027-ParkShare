<?php

declare(strict_types=1);

// L’assistant prépare une réservation, une liste d’attente ou une annulation.
// L’IA dit seulement ce que la personne demande : les places, les vérifications et l’enregistrement se font ici, après un clic sur « Confirmer ».

const DUREE_DEMANDE_CHATBOT = 1800;

function phraseChatbot(string $langue, string $cle, string|int ...$v): string
{
    static $phrases;
    $phrases ??= [
        'fr' => [
            'quel' => 'Pour quel événement ?', 'inconnu' => 'Je ne trouve pas « %s » parmi les événements à venir. Voici les prochains :', 'aucun' => 'Aucun événement à venir ne correspond.',
            'lequel' => 'Plusieurs événements correspondent. Lequel ?', 'trouves' => 'Voici ce que j’ai trouvé :', 'combien' => 'Combien de places pour « %s » ?',
            'une' => 'J’ai trouvé une place pour « %s ». Vérifiez, puis cliquez sur « Confirmer ».',
            'cote' => 'J’ai trouvé %d places côte à côte pour « %s ». Vérifiez, puis cliquez sur « Confirmer ».',
            'separees' => 'Il ne reste pas %d places côte à côte pour « %s ». Voici des places séparées, les plus proches possible. Si elles vous conviennent, cliquez sur « Confirmer ».',
            'acceptees' => 'Voici %d places séparées pour « %s », les plus proches possible. Vérifiez, puis cliquez sur « Confirmer ».',
            'demander' => 'Il ne reste pas %d places côte à côte pour « %s ». Il y a encore des places séparées. Est-ce que cela vous convient ?',
            'sans_plan' => 'Il reste assez de places pour « %2$s ». Cet événement n’a pas de plan : je ne peux pas garantir %1$d places côte à côte. Si cela vous convient, cliquez sur « Confirmer ».',
            'sans_plan_demander' => 'Il reste assez de places pour « %2$s », mais cet événement n’a pas de plan : je ne peux pas garantir %1$d places côte à côte. Est-ce que cela vous convient ?',
            'plus' => 'Vérifiez les coordonnées, puis cliquez sur « Confirmer ».', 'sans_equipement' => 'Il n’y a plus de place « %s » pour cet événement. ',
            'manque' => 'Il n’y a pas assez de places pour « %s » : vous en voulez %d et il en reste %d.', 'complet' => '« %s » est complet : il ne reste aucune place.',
            'trop' => '« %s » a seulement %d places au total. Choisissez un nombre plus petit.',
            'attente' => 'Je peux vous inscrire sur la liste d’attente de « %s » pour %s. Cliquez sur « Confirmer » pour la rejoindre.',
            'deja' => 'Vous avez déjà réservé « %s ». Une seule réservation est possible par événement.', 'deja_attente' => 'Vous êtes déjà sur la liste d’attente de « %s ».',
            'offre' => 'Une place vous attend pour « %s ». Confirmez-la dans « Mes réservations » avant la fin du délai.',
            'connexion' => 'Il y a de la place pour « %s ». Connectez-vous : je garde votre demande et je vous propose les places juste après.', 'connexion_simple' => 'Connectez-vous d’abord. Je reprends juste après.',
            'fait_un' => 'C’est réservé ! Votre billet pour « %s » est prêt.', 'fait_plusieurs' => 'C’est réservé ! Vos %2$d billets pour « %1$s » sont prêts, un par place.',
            'fait_attente' => 'Vous êtes sur la liste d’attente de « %s ». Vous recevrez un e-mail si une place se libère.', 'fait_annule' => 'Votre réservation pour « %s » est annulée.',
            'annuler' => 'Voulez-vous vraiment annuler votre réservation pour « %s » ? Votre billet ne fonctionnera plus.', 'annuler_laquelle' => 'Quelle réservation voulez-vous annuler ?', 'rien_annuler' => 'Vous n’avez aucune réservation à venir à annuler.',
            'abandon' => 'D’accord, je m’arrête là. Rien n’a été changé.', 'prise' => 'Une de ces places vient d’être prise. ', 'expiree' => 'Cette proposition n’est plus valable. Redites-moi ce que vous voulez réserver.',
            'place' => '1 place', 'places' => '%d places', 'b_reserver' => 'Réserver %s', 'b_attente' => 'Liste d’attente (%s)', 'b_oui' => 'Voir les places séparées', 'b_non' => 'Non merci', 'b_connexion' => 'Se connecter', 'b_billet' => 'Voir mon billet', 'b_billets' => 'Voir mes billets', 'b_reservations' => 'Mes réservations',
        ],
        'en' => [
            'quel' => 'For which event?', 'inconnu' => 'I can’t find “%s” among the upcoming events. Here are the next ones:', 'aucun' => 'No upcoming event matches.',
            'lequel' => 'Several events match. Which one?', 'trouves' => 'Here is what I found:', 'combien' => 'How many spots for “%s”?',
            'une' => 'I found a spot for “%s”. Check it, then click “Confirm”.',
            'cote' => 'I found %d spots next to each other for “%s”. Check them, then click “Confirm”.',
            'separees' => 'There are no %d spots next to each other left for “%s”. Here are separate spots, as close together as possible. If they suit you, click “Confirm”.',
            'acceptees' => 'Here are %d separate spots for “%s”, as close together as possible. Check them, then click “Confirm”.',
            'demander' => 'There are no %d spots next to each other left for “%s”. Separate spots are still available. Would that be OK?',
            'sans_plan' => 'There are enough spots for “%2$s”. This event has no plan, so I can’t guarantee %1$d spots next to each other. If that suits you, click “Confirm”.',
            'sans_plan_demander' => 'There are enough spots for “%2$s”, but this event has no plan, so I can’t guarantee %1$d spots next to each other. Would that be OK?',
            'plus' => 'Check your details, then click “Confirm”.', 'sans_equipement' => 'There is no “%s” spot left for this event. ',
            'manque' => 'There aren’t enough spots for “%s”: you want %d and only %d left.', 'complet' => '“%s” is full: no spots left.',
            'trop' => '“%s” only has %d spots in total. Choose a smaller number.',
            'attente' => 'I can put you on the waiting list for “%s” for %s. Click “Confirm” to join.',
            'deja' => 'You have already booked “%s”. Only one booking per event is possible.', 'deja_attente' => 'You are already on the waiting list for “%s”.',
            'offre' => 'A spot is waiting for you for “%s”. Confirm it in “Mes réservations” before time runs out.',
            'connexion' => 'There is room for “%s”. Sign in: I’ll keep your request and suggest the spots right after.', 'connexion_simple' => 'Sign in first. I’ll carry on right after.',
            'fait_un' => 'Booked! Your ticket for “%s” is ready.', 'fait_plusieurs' => 'Booked! Your %2$d tickets for “%1$s” are ready, one per spot.',
            'fait_attente' => 'You are on the waiting list for “%s”. You will get an email if a spot opens up.', 'fait_annule' => 'Your booking for “%s” is cancelled.',
            'annuler' => 'Do you really want to cancel your booking for “%s”? Your ticket will stop working.', 'annuler_laquelle' => 'Which booking do you want to cancel?', 'rien_annuler' => 'You have no upcoming booking to cancel.',
            'abandon' => 'OK, I’ll stop there. Nothing was changed.', 'prise' => 'One of those spots has just been taken. ', 'expiree' => 'This suggestion is no longer valid. Tell me again what you want to book.',
            'place' => '1 spot', 'places' => '%d spots', 'b_reserver' => 'Book %s', 'b_attente' => 'Waiting list (%s)', 'b_oui' => 'See separate spots', 'b_non' => 'No thanks', 'b_connexion' => 'Sign in', 'b_billet' => 'See my ticket', 'b_billets' => 'See my tickets', 'b_reservations' => 'My bookings',
        ],
        'ar' => [
            'quel' => 'لأي فعالية؟', 'inconnu' => 'لم أجد «%s» ضمن الفعاليات القادمة. هذه أقرب الفعاليات:', 'aucun' => 'لا توجد فعالية قادمة مطابقة.',
            'lequel' => 'هناك عدة فعاليات مطابقة. أيّها؟', 'trouves' => 'هذا ما وجدته:', 'combien' => 'كم مكانا تريد لـ «%s»؟',
            'une' => 'وجدت مكانا لـ «%s». تحقق منه ثم اضغط على «تأكيد».',
            'cote' => 'وجدت %d أماكن متجاورة لـ «%s». تحقق منها ثم اضغط على «تأكيد».',
            'separees' => 'لم تعد هناك %d أماكن متجاورة لـ «%s». هذه أماكن منفصلة، الأقرب إلى بعضها. إذا ناسبتك فاضغط على «تأكيد».',
            'acceptees' => 'هذه %d أماكن منفصلة لـ «%s»، الأقرب إلى بعضها. تحقق منها ثم اضغط على «تأكيد».',
            'demander' => 'لم تعد هناك %d أماكن متجاورة لـ «%s». ما زالت هناك أماكن منفصلة. هل يناسبك ذلك؟',
            'sans_plan' => 'توجد أماكن كافية لـ «%2$s». ليس لهذه الفعالية مخطط، لذلك لا يمكنني ضمان %1$d أماكن متجاورة. إذا ناسبك ذلك فاضغط على «تأكيد».',
            'sans_plan_demander' => 'توجد أماكن كافية لـ «%2$s»، لكن ليس لهذه الفعالية مخطط ولا يمكنني ضمان %1$d أماكن متجاورة. هل يناسبك ذلك؟',
            'plus' => 'تحقق من بياناتك ثم اضغط على «تأكيد».', 'sans_equipement' => 'لم يعد هناك مكان «%s» لهذه الفعالية. ',
            'manque' => 'لا توجد أماكن كافية لـ «%s»: تريد %d وبقي %d.', 'complet' => '«%s» مكتملة: لم يبق أي مكان.',
            'trop' => 'لدى «%s» %d أماكن فقط في المجموع. اختر عددا أصغر.',
            'attente' => 'يمكنني تسجيلك في قائمة انتظار «%s» (%s). اضغط على «تأكيد» للانضمام.',
            'deja' => 'لقد حجزت «%s» من قبل. يمكن حجز مرة واحدة فقط لكل فعالية.', 'deja_attente' => 'أنت مسجل في قائمة انتظار «%s».',
            'offre' => 'هناك مكان في انتظارك لـ «%s». أكّده في « Mes réservations » قبل انتهاء المهلة.',
            'connexion' => 'توجد أماكن لـ «%s». سجّل الدخول: سأحتفظ بطلبك وأقترح عليك الأماكن بعد ذلك مباشرة.', 'connexion_simple' => 'سجّل الدخول أولا، وسأواصل بعد ذلك مباشرة.',
            'fait_un' => 'تم الحجز! تذكرتك لـ «%s» جاهزة.', 'fait_plusieurs' => 'تم الحجز! تذاكرك (%2$d) لـ «%1$s» جاهزة، تذكرة لكل مكان.',
            'fait_attente' => 'أنت الآن في قائمة انتظار «%s». ستصلك رسالة إلكترونية إذا توفر مكان.', 'fait_annule' => 'تم إلغاء حجزك لـ «%s».',
            'annuler' => 'هل تريد فعلا إلغاء حجزك لـ «%s»؟ لن تعمل تذكرتك بعد ذلك.', 'annuler_laquelle' => 'أي حجز تريد إلغاءه؟', 'rien_annuler' => 'ليس لديك أي حجز قادم لإلغائه.',
            'abandon' => 'حسنا، أتوقف هنا. لم يتغير شيء.', 'prise' => 'لقد حُجز أحد هذه الأماكن للتو. ', 'expiree' => 'لم يعد هذا الاقتراح صالحا. قل لي من جديد ماذا تريد أن تحجز.',
            'place' => 'مكان واحد', 'places' => '%d أماكن', 'b_reserver' => 'حجز %s', 'b_attente' => 'قائمة الانتظار (%s)', 'b_oui' => 'عرض الأماكن المنفصلة', 'b_non' => 'لا، شكرا', 'b_connexion' => 'تسجيل الدخول', 'b_billet' => 'عرض تذكرتي', 'b_billets' => 'عرض تذاكري', 'b_reservations' => 'حجوزاتي',
        ],
    ];
    $phrase = $phrases[$langue][$cle] ?? $phrases['fr'][$cle];
    // Un guillemet ne reste jamais seul en bout de ligne.
    return str_replace(['« ', ' »', ' ?', ' :', ' !'], ["«\u{A0}", "\u{A0}»", "\u{A0}?", "\u{A0}:", "\u{A0}!"], $v ? vsprintf($phrase, $v) : $phrase);
}

function nombreDePlaces(string $langue, int $n): string
{
    return $n === 1 ? phraseChatbot($langue, 'place') : phraseChatbot($langue, 'places', $n);
}

/* ---------- Comprendre la demande ---------- */

// Le nombre écrit par la personne passe avant celui de l’IA.
function nombreEcrit(string $texte, bool $seul = false, array $evenements = []): int
{
    $t = lieuNormalise($texte);
    // Le « 27 » de « FIFA 27 » n’est pas un nombre de places.
    foreach ($evenements as $ev) {
        if (preg_match_all('/[\pL\pN]+\s+\d+/u', lieuNormalise($ev->getTitre()), $titres)) $t = str_replace($titres[0], ' ', $t);
    }
    $mots = ['un'=>1,'une'=>1,'one'=>1,'a'=>1,'wa7ed'=>1,'wahda'=>1,'deux'=>2,'two'=>2,'zouz'=>2,'jouz'=>2,'trois'=>3,'three'=>3,'tlatha'=>3,'quatre'=>4,'four'=>4,'arb3a'=>4,'cinq'=>5,'five'=>5,'5amsa'=>5,'six'=>6,'sept'=>7,'seven'=>7,'huit'=>8,'eight'=>8,'neuf'=>9,'nine'=>9,'dix'=>10,'ten'=>10];
    $t = strtr($t, ['٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9']);
    if (preg_match('/مكانين|موقفين|سيارتين|بلاصتين/u', $t)) return 2;
    $nombre = '(\d{1,3}|' . implode('|', array_keys($mots)) . ')';
    $quoi = '(?:places?|emplacements?|spots?|spaces?|parking|voitures?|cars?|vehicules?|blassa|blayes|billets?|tickets?|أماكن|اماكن|مواقف|سيارات|بلايص)';
    $autre = '(?!(?:' . implode('|', array_keys($mots)) . ')\s)[\pL-]+\s+';
    if (preg_match_all('/(?<![\pL\pN])' . $nombre . '\s+(?:' . $autre . '){0,2}?' . $quoi . '(?!\pL)/u', $t, $m)) {
        return max(array_map(static fn (string $n): int => $mots[$n] ?? (int) $n, $m[1]));
    }
    if (($seul && preg_match('/^(?:non\s*,?\s*|plutot\s+|only\s+|juste\s+|just\s+|make it\s+)*' . $nombre . '(?:\s+(?:plutot|svp|please|s il vous plait))?\s*[.!]?$/u', $t, $m))) {
        return $mots[$m[1]] ?? (int) $m[1];
    }
    return 0;
}

function ouiChatbot(string $texte): bool
{
    return preg_match('/^(?:oui|ouais|ok(?:ay)?|d.?accord|yes|yeah|yep|sure|parfait|perfect|ca (?:me )?(?:va|convient)|vas ?y|confirme[rz]?|confirm|go ahead|ey|eyh|behi|نعم|اي|موافق|باهي)(?:[\s,.!]+(?:oui|merci|svp|please|thanks|ca (?:me )?(?:va|convient)|parfait|d.?accord|vas ?y|confirme[rz]?|confirm|go ahead))*[\s.!]*$/u', lieuNormalise($texte)) === 1;
}

function nonChatbot(string $texte): bool
{
    return preg_match('/^(?:non|no|nope|laisse(?:z)? tomber|never ?mind|annule(?:r|z)?(?: tout)?|stop|cancel|forget it|لا)(?:[\s,.!]+(?:merci|thanks|laisse(?:z)? tomber|thank you|شكرا))*[\s.!]*$/u', lieuNormalise($texte)) === 1;
}

// Les événements dont le titre partage le plus de mots avec le message.
function evenementsNommes(array $evenements, string $texte): array
{
    $mots = array_diff(motsRecherche($texte), ['reserver','reserve','reservation','place','parking','spot','book','booking','cote','two','deux','trois','three','voiture','billet','annuler','cancel','attente','annule']);
    $scores = [];
    foreach ($evenements as $ev) {
        if (str_contains(lieuNormalise($texte), lieuNormalise($ev->getTitre()))) $scores[$ev->getId()] = 100;
        elseif ($n = count(array_intersect($mots, motsRecherche($ev->getTitre())))) $scores[$ev->getId()] = $n;
    }
    return $scores ? array_keys($scores, max($scores), true) : [];
}

// Sans l’IA : les mots les plus courants suffisent pour réserver, annuler ou répondre à une question de l’assistant.
function demandeLocale(string $texte, array $evenements, ?array $encours): ?array
{
    $t = str_replace(["'", '’', '-'], ' ', lieuNormalise($texte));
    $demande = ['type' => '', 'evenements' => evenementsNommes($evenements, $texte), 'places' => nombreEcrit($texte, (bool) $encours, $evenements)];
    if ($encours && nonChatbot($texte) && ($encours['type'] !== 'annuler' || !preg_match('/annul|cancel/i', $texte))) return ['type' => 'abandon'];
    if ($encours && ouiChatbot($texte)) return ['type' => $encours['type'], 'accepte_separees' => $encours['etat'] === 'separees'];
    if (preg_match('/\b(?:comment|how)\b/', $t)) return null;
    if (preg_match('/\b(?:annule|cancel|libere)/u', $t) && preg_match('/reserv|booking|place|spot|billet|ticket/u', $t)) $demande['type'] = 'annuler';
    elseif (preg_match('/\b(?:reserv(?!ations)|book\b|n7ebb? (?:blassa|na?7jez))|احجز|نحجز|حجز/u', $t)) $demande['type'] = 'reserver';
    elseif ($encours && ($demande['evenements'] || $demande['places'])) $demande['type'] = $encours['type'];
    if ($demande['type'] === '') return null;
    $cote = preg_match('/cote a cote|voisin|adjacent|next to each other|side by side|together|collee|بجانب|متجاور/u', $t);
    $demande['cote_a_cote'] = !$cote ? '' : (preg_match('/oblig|absolu|must|have to|need to|imperati|uniquement|seulement|only|il faut|doivent|لازم/u', $t) ? 'obligatoire' : 'preference');
    $demande['liste_attente'] = preg_match('/liste d attente|waiting list|قائمة الانتظار/u', $t) === 1;
    $demande['accepte_separees'] = preg_match('/separe|n importe (?:ou|quelles?)|anywhere|any spots?/u', $t) === 1 && !$cote;
    return $demande;
}

// Garde seulement des valeurs connues, puis complète la demande déjà commencée.
function completerDemande(array $demande, ?array $encours, string $texte, array $evenements): array
{
    $type = in_array($demande['type'] ?? '', ['reserver', 'annuler', 'evenements', 'abandon'], true) ? $demande['type'] : 'reserver';
    $suite = $encours && $encours['type'] === $type ? $encours : null;
    $ids = array_values(array_unique(array_filter(array_map('intval', is_array($demande['evenements'] ?? null) ? $demande['evenements'] : []))));
    $recherche = is_string($demande['recherche'] ?? null) ? mb_substr(masquerInsultes(trim($demande['recherche'])), 0, 60) : '';
    // L’IA dit que rien ne correspond : on n’en choisit pas un autre à sa place.
    if (!$ids && $recherche === '' && $texte !== '') $ids = evenementsNommes($evenements, $texte);
    $places = nombreEcrit($texte, (bool) $suite, $evenements) ?: max(0, min(999, (int) filter_var($demande['places'] ?? 0, FILTER_VALIDATE_INT)));
    $cote = in_array($demande['cote_a_cote'] ?? '', ['obligatoire', 'preference'], true) ? $demande['cote_a_cote'] : '';
    $accepte = ($demande['accepte_separees'] ?? false) === true;
    // « Oui » accepte les places séparées seulement quand l’assistant vient de poser la question.
    if ($suite && $suite['etat'] === 'separees' && ouiChatbot($texte)) $accepte = true;
    $nouvelle = ['type' => $type, 'evenements' => $ids ?: ($recherche === '' ? $suite['evenements'] ?? [] : []), 'recherche' => $ids ? '' : $recherche,
        'places' => $places ?: ($suite['places'] ?? 0), 'cote' => $cote ?: ($suite['cote'] ?? ''), 'accepte' => $accepte || ($cote === '' && ($suite['accepte'] ?? false)),
        'equipement' => isset(equipementsParking()[$demande['equipement'] ?? '']) ? $demande['equipement'] : ($suite['equipement'] ?? ''),
        'attente' => ($demande['liste_attente'] ?? false) === true || ($places === 0 && !$ids && ($suite['attente'] ?? false))];
    return $nouvelle;
}

/* ---------- Choisir les places ---------- */

function codePlaceChatbot(array $place): string
{
    return $place['niveau'] . ':' . $place['numero'];
}

// Rend [places, côte à côte]. Le rez-de-chaussée et les premières places passent d’abord ; les places équipées seulement si besoin.
function meilleuresPlaces(array $plan, int $n, string $equipement): array
{
    $convient = static fn (array $places): bool => $equipement === '' || in_array($equipement, array_column($places, 'equipement'), true);
    $simples = array_values(array_filter($plan, static fn (array $p): bool => $p['equipement'] === '' || $p['equipement'] === $equipement));
    foreach (count($simples) >= $n ? [$simples, $plan] : [$plan] as $libres) {
        for ($i = 0; $i + $n <= count($libres); $i++) {
            $suite = array_slice($libres, $i, $n);
            if (count(choisirPlacesAdjacentes($suite, $n, false)) === $n && $convient($suite)) return [$suite, true];
        }
    }
    // Séparées : le groupe le plus serré, sur un seul étage si possible.
    $ecart = static fn (array $a, array $b): int => $a['niveau'] !== $b['niveau'] ? 1000 * abs($a['niveau'] - $b['niveau'])
        : 4 * abs(intdiv($a['numero'] - 1, 10) - intdiv($b['numero'] - 1, 10)) + abs(($a['numero'] - 1) % 10 - ($b['numero'] - 1) % 10);
    $libres = count($simples) >= $n ? $simples : $plan;
    $meilleur = [];
    $prix = PHP_INT_MAX;
    foreach ($libres as $depart) {
        if (!$convient([$depart])) continue;
        $autour = $libres;
        usort($autour, static fn (array $a, array $b): int => $ecart($depart, $a) <=> $ecart($depart, $b));
        $groupe = array_slice($autour, 0, $n);
        $total = array_sum(array_map(static fn (array $p): int => $ecart($depart, $p), $groupe));
        if ($total < $prix) [$meilleur, $prix] = [$groupe, $total];
    }
    usort($meilleur, static fn (array $a, array $b): int => [$a['niveau'], $a['numero']] <=> [$b['niveau'], $b['numero']]);
    return [$meilleur, false];
}

// Petit dessin des rangées concernées : 10 places par rangée.
function dessinPlaces(array $plan, array $choix): array
{
    $libres = array_flip(array_map('codePlaceChatbot', $plan));
    $choisies = array_flip(array_map('codePlaceChatbot', $choix));
    $rangees = [];
    foreach ($choix as $place) {
        $rangee = intdiv((int) $place['numero'] - 1, 10);
        $cle = $place['niveau'] . '-' . $rangee;
        if (isset($rangees[$cle]) || count($rangees) >= 4) continue;
        $cases = '';
        for ($i = 1; $i <= 10; $i++) {
            $code = $place['niveau'] . ':' . ($rangee * 10 + $i);
            $cases .= isset($choisies[$code]) ? 'x' : (isset($libres[$code]) ? 'o' : '.');
        }
        $rangees[$cle] = ['nom' => nomNiveau((int) $place['niveau']) . ' · ' . chr(65 + $rangee), 'cases' => $cases];
    }
    return array_values($rangees);
}

/* ---------- Coordonnées ---------- */

// Celles de la dernière réservation, sinon celles du compte. Les champs à corriger sont rendus à part.
function contactChatbot(PDO $db, string $compte): array
{
    $contact = requete($db, "SELECT prenom, nom, telephone FROM reservations WHERE participant=? AND prenom<>'' ORDER BY id DESC LIMIT 1", [$compte])->fetch() ?: [];
    $site = compteSite($compte) ?? [];
    $valide = ['prenom' => 'Ali', 'nom' => 'Ali', 'telephone' => '20000000'];
    $contact = array_map(static fn (string $champ): string => trim((string) ($contact[$champ] ?? '')) ?: trim((string) ($site[$champ] ?? '')), array_combine(array_keys($valide), array_keys($valide)));
    $manque = [];
    foreach ($contact as $champ => $valeur) {
        try {
            $contact[$champ] = array_combine(array_keys($valide), coordonneesReservation([$champ => $valeur] + $valide))[$champ];
        } catch (DomainException) {
            $manque[] = $champ;
        }
    }
    return [$contact, $manque];
}

/* ---------- Répondre ---------- */

function ficheEvenementChatbot(EvenementModel $ev, string $langue): array
{
    $debut = $ev->getDateDebut();
    return ['id' => $ev->getId(), 'titre' => $ev->getTitre(), 'photo' => photoEvenement($ev), 'lieu' => $ev->getLieu(), 'reste' => placesRestantesEvenement($ev),
        'date' => ($langue === 'fr' ? ucfirst(dateLongue($debut)) : date($langue === 'en' ? 'l j F Y' : 'd/m/Y', strtotime($debut))) . ' · ' . date('H:i', strtotime($debut))];
}

// $demande vient de completerDemande(). Rien n’est enregistré ici.
function repondreDemande(PDO $db, string $compte, string $langue, array $demande, string $avant = ''): array
{
    $dire = static fn (string $cle, string|int ...$v): string => phraseChatbot($langue, $cle, ...$v);
    $etape = bin2hex(random_bytes(8));
    $rendre = static function (string $texte, string $etat = '', array $plus = []) use ($langue, $demande, $compte, $etape, $avant): array {
        return $plus + ['langue' => $langue, 'hors_sujet' => false, 'reponse' => $avant . $texte, 'action' => null, 'carte' => null, 'choix' => [], 'etape' => $etape,
            'attente' => $etat === '' ? null : ['etat' => $etat, 'etape' => $etape, 'compte' => $compte, 'langue' => $langue, 'cree' => time()] + ($plus['garder'] ?? []) + $demande];
    };
    if ($demande['type'] === 'abandon') return $rendre($dire('abandon'));
    $avenir = [];
    foreach (evenementsAVenir($db) as $ev) $avenir[$ev->getId()] = $ev;
    $liste = static fn (array $evenements, string $pour): array => ['carte' => ['type' => 'evenements', 'pour' => $pour,
        'evenements' => array_map(static fn (EvenementModel $ev): array => ficheEvenementChatbot($ev, $langue), array_slice(array_values($evenements), 0, 6))]];
    $choisis = array_intersect_key($avenir, array_flip($demande['evenements']));

    if ($demande['type'] === 'evenements') {
        if (!$choisis && $demande['recherche'] === '') $choisis = $avenir;
        if (!$choisis) $choisis = array_filter($avenir, static fn (EvenementModel $ev): bool => evenementCorrespond($ev, $demande['recherche']));
        return $choisis ? $rendre($dire('trouves'), '', $liste($choisis, 'voir')) : $rendre($dire('aucun'));
    }
    if ($demande['type'] === 'annuler') {
        if ($compte === '0') return $rendre($dire('connexion_simple'), 'connexion', ['choix' => [['texte' => $dire('b_connexion'), 'connexion' => true]]]);
        $actives = [];
        foreach (reservationsParticipant($db, $compte) as $r) if (reservationAVenir($r)) $actives[$r['id']] = $r;
        if (!$actives) return $rendre($dire('rien_annuler'));
        $voulues = array_intersect_key($actives, array_flip($demande['evenements'])) ?: $actives;
        if (count($voulues) > 1) return $rendre($dire('annuler_laquelle'), 'evenement', $liste(array_intersect_key($avenir, $voulues), 'choisir'));
        $r = reset($voulues);
        $places = placesParticipants($db, (int) $r['id'])[$r['reservation_id']] ?? [nombreDePlaces($langue, (int) $r['quantite'])];
        return $rendre($dire('annuler', $r['titre']), 'confirmer', ['garder' => ['evenements' => [(int) $r['id']]],
            'carte' => ['type' => 'annulation', 'evenement' => ficheEvenementChatbot($avenir[$r['id']] ?? evenementDepuisLigne($r + ['confirmees' => 0]), $langue), 'places' => $places]]);
    }

    if (!$choisis) {
        if (!$avenir) return $rendre($dire('aucun'));
        $proches = $demande['recherche'] === '' ? [] : array_filter($avenir, static fn (EvenementModel $ev): bool => evenementCorrespond($ev, $demande['recherche']));
        if (count($proches) === 1) $choisis = $proches;
        else {
            $texte = $proches ? $dire('lequel') : ($demande['recherche'] !== '' ? $dire('inconnu', $demande['recherche']) : $dire('quel'));
            return $rendre($texte, 'evenement', ['garder' => ['recherche' => '']] + $liste(array_filter($proches ?: $avenir, static fn ($ev) => $proches || placesRestantesEvenement($ev) > 0), 'choisir'));
        }
    }
    if (count($choisis) > 1) return $rendre($dire('lequel'), 'evenement', $liste($choisis, 'choisir'));
    $ev = reset($choisis);
    $id = $ev->getId();
    $titre = $ev->getTitre();
    $demande['evenements'] = [$id];
    $demande['recherche'] = '';
    $rendre = static fn (string $texte, string $etat = '', array $plus = []): array => $rendre($texte, $etat, ['garder' => ($plus['garder'] ?? []) + ['evenements' => [$id], 'recherche' => '']] + $plus);

    if ($compte !== '0' && ($r = reservationsParticipant($db, $compte, $id)[0] ?? null) && in_array($r['reservation'], ['confirmee', 'en_attente'], true)) {
        $confirmee = $r['reservation'] === 'confirmee';
        $offre = !$confirmee && $r['offre_jusqua'] && strtotime($r['offre_jusqua']) > time();
        return $rendre($dire($confirmee ? 'deja' : ($offre ? 'offre' : 'deja_attente'), $titre), '', ['choix' => [$confirmee
            ? ['texte' => $dire((int) $r['quantite'] > 1 ? 'b_billets' : 'b_billet'), 'lien' => lienMesBillets($id, (int) $r['quantite'])]
            : ['texte' => $dire('b_reservations'), 'lien' => '?page=reservations#reservation-' . $id]]]);
    }
    $plan = placesDisponiblesSurPlan($db, $id);
    $reste = placesRestantes($db, $id, $ev->getCapacite());
    if ($plan !== null) $reste = min($reste, count($plan));
    $n = $demande['places'];
    $connexion = [['texte' => $dire('b_connexion'), 'connexion' => true]];
    if (!$n && $reste) {
        return $rendre($dire('combien', $titre), 'places', ['choix' => array_map(static fn (int $x): array => ['texte' => nombreDePlaces($langue, $x), 'envoi' => ['places' => $x]], range(1, min(4, $reste)))]);
    }
    $n = max(1, $n);
    if ($n > $ev->getCapacite()) return $rendre($dire('trop', $titre, $ev->getCapacite()), 'places', $reste ? ['garder' => ['places' => 0], 'choix' => [['texte' => $dire('b_reserver', nombreDePlaces($langue, $reste)), 'envoi' => ['places' => $reste]]]] : []);
    $attente = $demande['attente'] && $n > $reste;
    if ($n > $reste && !$attente) {
        $choix = $reste ? [['texte' => $dire('b_reserver', nombreDePlaces($langue, $reste)), 'envoi' => ['places' => $reste]]] : [];
        $choix[] = ['texte' => $dire('b_attente', nombreDePlaces($langue, $n)), 'envoi' => ['places' => $n, 'attente' => 1]];
        return $rendre($reste ? $dire('manque', $titre, $n, $reste) : $dire('complet', $titre), 'manque', ['garder' => ['places' => $n], 'choix' => $choix]);
    }
    if ($compte === '0') return $rendre($dire('connexion', $titre), 'connexion', ['garder' => ['places' => $n], 'choix' => $connexion]);

    $obligatoire = $demande['cote'] === 'obligatoire' && !$demande['accepte'];
    $separees = [['texte' => $dire('b_oui'), 'envoi' => ['separees' => 1]], ['texte' => $dire('b_non'), 'envoi' => ['abandon' => 1]]];
    $choixPlaces = $dessin = [];
    if ($attente) {
        $texte = $dire('attente', $titre, nombreDePlaces($langue, $n));
    } elseif ($plan === null) {
        if ($n > 1 && $obligatoire) return $rendre($dire('sans_plan_demander', $n, $titre), 'separees', ['garder' => ['places' => $n], 'choix' => [['texte' => $dire('b_reserver', nombreDePlaces($langue, $n)), 'envoi' => ['separees' => 1]], $separees[1]]]);
        $texte = $n > 1 && $demande['cote'] !== '' ? $dire('sans_plan', $n, $titre) : $dire('b_reserver', nombreDePlaces($langue, $n)) . ' · ' . $titre . '. ' . $dire('plus');
    } else {
        $equipement = $demande['equipement'];
        $note = '';
        if ($equipement !== '' && !in_array($equipement, array_column($plan, 'equipement'), true)) {
            $note = $dire('sans_equipement', equipementsParking()[$equipement]);
            $equipement = '';
        }
        [$places, $cote] = meilleuresPlaces($plan, $n, $equipement);
        if (!$cote && $n > 1 && $obligatoire) return $rendre($note . $dire('demander', $n, $titre), 'separees', ['garder' => ['places' => $n], 'choix' => $separees]);
        $texte = $note . ($n === 1 ? $dire('une', $titre) : $dire($cote ? 'cote' : ($demande['accepte'] ? 'acceptees' : 'separees'), $n, $titre));
        $choixPlaces = array_map('codePlaceChatbot', $places);
        $dessin = dessinPlaces($plan, $places);
        $noms = array_map(static fn (array $p): string => nomNiveau((int) $p['niveau']) . ' · ' . nomPlace((int) $p['numero'])
            . ($p['equipement'] !== '' ? ' (' . (equipementsParking()[$p['equipement']] ?? '') . ')' : ''), $places);
    }
    [$contact, $manque] = contactChatbot($db, $compte);
    return $rendre($texte, 'confirmer', ['garder' => ['places' => $n, 'attente' => $attente, 'choix' => $choixPlaces],
        'carte' => ['type' => $attente ? 'attente' : 'reservation', 'evenement' => ficheEvenementChatbot($ev, $langue), 'places' => $noms ?? [nombreDePlaces($langue, $n)],
            'plan' => $dessin, 'contact' => $contact, 'manque' => $manque]]);
}

// Le clic sur « Confirmer ». Mêmes fonctions et même transaction que le formulaire de réservation.
function confirmerDemande(PDO $db, string $compte, string $langue, ?array $demande, string $etape, array $form): array
{
    $dire = static fn (string $cle, string|int ...$v): string => phraseChatbot($langue, $cle, ...$v);
    $fini = static fn (string $texte, array $choix = []): array => ['langue' => $langue, 'hors_sujet' => false, 'reponse' => $texte, 'action' => null, 'carte' => null, 'choix' => $choix, 'etape' => bin2hex(random_bytes(8)), 'attente' => null];
    if (!$demande || $compte === '0' || $demande['etat'] !== 'confirmer' || $demande['compte'] !== $compte || !hash_equals($demande['etape'], $etape)) return $fini($dire('expiree'));
    $id = $demande['evenements'][0];
    $action = $demande['type'] === 'annuler' ? 'annuler' : ($demande['attente'] ? 'attendre' : 'reserver');
    [$contact] = contactChatbot($db, $compte);
    foreach ($contact as $champ => $_) if (is_string($form[$champ] ?? null)) $contact[$champ] = $form[$champ];
    // Un nom ou un numéro à corriger : la carte reste ouverte avec le message.
    if ($action !== 'annuler') coordonneesReservation($contact);
    $db->beginTransaction();
    try {
        $titre = (string) requete($db, 'SELECT titre FROM evenements WHERE id=? FOR UPDATE', [$id])->fetchColumn();
        $avant = etatEvenement($db, $id);
        if ($action === 'annuler') annuler($db, $id, $compte);
        else reserver($db, $id, $compte, $action === 'attendre', $contact + ['quantite' => (string) $demande['places'], 'places_plan' => $demande['choix'] ?? [],
            'places_separees' => $demande['cote'] === 'obligatoire' && !$demande['accepte'] ? '' : '1']);
        noterCourriers($db, $avant, etatEvenement($db, $id), $action, $compte);
        $db->commit();
    } catch (DomainException) {
        $db->rollBack();
        // Une place prise entre-temps, un événement complet ou annulé : la situation actuelle, avec une nouvelle proposition si possible.
        $encore = array_map('codePlaceChatbot', placesDisponiblesSurPlan($db, $id) ?? []);
        $prise = $action === 'reserver' && array_diff($demande['choix'] ?? [], $encore);
        return repondreDemande($db, $compte, $langue, $demande, $prise ? $dire('prise') : '');
    } catch (Throwable $erreur) {
        $db->rollBack();
        throw $erreur;
    }
    if ($action === 'annuler') return $fini($dire('fait_annule', $titre));
    if ($action === 'attendre') return $fini($dire('fait_attente', $titre), [['texte' => $dire('b_reservations'), 'lien' => '?page=reservations#reservation-' . $id]]);
    $n = $demande['places'];
    return $fini($n > 1 ? $dire('fait_plusieurs', $titre, $n) : $dire('fait_un', $titre), [['texte' => $dire($n > 1 ? 'b_billets' : 'b_billet'), 'lien' => lienMesBillets($id, $n), 'principal' => true]]);
}
