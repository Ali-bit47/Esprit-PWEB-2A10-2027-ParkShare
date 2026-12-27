<?php
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__).'/config/bootstrap.php';
$rows=<<<DATA
Tunis|musique|Jazz sur les toits|20|jazz
Sousse|sport|Course du littoral|8|course
Nabeul|autre|Initiation à la poterie|10|poterie
Sfax|musique|Les cordes de la médina|19|cordes
Bizerte|sport|Régate du vieux port|9|regate
Gabès|mariage|Noces dans la palmeraie|17|palmeraie
Monastir|autre|Cinéma sous les étoiles|21|cinema
Kairouan|autre|Rencontre des artisans du tapis|11|tapis
Tozeur|sport|Trail des oasis|7|trail
Béja|autre|Marché des producteurs|9|marche
Tabarka|musique|Blues entre mer et forêt|19|blues
Radès|sport|Finale de basket universitaire|16|basket
DATA;
$db=connexion();
$towns=array_column(localitesTunisie(),null,'nom');
$db->beginTransaction();
$count=0;
foreach(explode("\n",trim($rows)) as $i=>$line){
    [$town,$category,$title,$hour,$photo]=explode('|',trim($line));
    $title.=' · Démo';
    $image = "images/demo/$photo.jpg";
    $id = requete($db, 'SELECT id FROM evenements WHERE titre=? AND propose_par IS NULL', [$title])->fetchColumn();
    if ($id) {
        requete($db, 'UPDATE evenements SET image_url=? WHERE id=?', [$image, $id]);
        continue;
    }
    $v=$towns[$town];
    $lots=catalogueParking($db,$v);
    $lot=$lots[($i+1)%count($lots)];
    enregistrerParkingPropose($db,$lot['id'],$v['id'],$town);
    $start=(new DateTimeImmutable('tomorrow'))->modify('+'.($i*2).' days')->setTime((int)$hour,($i%3)*15);
    $end=$start->modify('+'.(1+$i%4).' hours');
    $n=10+($i*13)%46;
    requete($db,"INSERT INTO evenements(titre,lieu,date_debut,date_fin,capacite,statut,image_url,parking_propose_id,categorie,latitude_lieu,longitude_lieu,adresse_lieu,description) VALUES(?,?,?,?,?,'publie',?,?,?,?,?,'',?)",
      [$title,$town,$start->format('Y-m-d H:i:s'),$end->format('Y-m-d H:i:s'),$n,$image,$lot['id'],$category,$v['lat'],$v['lng'],descriptionLocale(substr($title,0,-strlen(' · Démo')),$category,$town)]);
    creerQuota($db,(int)$db->lastInsertId(),['niveau'=>0,'repartition_aleatoire'=>'1','quantite_aleatoire'=>$n,'niveaux_aleatoires'=>'tous'],false);
    $count++;
}
$anciensTitres = <<<'ANCIENS'
Mariage au jardin des jasmins
Malouf au clair de lune
Cérémonie face à la mer
Forum des jeunes entrepreneurs
Défi vélo des dunes
Noces au coucher du soleil
Balade photo en bleu et blanc
Atelier IA et mobilité
Scène ouverte acoustique
Fête des orangers
Tournoi de padel en double
Festival du court métrage
Percussions du Sud
Natation en eau libre
Soirée du henné
Piano au crépuscule
Astronomie au désert
Beach-volley solidaire
ANCIENS;
$retires = 0;
foreach (explode("\n", $anciensTitres) as $titre) {
    $retires += requete($db, "UPDATE evenements e SET e.statut='brouillon'
        WHERE e.titre=? AND e.propose_par IS NULL AND e.statut='publie'
          AND NOT EXISTS (SELECT 1 FROM reservations r WHERE r.evenement_id=e.id)",
        [trim($titre).' · Démo'])->rowCount();
}
echo "Moved $retires unused older demo events to drafts.\n";
$db->commit();
echo "Added $count events\n";
