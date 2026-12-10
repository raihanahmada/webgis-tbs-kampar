<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · WebGIS TBS Kampar</title>
    <meta name="theme-color" content="#1F5135">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" href="{{ asset('ikon-192.png') }}" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset('ikon-192.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="login-kepala">
    <div style="max-width: 480px; margin: 0 auto; width: 100%; display: flex; flex-direction: column; gap: 12px">
        <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.2-7-11a7 7 0 1 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
        <h1>WebGIS TBS Kampar</h1>
        <p>Pengiriman TBS dari RAM mitra ke PKS: rekomendasi pabrik, konfirmasi supir, dan status mutu.</p>
    </div>
</div>

<form method="POST" action="/login" class="login-isi">
    @csrf
    <label>Email
        <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
    </label>
    <label>Kata sandi
        <input type="password" name="password" required autocomplete="current-password">
    </label>
    @error('email') <p class="galat" role="alert">{{ $message }}</p> @enderror
    <label style="flex-direction: row; align-items: center; gap: 8px">
        <input type="checkbox" name="ingat" value="1" style="min-height: 0; width: 18px; height: 18px"> Tetap masuk di perangkat ini
    </label>
    <button type="submit" class="tombol tombol-besar">Masuk</button>
    <p class="redup" style="text-align: center; margin: 0">Halaman yang terbuka mengikuti peran akun: admin RAM atau supir.</p>
</form>
</body>
</html>
