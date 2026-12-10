<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1F5135">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" href="{{ asset('ikon-192.png') }}" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset('ikon-192.png') }}">
    <title>@yield('judul', 'WebGIS TBS Kampar')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
</head>
<body>
<header class="topbar">
    <div class="topbar-isi">
        <div>
            <small>WebGIS TBS Kampar · {{ auth()->user()->isAdminRam() ? 'Admin RAM' : 'Supir' }}</small>
            <strong>{{ config('tbs.nama_ram') }}</strong>
        </div>
        <nav class="nav" aria-label="Menu utama">
            @if (auth()->user()->isAdminRam())
                <a href="{{ route('admin.kirim') }}" @class(['aktif' => request()->routeIs('admin.kirim*')])>Kirim TBS</a>
                <a href="{{ route('admin.monitoring') }}" @class(['aktif' => request()->routeIs('admin.monitoring')])>Monitoring</a>
                <a href="{{ route('admin.rekap') }}" @class(['aktif' => request()->routeIs('admin.rekap*')])>Rekap</a>
                <a href="{{ route('admin.supir') }}" @class(['aktif' => request()->routeIs('admin.supir*')])>Supir</a>
            @endif
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit">Keluar ({{ auth()->user()->name }})</button>
            </form>
        </nav>
    </div>
</header>

@yield('isi')

<script src="{{ asset('js/peta.js') }}"></script>
@stack('skrip')
</body>
</html>
