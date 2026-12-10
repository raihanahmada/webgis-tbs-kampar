# Jalankan aplikasi + Cloudflare Tunnel (alamat https://*.trycloudflare.com) untuk dicoba tim dari HP.
# Cara pakai (PowerShell, dari folder repo):  .\scripts\jalankan_tunnel.ps1
# Hentikan dengan Ctrl+C. Alamat tunnel berganti setiap kali skrip dijalankan ulang.
param([int]$Port = 8090)

$repo = Split-Path $PSScriptRoot -Parent
Set-Location $repo

# PHP Windows (Laragon/XAMPP) butuh openssl.cnf untuk membuat kunci EC; tanpa ini Web Push gagal terkirim
$php = (Get-Command php -ErrorAction Stop).Source
$cnf = Join-Path (Split-Path $php -Parent) 'extras\ssl\openssl.cnf'
if (Test-Path $cnf) { $env:OPENSSL_CONF = $cnf } else { Write-Warning "openssl.cnf tidak ditemukan di $cnf; Web Push bisa gagal" }

$cloudflared = (Get-Command cloudflared -ErrorAction SilentlyContinue).Source
if (-not $cloudflared) { $cloudflared = 'C:\Program Files (x86)\cloudflared\cloudflared.exe' }
if (-not (Test-Path $cloudflared)) { throw 'cloudflared belum terpasang: winget install --id Cloudflare.cloudflared' }

php artisan config:clear | Out-Null
$server = Start-Process php -ArgumentList 'artisan', 'serve', '--host=127.0.0.1', "--port=$Port", '--no-reload' -PassThru -NoNewWindow
try {
    Write-Host "Server Laravel di http://127.0.0.1:$Port. Cari baris https://....trycloudflare.com di bawah, lalu bagikan ke tim."
    & $cloudflared tunnel --no-autoupdate --url "http://127.0.0.1:$Port"
} finally {
    Stop-Process -Id $server.Id -ErrorAction SilentlyContinue
}
