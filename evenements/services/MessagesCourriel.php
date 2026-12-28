<?php

declare(strict_types=1);

// Tous les e-mails de ParkShare : à qui, quand. Le texte est dans messageCourriel(), le dessin dans views/courriel.php.
function typesCourriel(): array
{
    return [
        'Participants' => [
            'reservation-confirmee' => ['Réservation confirmée', 'Après une réservation ou une place acceptée'],
            'liste-attente' => ['Liste d’attente', 'Quand l’événement est complet'],
            'place-liberee' => ['Place libérée', 'Quand une place est gardée 30 minutes'],
            'offre-expiree' => ['Offre expirée', 'Quand la place gardée n’a pas été confirmée'],
            'rappel' => ['Rappel 14 jours avant', 'Pour les réservations faites à l’avance'],
            'rappel-veille' => ['Rappel de la veille', 'Dans les 24 heures avant le début'],
            'rappel-2h' => ['Rappel 2 heures avant', 'Juste avant le départ, si la personne n’est pas encore arrivée'],
            'places-modifiees' => ['Places changées', 'Quand le participant choisit d’autres places'],
            'coordonnees-modifiees' => ['Coordonnées modifiées', 'Quand le nom ou le téléphone change'],
            'evenement-modifie' => ['Événement modifié', 'Quand la date, le lieu ou le parking change'],
            'evenement-annule' => ['Événement annulé', 'Quand l’administration annule ou supprime'],
            'reservation-annulee' => ['Réservation annulée', 'Quand le participant libère sa place'],
            'attente-quittee' => ['Liste d’attente quittée', 'Quand le participant quitte la liste'],
            'reservation-retiree' => ['Réservation retirée', 'Quand l’administration retire un participant'],
            'arrivee' => ['Arrivée enregistrée', 'Quand le billet est validé à l’entrée'],
            'merci' => ['Merci', 'Après l’événement, aux personnes venues'],
        ],
        'Organisateurs' => [
            'proposition-envoyee' => ['Proposition reçue', 'Quand la proposition part en validation'],
            'proposition-publiee' => ['Événement en ligne', 'Quand l’administration confirme'],
            'proposition-refusee' => ['Proposition à corriger', 'Quand l’administration refuse, avec le motif'],
            'proposition-retiree' => ['Proposition annulée', 'Quand l’organisateur retire sa proposition'],
            'organisateur-complet' => ['Événement complet', 'Quand la dernière place est réservée'],
            'organisateur-annule' => ['Événement annulé', 'Quand l’administration annule son événement'],
        ],
        'Administration' => [
            'admin-proposition' => ['Proposition à valider', 'Au compte Gmail connecté'],
        ],
        'Comptes du site' => [
            'compte-bienvenue' => ['Bienvenue', 'Après l’inscription'],
            'compte-cree' => ['Compte créé pour vous', 'Quand un administrateur crée le compte'],
            'compte-email' => ['Adresse e-mail modifiée', 'À l’ancienne et à la nouvelle adresse'],
            'compte-mot-de-passe' => ['Mot de passe modifié', 'Après chaque changement'],
            'compte-verrouille' => ['Connexions échouées', 'Après 5 mots de passe incorrects'],
            'compte-role' => ['Rôle modifié', 'Quand un administrateur change le rôle'],
            'compte-bloque' => ['Compte bloqué', 'Quand un administrateur bloque le compte'],
            'compte-debloque' => ['Compte débloqué', 'Quand l’accès est rétabli'],
            'compte-supprime' => ['Compte supprimé', 'Après la suppression'],
        ],
    ];
}

// « 18 h 00 »
function heureCourriel(string $date): string
{
    return date('H \h i', strtotime($date));
}

// « samedi 12 juin »
function jourCourriel(string $date): string
{
    return preg_replace('/ \d{4}$/', '', dateLongue($date));
}

// Titre raccourci pour l’objet : une boîte mail en montre une soixantaine de caractères.
function titreObjet(string $titre, int $longueur = 48): string
{
    $titre = trim(preg_replace('/[\s\p{C}]+/u', ' ', $titre) ?? '');
    return mb_strlen($titre) > $longueur ? rtrim(mb_substr($titre, 0, $longueur - 1), ' ,.:-') . '…' : $titre;
}

