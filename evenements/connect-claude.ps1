param([switch]$Read)
$ErrorActionPreference='Stop'
$file=Join-Path $env:LOCALAPPDATA 'ParkShare-Claude.xml'
if ($Read) {
    if (![Console]::IsOutputRedirected -or !(Test-Path $file)){exit 2}
    $secret=Import-Clixml $file
    [Console]::Write([Net.NetworkCredential]::new('', $secret).Password)
    exit
}
$secret=Read-Host 'ParkShare - Paste your Claude API key here and press Enter (hidden)' -AsSecureString
if ([Net.NetworkCredential]::new('', $secret).Password -cnotmatch '^sk-ant-[a-zA-Z0-9_-]+$'){throw 'Invalid token format'}
$secret | Export-Clixml "$file.tmp"
Move-Item -LiteralPath "$file.tmp" -Destination $file -Force
Write-Host 'Saved locally for ParkShare. You can close this window.'

