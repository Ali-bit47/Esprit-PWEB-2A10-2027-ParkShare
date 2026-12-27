<?php





class ChatbotController extends Controller
{
    protected string $page = 'forum';

    public const MESSAGE_MAX = 300;

    private const STOP_WORDS = [
        'avec', 'pour', 'dans', 'sans', 'mais', 'donc', 'alors', 'comment', 'quel', 'quelle', 'quels', 'quelles',
        'est', 'sont', 'cette', 'votre', 'notre', 'vous', 'nous', 'faire', 'peut', 'peux', 'puis', 'combien',
        'ou', 'quoi', 'qui', 'que', 'les', 'des', 'une', 'aux', 'sur', 'par', 'mon', 'mes', 'ton', 'tes',
        'bonjour', 'salut', 'merci', 'svp', 'stp', 'avoir', 'etre', 'chercher', 'cherche', 'trouver', 'parkshare',
    ];

    public function ask(): void
    {
        $this->requirePost();
        $this->requireCsrf();
        $message = is_string($_POST['message'] ?? null) ? trim($_POST['message']) : '';

        if ($message === '') {
            $this->json('Écrivez votre question.', []);
        }
        if (mb_strlen($message) > self::MESSAGE_MAX) {
            $this->json('Votre question est trop longue (' . self::MESSAGE_MAX . ' caractères maximum).', []);
        }

        $text = $this->normalize($message);
        $reply = $this->answer($text);
        $links = $this->findPublications($text);

        if ($reply === null) {
            $reply = $links
                ? 'Voici des discussions du forum qui parlent de ce sujet :'
                : 'Je n’ai pas trouvé de réponse. Essayez avec d’autres mots, ou publiez votre question dans le thème « Conseils & entraide ».';
        } elseif ($links) {
            $reply .= "\nDiscussions liées :";
        }

        $this->json($reply, $links);
    }

