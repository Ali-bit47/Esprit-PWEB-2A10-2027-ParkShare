<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli' && !defined('PARKSHARE_TEST_MAIL')) { http_response_code(404); exit; }
// La tâche Windows précise la base des comptes : elle n’a pas les réglages du serveur web.
if (PHP_SAPI==='cli') foreach ($argv ?? [] as $option) if (preg_match('/^--base=(\w+)$/D',$option,$base)) putenv('PS_DB_NAME='.$base[1]);
require_once __DIR__.'/config/bootstrap.php';
require_once __DIR__.'/views/helpers.php';
require_once __DIR__.'/smtp.php';

// Exemple d’un message, avec des données fictives, envoyé seulement au compte Gmail connecté.
function courrielTest(string $type, callable $send, ?callable $compte = null): bool {
    $account=$compte ? $compte() : gmailAccount();
    if (!$account) return false;
    $letter=lettreCourriel($type,exempleCourriel($type),$account['email']);
    $letter['subject']='[TEST] '.$letter['subject'];
    $letter['text']="Exemple sans réservation réelle.\n\n".$letter['text'];
    return $send($letter,bin2hex(random_bytes(16)));
}

// Rappel d’un vrai événement, avec une place fictive, envoyé seulement au compte Gmail connecté.
function rappelTest(PDO $db,int $id,callable $send,?callable $compte = null): bool {
    $etat=etatEvenement($db,$id);
    if (!$etat) return false;
    $account=$compte ? $compte() : gmailAccount();
    if (!$account) return false;
    $letter=lettreCourriel('rappel',['prenom'=>'Admin','fiche'=>$etat['fiche']+['quantite'=>1,'places'=>['RDC · A01 (exemple)']]],$account['email']);
    $letter['subject']='[TEST] '.$letter['subject'];
    $letter['text']="Simulation sans réservation réelle.\n\n".$letter['text'];
    return $send($letter,bin2hex(random_bytes(16)));
}

function traiterCourrier(PDO $db, callable $send, bool $preview=false, int $attente=0, ?callable $compte=null): int {
    if (!$db->query("SELECT GET_LOCK('parkshare_mail',$attente)")->fetchColumn()) return 0;
    try {
        $count=envoyerConfirmations($db,$send,$preview);
        if (!$preview) noterRappels($db);
        return $count+envoyerFile($db,$send,$preview,$compte);
    } finally { $db->query("SELECT RELEASE_LOCK('parkshare_mail')"); }
}

// Confirmation puis rappel 14 jours avant, suivis dans la réservation : ils attendent la connexion de Gmail.
function envoyerConfirmations(PDO $db, callable $send, bool $preview): int {
    $count=0;
    $ids=$db->query("SELECT r.id FROM reservations r JOIN evenements e ON e.id=r.evenement_id
      WHERE r.statut='confirmee' AND e.statut='publie' AND e.date_debut>NOW() AND r.email IS NOT NULL
      AND (r.confirmation_envoyee IS NULL OR (r.rappel_envoye IS NULL AND e.date_debut<=DATE_ADD(NOW(),INTERVAL 14 DAY)))
      ORDER BY r.confirmation_envoyee IS NULL DESC,e.date_debut")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($ids as $id) {
        $evenement=(int)requete($db,'SELECT evenement_id FROM reservations WHERE id=?',[$id])->fetchColumn();
        $etat=etatEvenement($db,$evenement);
        $r=$etat['reservations'][$id]??null;
        if (!$r || $r['statut']!=='confirmee' || $etat['ligne']['statut']!=='publie' || strtotime($etat['ligne']['date_debut'])<=time()) continue;
        if (!$r['confirmation_due'] || !$r['email'] || adresseFictive($r['email'])) continue;
        $reminder=(bool)$r['confirmation_envoyee'];
        $due=strtotime('-14 days',strtotime($etat['ligne']['date_debut']));
        if ($reminder && ($r['rappel_envoye'] || time()<$due || strtotime($r['confirmation_envoyee'])>=$due)) continue;
        // La veille, le rappel de la veille suffit.
        if ($reminder && strtotime($etat['ligne']['date_debut'])<=strtotime('+24 hours')) continue;
        if ($preview) { $count++; continue; }
        $donnees=lettreParticipant($etat,$r);
        if (!$reminder) $donnees['agenda']=agendaCourriel($etat,$r);
        $letter=lettreCourriel($reminder?'rappel':'reservation-confirmee',$donnees,$r['email']);
        $field=$reminder?'rappel_envoye':'confirmation_envoyee';
        if (!$send($letter,hash('sha256',$field.'-'.$id.'-'.$r['billet']))) continue;
        requete($db,"UPDATE reservations SET $field=NOW() WHERE id=? AND billet<=>? AND statut='confirmee'",[$id,$r['billet']]);
        $count++;
    }
    return $count;
}

