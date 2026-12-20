# Run from Windows PowerShell for Laravel in Ubuntu on WSL (NAT).
$ErrorActionPreference = 'Stop'
$mailpit = Get-ChildItem 'C:\laragon\bin\mailpit\*\mailpit.exe' |
    Sort-Object LastWriteTime -Descending | Select-Object -First 1
if (!$mailpit) { throw 'Mailpit was not found in Laragon.' }
$route = wsl.exe -d Ubuntu --exec ip -4 route show default
if ($route -notmatch '^default via ([\d.]+) ') { throw 'Cannot find the WSL gateway.' }
$gateway = $Matches[1]
$envFile = Join-Path $PSScriptRoot '..\.env'
$content = [IO.File]::ReadAllText($envFile)
if ($content -notmatch '(?m)^MEDIORA_OTP_MAILER=smtp\r?$' -or
    $content -notmatch '(?m)^MAIL_PORT=1025\r?$' -or
    $content -notmatch '(?m)^MAIL_HOST=172\.(1[6-9]|2\d|3[01])\.\d+\.\d+\r?$') {
    throw 'Expected local WSL Mailpit settings in .env. Check the mail configuration first.'
}
if (!(Get-Process mailpit -ErrorAction SilentlyContinue)) {
    Start-Process -FilePath $mailpit.FullName -WindowStyle Hidden -ArgumentList "--listen 127.0.0.1:8025 --smtp $($gateway):1025 --smtp-disable-rdns"
    Start-Sleep -Seconds 1
}
$listener = Get-NetTCPConnection -State Listen -LocalAddress $gateway -LocalPort 1025 -ErrorAction SilentlyContinue
if (!$listener -or (Get-Process -Id $listener.OwningProcess).Name -ne 'mailpit') {
    throw 'Mailpit is not listening on the WSL gateway. Check existing Mailpit processes.'
}
$updated = $content -replace '(?m)^MAIL_HOST=[^\r\n]+', "MAIL_HOST=$gateway"
if ($updated -ne $content) { [IO.File]::WriteAllText($envFile, $updated) }
Write-Output 'Mailpit inbox: http://127.0.0.1:8025'