function placesCourriel(array $r): array
{
    if ($r['places']) return [count($r['places']) > 1 ? 'Vos places' : 'Votre place', implode("\n", $r['places'])];
    return ['Nombre de places', (string) $r['quantite']];
}

function messageCourriel(string $type, array $d): array
{
    $r = $d['fiche'] ?? [];
    $t = $r ? titreObjet($r['titre']) : '';
    $module = adresseSite() . '/evenements/public/index.php';
    $site = adresseSite() . '/index.php';
    $reservations = $module . '?page=reservations';
    $billet = $r ? $reservations . '&billet=' . $r['id'] . (($r['quantite'] ?? 1) > 1 ? '&ouvrir=1' : '') . '#billet-' . $r['id'] : '';
    $explorer = ['Voir les événements', $module . '?page=evenements'];
    $itineraire = !empty($r['itineraire']) ? ['Ouvrir l’itinéraire vers le parking', $r['itineraire']] : null;
    $parking = !empty($r['parking']) ? [['Parking', $r['parking']]] : [];
    $details = $r && isset($r['quantite']) ? [...$parking, placesCourriel($r)] : $parking;
    $bonjour = 'Bonjour ' . ($d['prenom'] ?? '') . ',';
    $jour = $r ? jourCourriel($r['date_debut']) : '';
    $heure = $r ? heureCourriel($r['date_debut']) : '';
    $plusieurs = ($r['quantite'] ?? 1) > 1;
    $places = $plusieurs ? 'Vos places sont' : 'Votre place est';
    $voirBillet = $plusieurs ? 'Voir mes billets' : 'Voir mon billet';

    $m = match ($type) {
        'reservation-confirmee' => [
            'ton' => 'ok', 'bandeau' => 'Réservation confirmée',
            'sujet' => "Réservation confirmée : $t, $jour",
            'titre' => $plusieurs ? 'Vos places vous attendent' : 'Votre place vous attend',
            'texte' => [$bonjour, $plusieurs ? 'C’est noté. Chaque place a son propre billet QR : envoyez à chaque personne le sien.' : 'C’est noté. Présentez votre billet QR à l’entrée du parking.'],
            'details' => $details, 'bouton' => [$voirBillet, $billet], 'lien' => $itineraire,
            'note' => 'Le fichier joint ajoute l’événement à votre agenda.',
        ],
        'liste-attente' => [
            'ton' => 'attention', 'bandeau' => 'Liste d’attente',
            'sujet' => "Vous êtes sur la liste d’attente : $t",
            'titre' => 'Vous êtes sur la liste d’attente',
            'texte' => [$bonjour, 'L’événement est complet pour le moment. Dès qu’une place se libère pour vous, nous vous écrivons. Vous aurez 30 minutes pour la confirmer.'],
            'details' => [...$parking, ['Places demandées', (string) $r['quantite']]],
            'bouton' => ['Voir ma demande', $reservations],
        ],
        'place-liberee' => [
            'ton' => 'attention', 'bandeau' => 'À confirmer avant ' . heureCourriel($r['offre_jusqua']),
            'sujet' => 'À confirmer avant ' . heureCourriel($r['offre_jusqua']) . " : une place pour $t",
            'titre' => $plusieurs ? 'Des places se sont libérées pour vous' : 'Une place s’est libérée pour vous',
            'texte' => [$bonjour, ($plusieurs ? 'Nous vous les gardons' : 'Nous vous la gardons') . ' jusqu’à ' . heureCourriel($r['offre_jusqua']) . '. Après cette heure, la personne suivante sera prévenue.'],
            'details' => $details, 'bouton' => ['Confirmer ma réservation', $reservations . '#reservation-' . $r['id']],
        ],
        'offre-expiree' => [
            'ton' => 'fin', 'bandeau' => 'Offre expirée',
            'sujet' => "La place gardée a expiré : $t",
            'titre' => 'La place n’est plus gardée',
            'texte' => [$bonjour, 'La place n’a pas été confirmée à temps et a été remise à disposition. Si l’événement vous intéresse encore, faites une nouvelle demande.'],
            'details' => [], 'bouton' => ['Revoir l’événement', $module . '?page=detail&id=' . $r['id']],
        ],
        'rappel' => [
            'ton' => 'info', 'bandeau' => dansCombien($r['date_debut']),
            'sujet' => dansCombien($r['date_debut']) . " : $t",
            'titre' => 'Votre événement approche',
            'texte' => [$bonjour, $places . ' toujours ' . ($plusieurs ? 'réservées' : 'réservée') . '. Un empêchement ? Libérez ' . ($plusieurs ? 'vos places' : 'votre place') . ' pour qu’une autre personne puisse venir.'],
            'details' => $details, 'bouton' => [$voirBillet, $billet], 'lien' => $itineraire,
        ],
        'rappel-veille' => [
            'ton' => 'info', 'bandeau' => dansCombien($r['date_debut']) . ' à ' . $heure,
            'sujet' => 'C’est ' . mb_strtolower(dansCombien($r['date_debut'])) . " à $heure : $t",
            'titre' => 'C’est ' . mb_strtolower(dansCombien($r['date_debut'])) . ' !',
            'texte' => [$bonjour, $plusieurs ? 'Gardez vos billets QR à portée de main. Un billet par place sera demandé à l’entrée.' : 'Gardez votre billet QR à portée de main. Il sera demandé à l’entrée.'],
            'details' => $details, 'bouton' => [$voirBillet, $billet], 'lien' => $itineraire,
        ],
        'rappel-2h' => [
            'ton' => 'attention', 'bandeau' => 'Début à ' . $heure,
            'sujet' => "C’est bientôt, à $heure : $t",
            'titre' => 'C’est bientôt l’heure',
            'texte' => [$bonjour, 'Votre événement commence à ' . $heure . '. ' . ($plusieurs ? 'Vos places de parking vous attendent. Préparez vos billets QR pour l’entrée.' : 'Votre place de parking vous attend. Préparez votre billet QR pour l’entrée.')],
            'details' => $details, 'bouton' => [$voirBillet, $billet], 'lien' => $itineraire,
        ],
        'places-modifiees' => [
            'ton' => 'ok', 'bandeau' => 'Places mises à jour',
            'sujet' => ($plusieurs ? 'Vos nouvelles places' : 'Votre nouvelle place') . " : $t",
            'titre' => $plusieurs ? 'Vos places ont changé' : 'Votre place a changé',
            'texte' => [$bonjour, $plusieurs ? 'Vos billets QR restent valables. Ils affichent déjà les nouveaux emplacements.' : 'Votre billet QR reste valable. Il affiche déjà le nouvel emplacement.'],
            'details' => [...$parking, [...placesCourriel($r), implode(', ', $d['anciennes'] ?? [])]],
            'bouton' => [$voirBillet, $billet], 'lien' => $itineraire,
        ],
        'coordonnees-modifiees' => [
            'ton' => 'ok', 'bandeau' => 'Coordonnées mises à jour',
            'sujet' => "Vos coordonnées ont été modifiées : $t",
            'titre' => 'Vos coordonnées ont changé',
            'texte' => [$bonjour, 'Voici les informations maintenant liées à votre réservation.'],
            'details' => $d['lignes'] ?? [], 'bouton' => ['Voir ma réservation', $reservations . '#reservation-' . $r['id']],
            'note' => 'Vous n’avez rien demandé ? Vérifiez votre réservation.',
        ],
        'evenement-modifie' => [
            'ton' => 'attention', 'bandeau' => 'Changement important',
            'sujet' => (($d['quoi'] ?? '') ?: 'Changement') . " : $t",
            'titre' => 'L’événement a changé',
            'texte' => [$bonjour, !empty($d['attente'])
                ? 'Vous êtes toujours sur la liste d’attente. Voici ce qui change.'
                : 'Votre réservation reste confirmée. Voici ce qui change.'],
            'details' => $d['lignes'] ?? [], 'bouton' => ['Voir ma réservation', $reservations . '#reservation-' . $r['id']], 'lien' => empty($d['attente']) ? $itineraire : null,
            'note' => 'Cela ne vous convient plus ? Vous pouvez annuler depuis Mes réservations.',
        ],
        'evenement-annule' => [
            'ton' => 'fin', 'bandeau' => 'Événement annulé',
            'sujet' => "Événement annulé : $t, $jour",
            'titre' => 'L’événement n’aura pas lieu',
            'texte' => [$bonjour, 'Nous sommes désolés. Votre réservation est annulée et votre billet n’est plus valable. Vous n’avez rien à faire.'],
            'details' => [], 'bouton' => $explorer,
        ],
        'reservation-annulee' => [
            'ton' => 'fin', 'bandeau' => 'Réservation annulée',
            'sujet' => "Réservation annulée : $t",
            'titre' => $plusieurs ? 'Vos places sont libérées' : 'Votre place est libérée',
            'texte' => [$bonjour, 'Votre annulation est enregistrée et votre billet n’est plus valable. Vous pouvez réserver à nouveau tant qu’il reste des places.'],
            'details' => [], 'bouton' => ['Revoir l’événement', $module . '?page=detail&id=' . $r['id']],
        ],
        'attente-quittee' => [
            'ton' => 'fin', 'bandeau' => 'Liste d’attente quittée',
            'sujet' => "Vous avez quitté la liste d’attente : $t",
            'titre' => 'Vous n’êtes plus sur la liste',
            'texte' => [$bonjour, 'Votre demande est annulée. Nous ne vous écrirons plus si une place se libère.'],
            'details' => [], 'bouton' => $explorer,
        ],
        'reservation-retiree' => [
            'ton' => 'fin', 'bandeau' => 'Réservation retirée',
            'sujet' => "Votre réservation a été retirée : $t",
            'titre' => 'Votre réservation a été retirée',
            'texte' => [$bonjour, 'L’administration de ParkShare a retiré votre réservation. Votre billet n’est plus valable.'],
            'details' => [], 'bouton' => $explorer,
            'note' => 'Vous pensez que c’est une erreur ? Répondez à cet e-mail.',
        ],
        'arrivee' => [
            'ton' => 'ok', 'bandeau' => 'Arrivée enregistrée à ' . heureCourriel($r['arrive_le'] ?? $r['date_debut']),
            'sujet' => "Bienvenue ! Votre arrivée est enregistrée : $t",
            'titre' => 'Vous êtes sur place',
            'texte' => [$bonjour, 'Votre billet a été validé. Retrouvez ici votre emplacement au moment de repartir. Bon événement !'],
            'details' => $details, 'bouton' => ['Voir ma réservation', $reservations],
        ],
        'merci' => [
            'ton' => 'ok', 'bandeau' => 'Merci de votre visite',
            'sujet' => "Merci de votre visite : $t",
            'titre' => 'Merci d’avoir été là',
            'texte' => [$bonjour, 'Nous espérons que l’événement vous a plu et que le stationnement a été simple. D’autres rendez-vous arrivent bientôt.'],
            'details' => [], 'bouton' => ['Trouver un autre événement', $module . '?page=evenements'],
        ],
        'proposition-envoyee' => [
            'ton' => 'info', 'bandeau' => 'En attente de validation',
            'sujet' => "Proposition reçue : $t",
            'titre' => 'Votre proposition est bien arrivée',
            'texte' => [$bonjour, 'L’administration va l’examiner. Vous recevrez un e-mail avec sa réponse.'],
            'details' => $d['lignes'] ?? [], 'bouton' => ['Suivre ma proposition', $module . '?page=mes-propositions#proposition-' . $r['id']],
        ],
        'proposition-publiee' => [
            'ton' => 'ok', 'bandeau' => 'Événement publié',
            'sujet' => "Votre événement est en ligne : $t",
            'titre' => 'Votre événement est en ligne',
            'texte' => [$bonjour, 'Votre proposition est acceptée. Les participants peuvent maintenant réserver.'],
            'details' => $d['lignes'] ?? [], 'bouton' => ['Voir ma proposition', $module . '?page=mes-propositions#proposition-' . $r['id']],
        ],
        'proposition-refusee' => [
            'ton' => 'attention', 'bandeau' => 'À corriger',
            'sujet' => "À corriger avant publication : $t",
            'titre' => 'Votre proposition doit être corrigée',
            'texte' => [$bonjour, 'L’administration n’a pas publié votre événement. Voici sa réponse. Vous pouvez corriger la proposition et la renvoyer.'],
            'details' => [], 'note' => (string) ($d['motif'] ?? ''),
            'bouton' => ['Corriger ma proposition', $module . '?page=revision&id=' . $r['id']],
        ],
        'proposition-retiree' => [
            'ton' => 'fin', 'bandeau' => 'Proposition annulée',
            'sujet' => "Proposition annulée : $t",
            'titre' => 'Votre proposition est annulée',
            'texte' => [$bonjour, 'Elle ne sera pas examinée et les places de parking gardées sont libérées.'],
            'details' => [], 'bouton' => ['Proposer un autre événement', $module . '?page=proposer'],
        ],
        'organisateur-complet' => [
            'ton' => 'ok', 'bandeau' => 'Complet',
            'sujet' => "Complet ! Toutes les places sont prises : $t",
            'titre' => 'Votre événement est complet',
            'texte' => [$bonjour, 'La dernière place vient d’être réservée. Les prochaines demandes iront sur la liste d’attente.'],
            'details' => $d['lignes'] ?? [], 'bouton' => ['Voir mes propositions', $module . '?page=mes-propositions'],
        ],
        'organisateur-annule' => [
            'ton' => 'fin', 'bandeau' => 'Événement annulé',
            'sujet' => "Votre événement a été annulé : $t",
            'titre' => 'Votre événement a été annulé',
            'texte' => [$bonjour, 'L’administration de ParkShare a annulé cet événement. Les participants qui ont donné leur e-mail sont prévenus.'],
            'details' => [], 'bouton' => ['Voir mes propositions', $module . '?page=mes-propositions'],
            'note' => 'Une question ? Répondez à cet e-mail.',
        ],
        'admin-proposition' => [
            'ton' => 'attention', 'bandeau' => 'Proposition à valider',
            'sujet' => "À valider : $t, proposé par " . ($d['organisateur'] ?? ''),
            'titre' => 'Une proposition attend votre réponse',
            'texte' => ['Bonjour,', ($d['organisateur'] ?? '') . ' propose un nouvel événement. Vous pouvez le publier ou le refuser avec un motif.'],
            'details' => $d['lignes'] ?? [], 'bouton' => ['Ouvrir la gestion des événements', $module . '?page=gestion'],
            'note' => 'Connectez-vous avec un compte administrateur pour répondre.',
        ],
        'compte-bienvenue' => [
            'ton' => 'ok', 'bandeau' => 'Compte créé',
            'sujet' => 'Bienvenue sur ParkShare, ' . titreObjet($d['prenom']),
            'titre' => 'Bienvenue sur ParkShare',
            'texte' => [$bonjour, 'Votre compte est prêt. Connectez-vous pour trouver un événement et réserver votre place de parking.'],
            'details' => $d['lignes'] ?? [], 'bouton' => ['Me connecter', $site . '?action=login'],
            'note' => 'Vous n’avez pas créé ce compte ? Répondez à cet e-mail.',
        ],
        'compte-cree' => [
            'ton' => 'ok', 'bandeau' => 'Compte créé',
            'sujet' => 'Votre compte ParkShare est prêt',
            'titre' => 'Un compte a été créé pour vous',
            'texte' => [$bonjour, 'Un administrateur vous a ouvert un compte ParkShare. Il vous donnera votre mot de passe. Changez-le après votre première connexion.'],
            'details' => $d['lignes'] ?? [], 'bouton' => ['Me connecter', $site . '?action=login'],
        ],
        'compte-email' => [
            'ton' => 'attention', 'bandeau' => 'Sécurité du compte',
            'sujet' => 'Votre adresse e-mail ParkShare a changé',
            'titre' => 'Votre adresse e-mail a changé',
            'texte' => [$bonjour, 'Utilisez maintenant la nouvelle adresse pour vous connecter.'],
            'details' => $d['lignes'] ?? [], 'bouton' => ['Voir mon profil', $site . '?action=profile'],
            'note' => 'Ce n’est pas vous ? Répondez vite à cet e-mail pour protéger votre compte.',
        ],
        'compte-mot-de-passe' => [
            'ton' => 'attention', 'bandeau' => 'Sécurité du compte',
            'sujet' => 'Votre mot de passe ParkShare a changé',
            'titre' => 'Votre mot de passe a changé',
            'texte' => [$bonjour, !empty($d['par_admin'])
                ? 'Un administrateur a changé votre mot de passe. Il vous donnera le nouveau.'
                : 'Le nouveau mot de passe est actif dès maintenant.'],
            'details' => $d['lignes'] ?? [], 'bouton' => ['Me connecter', $site . '?action=login'],
            'note' => 'Ce n’est pas vous ? Répondez vite à cet e-mail pour protéger votre compte.',
        ],
        'compte-verrouille' => [
            'ton' => 'attention', 'bandeau' => 'Sécurité du compte',
            'sujet' => 'Plusieurs connexions échouées sur votre compte ParkShare',
            'titre' => 'Votre compte est protégé pendant ' . (int) ($d['minutes'] ?? 15) . ' minutes',
            'texte' => [$bonjour, 'Plusieurs mots de passe incorrects ont été saisis pour votre compte. La connexion reprendra automatiquement.'],
            'details' => $d['lignes'] ?? [], 'bouton' => ['Me connecter', $site . '?action=login'],
            'note' => 'Si c’était vous, attendez puis réessayez. Sinon, changez votre mot de passe après votre prochaine connexion.',
        ],
        'compte-role' => [
            'ton' => 'info', 'bandeau' => 'Compte mis à jour',
            'sujet' => 'Votre rôle a changé sur ParkShare',
            'titre' => 'Votre rôle a changé',
            'texte' => [$bonjour, 'Un administrateur a modifié votre rôle. Les pages disponibles dans votre compte peuvent être différentes.'],
            'details' => $d['lignes'] ?? [], 'bouton' => ['Voir mon profil', $site . '?action=profile'],
        ],
        'compte-bloque' => [
            'ton' => 'fin', 'bandeau' => 'Compte bloqué',
            'sujet' => 'Votre compte ParkShare est bloqué',
            'titre' => 'Votre compte est bloqué',
            'texte' => [$bonjour, 'Un administrateur a bloqué votre compte. Vous ne pouvez plus vous connecter pour le moment.'],
            'details' => [], 'note' => 'Une question ? Répondez à cet e-mail.',
        ],
        'compte-debloque' => [
            'ton' => 'ok', 'bandeau' => 'Compte actif',
            'sujet' => 'Votre compte ParkShare est de nouveau actif',
            'titre' => 'Votre compte est débloqué',
            'texte' => [$bonjour, 'Vous pouvez de nouveau vous connecter avec votre mot de passe habituel.'],
            'details' => [], 'bouton' => ['Me connecter', $site . '?action=login'],
        ],
        'compte-supprime' => [
            'ton' => 'fin', 'bandeau' => 'Compte supprimé',
            'sujet' => 'Votre compte ParkShare est supprimé',
            'titre' => 'Votre compte est supprimé',
            'texte' => [$bonjour, 'Votre compte et ses informations ont été supprimés. Merci d’avoir utilisé ParkShare.'],
            'details' => [], 'note' => 'Vous n’avez rien demandé ? Répondez à cet e-mail.',
        ],
    };
    $m += ['details' => [], 'note' => '', 'bouton' => null, 'lien' => null, 'fiche' => $r ?: null];
    $m['sujet'] = titreObjet($m['sujet'], 120);
    $m['apercu'] = $m['texte'][1];
    $m['raison'] = match (true) {
        str_starts_with($type, 'compte-') => 'Vous recevez ce message car cette adresse est liée à un compte ParkShare.',
        str_starts_with($type, 'admin-') => 'Vous recevez ce message car cette adresse gère ParkShare.',
        str_starts_with($type, 'proposition-'), str_starts_with($type, 'organisateur-') => 'Vous recevez ce message car vous avez proposé cet événement.',
        default => 'Vous recevez ce message car vous avez réservé avec votre compte ParkShare.',
    };
    return $m;
}

