param([string]$Email,[string]$Site,[string]$Base='parkshare',[switch]$Read)
$ErrorActionPreference='Stop'
$file=Join-Path $env:USERPROFILE '.parkshare\gmail.xml'
if ($Read) {
    if (![Console]::IsOutputRedirected -or !(Test-Path $file)){exit 2}
    $c=Import-Clixml $file
    if ($c -isnot [pscredential]) {exit 2}
    @{email=$c.UserName;password=$c.GetNetworkCredential().Password}|ConvertTo-Json -Compress
    exit
}
if (!$Email){$Email=Read-Host 'Gmail address'}
if ($Email -notmatch '^[a-z0-9.]+@gmail\.com$'){throw 'Invalid Gmail address'}
$checkerPath=Join-Path $PSScriptRoot 'gmail-check.php'
$rappels=Join-Path $PSScriptRoot 'rappels.ps1'
$phpPath=@('C:\xamp\php\php.exe','C:\xampp\php\php.exe',(Get-Command php.exe -ErrorAction SilentlyContinue).Source) |
    Where-Object { $_ -and (Test-Path $_) } | Select-Object -First 1
if (!$phpPath){throw 'php.exe not found. Install XAMPP or add PHP to the PATH.'}
Add-Type -AssemblyName System.Windows.Forms
$form=New-Object Windows.Forms.Form
$form.Text="ParkShare - Gmail verification"
$form.ClientSize=New-Object Drawing.Size(465,200)
$form.StartPosition='CenterScreen'
$form.TopMost=$true
$label=New-Object Windows.Forms.Label
$label.SetBounds(16,15,440,42)
$label.Text="Paste the 16-character Google app password for $Email"
$box=New-Object Windows.Forms.TextBox
$box.UseSystemPasswordChar=$true
$box.SetBounds(16,60,430,28)
$button=New-Object Windows.Forms.Button
$button.SetBounds(275,145,170,35)
$button.Text='Verify and save'
$form.AcceptButton=$button
$form.Controls.AddRange(@($label,$box,$button))

$status=New-Object Windows.Forms.Label
$status.SetBounds(16,92,434,49)
$form.Controls.Add($status)
function CleanPassword { return ($box.Text -replace '[\s\p{Cf}]','') }
$box.Add_TextChanged({$status.Text="Characters: $((CleanPassword).Length) / 16 (spaces ignored)"})
$form.Add_Shown({$box.Focus()})
$button.Add_Click({
    $p=CleanPassword
    if ($p -cnotmatch '^[a-zA-Z0-9]{16}$'){$status.Text="Received $($p.Length) characters. Paste only the 16 letters from Google App Passwords, not your Google login password.";return}
    $button.Enabled=$false
    $status.Text='Checking Gmail securely...'
    $form.Refresh()
    try {
        $stage='PHP verification'
        $proc=[System.Diagnostics.Process]::new()
        $proc.StartInfo.FileName=$phpPath
        $proc.StartInfo.Arguments='"'+$checkerPath+'"'
        $proc.StartInfo.UseShellExecute=$false
        $proc.StartInfo.CreateNoWindow=$true
        $proc.StartInfo.RedirectStandardInput=$true
        try {
            [void]$proc.Start()
            $proc.StandardInput.WriteLine($Email)
            $proc.StandardInput.WriteLine($p)
            $proc.StandardInput.Close()
            if (!$proc.WaitForExit(20000)) { $status.Text='Gmail connection timed out.'; return }
            $code=$proc.ExitCode
        } finally { $proc.Dispose() }
        if ($code -eq 3){$status.Text='Gmail rejected this app password. Check the account above or generate a fresh app password.';return}
        if ($code -ne 0){$status.Text="Connection failed (code $code). No password saved.";return}
        $stage='Windows credential storage'
        [void](New-Item -ItemType Directory -Force (Split-Path $file))
        [pscredential]::new($Email,(ConvertTo-SecureString $p -AsPlainText -Force))|Export-Clixml "$file.tmp"
        Move-Item -LiteralPath "$file.tmp" -Destination $file -Force
        $box.Clear()
        $box.Enabled=$false
        $status.Text='Gmail verified and saved. You can close this window.'
        if ($Site) {
            $stage='Automatic reminders'
            [void](& $rappels -Site $Site -Base $Base)
            $status.Text='Gmail connected. Automatic emails are on. You can close this window.'
        }
    } catch {$status.Text=$stage+': '+$_.Exception.GetType().Name}
    finally {$button.Enabled=$box.Enabled}
})
[void]$form.ShowDialog()