// Messages liés à l’heure : la veille de l’événement, 2 heures avant, puis un merci aux personnes venues. La clé évite les doublons.
function noterRappels(PDO $db): void {
    $lignes=$db->query("SELECT r.id,r.evenement_id,r.billet,e.date_debut,e.date_debut>NOW() AS avenir,e.date_debut<=DATE_ADD(NOW(),INTERVAL 2 HOUR) AS bientot FROM reservations r JOIN evenements e ON e.id=r.evenement_id
        WHERE r.statut='confirmee' AND e.statut='publie' AND r.email IS NOT NULL AND r.confirmation_due IS NOT NULL
        AND ((e.date_debut BETWEEN NOW() AND DATE_ADD(NOW(),INTERVAL 24 HOUR) AND r.arrive_le IS NULL
              AND r.confirmation_due<=DATE_SUB(e.date_debut,INTERVAL IF(e.date_debut<=DATE_ADD(NOW(),INTERVAL 2 HOUR),2,24) HOUR))
          OR (r.arrive_le IS NOT NULL AND COALESCE(e.date_fin,DATE_ADD(e.date_debut,INTERVAL 4 HOUR)) BETWEEN DATE_SUB(NOW(),INTERVAL 2 DAY) AND DATE_SUB(NOW(),INTERVAL 2 HOUR)))")->fetchAll();
    foreach ($lignes as $l) {
        $etat=etatEvenement($db,(int)$l['evenement_id']);
        $r=$etat['reservations'][$l['id']];
        if ($l['bientot'] && $l['avenir']) ajouterCourrier($db,'rappel-2h',$r['email'],lettreParticipant($etat,$r),$l['date_debut'],"bientot-{$l['id']}-{$l['billet']}-{$l['date_debut']}");
        elseif ($l['avenir']) ajouterCourrier($db,'rappel-veille',$r['email'],lettreParticipant($etat,$r),$l['date_debut'],"veille-{$l['id']}-{$l['billet']}-{$l['date_debut']}");
        elseif (!$r['archive_masquee']) ajouterCourrier($db,'merci',$r['email'],lettreParticipant($etat,$r),date('Y-m-d H:i:s',strtotime('+1 day')),"merci-{$l['id']}-{$l['billet']}");
    }
}

function envoyerFile(PDO $db, callable $send, bool $preview, ?callable $compte): int {
    $count=0;
    $file=$db->query("SELECT * FROM courriers WHERE envoye_le IS NULL AND valable_jusqua>NOW() AND essais<5
        AND (prochain_essai IS NULL OR prochain_essai<=NOW()) ORDER BY id LIMIT 100")->fetchAll();
    if ($preview) return count($file);
    foreach ($file as $c) {
        $a=$c['destinataire']==='@admin' ? (($compte?$compte():gmailAccount())['email']??'') : $c['destinataire'];
        $ok=false;
        try {
            if ($a!=='') $ok=$send(lettreCourriel($c['type'],json_decode($c['donnees'],true,64,JSON_THROW_ON_ERROR),$a),$c['cle']);
        } catch (Throwable $e) { error_log("ParkShare courrier {$c['id']} : ".$e->getMessage()); }
        if ($ok) { requete($db,'UPDATE courriers SET envoye_le=NOW() WHERE id=?',[$c['id']]); $count++; }
        else requete($db,'UPDATE courriers SET essais=essais+1,prochain_essai=DATE_ADD(NOW(),INTERVAL 10*(essais+1) MINUTE) WHERE id=?',[$c['id']]);
    }
    // Les adresses et contenus ne sont pas gardés plus d’un mois.
    $db->exec('DELETE FROM courriers WHERE cree_le<DATE_SUB(NOW(),INTERVAL 30 DAY) AND (envoye_le IS NOT NULL OR valable_jusqua<NOW())');
    return $count;
}

if (PHP_SAPI==='cli' && realpath($_SERVER['SCRIPT_FILENAME'])===__FILE__) {
    foreach ($argv as $option) if (str_starts_with($option,'--site=')) adresseSite(substr($option,7));
    $preview=in_array('--preview',$argv,true);
    $db=connexion();
    if (!$preview) noterRappels($db);
    // Sans compte connecté, les messages attendent sans perdre leurs essais.
    if (!$preview && traiterCourrier($db,static fn()=>false,true) && !gmailAccount()) {
        error_log('ParkShare : messages en attente, connectez Gmail avec gmail.ps1');
        exit(1);
    }
    $n=traiterCourrier($db,'envoyerLettre',$preview,$preview?0:20);
    // Une action faite pendant l’envoi peut avoir noté d’autres messages.
    for ($tour=0,$suite=$n; !$preview && $suite && $tour<5; $tour++) $n+=$suite=traiterCourrier($db,'envoyerLettre',false,20);
    echo ($preview?'Pending':'Accepted').": $n\n";
}