// Lettre complète : objet, version dessinée, version texte et invitation d’agenda s’il y en a une.
function lettreCourriel(string $type, array $donnees, string $destinataire): array
{
    $site = adresseSite();
    if (isset($donnees['site'])) adresseSite($donnees['site']);
    $m = messageCourriel($type, $donnees);
    adresseSite($site);
    ob_start();
    try {
        require dirname(__DIR__) . '/views/courriel.php';
    } finally {
        $html = (string) ob_get_clean();
    }
    $texte = [mb_strtoupper($m['bandeau']), '', $m['titre'], ''];
    foreach ($m['texte'] as $phrase) array_push($texte, $phrase, '');
    if ($m['fiche']) {
        array_push($texte, $m['fiche']['titre'],
            ucfirst(dateLongue($m['fiche']['date_debut'])) . ', ' . heureCourriel($m['fiche']['date_debut']), $m['fiche']['adresse'], '');
    }
    foreach ($m['details'] as $ligne) {
        $texte[] = $ligne[0] . ' : ' . str_replace("\n", ', ', $ligne[1]) . (isset($ligne[2]) ? ' (avant : ' . $ligne[2] . ')' : '');
    }
    if ($m['details']) $texte[] = '';
    if ($m['note'] !== '') array_push($texte, $m['note'], '');
    foreach ([$m['bouton'], $m['lien']] as $lien) if ($lien) array_push($texte, $lien[0] . ' :', $lien[1], '');
    array_push($texte, $m['raison'], 'Message automatique de ParkShare Service. Heures de Tunis.');
    return ['to' => [$destinataire], 'subject' => $m['sujet'], 'text' => implode("\n", $texte), 'html' => $html,
        'agenda' => $donnees['agenda'] ?? null];
}

