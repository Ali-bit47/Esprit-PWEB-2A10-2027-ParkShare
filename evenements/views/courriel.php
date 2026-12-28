<?php
// Modèle unique de tous les e-mails ParkShare. Attend $m, préparé par messageCourriel().
// Tableaux et styles en ligne : Gmail et Outlook ignorent les feuilles de style et les mises en page modernes.
[$fort, $doux] = match ($m['ton']) {
    'ok' => ['#2E7D4F', '#F0EBE6'],
    'attention' => ['#8a5300', '#FCEBD5'],
    'fin' => ['#B42318', '#F0EBE6'],
    default => ['#E8623D', '#FFF4EF'],
};
$police = "font-family:'Segoe UI',Helvetica,Arial,sans-serif;";
$fiche = $m['fiche'] ?? null;
$jour = $fiche ? strtotime($fiche['date_debut']) : 0;
$moisCourts = ['JANV.', 'FÉVR.', 'MARS', 'AVRIL', 'MAI', 'JUIN', 'JUIL.', 'AOÛT', 'SEPT.', 'OCT.', 'NOV.', 'DÉC.'];
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<meta name="supported-color-schemes" content="light">
<title><?= e($m['sujet']) ?></title>
<style>
@media (max-width:520px) {
  .c-marge { padding-left:20px !important; padding-right:20px !important; }
  .c-titre { font-size:23px !important; }
  .c-bouton a { display:block !important; }
  .c-cadre { padding:16px 10px !important; }
}
</style>
</head>
<body style="margin:0;padding:0;background:#F0EBE6;-webkit-text-size-adjust:100%;">
<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:#E6E0DA;font-size:1px;line-height:1px;"><?= e($m['apercu']) ?><?= str_repeat(' &#B03F1D44;&nbsp;', 40) ?></div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#F0EBE6" style="background:#F0EBE6;">
<tr><td class="c-cadre" align="center" style="padding:30px 16px;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:580px;">
  <tr><td style="padding:0 4px 18px;">
    <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
      <td width="34" height="34" align="center" valign="middle" bgcolor="#E8623D" style="background:#E8623D;border-radius:9px;<?= $police ?>font-size:19px;font-weight:800;line-height:34px;color:#ffffff;">P</td>
      <td style="padding-left:10px;<?= $police ?>font-size:20px;font-weight:800;color:#26323A;">Park<span style="color:#E8623D;">Share</span></td>
    </tr></table>
  </td></tr>
  <tr><td bgcolor="#ffffff" style="background:#ffffff;border:1px solid #E6E0DA;border-radius:14px;overflow:hidden;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
    <tr><td class="c-marge" bgcolor="<?= $doux ?>" style="background:<?= $doux ?>;border-radius:13px 13px 0 0;padding:13px 34px;<?= $police ?>font-size:15px;font-weight:700;line-height:1.4;color:<?= $fort ?>;"><?= e($m['bandeau']) ?></td></tr>
    <tr><td class="c-marge" style="padding:28px 34px 6px;<?= $police ?>color:#26323A;">
      <h1 class="c-titre" style="margin:0 0 14px;font-size:27px;line-height:1.22;font-weight:800;color:#26323A;"><?= e($m['titre']) ?></h1>
      <?php foreach ($m['texte'] as $phrase): ?>
      <p style="margin:0 0 12px;font-size:16px;line-height:1.55;color:#26323A;"><?= nl2br(e($phrase)) ?></p>
      <?php endforeach ?>
    </td></tr>
    <?php if ($fiche): ?>
    <tr><td class="c-marge" style="padding:12px 34px 4px;">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#F6F3F0" style="background:#F6F3F0;border:1px solid #E6E0DA;border-radius:12px;"><tr>
        <td width="66" valign="top" style="padding:18px 0 18px 18px;">
          <table role="presentation" width="60" cellpadding="0" cellspacing="0" border="0" style="border:1px solid #E6E0DA;border-radius:9px;background:#ffffff;">
            <tr><td align="center" bgcolor="#E8623D" style="background:#E8623D;border-radius:8px 8px 0 0;padding:4px 0;<?= $police ?>font-size:12px;font-weight:700;color:#ffffff;"><?= $moisCourts[(int) date('n', $jour) - 1] ?></td></tr>
            <tr><td align="center" style="padding:3px 0 5px;<?= $police ?>font-size:25px;font-weight:800;line-height:1.15;color:#26323A;"><?= date('j', $jour) ?></td></tr>
          </table>
        </td>
        <td valign="top" style="padding:17px 18px 17px 16px;<?= $police ?>">
          <p style="margin:0 0 5px;font-size:18px;font-weight:750;line-height:1.3;color:#26323A;word-break:break-word;"><?= e($fiche['titre']) ?></p>
          <p style="margin:0;font-size:15px;line-height:1.5;color:#26323A;"><?= e(ucfirst(dateLongue($fiche['date_debut']))) ?>, <?= heureCourriel($fiche['date_debut']) ?><br><?= e($fiche['adresse']) ?></p>
        </td>
      </tr></table>
    </td></tr>
    <?php endif ?>
    <?php if ($m['details']): ?>
    <tr><td class="c-marge" style="padding:10px 34px 4px;">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
      <?php foreach ($m['details'] as $rang => $ligne): $trait = $rang ? 'border-top:1px dashed #E6E0DA;' : ''; ?>
        <tr>
          <td valign="top" width="34%" style="<?= $trait ?>padding:11px 12px 11px 0;<?= $police ?>font-size:15px;line-height:1.45;color:#55626B;"><?= e($ligne[0]) ?></td>
          <td valign="top" style="<?= $trait ?>padding:11px 0;<?= $police ?>font-size:15px;line-height:1.45;font-weight:650;color:#26323A;word-break:break-word;"><?php if (isset($ligne[2])): ?><span style="font-weight:400;color:#55626B;text-decoration:line-through;"><?= e($ligne[2]) ?></span><br><?php endif ?><?= nl2br(e($ligne[1])) ?></td>
        </tr>
      <?php endforeach ?>
      </table>
    </td></tr>
    <?php endif ?>
    <?php if ($m['note'] !== ''): ?>
    <tr><td class="c-marge" style="padding:12px 34px 4px;">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td bgcolor="<?= $doux ?>" style="background:<?= $doux ?>;border-radius:10px;padding:14px 16px;<?= $police ?>font-size:15px;line-height:1.5;color:#26323A;word-break:break-word;"><?= nl2br(e($m['note'])) ?></td></tr></table>
    </td></tr>
    <?php endif ?>
    <tr><td class="c-marge" style="padding:18px 34px 30px;<?= $police ?>">
      <?php if ($m['bouton']): ?>
      <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr><td class="c-bouton" align="center" bgcolor="#E8623D" style="background:#E8623D;border-radius:9px;">
        <a href="<?= e($m['bouton'][1]) ?>" style="display:inline-block;padding:13px 24px;<?= $police ?>font-size:16px;font-weight:700;color:#ffffff;text-decoration:none;"><?= e($m['bouton'][0]) ?></a>
      </td></tr></table>
      <?php endif ?>
      <?php if ($m['lien']): ?>
      <p style="margin:16px 0 0;font-size:15px;line-height:1.5;"><a href="<?= e($m['lien'][1]) ?>" style="color:#E8623D;font-weight:650;"><?= e($m['lien'][0]) ?></a></p>
      <?php endif ?>
    </td></tr>
    </table>
  </td></tr>
  <tr><td class="c-marge" style="padding:18px 34px 0;<?= $police ?>font-size:13px;line-height:1.55;color:#55626B;text-align:center;">
    <?= e($m['raison']) ?><br>Message automatique de ParkShare Service. Heures de Tunis.
  </td></tr>
  </table>
</td></tr>
</table>
</body>
</html>