    private function answer(string $text): ?string
    {
        $intents = [
            // En premier : « annuler ma réservation » ne doit pas tomber sur la réponse « réserver ».
            [['annul'],
                'Pour annuler une réservation, ouvrez « Mes réservations », choisissez-la puis cliquez sur « Annuler la réservation ». C’est possible tant que la réservation n’est pas terminée et que votre arrivée n’a pas été validée. La place redevient alors disponible.'],
            [['signaler', 'signalement', 'spam', 'arnaque'],
                'Pour signaler une publication, ouvrez-la et choisissez un motif (spam, insulte, arnaque, hors sujet). Après 3 signalements, elle est masquée en attendant un modérateur.'],
            [['modifier', 'editer', 'corriger', 'changer'],
                'Vous pouvez modifier votre publication pendant 24 heures après l’avoir publiée. Après ce délai, vous pouvez seulement la supprimer.'],
            [['supprimer', 'effacer', 'retirer'],
                'Vous pouvez supprimer vos publications et vos commentaires à tout moment depuis le menu de la publication ou la page « Mes publications ».'],
            [['image', 'photo', 'jpg', 'png'],
                'Vous pouvez joindre une image à votre publication : JPG, PNG, WEBP ou GIF, 2 Mo maximum. Vous pouvez la changer ou la retirer en modifiant la publication (pendant 24 h).'],
            [['like', 'aime', 'jaime', 'reaction'],
                'Cliquez sur « J’aime » sous une publication pour la soutenir ; un second clic retire votre mention. Il faut être connecté.'],
            [['commentaire', 'commenter', 'repondre', 'reponse'],
                'Écrivez votre commentaire sous la publication (2 à 1000 caractères) et appuyez sur Entrée. Les numéros de téléphone et les emails sont refusés dans les commentaires.'],
            [['telephone', 'numero', 'email', 'mail', 'contact', 'whatsapp'],
                'Pour votre sécurité, ne partagez pas vos coordonnées : une publication qui contient un numéro, un email ou un lien est vérifiée par un modérateur avant d’être visible. Les réservations et les paiements passent toujours par ParkShare.'],
            [['regle', 'interdit', 'insulte', 'moderation', 'moderateur'],
                'Règles du forum : restez courtois (les insultes sont refusées), pas de coordonnées personnelles, pas de publicité, au plus 3 publications toutes les 10 minutes. Les publications avec un numéro, un email ou un lien attendent la validation d’un modérateur.'],
            [['reserver', 'reservation', 'louer', 'location'],
                'Pour réserver une place, utilisez la page « Trouver une place » : choisissez un parking, vos horaires, puis confirmez. Le paiement se fait sur ParkShare, jamais en direct.'],
            [['payer', 'paiement', 'prix', 'tarif', 'dinar', 'cher'],
                'Les tarifs sont fixés par chaque propriétaire et affichés sur la fiche de la place. Le paiement se fait uniquement sur ParkShare. Le thème « Propriétaires de places » parle souvent des prix pratiqués.'],
            [['ferme', 'fermee', 'bloque'],
                'Un thème fermé reste lisible, mais on ne peut plus y publier ni commenter. Choisissez un autre thème ouvert.'],
            [['compte', 'inscription', 'inscrire', 'connexion', 'connecter'],
                'Pour publier, aimer ou commenter, il faut un compte automobiliste ou propriétaire. Cliquez sur « Se connecter » ou créez un compte en quelques secondes.'],
            [['publier', 'poster', 'publication', 'nouveau post', 'creer'],
                'Pour publier, connectez-vous, choisissez un thème ouvert dans le bloc « Quoi de neuf ? » en haut du fil, écrivez un titre (5 à 160 caractères) et votre message (20 à 5000 caractères), ajoutez une image si vous voulez, puis cliquez sur « Publier ».'],
            [['bonjour', 'salut', 'hello', 'bonsoir', 'coucou', 'aslema'],
                'Bonjour ! Je suis l’assistant du forum ParkShare. Posez-moi une question sur le forum (publier, images, J’aime, commentaires, règles…) ou sur un sujet de stationnement.'],
            [['merci', 'parfait', 'super'],
                'Avec plaisir ! N’hésitez pas si vous avez une autre question.'],
        ];

        foreach ($intents as [$keywords, $reply]) {
            foreach ($keywords as $keyword) {
                if (str_contains(' ' . $text . ' ', ' ' . $keyword . ' ') || (mb_strlen($keyword) >= 5 && str_contains($text, $keyword))) {
                    return $reply;
                }
            }
        }
        return null;
    }


    private function findPublications(string $text): array
    {
        $words = array_values(array_unique(array_filter(
            explode(' ', $text),
            fn(string $w) => mb_strlen($w) >= 4 && !in_array($w, self::STOP_WORDS, true)
        )));
        $words = array_slice($words, 0, 5);
        if (!$words) {
            return [];
        }

        $conditions = [];
        $params = [];
        foreach ($words as $i => $word) {
            $conditions[] = "(p.title LIKE :t$i OR p.content LIKE :c$i)";
            $params["t$i"] = $params["c$i"] = '%' . $word . '%';
        }
        $score = implode(' + ', array_map(fn($i) => "(p.title LIKE :s$i)", array_keys($words)));
        foreach ($words as $i => $word) {
            $params["s$i"] = '%' . $word . '%';
        }

        $stmt = $this->db->prepare(
            "SELECT p.id, p.title, f.name AS forum_name
             FROM publications p INNER JOIN forums f ON f.id = p.forum_id
             WHERE p.status = 'published' AND (" . implode(' OR ', $conditions) . ")
             ORDER BY ($score) DESC, p.created_at DESC
             LIMIT 3"
        );
        $stmt->execute($params);

        return array_map(fn(array $row) => [
            'title' => $row['title'],
            'forum' => $row['forum_name'],
            'url'   => url('publication_show', ['id' => (int) $row['id']]),
        ], $stmt->fetchAll());
    }

    private function normalize(string $text): string
    {
        $text = strtr(mb_strtolower($text), [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'ç' => 'c', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', '’' => ' ', "'" => ' ',
        ]);
        return trim(preg_replace('/[^a-z0-9]+/', ' ', $text));
    }

    private function json(string $reply, array $links): never
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['reply' => $reply, 'links' => $links]);
        exit;
    }
}
