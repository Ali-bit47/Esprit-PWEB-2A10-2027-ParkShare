# Tache Windows de ParkShare : envoie les e-mails en attente et les rappels toutes les 5 minutes.
# Creer : rappels.ps1 -Site http://localhost:8010 -Base parkshare   Enlever : rappels.ps1 -Supprimer
param([string]$Site='http://localhost/ParkShare',[string]$Base='parkshare',[switch]$Supprimer)
$ErrorActionPreference='Stop'
$nom='ParkShare-Evenements'
if ($Supprimer) { Unregister-ScheduledTask -TaskName $nom -Confirm:$false; 'Rappels automatiques enleves.'; return }
if ($Site -notmatch '^https?://[\w.:/%-]+$' -or $Base -notmatch '^\w+$') { throw 'Adresse ou base invalide.' }
$php=@('C:\xamp\php\php-win.exe','C:\xampp\php\php-win.exe') | Where-Object { Test-Path $_ } | Select-Object -First 1
if (!$php) { throw 'php-win.exe introuvable. Installez XAMPP.' }
$action=New-ScheduledTaskAction -Execute $php -Argument ('"{0}" --site={1} --base={2}' -f (Join-Path $PSScriptRoot 'courrier.php'),$Site,$Base)
$quand=New-ScheduledTaskTrigger -Once -At (Get-Date).AddMinutes(1) -RepetitionInterval (New-TimeSpan -Minutes 5)
$options=New-ScheduledTaskSettingsSet -StartWhenAvailable -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -MultipleInstances IgnoreNew -ExecutionTimeLimit (New-TimeSpan -Minutes 10)
[void](Register-ScheduledTask -TaskName $nom -Action $action -Trigger $quand -Settings $options -Description 'E-mails et rappels du module Evenements de ParkShare' -Force)
'Rappels automatiques actifs, toutes les 5 minutes.'