// Données fictives pour voir chaque message sans toucher à une vraie réservation.
function exempleCourriel(string $type): array
{
    $debut = strtotime($type === 'rappel-veille' ? 'tomorrow 19:00' : '+14 days 19:00');
    if ($type === 'rappel-2h') $debut = strtotime('+2 hours');
    if ($type === 'merci') $debut = strtotime('yesterday 19:00');
    $fiche = [
        'id' => 0, 'titre' => 'Nuit du jazz à Carthage', 'adresse' => 'Amphithéâtre de Carthage, Tunis',
        'date_debut' => date('Y-m-d H:i:s', $debut), 'parking' => 'Parking des Thermes, Carthage',
        'itineraire' => 'https://www.google.com/maps/dir/?api=1&destination=Carthage%2C+Tunisie&travelmode=driving',
        'quantite' => 2, 'places' => ['RDC · A04', 'RDC · A05'],
        'offre_jusqua' => date('Y-m-d H:i:s', time() + 1800), 'arrive_le' => date('Y-m-d H:i:s'),
    ];
    $quand = ucfirst(dateLongue(date('Y-m-d'))) . ', ' . heureCourriel('now');
    $donnees = ['prenom' => 'Salma', 'organisateur' => 'Salma Trabelsi', 'fiche' => $fiche];
    if (preg_match('/^(proposition|organisateur|admin)-/', $type)) {
        unset($donnees['fiche']['quantite']);
        $donnees['lignes'] = [['Parking', $fiche['parking']], ['Places gardées', '24']];
    }
    return match ($type) {
        'places-modifiees' => $donnees + ['anciennes' => ['1er étage · B07', '1er étage · B08']],
        'coordonnees-modifiees' => $donnees + ['lignes' => [['Nom complet', 'Salma Trabelsi'], ['Téléphone', '22 345 678', '20 123 456']]],
        'evenement-modifie' => $donnees + ['quoi' => 'Nouvel horaire', 'lignes' => [['Horaire', '19 h 00', '20 h 30'], ['Parking', $fiche['parking'], 'Parking du Port, Carthage']]],
        'proposition-refusee' => $donnees + ['motif' => 'L’adresse du lieu est incomplète. Ajoutez la rue, puis renvoyez la proposition.'],
        'compte-bienvenue', 'compte-cree' => ['prenom' => 'Salma', 'lignes' => [['E-mail de connexion', 'vous@exemple.com'], ['Type de compte', 'Automobiliste']]],
        'compte-email' => ['prenom' => 'Salma', 'lignes' => [['Adresse', 'nouvelle.adresse@exemple.com', 'ancienne.adresse@exemple.com'], ['Date', $quand]]],
        'compte-mot-de-passe', 'compte-verrouille' => ['prenom' => 'Salma', 'minutes' => 15, 'lignes' => [['Date', $quand]]],
        'compte-role' => ['prenom' => 'Salma', 'lignes' => [['Rôle', 'Propriétaire', 'Automobiliste']]],
        'compte-bloque', 'compte-debloque', 'compte-supprime' => ['prenom' => 'Salma'],
        default => $donnees,
    };
}
