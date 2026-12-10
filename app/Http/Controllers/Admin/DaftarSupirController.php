<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

/** Admin RAM melihat daftar supir dan menambah akun supir baru. Supir baru langsung bisa dipilih di Kirim TBS. */
class DaftarSupirController extends Controller
{
    public function index()
    {
        return view('admin.supir', [
            'supirs' => User::where('role', User::SUPIR)->withCount('tugas')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        // plat dirapikan: huruf besar dan satu spasi antarbagian, misalnya "bm  8123 ta" → "BM 8123 TA"
        $request->merge(['plat' => strtoupper(preg_replace('/\s+/', ' ', trim((string) $request->input('plat'))))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'plat' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Ulangi kata sandi tidak sama.',
        ]);

        $supir = User::create($data + ['role' => User::SUPIR]);

        return redirect()->route('admin.supir')
            ->with('pesan', "Supir {$supir->name} ditambahkan. Supir masuk dengan email {$supir->email} dan kata sandi yang baru dibuat.");
    }
}
