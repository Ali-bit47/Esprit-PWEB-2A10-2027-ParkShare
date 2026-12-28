<?php
// Export lisible sans tableur. Attend $fichier, $titre, $sousTitre, $entetes et $lignes (voir exporterTableau).
$adresseCsv = '?' . http_build_query(['format' => 'csv'] + $_GET);
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($fichier) ?></title>
<style>
@font-face { font-family:Inter; font-weight:400; src:url(../../app/Views/assets/fonts/inter-latin-400-normal.woff2) format("woff2"); }
@font-face { font-family:Inter; font-weight:700; src:url(../../app/Views/assets/fonts/inter-latin-700-normal.woff2) format("woff2"); }
@font-face { font-family:Inter; font-weight:800; src:url(../../app/Views/assets/fonts/inter-latin-800-normal.woff2) format("woff2"); }
* { box-sizing:border-box; }
body { margin:0; padding:32px; background:#F6F3F0; color:#26323A; font:15px/1.45 Inter, "Segoe UI", sans-serif; }
main { max-width:1280px; margin:auto; }
.haut { display:flex; flex-wrap:wrap; align-items:center; gap:12px; margin-bottom:26px; }
.marque { display:flex; align-items:center; gap:10px; margin-right:auto; font-size:21px; font-weight:800; }
.marque i { display:grid; place-items:center; width:34px; height:34px; border-radius:9px; background:#E8623D; color:#fff; font-style:normal; }
.marque b { color:#E8623D; }
.bouton { padding:12px 18px; border:1px solid #C9471F; border-radius:10px; background:#C9471F; color:#fff; font:700 15px Inter, "Segoe UI", sans-serif; text-decoration:none; cursor:pointer; }
.bouton.secondaire { background:#fff; color:#B03F1D; }
.bouton:focus-visible { outline:3px solid #26323A; outline-offset:2px; }
h1 { margin:0; font-size:30px; line-height:1.2; }
.sous-titre { margin:6px 0 0; font-size:17px; overflow-wrap:anywhere; }
.cadre { margin-top:20px; overflow-x:auto; border:1px solid #E6E0DA; border-radius:14px; background:#fff; }
table { width:100%; border-collapse:collapse; font-variant-numeric:tabular-nums; }
th, td { padding:12px 14px; text-align:left; vertical-align:top; }
th { background:#26323A; color:#fff; font-size:13px; }
td { border-top:1px solid #E6E0DA; }
td:first-child { min-width:150px; font-weight:700; overflow-wrap:anywhere; }
tbody tr:nth-child(even) { background:#FFFBF8; }
@media (max-width:600px) {
  body { padding:18px 14px; }
  .haut { align-items:stretch; }
  .marque { width:100%; }
  .bouton { flex:1; padding:12px 10px; font-size:14px; text-align:center; }
  h1 { font-size:25px; }
}
@media print {
  @page { size:A4 landscape; margin:11mm; }
  * { print-color-adjust:exact; -webkit-print-color-adjust:exact; }
  body { padding:0; background:#fff; font-size:10.5px; }
  .bouton { display:none; }
  .haut { margin-bottom:12px; }
  h1 { font-size:21px; }
  .sous-titre { font-size:13px; }
  .cadre { overflow:visible; border-radius:0; }
  th { font-size:10px; }
  th, td { padding:6px 7px; }
  td:first-child { min-width:0; }
  tr { break-inside:avoid; }
}
</style>
</head>
<body>
<main>
  <div class="haut">
    <div class="marque"><i>P</i><span>Park<b>Share</b></span></div>
    <button type="button" class="bouton" onclick="print()">Enregistrer en PDF</button>
    <a class="bouton secondaire" href="<?= e($adresseCsv) ?>">Télécharger pour Excel</a>
  </div>
  <h1><?= e($titre) ?></h1>
  <?php if ($sousTitre !== ''): ?><p class="sous-titre"><?= e($sousTitre) ?></p><?php endif ?>
  <div class="cadre" role="region" aria-label="<?= e($titre) ?>" tabindex="0">
    <table>
      <thead><tr><?php foreach ($entetes as $entete): ?><th scope="col"><?= e($entete) ?></th><?php endforeach ?></tr></thead>
      <tbody>
      <?php foreach ($lignes as $ligne): ?>
        <tr><?php foreach ($ligne as $case): ?><td><?= e((string) $case) ?></td><?php endforeach ?></tr>
      <?php endforeach ?>
      <?php if (!$lignes): ?><tr><td colspan="<?= count($entetes) ?>">Rien à exporter.</td></tr><?php endif ?>
      </tbody>
    </table>
  </div>
</main>
</body>
</html>
