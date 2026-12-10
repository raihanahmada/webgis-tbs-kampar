@extends('layouts.app')
@section('judul', 'Supir · Admin RAM')

@section('isi')
<main class="halaman">
    <section class="utama">
        <div>
            <h1>Supir</h1>
            <span class="redup">{{ $supirs->count() }} supir terdaftar</span>
        </div>
        @if (session('pesan')) <div class="pesan" role="status">{{ session('pesan') }}</div> @endif

        <div class="kartu" style="padding: 8px">
            <div class="tabel-wadah">
                <table>
                    <thead>
                        <tr><th>Nama</th><th>Email (untuk masuk)</th><th>No HP</th><th>Plat truk</th><th>Tugas</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($supirs as $s)
                            <tr>
                                <td><b>{{ $s->name }}</b></td>
                                <td>{{ $s->email }}</td>
                                <td>{{ $s->no_hp ?? '–' }}</td>
                                <td>{{ $s->plat }}</td>
                                <td>{{ $s->tugas_count }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="redup" style="text-align: center">Belum ada supir.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <aside class="samping">
        <form method="POST" action="{{ route('admin.supir.store') }}" class="kartu">
            @csrf
            <h2>Tambah supir</h2>
            <label>Nama
                <input type="text" name="name" required maxlength="100" value="{{ old('name') }}" placeholder="Pak Andi">
                @error('name') <span class="galat">{{ $message }}</span> @enderror
            </label>
            <label>Email (untuk masuk)
                <input type="email" name="email" required maxlength="255" value="{{ old('email') }}" autocomplete="off">
                @error('email') <span class="galat">{{ $message }}</span> @enderror
            </label>
            <div class="grid-2">
                <label>No HP
                    <input type="tel" name="no_hp" maxlength="20" value="{{ old('no_hp') }}">
                    @error('no_hp') <span class="galat">{{ $message }}</span> @enderror
                </label>
                <label>Plat truk
                    <input type="text" name="plat" required maxlength="20" value="{{ old('plat') }}" placeholder="BM 8123 TA" style="text-transform: uppercase">
                    @error('plat') <span class="galat">{{ $message }}</span> @enderror
                </label>
            </div>
            <div class="grid-2">
                <label>Kata sandi
                    <input type="password" name="password" required minlength="8" autocomplete="new-password">
                    @error('password') <span class="galat">{{ $message }}</span> @enderror
                </label>
                <label>Ulangi kata sandi
                    <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">
                </label>
            </div>
            <span class="redup kecil">Berikan email dan kata sandi ini ke supir untuk masuk dari HP-nya.</span>
            <button type="submit" class="tombol">Tambah supir</button>
        </form>
    </aside>
</main>
@endsection
