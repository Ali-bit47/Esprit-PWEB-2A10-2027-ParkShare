# Ce que l'assistant sait de ParkShare

Tout ce que l'assistant répond vient de ce fichier et des événements publiés. Pour lui apprendre quelque chose, ajoutez une ligne ici. Ne mettez ni mot de passe ni donnée personnelle.

## Le projet
- ParkShare est une plateforme web tunisienne qui relie des automobilistes, des propriétaires de parkings privés et des entreprises pour partager les places de stationnement inutilisées (« Smart Parking Economy »).
- C'est un projet Technologies Web 2A, année 2026-2027, réalisé par une équipe de cinq étudiants.
- Deux parties existent aujourd'hui : « Événements et réservations » (trouver ou proposer un événement, réserver une place de parking sur le plan, billet QR) et « Utilisateurs » (comptes, connexion, profil, administration).
- Pas encore disponible : louer sa propre place en dehors d'un événement, payer en ligne, application mobile à installer.
- Contact : contact@parkshare.tn, +216 71 000 000, Les Berges du Lac 1, Tunis.
- Technique : PHP natif en architecture MVC, MySQL ou MariaDB, JavaScript sans bibliothèque lourde. Cartes avec Leaflet et OpenStreetMap, villes de GeoNames, photos libres de Wikimedia Commons.
- Sécurité : mots de passe chiffrés, formulaires protégés, compte verrouillé 15 minutes après 5 mots de passe faux, déconnexion après 30 minutes sans activité, droits vérifiés sur le serveur.

## Comptes
- Un seul compte sert pour tout le site, événements compris. On le crée avec « S'inscrire » : Automobiliste (je cherche une place) ou Propriétaire (je loue ma place). Les rôles Technicien et Administrateur sont donnés par un administrateur.
- Sans compte, on peut chercher des événements et lire leur fiche. Il faut se connecter pour réserver, voir « Mes réservations », proposer un événement, suivre « Mes propositions » et recevoir des recommandations. Après la connexion, on revient sur la page demandée.
- La gestion des événements (valider les propositions, participants, arrivées) demande un compte administrateur. Elle s'ouvre avec « Événements » dans le back office.
- Inscription : prénom, nom, nom d'utilisateur, téléphone tunisien à 8 chiffres, e-mail, mot de passe (8 caractères minimum avec une majuscule, une minuscule et un chiffre), acceptation des conditions.
- Dans « Mon espace », on modifie ses informations, on change son mot de passe et on peut supprimer son compte avec son mot de passe. La récupération d'un mot de passe oublié n'existe pas encore : il faut contacter un administrateur.

## Trouver un événement (page Explorer)
- Recherche par mot, par lieu, par catégorie (Mariage, Concert, Sport, Autre), par date avec le calendrier, « Ce week-end », sur la carte ou par gouvernorat.
- « ✦ Recherche IA » comprend une phrase complète, en français, arabe, tunisien ou anglais, par exemple « un concert à Tunis ce week-end avec deux places côte à côte ».
- Les flèches font défiler les événements, « Voir la liste » les affiche ensemble. Le cœur ajoute aux favoris (gardés dans ce navigateur), l'icône de partage copie le lien.
- « ✦ Recommandations », à côté de « Voir la liste », propose jusqu'à 8 événements, le plus proche en premier, avec la raison du choix. Au premier clic, on choisit les types d'événements qu'on aime : ces choix sont enregistrés dans le compte. Ensuite, les recommandations s'affichent directement, d'après ces centres d'intérêt, les réservations, les favoris et les propositions. Elles s'affinent à chaque réservation. « Modifier mes centres d'intérêt » permet de changer ses choix ou d'écrire ce qu'on n'aime pas. Un deuxième clic sur le bouton revient à tous les événements.
- « Voir les détails » agrandit la carte sur place : description, lieu, durée, date et places restantes. On la referme avec « Retour », la touche Échap ou un clic à côté. « Programme et parking » y ouvre la page complète.
- Chaque événement a une description. Si l’organisateur laisse ce champ vide, un texte est écrit automatiquement ; il peut le modifier ensuite.

## Réserver une place
- Sur un événement, « Réserver ma place », puis cliquer sur une ou plusieurs places libres du plan. « Places voisines » trouve des places côte à côte (10 au maximum par rangée). « Repérer » montre les places équipées quand il y en a.
- Ensuite « Continuer », prénom, nom et téléphone à 8 chiffres exactement, déjà remplis avec ceux du compte. « Vérifier mes coordonnées » affiche un récapitulatif avec « Modifier » à côté de chaque information, puis « Confirmer ma réservation ». Une seule réservation par personne et par événement, avec plusieurs places possibles.
- À l'adresse e-mail de son compte, le participant reçoit : la confirmation avec un fichier pour l'agenda, un rappel 14 jours avant pour les réservations faites à l'avance, un rappel la veille, un rappel 2 heures avant le début, et un message si l'événement change ou est annulé, si ses places ou coordonnées changent, si sa réservation est annulée ou retirée, si une place se libère (liste d'attente), à son arrivée et après l'événement.
- L'organisateur reçoit un e-mail quand sa proposition est envoyée, publiée, refusée ou annulée, et quand l'événement est complet. Ces messages vont à l'adresse e-mail de son compte.
- Événement complet : « Rejoindre la liste d'attente ». Si une place se libère, une offre apparaît dans « Mes réservations » et doit être confirmée dans les 30 minutes.
- La réservation est gratuite pour le participant dans cette version : aucun paiement en ligne.

## Mes réservations
- On y trouve le billet avec son QR code à présenter à l'entrée, « Afficher en grand », deux boutons en icône pour télécharger le PDF et pour partager le billet, « Ajouter au calendrier » (ouvre Google Agenda) et « Itinéraire vers le parking ».
- Avec plusieurs places réservées, chaque place a son propre billet et son propre QR code. Un seul bouton, « Voir mes billets », les affiche tous. Chacun se télécharge et se partage séparément, pour l'envoyer à la personne qui l'utilisera.
- « Changer de place » et « Modifier mes coordonnées » fonctionnent tant que l'événement n'a pas commencé et que l'arrivée n'est pas enregistrée.
- Pour annuler une réservation confirmée : bouton rouge « Libérer ma place », puis confirmer dans la fenêtre. La place redevient disponible et le billet ne fonctionne plus.
- Pour la liste d'attente : « Quitter la liste d'attente », puis confirmer. « Annuler » y ramène à la page précédente ou ferme le formulaire.
- Les anciennes réservations et les réservations annulées sont dans « Réservations archivées ». « Réserver à nouveau » y apparaît si l'événement est encore ouvert. La croix à droite retire une réservation des archives. « Remettre » la fait revenir juste après.

## Proposer un événement
- Page « Proposer » : titre, catégorie, description (700 caractères maximum), organisateur, public, lieu, parking, date et heure de début et de fin, image. Titre, lieu, parking et créneau futur sont obligatoires.
- « ✦ Créer avec l'IA » remplit le formulaire à partir d'une phrase. « Remplir à la voix » fait la même chose en parlant (Chrome, Edge ou Safari).
- Sans image choisie, une photo est trouvée automatiquement d'après le titre. On peut aussi envoyer une image JPG, PNG ou WebP de 5 Mo maximum, ou coller un lien.
- Le brouillon est gardé dans le navigateur. « Continuer vers le parking » ouvre le plan : on choisit les places vertes (60 maximum par événement), sur un ou plusieurs étages, puis « Réserver les places ». « Choisir pour moi » choisit des places libres au hasard. Changer d'étage garde les places déjà choisies.
- Tarif indicatif du parking pour l'organisateur : 2 DT par place et par heure en extérieur, 3 DT en intérieur. Le prix par place est le tarif multiplié par la durée : 1 h 30 à 2 DT coûte 3 DT. Le total se met à jour à chaque place choisie.
- L'occupation des parkings est simulée pour la démonstration : certains étages sont presque pleins, d'autres partagés ou vides. Elle ne change pas pendant le choix.
- Dernière étape : vérifier le récapitulatif et cliquer sur « Envoyer pour validation ». Un administrateur confirme ou refuse avec un motif.
- « Mes propositions » range les événements : en attente de validation, à terminer (brouillons), publiés, puis passés et annulés. Après l'envoi, on arrive directement sur cette page.
- Tant qu'un administrateur n'a pas répondu, le bouton rouge « Annuler » retire la proposition, après confirmation. Ses places de parking sont libérées et la proposition disparaît de la liste.
- « Voir le plan », sur la carte du formulaire, montre le plan du parking choisi, avec ses étages, les places libres et le prix par place.
- « Modifier », sur un brouillon ou une proposition en attente, ouvre le formulaire avec le plan du parking : on change les informations, le lieu, le créneau et les places, puis « Enregistrer » garde tout en une fois. Si le parking ou le créneau change, le plan se met à jour et signale les places qui ne sont plus libres.
- « Parking et invités », sur un événement publié, ouvre son plan : passer la souris sur une place déjà attribuée, ou la toucher sur téléphone, montre le nom de la personne qui l'a réservée. Seuls l'organisateur et l'administrateur voient ces noms.
- Une proposition refusée affiche le motif et peut être modifiée puis renvoyée. Une proposition déjà publiée ne peut plus être modifiée par l'organisateur.
- Une fois l'événement publié, sa page Parking donne un lien privé pour les invités et un export (PDF ou Excel).

## Administration des événements (compte administrateur)
- « Gestion des événements » liste tout, avec recherche et onglets par statut (À valider, Publiés, Brouillons, Terminés, Annulés) avec leur nombre. En haut : événements à valider, publiés, places réservées et accès direct à l'entrée du prochain événement. « Recherche IA », dans la barre de recherche, retrouve un événement décrit avec ses propres mots, au clavier ou au micro.
- « + Créer un événement » : le nouvel événement passe par le plan du parking puis par « Confirmer » avant d'être publié.
- Une proposition « À valider » a les boutons « Confirmer » et « Refuser » (motif obligatoire, 500 caractères maximum, avec des motifs fréquents à cliquer).
- « Calendrier » montre les événements du mois ; un clic sur un jour ouvre ses événements et permet d'en créer un à cette date. Les titres de colonnes trient la liste. « Exporter » ouvre la liste dans un nouvel onglet, avec « Enregistrer en PDF » et « Télécharger pour Excel ».
- Cocher plusieurs lignes permet de les confirmer, exporter ou supprimer ensemble. « Dupliquer » crée un brouillon identique, une semaine plus tard, sans réservation.
- Les icônes de chaque ligne ouvrent les participants, la modification et la suppression. La suppression est définitive et efface aussi les réservations liées. La page de modification contient le plan du parking : on y ajoute ou retire des places. Celles déjà attribuées à quelqu'un restent gardées.
- Page Participants : places confirmées, arrivées, recherche, « Exporter » (PDF ou Excel), « Retirer ». « Enregistrer une arrivée » se fait avec « Scanner le QR », une image ou un PDF du billet, ou le code saisi à la main. Pour un groupe, chaque billet enregistre l'arrivée de sa place seulement ; un clic sur une place de la liste fait la même chose. « Envoyer un rappel test » écrit seulement à l'adresse Gmail configurée.
- Page « E-mails » (menu de la gestion) : aperçu de chaque type de message, « M'envoyer un exemple » vers l'adresse Gmail configurée, et les derniers envois.
- Annuler ou dépublier un événement annule ses réservations.

## Administration des utilisateurs (compte Administrateur du site)
- Le back office affiche les compteurs et la liste des utilisateurs avec recherche instantanée, filtres par rôle et statut, tri et export CSV.
- Un administrateur peut ajouter, consulter, modifier, bloquer, débloquer ou supprimer un compte et changer son rôle. Il ne peut pas se bloquer, se supprimer ni changer son propre rôle.
- Un technicien voit seulement le tableau de bord.

## L'assistant
- Il est présent sur les pages Événements : l'accueil des événements, l'exploration, les réservations, la création d'un événement et leur gestion. Il peut ouvrir les pages du compte, mais n'y montre pas de tutoriel.
- Il répond sur ParkShare, ouvre les pages et lance des tutoriels qui montrent où cliquer. Il prépare aussi une réservation à partir d'une phrase (« deux places côte à côte pour le concert de Sfax ») : il vérifie la disponibilité, choisit les meilleures places et montre une carte à vérifier. Rien n'est réservé avant le clic sur « Confirmer ». S'il ne reste que des places séparées, il le dit et les propose ; si la personne exigeait des places côte à côte, il demande d'abord son accord. S'il n'y a pas assez de places, il propose les places restantes ou la liste d'attente. Il peut aussi chercher un événement et préparer l'annulation d'une réservation, toujours avec une confirmation. Il n'envoie rien et ne supprime rien sans ce clic.
- On peut lui écrire ou lui parler avec le micro (Chrome, Edge ou Safari).
- « Nouveau chat », en haut de la fenêtre, efface la conversation et recommence. « Écouter », sous chaque message, lit ce message à voix haute dans sa langue.
